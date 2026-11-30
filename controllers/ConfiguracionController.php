<?php
require_once 'models/Configuracion.php';
require_once 'models/ConfiguracionEnvio.php';
require_once 'models/ZonaEnvio.php';
require_once 'helpers/theme.php';
require_once 'helpers/smtp_settings.php';
require_once 'helpers/notificaciones_pedido.php';

class ConfiguracionController {

    public function index() {
        if (!isset($_SESSION['admin'])) {
            header('Location:' . base_url);
            return;
        }
        
        $confModel = new Configuracion();
        $config = $confModel->getAll();
        $tema_colores = TemaColores::fromConfig($config);
        if (empty($_SESSION['tema_csrf'])) {
            $_SESSION['tema_csrf'] = bin2hex(random_bytes(32));
        }
        if (empty($_SESSION['stripe_csrf'])) {
            $_SESSION['stripe_csrf'] = bin2hex(random_bytes(32));
        }
        if (empty($_SESSION['smtp_csrf'])) $_SESSION['smtp_csrf'] = bin2hex(random_bytes(32));
        $smtp_config = SmtpSettings::load();
        $smtp_old = $_SESSION['smtp_old'] ?? [];
        unset($_SESSION['smtp_old']);
        $smtp_display = array_merge($smtp_config, $smtp_old);
        $smtp_has_password = !empty($smtp_config['password']);
        unset($smtp_display['password'], $smtp_config);
        $stripe_webhook_configured = StripeSettings::webhookSecret() !== '';
        $stripe_configured = StripeSettings::validate(STRIPE_PUBLISHABLE_KEY, STRIPE_SECRET_KEY);
        $stripe_mode = $stripe_configured && strpos(STRIPE_PUBLISHABLE_KEY, 'pk_live_') === 0 ? 'Producción' : 'Prueba';
        $confEnvioModel = new ConfiguracionEnvio();
        $config_envio = $confEnvioModel->getActive();
        $zonaModel = new ZonaEnvio();
        $zonas = $zonaModel->getAll();
        
        require_once 'views/configuracion/gestion.php';
    }

    public function saveSmtp() {
        if (!isset($_SESSION['admin'])) { http_response_code(403); return; }
        $token = $_POST['smtp_csrf'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token) || empty($_SESSION['smtp_csrf']) || !hash_equals($_SESSION['smtp_csrf'], $token)) {
            $_SESSION['config_error'] = 'La sesión del formulario expiró. Vuelve a cargar la configuración.';
            header('Location:' . base_url . 'configuracion/index#correo'); return;
        }
        $campos = ['smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'smtp_encryption', 'smtp_from', 'smtp_admin'];
        foreach ($campos as $campo) {
            if (!isset($_POST[$campo]) || !is_string($_POST[$campo])) {
                $_SESSION['config_error'] = 'Revisa los datos de la configuración de correo.';
                header('Location:' . base_url . 'configuracion/index#correo'); return;
            }
        }
        $actual = SmtpSettings::load();
        $usuario = trim($_POST['smtp_username']);
        $password = $_POST['smtp_password'];
        $config = [
            'host' => trim($_POST['smtp_host']), 'port' => trim($_POST['smtp_port']),
            'username' => $usuario, 'password' => $password === '' ? $actual['password'] : $password,
            'encryption' => trim($_POST['smtp_encryption']), 'from_email' => trim($_POST['smtp_from']),
            'admin_email' => trim($_POST['smtp_admin']),
        ];
        if ($password === '' && $usuario !== '' && $usuario !== (string)$actual['username']) {
            $_SESSION['config_error'] = 'Al cambiar el usuario SMTP, ingresa también su contraseña.';
        } elseif (!SmtpSettings::validate($config)) {
            $_SESSION['config_error'] = 'Revisa el servidor, puerto, credenciales, cifrado y direcciones de correo.';
        } elseif (!SmtpSettings::save($config)) {
            $_SESSION['config_error'] = 'No se pudo guardar la configuración. Verifica que la migración smtp_pedidos.sql esté aplicada.';
        } else {
            $_SESSION['config_success'] = 'La configuración de correo se guardó correctamente.';
            header('Location:' . base_url . 'configuracion/index#correo'); return;
        }
        unset($config['password']);
        $_SESSION['smtp_old'] = $config;
        header('Location:' . base_url . 'configuracion/index#correo');
    }

