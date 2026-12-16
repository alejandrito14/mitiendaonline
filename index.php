<?php
ob_start(); // <--- 1. INICIO DEL BUFFER (Magia para que funcionen las redirecciones)
session_start();

// 1. CARGA DE ARCHIVOS ESENCIALES
require_once 'autoload.php';
require_once 'config/db.php';
require_once 'config/parameters.php';
require_once 'helpers/utils.php';

// Configuración de errores (Solo para desarrollo)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Función de error 404
function show_error(){
    $error = new ErrorController();
    $error->index();
}

// Detectar controlador/acción antes de imprimir el layout.
if(isset($_GET['controller'])){
    $nombre_controlador = $_GET['controller'].'Controller';
} elseif(!isset($_GET['controller']) && !isset($_GET['action'])){
    $nombre_controlador = controller_default;
} else {
    show_error();
    exit();
    
}


$action = $_GET['action'] ?? action_default;
$is_ajax_route = false;
if(isset($_GET['controller'], $_GET['action'])){
    $ajax_routes = [
        ['stripe', 'webhook'],
        ['pedido', 'createPaymentIntent'],
        ['pedido', 'sincronizarPago'],
        ['pedido', 'calcularEnvioAjax'],
        ['codigopostal', 'estados'],
        ['codigopostal', 'municipios'],
        ['codigopostal', 'ciudades'],
        ['codigopostal', 'buscarCP'],
        ['codigopostal', 'asentamientos'],
        ['favorito', 'add'],
        ['inventario', 'exportar'],
    ];
    foreach($ajax_routes as $route){
        if($_GET['controller'] === $route[0] && $_GET['action'] === $route[1]){
            $is_ajax_route = true;
            break;
        }
    }
}

if(!$is_ajax_route){
    require_once 'views/layout/header.php'; // Se carga en memoria, no se envía aún
}

// 2. LÓGICA DEL ROUTER

if(class_exists($nombre_controlador)){	
    $controlador = new $nombre_controlador();
    
    if(isset($_GET['action']) && method_exists($controlador, $action)){
        $controlador->$action();
    } elseif(!isset($_GET['controller']) && !isset($_GET['action'])){
        $action_default = action_default;
        $controlador->$action_default();
    } else {
        show_error();
    }
} else {
    show_error();
}

// 3. CARGA DEL FOOTER Y ENVÍO FINAL
if(!$is_ajax_route){
    require_once 'views/layout/footer.php';
}

if (ob_get_level() > 0) ob_end_flush(); // Algunas descargas cierran el buffer antes de enviar el archivo.
?>
