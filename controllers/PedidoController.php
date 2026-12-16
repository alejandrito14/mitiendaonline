<?php
require_once 'models/Pedido.php';
require_once 'models/Configuracion.php'; // IMPORTANTE: Añadir esto
require_once 'models/CodigoPostal.php';
require_once 'models/ZonaEnvio.php';
require_once 'models/ConfiguracionEnvio.php';
require_once 'models/StripePago.php';

class PedidoController {
    private $db;

    public function __construct(){
        $this->db = Database::connect();
    }
    
    // ... (Los otros métodos hacer, add, confirmado, mis_pedidos, detalle se quedan igual) ...
    // Para ahorrar espacio, solo pongo los métodos que cambian o son necesarios, 
    // pero TÚ MANTÉN EL ARCHIVO COMPLETO COMO ESTABA, solo cambia 'factura'.
    
    // TE PASO EL CONTROLADOR COMPLETO PARA EVITAR ERRORES:
    
    public function hacer(){
        if(!isset($_SESSION['identity'])){
            header("Location:".base_url."usuario/login");
        }else{
            $error_carrito = Utils::actualizarCarrito();
            if($error_carrito){
                $_SESSION['carrito_error'] = $error_carrito;
                header('Location:'.base_url.'carrito/index');
                return;
            }
            if (empty($_SESSION['stripe_checkout_csrf'])) $_SESSION['stripe_checkout_csrf'] = bin2hex(random_bytes(32));
            $payment_error = $_SESSION['payment_error'] ?? '';
            unset($_SESSION['payment_error']);
            $cpModel = new CodigoPostal();
            $zonaModel = new ZonaEnvio();
            $confEnvio = new ConfiguracionEnvio();
            $config_envio = $confEnvio->getActive();
            require_once 'views/pedido/hacer.php';
        }
    }

    public function add(){
        if(isset($_SESSION['identity'])){
            $codigo_postal = isset($_POST['codigo_postal']) ? $_POST['codigo_postal'] : false;
            $provincia = isset($_POST['provincia']) ? $_POST['provincia'] : false;
            $localidad = isset($_POST['localidad']) ? $_POST['localidad'] : false;
            $ciudad = isset($_POST['ciudad']) ? $_POST['ciudad'] : false;
            $asentamiento = isset($_POST['asentamiento']) ? $_POST['asentamiento'] : false;
            $direccion = isset($_POST['direccion']) ? $_POST['direccion'] : false;
            $metodo_pago = isset($_POST['metodo_pago']) ? $_POST['metodo_pago'] : 'No especificado';
            if ($metodo_pago === 'Tarjeta de Crédito/Débito') {
                $_SESSION['payment_error'] = 'Los pagos con tarjeta se confirman desde el proceso de Stripe.';
                header('Location:'.base_url.'pedido/hacer');
                return;
            }
            if ($metodo_pago !== 'Transferencia Bancaria') {
                $_SESSION['payment_error'] = 'Selecciona un método de pago válido.';
                header('Location:'.base_url.'pedido/hacer');
                return;
            }

            if(!$codigo_postal || !$provincia || !$localidad || !$ciudad || !$direccion || empty($_SESSION['carrito'])){
                $_SESSION['pedido'] = 'failed';
                $_SESSION['payment_error'] = 'Completa los datos de envío y verifica que tu carrito tenga productos.';
                header("Location:".base_url."pedido/hacer");
                return;
            }
            
            $error_carrito = Utils::actualizarCarrito();
            if($error_carrito){
                $_SESSION['carrito_error'] = $error_carrito;
                header('Location:'.base_url.'carrito/index');
                return;
            }
            $totales = $this->calcularTotalesPedido($codigo_postal);
            $subtotal = $totales['subtotal'];
            $coste_envio = $totales['envio'];
            $coste = $subtotal;
            if($codigo_postal && $provincia && $localidad && $ciudad && $direccion && !empty($_SESSION['carrito'])){
                $pedido = new Pedido();
                $pedido->setUsuario_id($_SESSION['identity']->id);
                $pedido->setProvincia($provincia);
                $pedido->setLocalidad($localidad);
                $pedido->setDireccion($direccion);
                $pedido->setCodigoPostal($codigo_postal);
                $pedido->setEstadoEnvio($provincia);
                $pedido->setMunicipioEnvio($localidad);
                $pedido->setCiudadEnvio($ciudad);
                $pedido->setAsentamientoEnvio($asentamiento);
                $pedido->setCoste($coste);
                $pedido->setCosteEnvio($coste_envio);
                $pedido->setMetodoPago($metodo_pago);
                
                $dbPedido = $pedido->getDb();
                $avisoEncolado = false;
                try {
                    $dbPedido->begin_transaction();
                    if (!$pedido->save() || !$pedido->save_linea()) throw new RuntimeException('No se pudo guardar el pedido.');
                    $avisoEncolado = NotificacionesPedido::encolar($dbPedido, (int)$pedido->getId());
                    $dbPedido->commit();
                    $save = true;
                } catch (Throwable $e) {
                    $dbPedido->rollback();
                    error_log('No se pudo registrar el pedido: ' . get_class($e));
                    $save = false;
                }
                
                if($save){
                    unset($_SESSION['carrito'], $_SESSION['cupon']);
                    $pedido->registrarMovimiento(null, 'confirm', $_SESSION['identity']->id ?? null);
                    if ($avisoEncolado) NotificacionesPedido::procesarAlTerminar((int)$pedido->getId());
                    $_SESSION['pedido'] = "complete";
                    header("Location:".base_url."pedido/confirmado");
                }else{
                    $_SESSION['pedido'] = "failed";
                    header("Location:".base_url."pedido/hacer");
                }
            }else{
                $_SESSION['pedido'] = "failed";
                header("Location:".base_url."pedido/hacer");
            }
        }else{
            header("Location:".base_url);
        }
    }

