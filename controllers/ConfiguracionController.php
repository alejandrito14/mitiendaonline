<?php
require_once 'models/Configuracion.php';
require_once 'models/ConfiguracionEnvio.php';
require_once 'models/ZonaEnvio.php';

class ConfiguracionController {

    public function index() {
        Utils::isAdmin();
        
        $confModel = new Configuracion();
        $config = $confModel->getAll();
        $confEnvioModel = new ConfiguracionEnvio();
        $config_envio = $confEnvioModel->getActive();
        $zonaModel = new ZonaEnvio();
        $zonas = $zonaModel->getAll();
        
        require_once 'views/configuracion/gestion.php';
    }

    public function save() {
        Utils::isAdmin();
        
        if(isset($_POST)){
            $confModel = new Configuracion();
            $confEnvioModel = new ConfiguracionEnvio();

            // 1. Guardar campos de texto
            $campos = ['moneda', 'nombre_empresa', 'ruc', 'direccion', 'telefono', 'email'];
            
            foreach($campos as $campo){
                if(isset($_POST[$campo])){
                    $confModel->setValue($campo, $_POST[$campo]);
                }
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
}
