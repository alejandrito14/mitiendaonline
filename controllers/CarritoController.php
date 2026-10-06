<?php
require_once 'models/Producto.php';
require_once 'models/Cupon.php';

class CarritoController {

    public function index(){
        if(isset($_SESSION['carrito']) && count($_SESSION['carrito']) >= 1){
            $carrito = $_SESSION['carrito'];
        }else{
            $carrito = array();
        }
        require_once 'views/carrito/index.php';
    }

    public function add(){
        // Recogemos ID y TALLA
        if(isset($_POST['producto_id'])){
            $producto_id = $_POST['producto_id'];
            $talla = isset($_POST['talla']) ? $_POST['talla'] : 'Única';
        } elseif(isset($_GET['id'])){
            // Soporte para añadir desde catálogo (sin talla específica por ahora)
            $producto_id = $_GET['id'];
            $talla = 'Única'; // Talla por defecto si no viene del form
        } else {
            header('Location:'.base_url);
        }

        $productoModel = new Producto();
        $productoModel->setId($producto_id);
        
        // --- OBTENER DATOS DE LA TALLA (PRECIO Y STOCK) ---
        $infoTalla = $productoModel->getInfoByTalla($talla);
        
        // Si no encuentra la talla específica (caso raro), usa el general
        if(!$infoTalla) { 
            $pro = $productoModel->getOne();
            $precio_real = $pro->precio;
            $stock_real = $pro->stock;
        } else {
            $pro = $productoModel->getOne(); // Necesitamos el nombre e imagen del producto base
            $precio_real = $infoTalla->precio;
            $stock_real = $infoTalla->stock;
        }

        if(isset($_SESSION['carrito'])){
            $counter = 0;
            foreach($_SESSION['carrito'] as $indice => $elemento){
                // AHORA COMPARAMOS ID Y TALLA
                if($elemento['id_producto'] == $producto_id && $elemento['talla'] == $talla){
                    $counter++;
                    
                    if($elemento['unidades'] + 1 > $stock_real){
                        $_SESSION['carrito_error'] = "No hay más stock disponible de la talla $talla.";
                    } else {
                        $_SESSION['carrito'][$indice]['unidades']++;
                    }
                }
            }
        }
        
        if(!isset($counter) || $counter == 0){
            // Añadir producto nuevo al carrito
            if(is_object($pro)){
                if($stock_real > 0){
                    $_SESSION['carrito'][] = array(
                        "id_producto" => $pro->id,
                        "precio" => $precio_real, // GUARDAMOS EL PRECIO DE LA TALLA
                        "unidades" => 1,
                        "producto" => $pro,
                        "talla" => $talla // GUARDAMOS LA TALLA
                    );
                } else {
                    $_SESSION['carrito_error'] = "La talla $talla está agotada.";
                }
            }
        }
        header("Location:".base_url."carrito/index");
    }

    public function delete(){
        if(isset($_GET['index'])){
            $index = $_GET['index'];
            unset($_SESSION['carrito'][$index]);
            // Reordenar array para evitar huecos en índices
            $_SESSION['carrito'] = array_values($_SESSION['carrito']);
        }
        header("Location:".base_url."carrito/index");
    }

    public function delete_all(){
        unset($_SESSION['carrito']);
        unset($_SESSION['cupon']);
        header("Location:".base_url."carrito/index");
    }
    
    public function up(){
        if(isset($_GET['index'])){
            $index = $_GET['index'];
            $producto_id = $_SESSION['carrito'][$index]['id_producto'];
            $talla_actual = $_SESSION['carrito'][$index]['talla'];
            
            $productoModel = new Producto();
            $productoModel->setId($producto_id);
            
            // Validar stock específico de la talla al aumentar
            $info_talla = $productoModel->getInfoByTalla($talla_actual);
            $stock_real_talla = $info_talla ? (int)$info_talla->stock : 0;
            
            if($_SESSION['carrito'][$index]['unidades'] + 1 <= $stock_real_talla){
                $_SESSION['carrito'][$index]['unidades']++;
            } else {
                $_SESSION['carrito_error'] = "Has alcanzado el límite de stock para la talla $talla_actual.";
            }
        }
        header("Location:".base_url."carrito/index");
    }
    
    public function down(){
        if(isset($_GET['index'])){
            $index = $_GET['index'];
            $_SESSION['carrito'][$index]['unidades']--;
            
            if($_SESSION['carrito'][$index]['unidades'] == 0){
                unset($_SESSION['carrito'][$index]);
                $_SESSION['carrito'] = array_values($_SESSION['carrito']);
            }
        }
        header("Location:".base_url."carrito/index");
    }

    public function aplicarCupon(){
        if(isset($_POST['codigo'])){
            $codigo = $_POST['codigo'];
            $cuponModel = new Cupon();
            $cuponModel->setCodigo($codigo);
            $cupon = $cuponModel->getByName();
            
            if($cupon){
                $_SESSION['cupon'] = [
                    'codigo' => $cupon->codigo,
                    'porcentaje' => $cupon->porcentaje
                ];
                $_SESSION['cupon_success'] = "¡Cupón aplicado con éxito!";
            }else{
                $_SESSION['cupon_error'] = "El cupón no existe o no es válido.";
            }
        }
        header("Location:".base_url."carrito/index");
    }

    public function borrarCupon(){
        if(isset($_SESSION['cupon'])){
            unset($_SESSION['cupon']);
        }
        header("Location:".base_url."carrito/index");
    }
}