    // Endpoint AJAX para crear un PaymentIntent en Stripe y devolver client_secret
    public function createPaymentIntent(){
        header('Content-Type: application/json; charset=utf-8');
        ob_clean();

        try {
            if($_SERVER['REQUEST_METHOD'] !== 'POST'){
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
                return;
            }

            if(!function_exists('curl_init')){
                http_response_code(500);
                echo json_encode(['error' => 'La extensión cURL no está habilitada en PHP.']);
                return;
            }

            if(empty($_SESSION['identity']) || empty($_SESSION['carrito'])){
                http_response_code(400);
                echo json_encode(['error' => 'Tu carrito está vacío o tu sesión expiró.']);
                return;
            }

            $token = $_POST['stripe_checkout_csrf'] ?? '';
            if (!is_string($token) || empty($_SESSION['stripe_checkout_csrf']) || !hash_equals($_SESSION['stripe_checkout_csrf'], $token)) {
                http_response_code(403); echo json_encode(['error' => 'La sesión del pago expiró. Recarga la página.']); return;
            }
            if (!StripeSettings::validate(STRIPE_PUBLISHABLE_KEY, STRIPE_SECRET_KEY)) {
                http_response_code(503); echo json_encode(['error' => 'El pago con tarjeta aún no está configurado.']); return;
            }
            $antes = Utils::statsCarrito()['total_con_descuento'];
            $error_carrito = Utils::actualizarCarrito();
            if($error_carrito){
                http_response_code(400);
                echo json_encode(['error' => $error_carrito]);
                return;
            }
            if (round((float)$antes, 2) !== round((float)Utils::statsCarrito()['total_con_descuento'], 2)) {
                http_response_code(409); echo json_encode(['error' => 'El precio del carrito cambió. Recarga la página y revisa el total.']); return;
            }
            $codigo_postal = trim((string)($_POST['codigo_postal'] ?? ''));
            $provincia = trim((string)($_POST['provincia'] ?? ''));
            $localidad = trim((string)($_POST['localidad'] ?? ''));
            $ciudad = trim((string)($_POST['ciudad'] ?? ''));
            $asentamiento = trim((string)($_POST['asentamiento'] ?? ''));
            $direccion = trim((string)($_POST['direccion'] ?? ''));
            if (!preg_match('/^[0-9]{5}$/', $codigo_postal) || $provincia === '' || $localidad === '' || $ciudad === '' || $direccion === ''
                || strlen($provincia) > 100 || strlen($localidad) > 100 || strlen($ciudad) > 150 || strlen($asentamiento) > 255 || strlen($direccion) > 255) {
                http_response_code(400); echo json_encode(['error' => 'Completa correctamente los datos de envío.']); return;
            }
            if($codigo_postal === ''){
                http_response_code(400);
                echo json_encode(['error' => 'Ingresa tu código postal para calcular el envío.']);
                return;
            }

            $totales = $this->calcularTotalesPedido($codigo_postal);
            $amount_cents = (int)round($totales['total'] * 100);
            if($amount_cents <= 0){
                http_response_code(400);
                echo json_encode(['error' => 'El total del pedido debe ser mayor a cero.']);
                return;
            }

            $secret_key = STRIPE_SECRET_KEY;
            $currency = STRIPE_CURRENCY;
            $pedido = new Pedido();
            $pedido->setUsuario_id((int)$_SESSION['identity']->id);
            $pedido->setProvincia($provincia);
            $pedido->setLocalidad($localidad);
            $pedido->setDireccion($direccion);
            $pedido->setCodigoPostal($codigo_postal);
            $pedido->setEstadoEnvio($provincia);
            $pedido->setMunicipioEnvio($localidad);
            $pedido->setCiudadEnvio($ciudad);
            $pedido->setAsentamientoEnvio($asentamiento);
            $pedido->setCoste($totales['subtotal']);
            $pedido->setCosteEnvio($totales['envio']);
            $pedido->setMetodoPago('Tarjeta de Crédito/Débito');
            $stripePago = new StripePago($this->db);
            $pedidoId = $stripePago->registrarPedidoPendiente($pedido, $amount_cents, $currency, strpos(STRIPE_PUBLISHABLE_KEY, 'pk_live_') === 0);
            $folio = str_pad((string)$pedidoId, 6, '0', STR_PAD_LEFT);

            $data = http_build_query([
                'amount' => $amount_cents,
                'currency' => $currency,
                'payment_method_types[]' => 'card',
                'description' => "Pedido #{$pedidoId} - Folio {$folio}",
                'metadata[usuario_id]' => (string)$_SESSION['identity']->id,
                'metadata[pedido_id]' => (string)$pedidoId,
                'metadata[folio]' => $folio
            ]);

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.stripe.com/v1/payment_intents');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_USERPWD, $secret_key . ':');
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
            $result = curl_exec($ch);
            $err = curl_error($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if($err){
                http_response_code(500);
                echo json_encode(['error' => $err]);
                return;
            }

            $decoded = json_decode($result, true);
            if(!is_array($decoded)){
                http_response_code(500);
                echo json_encode(['error' => 'Stripe respondió algo inesperado.', 'raw' => $result]);
                return;
            }

            if($http_code >= 400){
                http_response_code($http_code);
                echo json_encode(['error' => $decoded['error']['message'] ?? 'Error creando el intento de pago.', 'stripe' => $decoded]);
                return;
            }

            if(empty($decoded['id']) || empty($decoded['client_secret'])){
                http_response_code(500);
                echo json_encode(['error' => 'Stripe no devolvió un intento de pago válido.']);
                return;
            }

            $stripePago->asociarIntento($pedidoId, $decoded['id']);
            $_SESSION['stripe_checkout_pedido'] = $pedidoId;
            $_SESSION['stripe_checkout_carrito'] = self::firmaCarrito();
            $decoded['pedido_id'] = $pedidoId;
            $decoded['subtotal'] = $totales['subtotal'];
            $decoded['costo_envio'] = $totales['envio'];
            $decoded['total'] = $totales['total'];
            echo json_encode($decoded);
        } catch (Throwable $e) {
            http_response_code(500);
            error_log('Error al iniciar pago de Stripe: '.get_class($e));
            echo json_encode(['error' => 'No se pudo iniciar el pago. Verifica la configuración y vuelve a intentarlo.']);
        }
    }

    public function calcularEnvioAjax(){
        header('Content-Type: application/json; charset=utf-8');
        if($_SERVER['REQUEST_METHOD'] !== 'POST'){
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            return;
        }

        $error_carrito = Utils::actualizarCarrito();
        if($error_carrito){
            http_response_code(400);
            echo json_encode(['error' => $error_carrito]);
            return;
        }
        $codigo_postal = trim($_POST['codigo_postal'] ?? '');
        $totales = $this->calcularTotalesPedido($codigo_postal);

        echo json_encode([
            'codigo_postal' => $codigo_postal,
            'subtotal' => $totales['subtotal'],
            'costo_envio' => $totales['envio'],
            'total' => $totales['total']
        ]);
    }

    private function getStripeChargeDetails($payment_intent_id){
        $secret_key = STRIPE_SECRET_KEY;
        if(empty($secret_key) || empty($payment_intent_id)){
            return null;
        }

        $url = 'https://api.stripe.com/v1/payment_intents/' . rawurlencode($payment_intent_id) . '?expand[]=latest_charge';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $secret_key . ':');
        $result = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if($err || !$result){
            return null;
        }

        $decoded = json_decode($result, true);
        if(!is_array($decoded)){
            return null;
        }

        $charge = $decoded['latest_charge'] ?? null;
        if(is_array($charge)){
            $card = $charge['payment_method_details']['card'] ?? [];
            return [
                'brand' => $card['brand'] ?? '',
                'last4' => $card['last4'] ?? '',
                'status' => $decoded['status'] ?? '',
                'usuario_id' => $decoded['metadata']['usuario_id'] ?? 0,
                'currency' => $decoded['currency'] ?? STRIPE_CURRENCY,
                'amount' => isset($decoded['amount_received']) ? ((float)$decoded['amount_received'] / 100) : null,
            ];
        }

        return null;
    }

