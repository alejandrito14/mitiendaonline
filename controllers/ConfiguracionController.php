<?php
require_once 'models/Configuracion.php';
require_once 'models/ConfiguracionEnvio.php';
require_once 'models/ZonaEnvio.php';
require_once 'models/Categoria.php';

class ConfiguracionController {

    public function index() {
        Utils::isAdmin();
        
        $confModel = new Configuracion();
        $config = $confModel->getAll();
        $confEnvioModel = new ConfiguracionEnvio();
        $config_envio = $confEnvioModel->getActive();
        $zonaModel = new ZonaEnvio();
        $zonas = $zonaModel->getAll();
        $categoriaModel = new Categoria();
        $categorias = $categoriaModel->getAllWithProductCount();
        
        require_once 'views/configuracion/gestion.php';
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
                        header("Location:" . base_url . "configuracion/index");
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
        
        header("Location:" . base_url . "configuracion/index");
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

        header("Location:" . base_url . "configuracion/index");
    }

    public function deleteZona(){
        Utils::isAdmin();
        if(isset($_GET['id'])){
            $zonaModel = new ZonaEnvio();
            $zonaModel->delete($_GET['id']);
        }
        header("Location:" . base_url . "configuracion/index");
    }

    public function saveCategoria(){
        Utils::isAdmin();

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $nombre = trim($_POST['nombre'] ?? '');

            if($nombre === ''){
                $_SESSION['config_error'] = 'Escribe un nombre para la categoría.';
            } else {
                $categoriaModel = new Categoria();
                $categoriaModel->setNombre($nombre);
                if($categoriaModel->save()){
                    $_SESSION['config_success'] = 'Categoría creada correctamente.';
                } else {
                    $_SESSION['config_error'] = 'No se pudo crear la categoría.';
                }
            }
        }

        header("Location:" . base_url . "configuracion/index");
    }

    public function editarCategoria(){
        Utils::isAdmin();

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $id = (int)($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $categoriaModel = new Categoria();

            if($id <= 0 || $nombre === ''){
                $_SESSION['config_error'] = 'El ID y el nombre de la categoría son obligatorios.';
            } else {
                $categoriaModel->setId($id);
                if(!$categoriaModel->getOne()){
                    $_SESSION['config_error'] = 'La categoría no existe.';
                } else {
                    $categoriaModel->setNombre($nombre);
                    if($categoriaModel->edit()){
                        $_SESSION['config_success'] = 'Categoría actualizada correctamente.';
                    } else {
                        $_SESSION['config_error'] = 'No se pudo actualizar la categoría.';
                    }
                }
            }
        }

        header("Location:" . base_url . "configuracion/index");
    }

    public function eliminarCategoria(){
        Utils::isAdmin();

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $id = (int)($_POST['id'] ?? 0);
            $categoriaModel = new Categoria();

            if($id <= 0){
                $_SESSION['config_error'] = 'La categoría indicada no es válida.';
            } else {
                $categoriaModel->setId($id);
                $categoria = $categoriaModel->getOne();

                if(!$categoria){
                    $_SESSION['config_error'] = 'La categoría no existe.';
                } else {
                    $productosAsignados = $categoriaModel->getProductCount();
                    if($productosAsignados > 0){
                        $_SESSION['config_error'] = "No se puede eliminar la categoría '{$categoria->nombre}' porque tiene {$productosAsignados} producto(s) asignado(s).";
                    } elseif($categoriaModel->delete()){
                        $_SESSION['config_success'] = 'Categoría eliminada correctamente.';
                    } else {
                        $_SESSION['config_error'] = 'No se pudo eliminar la categoría.';
                    }
                }
            }
        }

        header("Location:" . base_url . "configuracion/index");
    }
}
