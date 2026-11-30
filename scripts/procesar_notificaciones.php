<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
chdir(dirname(__DIR__));
require_once 'config/db.php';
require_once 'config/parameters.php';
require_once 'helpers/notificaciones_pedido.php';
try {
    $resultado = NotificacionesPedido::procesar(10);
    echo 'Avisos enviados: ' . $resultado['enviados'] . '; pendientes por error: ' . $resultado['fallidos'] . PHP_EOL;
    exit($resultado['fallidos'] > 0 ? 1 : 0);
} catch (Throwable $e) {
    error_log('No se pudo procesar la cola de avisos: ' . get_class($e));
    exit(1);
}