    private function calcularEnvio($codigo_postal, $subtotal){
        $subtotal = (float)$subtotal;
        $confEnvio = new ConfiguracionEnvio();
        $config = $confEnvio->getActive();
        $gratisDesde = $config && isset($config->envio_gratis_desde) ? (float)$config->envio_gratis_desde : 0;
        $envioBase = $config && isset($config->envio_base) ? (float)$config->envio_base : 0;

        if($gratisDesde > 0 && $subtotal >= $gratisDesde){
            return 0;
        }

        $cpModel = new CodigoPostal();
        $cp = $cpModel->getByCP($codigo_postal);
        if(!$cp){
            return $envioBase;
        }

        $zonaModel = new ZonaEnvio();
        $zona = false;
        if(!empty($cp->municipio)){
            $zona = $zonaModel->getByEstadoMunicipio($cp->estado, $cp->municipio);
        }
        if(!$zona){
            $zona = $zonaModel->getByEstado($cp->estado);
        }

        if($zona && isset($zona->costo)){
            return (float)$zona->costo;
        }

        return $envioBase;
    }

    private function calcularTotalesPedido($codigo_postal){
        $stats = Utils::statsCarrito();
        $subtotal = round((float)$stats['total_con_descuento'], 2);
        $envio = round($this->calcularEnvio($codigo_postal, $subtotal), 2);

        return [
            'subtotal' => $subtotal,
            'envio' => $envio,
            'total' => round($subtotal + $envio, 2)
        ];
    }