    public function reintentarAvisosPedido() {
        if (!isset($_SESSION['admin'])) { http_response_code(403); return; }
        $token = $_POST['smtp_csrf'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token) || empty($_SESSION['smtp_csrf']) || !hash_equals($_SESSION['smtp_csrf'], $token)) {
            $_SESSION['config_error'] = 'La sesión del formulario expiró. Vuelve a cargar la configuración.';
        } else {
            try {
                $db = Database::connect();
                try { $db->query("UPDATE notificaciones_pedido SET siguiente_intento=NOW() WHERE estado='pendiente'"); }
                finally { $db->close(); }
                $resultado = NotificacionesPedido::procesar(10);
                $_SESSION['config_success'] = 'Avisos enviados: ' . $resultado['enviados'] . '. Pendientes por error: ' . $resultado['fallidos'] . '.';
            } catch (Throwable $e) {
                error_log('No se pudieron reintentar los avisos: ' . get_class($e));
                $_SESSION['config_error'] = 'No se pudieron procesar los avisos. Verifica la migración smtp_pedidos.sql.';
            }
        }
        header('Location:' . base_url . 'configuracion/index#correo');
    }

    public function saveStripe() {
        if (!isset($_SESSION['admin'])) {
            http_response_code(403);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location:' . base_url . 'configuracion/index#pagos');
            return;
        }
        $token = $_POST['stripe_csrf'] ?? '';
        if (!is_string($token) || empty($_SESSION['stripe_csrf']) || !hash_equals($_SESSION['stripe_csrf'], $token)) {
            $_SESSION['config_error'] = 'La sesión del formulario expiró. Vuelve a cargar la configuración.';
            header('Location:' . base_url . 'configuracion/index#pagos');
            return;
        }
        $publicInput = $_POST['stripe_publishable_key'] ?? '';
        $secretInput = $_POST['stripe_secret_key'] ?? '';
        if (!is_string($publicInput) || !is_string($secretInput)) {
            $_SESSION['config_error'] = 'Las llaves de Stripe no son válidas.';
            header('Location:' . base_url . 'configuracion/index#pagos');
            return;
        }
        $current = StripeSettings::load();
        $public = trim($publicInput) ?: $current['publishable_key'];
        $secret = trim($secretInput) ?: $current['secret_key'];
        if (!StripeSettings::validate($public, $secret)) {
            $_SESSION['config_error'] = 'Ingresa una llave publicable pk_ y una llave secreta sk_ o restringida rk_ del mismo entorno de Stripe (test o live).';
        } elseif (!StripeSettings::save($public, $secret)) {
            $_SESSION['config_error'] = 'No se pudieron guardar las llaves. Verifica que la tabla stripe_configuracion exista y que el usuario de la base de datos tenga permisos de escritura.';
        } else {
            $_SESSION['config_success'] = 'Las llaves de Stripe se guardaron correctamente.';
        }
        header('Location:' . base_url . 'configuracion/index#pagos');
    }

    public function crearStripeWebhook() {
        if (!isset($_SESSION['admin'])) { http_response_code(403); return; }
        $token = $_POST['stripe_csrf'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token) || empty($_SESSION['stripe_csrf']) || !hash_equals($_SESSION['stripe_csrf'], $token)) {
            $_SESSION['config_error'] = 'La sesión del formulario expiró. Vuelve a cargar la configuración.';
            header('Location:' . base_url . 'configuracion/index#pagos'); return;
        }
        $url = $_POST['stripe_store_url'] ?? '';
        if (!is_string($url)) { $_SESSION['config_error'] = 'Ingresa la dirección pública de la tienda.'; header('Location:' . base_url . 'configuracion/index#pagos'); return; }
        $_SESSION['stripe_store_url'] = trim($url);
        try {
            require_once 'vendor/autoload.php';
            require_once 'helpers/stripe_webhook_provisioner.php';
            if (!StripeSettings::validate(STRIPE_PUBLISHABLE_KEY, STRIPE_SECRET_KEY)) throw new InvalidArgumentException('Primero guarda las llaves de Stripe del mismo entorno.');
            $client = new \Stripe\StripeClient(STRIPE_SECRET_KEY);
            $attempt = $_SESSION['stripe_webhook_attempt'] ?? null;
            try {
                $result = (new StripeWebhookProvisioner($client))->create(trim($url), STRIPE_PUBLISHABLE_KEY, STRIPE_SECRET_KEY, $attempt);
            } finally {
                if ($attempt === null) unset($_SESSION['stripe_webhook_attempt']);
                else $_SESSION['stripe_webhook_attempt'] = $attempt;
            }
            $_SESSION['config_success'] = $result === 'existing'
                ? 'El webhook ya está configurado en Stripe para esta tienda y entorno.'
                : 'El webhook y su secreto se configuraron. Realiza una compra de prueba para comprobar la recepción de eventos.';
        } catch (mysqli_sql_exception $e) {
            error_log('No se pudo guardar la configuración del webhook; código de base de datos: ' . (int)$e->getCode());
            $_SESSION['config_error'] = 'No se pudo completar la configuración. Verifica la migración stripe_webhook_automatico.sql y vuelve a intentar. Si Stripe creó el destino, conserva esta sesión para reintentar.';
        } catch (InvalidArgumentException | RuntimeException $e) {
            $_SESSION['config_error'] = $e->getMessage();
        } catch (\Stripe\Exception\ApiErrorException $e) {
            error_log('Stripe rechazó la configuración del webhook: '.get_class($e));
            $_SESSION['config_error'] = 'Stripe no pudo configurar el webhook. Revisa las llaves y los permisos para administrar webhooks.';
        } catch (Throwable $e) {
            error_log('No se pudo configurar el webhook: '.get_class($e));
            $_SESSION['config_error'] = 'No se pudo completar la configuración. Verifica la migración stripe_webhook_automatico.sql y vuelve a intentar. Si Stripe creó el destino, conserva esta sesión para reintentar.';
        }
        header('Location:' . base_url . 'configuracion/index#pagos');
    }

    public function saveStripeWebhook() {
        if (!isset($_SESSION['admin'])) { http_response_code(403); return; }
        $token = $_POST['stripe_csrf'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token) || empty($_SESSION['stripe_csrf']) || !hash_equals($_SESSION['stripe_csrf'], $token)) {
            $_SESSION['config_error'] = 'La sesión del formulario expiró. Vuelve a cargar la configuración.';
        } else {
            $secret = $_POST['stripe_webhook_secret'] ?? '';
            if (!is_string($secret) || !preg_match('/^whsec_[A-Za-z0-9]+$/', trim($secret)) || strlen(trim($secret)) > 255) {
                $_SESSION['config_error'] = 'Ingresa un secreto de firma válido que comience con whsec_.';
            } elseif (!StripeSettings::saveWebhookSecret(trim($secret))) {
                $_SESSION['config_error'] = 'No se pudo guardar el secreto. Verifica que se haya aplicado sql/stripe_webhook_automatico.sql y que las llaves estén configuradas.';
            } else {
                $_SESSION['config_success'] = 'El secreto de firma del webhook se guardó correctamente.';
            }
        }
        header('Location:' . base_url . 'configuracion/index#pagos');
    }

    public function saveTema() {
        Utils::isAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location:' . base_url . 'configuracion/index#apariencia');
            return;
        }

        $token = $_POST['tema_csrf'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['tema_csrf'] ?? '', $token)) {
            $_SESSION['config_error'] = 'La sesión del formulario expiró. Vuelve a cargar la configuración.';
            header('Location:' . base_url . 'configuracion/index#apariencia');
            return;
        }

        $colors = TemaColores::DEFAULTS;
        if (!isset($_POST['restaurar_tema'])) {
            foreach ($colors as $key => $default) {
                if ($key === 'tema_nav_fondo' && isset($_POST['tema_nav_heredar'])) {
                    $colors[$key] = '';
                    continue;
                }
                $value = $_POST[$key] ?? '';
                if (!TemaColores::validColor($value)) {
                    $_SESSION['config_error'] = 'Revisa los colores: todos deben tener formato hexadecimal, por ejemplo #123ABC.';
                    $_SESSION['tema_old'] = $_POST;
                    header('Location:' . base_url . 'configuracion/index#apariencia');
                    return;
                }
                $colors[$key] = strtoupper($value);
            }
        }

        $confModel = new Configuracion();
        $saved = $confModel->setValues($colors);
        if ($saved) {
            $_SESSION['config_success'] = isset($_POST['restaurar_tema'])
                ? 'Se restauraron los colores originales.'
                : 'Colores de la tienda actualizados correctamente.';
        } else {
            $_SESSION['config_error'] = 'No se pudieron guardar los colores. Inténtalo de nuevo.';
            $_SESSION['tema_old'] = $_POST;
        }

        header('Location:' . base_url . 'configuracion/index#apariencia');
    }

    public function save() {
        Utils::isAdmin();
        
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $confModel = new Configuracion();
            $confEnvioModel = new ConfiguracionEnvio();

            // WhatsApp se configura como número internacional, sin +, espacios ni guiones.
            // La pantalla de envío usa esta misma acción, por lo que solo procesamos WhatsApp
            // cuando el formulario de Datos de la Empresa realmente lo envió.
            $incluye_whatsapp = isset($_POST['whatsapp_form']) && $_POST['whatsapp_form'] === '1';

            if($incluye_whatsapp){
                $whatsapp_activo = isset($_POST['whatsapp_activo']) ? 1 : 0;
                $whatsapp_codigo_pais = trim($_POST['whatsapp_codigo_pais'] ?? ($confModel->getValue('whatsapp_codigo_pais') ?? ''));
                $whatsapp_numero = trim($_POST['whatsapp_numero'] ?? ($confModel->getValue('whatsapp_numero') ?? ''));

                if($whatsapp_activo){
                    $whatsapp_valido = preg_match('/^[0-9]{1,3}$/', $whatsapp_codigo_pais)
                        && preg_match('/^[0-9]{6,14}$/', $whatsapp_numero)
                        && strlen($whatsapp_codigo_pais . $whatsapp_numero) <= 15;

                    if(!$whatsapp_valido){
                        $_SESSION['config_error'] = 'Para activar WhatsApp, indica un código de país de 1 a 3 dígitos y un celular de 6 a 14 dígitos. La suma no puede superar 15 dígitos.';
                        $_SESSION['config_old'] = [
                            'whatsapp_activo' => 1,
                            'whatsapp_codigo_pais' => $whatsapp_codigo_pais,
                            'whatsapp_numero' => $whatsapp_numero
                        ];
                        header("Location:" . base_url . "configuracion/index#empresa");
                        return;
                    }
                } else {
                    // Al desactivarlo no se obliga a capturar teléfono y se conserva la configuración.
                    $whatsapp_codigo_pais = preg_replace('/[^0-9]/', '', $whatsapp_codigo_pais);
                    $whatsapp_numero = preg_replace('/[^0-9]/', '', $whatsapp_numero);
                }
            }

            // 1. Guardar campos de texto
            $campos = ['moneda', 'nombre_empresa', 'ruc', 'direccion', 'telefono', 'email'];
            
            foreach($campos as $campo){
                if(isset($_POST[$campo])){
                    $confModel->setValue($campo, $_POST[$campo]);
                }
            }

            if($incluye_whatsapp){
                $confModel->setValue('whatsapp_activo', (string)$whatsapp_activo);
                $confModel->setValue('whatsapp_codigo_pais', $whatsapp_codigo_pais);
                $confModel->setValue('whatsapp_numero', $whatsapp_numero);
            }

            // Actualizar sesión de moneda
            if(isset($_POST['moneda'])){
                $_SESSION['moneda_simbolo'] = $_POST['moneda'];
            }

            if(isset($_POST['envio_gratis_desde']) || isset($_POST['envio_base']) || isset($_POST['codigo_postal_origen']) || isset($_POST['direccion_origen'])){
                $confEnvioModel->saveOrUpdate([
                    'envio_gratis_desde' => $_POST['envio_gratis_desde'] ?? 0,
                    'envio_base' => $_POST['envio_base'] ?? 0,
                    'codigo_postal_origen' => $_POST['codigo_postal_origen'] ?? '',
                    'direccion_origen' => $_POST['direccion_origen'] ?? '',
                    'activo' => isset($_POST['envio_activo']) ? 1 : 0
                ]);
            }

            // 2. Guardar Logo (CORREGIDO: Nombre dinámico para evitar caché)
            if(isset($_FILES['logo']) && !empty($_FILES['logo']['name'])){
                $file = $_FILES['logo'];
                $filename = $file['name'];
                $mimetype = $file['type'];

                if($mimetype == "image/jpg" || $mimetype == 'image/jpeg' || $mimetype == 'image/png' || $mimetype == 'image/gif'){
                    if(!is_dir('assets/img/logo')){
                        mkdir('assets/img/logo', 0777, true);
                    }
                    
                    // Generamos un nombre único con el tiempo actual
                    $new_filename = 'logo_' . time() . '_' . $filename;
                    
                    // Movemos el archivo
                    move_uploaded_file($file['tmp_name'], 'assets/img/logo/'.$new_filename);
                    
                    // Guardamos el nuevo nombre en la BD
                    $confModel->setValue('logo', $new_filename);
                }
            }

            $_SESSION['config_success'] = "Datos actualizados correctamente.";
        }
        
        $tab = isset($_POST['envio_gratis_desde']) || isset($_POST['envio_base']) || isset($_POST['codigo_postal_origen']) || isset($_POST['direccion_origen'])
            ? '#envio'
            : '#empresa';
        header("Location:" . base_url . "configuracion/index" . $tab);
    }

    public function saveZona(){
        Utils::isAdmin();
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $zonaModel = new ZonaEnvio();
            $data = [
                'nombre' => $_POST['nombre'] ?? '',
                'estado' => $_POST['estado_zona'] ?? '',
                'municipio' => $_POST['municipio_zona'] ?? '',
                'costo' => $_POST['costo'] ?? 0,
                'activo' => isset($_POST['zona_activa']) ? 1 : 0
            ];

            if(isset($_POST['id']) && !empty($_POST['id'])){
                $zonaModel->update($_POST['id'], $data);
            } else {
                $zonaModel->save($data);
            }
        }

        header("Location:" . base_url . "configuracion/index#envio");
    }

    public function deleteZona(){
        Utils::isAdmin();
        if(isset($_GET['id'])){
            $zonaModel = new ZonaEnvio();
            $zonaModel->delete($_GET['id']);
        }
        header("Location:" . base_url . "configuracion/index#envio");
    }
}
