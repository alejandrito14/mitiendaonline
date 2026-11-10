<?php
require_once 'models/Categoria.php';
require_once 'models/Producto.php';

class CategoriaController {
    
    // GESTIÓN: Listar categorías (Solo Admin)
    public function index(){
        Utils::isAdmin();
        $categoria = new Categoria();
        $categorias = $categoria->getAll();
         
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
            
            // Conseguir los productos
            $producto = new Producto();
            $producto->setCategoria_id($id);
            $productos = $producto->getAllCategory();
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
        
        if(isset($_POST) && isset($_POST['nombre'])){
            // Guardar la categoría
            $categoria = new Categoria();
            $categoria->setNombre($_POST['nombre']);
            $save = $categoria->save();
        }
        
        header("Location:".base_url."categoria/index");
    }
}