    private static function firmaCarrito(): string {
        $lineas = [];
        foreach (($_SESSION['carrito'] ?? []) as $linea) {
            $lineas[] = [(int)$linea['id_producto'], (string)$linea['talla'], (int)$linea['unidades']];
        }
        return hash('sha256', json_encode($lineas));
    }

    public function esperarPago(){
        if (empty($_SESSION['identity'])) { header('Location:'.base_url.'usuario/login'); return; }
        $id = (int)($_GET['id'] ?? 0);
        $modelo = new Pedido(); $modelo->setId($id); $pedido = $modelo->getOne();
        if (!$pedido || (int)$pedido->usuario_id !== (int)$_SESSION['identity']->id) { http_response_code(404); return; }
        if (empty($_SESSION['stripe_sync_csrf'])) $_SESSION['stripe_sync_csrf'] = bin2hex(random_bytes(32));
        if ((int)($_SESSION['stripe_checkout_pedido'] ?? 0) === $id
            && hash_equals($_SESSION['stripe_checkout_carrito'] ?? '', self::firmaCarrito())) {
            unset($_SESSION['carrito'], $_SESSION['cupon'], $_SESSION['stripe_checkout_pedido'], $_SESSION['stripe_checkout_carrito']);
            // El encabezado ya se generó; volver a cargarlo con el carrito actualizado.
            header('Location:'.base_url.'pedido/esperarPago?id='.$id);
            return;
        }
        require 'views/pedido/esperar_pago.php';
    }

