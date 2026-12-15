<?php

class Utils {
    
    public static function deleteSession($name){
        if(isset($_SESSION[$name])){
            $_SESSION[$name] = null;
            unset($_SESSION[$name]);
        }
        return $name;
    }

    public static function isAdmin(){
        if(!isset($_SESSION['admin'])){
            header("Location:".base_url);
        } else {
            return true;
        }
    }

    public static function showCategorias(){
        require_once 'models/Categoria.php';
        $categoria = new Categoria();
        $categorias = $categoria->getAll();
        return $categorias;
    }

    public static function showCategoriasActivas(){
        require_once 'models/Categoria.php';
        $categoria = new Categoria();
        return $categoria->getActivas();
    }

    public static function showImage($nombre_archivo){
        $ruta_fisica = 'assets/img/' . $nombre_archivo;
        if(!empty($nombre_archivo) && file_exists($ruta_fisica)){
            return base_url . $ruta_fisica;
        } else {
            return "https://via.placeholder.com/300x300?text=Sin+Imagen";
        }
    }

    // Actualiza los precios desde la base de datos y comprueba las existencias.
    public static function actualizarCarrito(){
        if(empty($_SESSION['carrito'])) return null;
        require_once 'models/Producto.php';
        $totales = [];
        foreach($_SESSION['carrito'] as $linea){
            $id = (int)($linea['id_producto'] ?? 0);
            $cantidad = (int)($linea['unidades'] ?? 0);
            if($id <= 0 || $cantidad <= 0) return 'El carrito contiene una cantidad inválida.';
            $totales[$id] = ($totales[$id] ?? 0) + $cantidad;
        }
        $datos = [];
        $existencias = [];
        $carrito_actualizado = $_SESSION['carrito'];
        foreach($_SESSION['carrito'] as $indice => $linea){
            $id = (int)$linea['id_producto'];
            $talla = (string)($linea['talla'] ?? 'Única');
            if(!isset($datos[$id])){
                $modelo = new Producto();
                $modelo->setId($id);
                $producto = $modelo->getOne();
                if(!$producto || (int)$producto->activo !== 1) return 'Un producto del carrito ya no está disponible.';
                $datos[$id] = ['modelo' => $modelo, 'producto' => $producto, 'niveles' => $modelo->getPreciosMayoreo()];
            }
            $info = $datos[$id]['modelo']->getInfoByTalla($talla);
            if(!$info) return 'Una variante del carrito ya no está disponible.';
            $clave = $id . ':' . $talla;
            $existencias[$clave] = ($existencias[$clave] ?? 0) + (int)$linea['unidades'];
            if($existencias[$clave] > (int)$info->stock) return 'No hay suficientes existencias para una variante del carrito. Ajusta la cantidad.';
            $precio = (float)$info->precio;
            $precio_mayoreo = null;
            foreach($datos[$id]['niveles'] as $nivel){
                if($totales[$id] >= (int)$nivel['cantidad_minima']) $precio_mayoreo = (float)$nivel['precio'];
            }
            $aplica_mayoreo = $precio_mayoreo !== null && $precio_mayoreo <= $precio;
            $carrito_actualizado[$indice]['precio'] = $aplica_mayoreo ? $precio_mayoreo : $precio;
            $carrito_actualizado[$indice]['mayoreo'] = $aplica_mayoreo;
            $carrito_actualizado[$indice]['producto'] = $datos[$id]['producto'];
        }
        $_SESSION['carrito'] = $carrito_actualizado;
        return null;
    }

    public static function statsCarrito(){
        $stats = array(
            'count' => 0,
            'total' => 0,
            'descuento' => 0,
            'total_con_descuento' => 0
        );
        
        if(isset($_SESSION['carrito'])){
            $stats['count'] = count($_SESSION['carrito']);
            
            $subtotal_cupon = 0;
            foreach($_SESSION['carrito'] as $producto){
                $importe = $producto['precio'] * $producto['unidades'];
                $stats['total'] += $importe;
                if(empty($producto['mayoreo'])) $subtotal_cupon += $importe;
            }

            $stats['total_con_descuento'] = $stats['total'];
            
            if(isset($_SESSION['cupon'])){
                $porcentaje = $_SESSION['cupon']['porcentaje'];
                $dinero_descontado = round(($subtotal_cupon * $porcentaje) / 100, 2);
                
                $stats['descuento'] = $dinero_descontado;
                $stats['total_con_descuento'] = $stats['total'] - $dinero_descontado;
            }
        }
        
        return $stats;
    }

    // --- NUEVO: OBTENER SOLO EL SÍMBOLO (Para formularios) ---
    public static function getMonedaSymbol(){
        if(!isset($_SESSION['moneda_simbolo'])){
            require_once 'models/Configuracion.php';
            $conf = new Configuracion();
            $_SESSION['moneda_simbolo'] = $conf->getMoneda();
        }
        return $_SESSION['moneda_simbolo'];
    }

    // --- FORMATEAR PRECIO COMPLETO (Símbolo + Cantidad) ---
    public static function formatPrice($amount){
        $simbolo = self::getMonedaSymbol();
        return $simbolo . " " . number_format($amount, 2);
    }
}
