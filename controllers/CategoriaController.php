<?php
require_once 'models/Categoria.php';
require_once 'models/Producto.php';
require_once 'models/Configuracion.php';

class CategoriaController {
    
    // GESTIÓN: Listar categorías (Solo Admin)
    public function index(){
        Utils::isAdmin();
        $categoria = new Categoria();
        $categorias = $categoria->getAllWithProductCount();
         
        require_once 'views/categoria/index.php';
    }

    // VER: Productos por categoría (Público)
    public function ver(){
        if(isset($_GET['id'])){
            $id = $_GET['id'];
           
            // Conseguir la categoría
            $categoria = new Categoria();
            $categoria->setId($id);
            $categoria = $categoria->getOne();
            if(!$categoria || (int)$categoria->activo !== 1){
                http_response_code(404);
                echo '<h1>La categoría no existe</h1>';
                return;
            }
            
            // Conseguir los productos
            $producto = new Producto();
            $producto->setCategoria_id($id);
            $productos = $producto->getAllCategory();

            $configModel = new Configuracion();
            $config = $configModel->getAll();
            $whatsapp_codigo_pais = preg_replace('/[^0-9]/', '', (string)($config->whatsapp_codigo_pais ?? ''));
            $whatsapp_numero = preg_replace('/[^0-9]/', '', (string)($config->whatsapp_numero ?? ''));
            $whatsapp_activo = (string)($config->whatsapp_activo ?? '0') === '1'
                && preg_match('/^[0-9]{1,3}$/', $whatsapp_codigo_pais)
                && preg_match('/^[0-9]{6,14}$/', $whatsapp_numero)
                && strlen($whatsapp_codigo_pais . $whatsapp_numero) <= 15;
            $whatsapp_numero_completo = $whatsapp_codigo_pais . $whatsapp_numero;
        }
        
        require_once 'views/categoria/ver.php';
    }

    // GESTIÓN: Mostrar formulario de crear (Solo Admin)
    public function crear(){
        Utils::isAdmin();
        require_once 'views/categoria/crear.php';
    }

    // GESTIÓN: Guardar categoría en BD (Solo Admin)
    public function save(){
        Utils::isAdmin();

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $nombre = trim($_POST['nombre'] ?? '');
            $activo = $_POST['activo'] ?? '';
            if($nombre === '' || !in_array($activo, ['0', '1'], true)){
                $_SESSION['categoria_error'] = 'Escribe un nombre y selecciona un estatus válido para la categoría.';
            } else {
                $categoria = new Categoria();
                $categoria->setNombre($nombre);
                $categoria->setActivo($activo);
                if($categoria->save()){
                    $_SESSION['categoria_success'] = 'Categoría creada correctamente.';
                } else {
                    $_SESSION['categoria_error'] = 'No se pudo crear la categoría.';
                }
            }
        }

        header("Location:".base_url."categoria/index");
    }

    public function editar(){
        Utils::isAdmin();

        if($_SERVER['REQUEST_METHOD'] === 'GET'){
            $id = (int)($_GET['id'] ?? 0);
            $modelo = new Categoria();
            $modelo->setId($id);
            $categoria = $id > 0 ? $modelo->getOne() : false;
            if(!$categoria){
                $_SESSION['categoria_error'] = 'La categoría no existe.';
                header('Location:'.base_url.'categoria/index');
                return;
            }
            require_once 'views/categoria/crear.php';
            return;
        }

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $id = (int)($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? '');
            $activo = $_POST['activo'] ?? '';
            $categoria = new Categoria();

            if($id <= 0 || $nombre === '' || !in_array($activo, ['0', '1'], true)){
                $_SESSION['categoria_error'] = 'El ID, el nombre y un estatus válido son obligatorios.';
            } else {
                $categoria->setId($id);
                if(!$categoria->getOne()){
                    $_SESSION['categoria_error'] = 'La categoría no existe.';
                } else {
                    $categoria->setNombre($nombre);
                    $categoria->setActivo($activo);
                    if($categoria->edit()){
                        $_SESSION['categoria_success'] = 'Categoría actualizada correctamente.';
                    } else {
                        $_SESSION['categoria_error'] = 'No se pudo actualizar la categoría.';
                    }
                }
            }
        }

        header("Location:".base_url."categoria/index");
    }

    public function eliminar(){
        Utils::isAdmin();

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $id = (int)($_POST['id'] ?? 0);
            $categoria = new Categoria();

            if($id <= 0){
                $_SESSION['categoria_error'] = 'La categoría indicada no es válida.';
            } else {
                $categoria->setId($id);
                $existente = $categoria->getOne();
                if(!$existente){
                    $_SESSION['categoria_error'] = 'La categoría no existe.';
                } else {
                    $productosAsignados = $categoria->getProductCount();
                    if($productosAsignados > 0){
                        $_SESSION['categoria_error'] = "No se puede eliminar '{$existente->nombre}' porque tiene {$productosAsignados} producto(s) asignado(s).";
                    } elseif($categoria->delete()){
                        $_SESSION['categoria_success'] = 'Categoría eliminada correctamente.';
                    } else {
                        $_SESSION['categoria_error'] = 'No se pudo eliminar la categoría.';
                    }
                }
            }
        }

        header("Location:".base_url."categoria/index");
    }
}