    // Reconsulta el pago en Stripe, sin confiar en estados enviados por el navegador.
    public function sincronizarPago() {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'method']); return; }
        $token = $_POST['stripe_sync_csrf'] ?? '';
        if (empty($_SESSION['identity']) || !is_string($token) || empty($_SESSION['stripe_sync_csrf']) || !hash_equals($_SESSION['stripe_sync_csrf'], $token)) {
            http_response_code(403); echo json_encode(['error' => 'session']); return;
        }
        $pedidoId = (int)($_POST['pedido_id'] ?? 0);
        try {
            $usuarioId = (int)$_SESSION['identity']->id;
            $stmt = $this->db->prepare('SELECT s.payment_intent_id, s.modo_produccion, p.estado AS estado_pedido FROM pedidos p LEFT JOIN stripe_intentos s ON s.pedido_id=p.id WHERE p.id=? AND p.usuario_id=?');
            $stmt->bind_param('ii', $pedidoId, $usuarioId); $stmt->execute(); $intento = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$intento) { http_response_code(404); echo json_encode(['error' => 'not_found']); return; }
            if (!in_array($intento['estado_pedido'], ['pending_payment', 'payment_failed'], true)) { echo json_encode(['status' => 'reload']); return; }
            $intentId = (string)$intento['payment_intent_id'];
            if (!preg_match('/^pi_[A-Za-z0-9]+$/', $intentId) || !StripeSettings::validate(STRIPE_PUBLISHABLE_KEY, STRIPE_SECRET_KEY)
                || (int)$intento['modo_produccion'] !== (int)(strpos(STRIPE_PUBLISHABLE_KEY, 'pk_live_') === 0)) {
                throw new RuntimeException('No se puede consultar el intento de pago.');
            }
            if (!function_exists('curl_init')) throw new RuntimeException('cURL no está disponible.');
            $ch = curl_init('https://api.stripe.com/v1/payment_intents/' . rawurlencode($intentId));
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_USERPWD => STRIPE_SECRET_KEY . ':', CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15]);
            $response = curl_exec($ch); $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $curlError = curl_errno($ch); curl_close($ch);
            if ($curlError || $httpCode !== 200 || !is_string($response)) throw new RuntimeException('No se pudo consultar Stripe.');
            $intent = json_decode($response);
            if (!is_object($intent) || ($intent->id ?? '') !== $intentId || !isset($intent->livemode) || !is_bool($intent->livemode)
                || (int)$intent->livemode !== (int)$intento['modo_produccion']) throw new RuntimeException('Stripe devolvió un intento inválido.');
            if (($intent->status ?? '') !== 'succeeded') { echo json_encode(['status' => 'pending', 'estado_pedido' => $intento['estado_pedido']]); return; }
            $resultado = (new StripePago($this->db))->confirmarIntentoConsultado($intent);
            if ($resultado['pedido_id'] !== null) NotificacionesPedido::procesarAlTerminar($resultado['pedido_id']);
            echo json_encode(['status' => $resultado['status']]);
        } catch (Throwable $e) {
            error_log('No se pudo consultar el pago de Stripe; pedido ' . $pedidoId . ': ' . get_class($e));
            http_response_code(503); echo json_encode(['error' => 'payment_check']);
        }
    }

    public function confirmado(){
        if(isset($_SESSION['identity'])){
            $identity = $_SESSION['identity'];
            $pedido = new Pedido();
            $pedido->setUsuario_id($identity->id);
            $pedido = $pedido->getOneByUser();
            $pedido_productos = new Pedido();
            $productos = $pedido_productos->getProductosByPedido($pedido->id);
        }
        require_once 'views/pedido/confirmado.php';
    }

    public function mis_pedidos(){
        if(isset($_SESSION['identity'])){
            $usuario_id = $_SESSION['identity']->id;
            $pedido = new Pedido();
            $pedido->setUsuario_id($usuario_id);
            $pedidos = $pedido->getAllByUser();
            require_once 'views/pedido/mis_pedidos.php';
        }else{
            header("Location:".base_url."usuario/login");
        }
    }

    public function mis_facturas(){
        if(isset($_SESSION['identity'])){
            $pedido = new Pedido();
            $pedido->setUsuario_id($_SESSION['identity']->id);
            $pedidos = $pedido->getAllByUser();
            require_once 'views/pedido/mis_facturas.php';
        }else{
            header("Location:".base_url."usuario/login");
        }
    }

    public function detalle(){
        if(isset($_SESSION['identity'])){
            if(isset($_GET['id'])){
                $id = $_GET['id'];
                $pedido = new Pedido();
                $pedido->setId($id);
                $pedido = $pedido->getOne();
                if(!$pedido){
                    header("Location:".base_url."pedido/mis_pedidos");
                    return;
                }

                if(!isset($_SESSION['admin']) && $pedido->usuario_id != $_SESSION['identity']->id){
                    header("Location:".base_url."pedido/mis_pedidos");
                    return;
                }

                $pedido_productos = new Pedido();
                $productos = $pedido_productos->getProductosByPedido($id);
                $historial_pedido = $pedido_productos->getHistorial($id);
                $revision_pago = null;
                if (isset($_SESSION['admin']) && $pedido->estado === 'payment_review') {
                    if (empty($_SESSION['stripe_review_csrf'])) $_SESSION['stripe_review_csrf'] = bin2hex(random_bytes(32));
                    $stmt = $this->db->prepare('SELECT detalle_revision FROM stripe_intentos WHERE pedido_id=?');
                    $pedidoId = (int)$id;
                    $stmt->bind_param('i', $pedidoId);
                    $stmt->execute();
                    $revision_pago = $stmt->get_result()->fetch_assoc()['detalle_revision'] ?? null;
                    $stmt->close();
                }
                require_once 'views/pedido/detalle.php';
            }else{
                header("Location:".base_url."pedido/mis_pedidos");
            }
        }else{
            header("Location:".base_url."usuario/login");
        }
    }

    // --- FACTURA CON DATOS DE CONFIGURACIÓN ---
    public function factura(){
        if(!isset($_SESSION['identity'])){
            header("Location:".base_url."usuario/login");
            return;
        }

        if(!isset($_GET['id'])){
            header("Location:".base_url."pedido/mis_facturas");
            return;
        }

        $id = (int)$_GET['id'];
        $pedido = new Pedido();
        $pedido->setId($id);
        $pedido = $pedido->getOne();

        if(!$pedido || (!isset($_SESSION['admin']) && (int)$pedido->usuario_id !== (int)$_SESSION['identity']->id)){
            header("Location:".base_url."pedido/mis_facturas");
            return;
        }

        $pedido_productos = new Pedido();
        $productos = $pedido_productos->getProductosByPedido($id);

        $confModel = new Configuracion();
        $empresa = $confModel->getAll();

        require_once 'views/pedido/factura.php';
    }
    // ------------------------------------------

    public function gestion(){
        Utils::isAdmin();
        $gestion = true;
        $pedido = new Pedido();
        
        if(isset($_POST['busquedaId']) && !empty($_POST['busquedaId'])){
            $pedidos = $pedido->getById($_POST['busquedaId']);
        } elseif(isset($_POST['filtroEstado']) && $_POST['filtroEstado'] != ''){
            $pedidos = $pedido->getByStatus($_POST['filtroEstado']);
        } else {
            $pedidos = $pedido->getAll();
        }
        
        require_once 'views/pedido/mis_pedidos.php';
            $payment_error = $_SESSION['payment_error'] ?? '';
            unset($_SESSION['payment_error']);
    }

    public function resolverRevisionPago(){
        if (!isset($_SESSION['admin'])) { http_response_code(403); return; }
        $token = $_POST['stripe_review_csrf'] ?? '';
        $id = (int)($_POST['pedido_id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0 || !is_string($token) || empty($_SESSION['stripe_review_csrf']) || !hash_equals($_SESSION['stripe_review_csrf'], $token)) {
            http_response_code(400); return;
        }
        try {
            if (!(new StripePago($this->db))->resolverRevision($id)) {
                $_SESSION['pedido_estado_error'] = 'No se pudo confirmar el pedido. Revisa que haya existencias y que el motivo de revisión sea por inventario.';
            } else {
                $_SESSION['pedido_estado_success'] = 'Existencias asignadas. El pedido pagado ya puede prepararse.';
            }
        } catch (Throwable $e) {
            error_log('No se pudo resolver la revisión del pago: '.get_class($e));
            $_SESSION['pedido_estado_error'] = 'No se pudo confirmar el pedido. Inténtalo nuevamente.';
        }
        header('Location:'.base_url.'pedido/detalle?id='.$id);
    }

    public function estado(){
        if (empty($_SESSION['admin'])) { http_response_code(403); return; }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['pedido_csrf'] ?? null) || empty($_SESSION['pedido_csrf']) || !hash_equals($_SESSION['pedido_csrf'], $_POST['pedido_csrf'])) { http_response_code(400); return; }
        if(isset($_POST['pedido_id']) && isset($_POST['estado'])){
            $id = (int)$_POST['pedido_id'];
            $estado = trim($_POST['estado']);
            $estadosPermitidos = ['confirm', 'preparation', 'ready', 'sended', 'delivered', 'cancelled'];
            if($id <= 0 || !in_array($estado, $estadosPermitidos, true)){
                header("Location:".base_url.'pedido/gestion');
                return;
            }

            $paqueteria = trim($_POST['paqueteria'] ?? '');
            $numero_guia = trim($_POST['numero_guia'] ?? '');
            $url_rastreo = trim($_POST['url_rastreo'] ?? '');
            if($url_rastreo !== '' && (!filter_var($url_rastreo, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($url_rastreo, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true))){
                $_SESSION['pedido_estado_error'] = 'El enlace de rastreo debe ser una URL válida que comience con http:// o https://.';
                header("Location:".base_url.'pedido/detalle?id='.$id);
                return;
            }

            $pedido = new Pedido();
            $pedido->setId($id);
            $pedidoActual = $pedido->getById($id);
            $estadoAnterior = $pedidoActual ? $pedidoActual->fetch_object() : null;
            if ($estadoAnterior && in_array($estadoAnterior->estado, ['pending_payment', 'payment_failed', 'payment_review'], true)) {
                $_SESSION['pedido_estado_error'] = 'Este pedido tiene un pago pendiente o en revisión. Verifica el pago y las existencias antes de procesarlo.';
                header('Location:'.base_url.'pedido/detalle?id='.$id);
                return;
            }
            if (!$estadoAnterior || ($estadoAnterior->estado === 'cancelled' && $estado !== 'cancelled')) {
                $_SESSION['pedido_estado_error'] = 'No es posible reactivar un pedido cancelado.';
                header('Location:'.base_url.'pedido/detalle?id='.$id); return;
            }
            if ($estado === 'cancelled' && $estadoAnterior->estado !== 'cancelled') {
                try {
                    if (!$pedido->cancelar()) throw new RuntimeException('Solo se pueden cancelar pedidos confirmados.');
                    $pedido->registrarMovimiento($estadoAnterior->estado, 'cancelled', $_SESSION['identity']->id ?? null);
                    $_SESSION['pedido_estado_success'] = 'Pedido cancelado e inventario restaurado.';
                } catch (Throwable $e) {
                    $_SESSION['pedido_estado_error'] = 'No se pudo cancelar el pedido. Solo se pueden cancelar pedidos confirmados; revisa sus variantes.';
                }
                header('Location:'.base_url.'pedido/detalle?id='.$id); return;
            }
            $pedido->setEstado($estado);
            $pedido->setPaqueteria($paqueteria);
            $pedido->setNumeroGuia($numero_guia);
            $pedido->setUrlRastreo($url_rastreo);
            if(!$pedido->edit()){
                $_SESSION['pedido_estado_error'] = 'No se pudo actualizar el pedido. El estado no puede retroceder ni reactivar un pedido cancelado.';
            } elseif($estadoAnterior && $estadoAnterior->estado !== $estado){
                $pedido->registrarMovimiento($estadoAnterior->estado, $estado, $_SESSION['identity']->id ?? null);
            }
            header("Location:".base_url.'pedido/detalle?id='.$id);
        }else{
            header("Location:".base_url);
        }
    }

    public function cancelar(){
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['pedido_csrf'] ?? null) || empty($_SESSION['pedido_csrf']) || !hash_equals($_SESSION['pedido_csrf'], $_POST['pedido_csrf'])) { http_response_code(400); return; }
        if(isset($_SESSION['identity']) && isset($_POST['id'])){
            $id = (int)$_POST['id'];
            $pedido = new Pedido();
            $pedido->setId($id);
            $ped = $pedido->getOne();

            if($ped && ($ped->usuario_id == $_SESSION['identity']->id || isset($_SESSION['admin']))){
                if($ped->estado == 'confirm'){
                    try {
                        if($pedido->cancelar()) $pedido->registrarMovimiento('confirm', 'cancelled', $_SESSION['identity']->id ?? null);
                    } catch (Throwable $e) {
                        error_log('No se pudo cancelar el pedido: '.get_class($e));
                        $_SESSION['pedido_estado_error'] = 'No se pudo cancelar el pedido ni restaurar el inventario.';
                    }
                }
            }
            header("Location:".base_url.'pedido/detalle?id='.$id);
        }else{
            header("Location:".base_url);
        }
    }

    public function exportar(){
        Utils::isAdmin();
        while (ob_get_level()) { ob_end_clean(); }
        $filename = "pedidos_" . date('Y-m-d') . ".csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        fputs($output, $bom =(chr(0xEF) . chr(0xBB) . chr(0xBF)));
        fputcsv($output, array('ID Pedido', 'Usuario ID', 'Provincia', 'Ciudad', 'Direccion', 'Coste Total', 'Coste Envio', 'Metodo Pago', 'Estado', 'Fecha', 'Hora'));
        $pedido = new Pedido();
        $pedidos = $pedido->getAll();
        while($fila = $pedidos->fetch_assoc()){
            fputcsv($output, $fila);
        }
        fclose($output);
        exit();
    }
}
