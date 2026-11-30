<?php
require_once __DIR__ . '/mailer.php';

class NotificacionesPedido {
    // Se llama dentro de la misma transacción que confirma el pedido/pago.
    public static function encolar(mysqli $db, int $pedidoId): bool {
        try {
            $stmt = $db->prepare("INSERT INTO notificaciones_pedido (pedido_id) VALUES (?) ON DUPLICATE KEY UPDATE pedido_id=VALUES(pedido_id)");
            $stmt->bind_param('i', $pedidoId); $ok = $stmt->execute(); $stmt->close(); return $ok;
        } catch (mysqli_sql_exception $e) {
            if (in_array((int)$e->getCode(), [1142, 1146], true)) {
                error_log('No se pudo registrar el aviso de pedido; verifica la migración y permisos de notificaciones.');
                return false;
            }
            throw $e;
        }
    }

    // Un token permite que varios procesos no envíen la misma notificación a la vez.
    public static function procesar(int $limite = 5, ?callable $remitente = null, ?int $pedidoObjetivo = null): array {
        $limite = max(1, min(20, $limite));
        $remitente = $remitente ?? 'sendOrderAdminEmail';
        $resultados = ['enviados' => 0, 'fallidos' => 0];
        $db = Database::connect();
        try {
            for ($i = 0; $i < $limite; $i++) {
                $filtroPedido = $pedidoObjetivo === null ? '' : ' AND pedido_id=' . (int)$pedidoObjetivo;
                $result = $db->query("SELECT id, pedido_id FROM notificaciones_pedido WHERE ((estado='pendiente' AND siguiente_intento<=NOW()) OR (estado='enviando' AND procesando_desde < DATE_SUB(NOW(), INTERVAL 10 MINUTE)))" . $filtroPedido . ' ORDER BY id LIMIT 1');
                $row = $result->fetch_assoc();
                if (!$row) break;
                $id = (int)$row['id']; $pedidoId = (int)$row['pedido_id']; $token = bin2hex(random_bytes(16));
                $stmt = $db->prepare("UPDATE notificaciones_pedido SET estado='enviando', token_proceso=?, procesando_desde=NOW(), intentos=intentos+1 WHERE id=? AND ((estado='pendiente' AND siguiente_intento<=NOW()) OR (estado='enviando' AND procesando_desde < DATE_SUB(NOW(), INTERVAL 10 MINUTE)))");
                $stmt->bind_param('si', $token, $id); $stmt->execute(); $claimed = $stmt->affected_rows === 1; $stmt->close();
                if (!$claimed) continue;
                $sent = (bool)$remitente($pedidoId);
                if ($sent) {
                    $stmt = $db->prepare("UPDATE notificaciones_pedido SET estado='enviado', enviado_en=NOW(), token_proceso=NULL, procesando_desde=NULL WHERE id=? AND token_proceso=?");
                    $resultados['enviados']++;
                } else {
                    $stmt = $db->prepare("UPDATE notificaciones_pedido SET estado='pendiente', siguiente_intento=DATE_ADD(NOW(), INTERVAL LEAST(60, POW(2, LEAST(intentos, 6))) MINUTE), token_proceso=NULL, procesando_desde=NULL WHERE id=? AND token_proceso=?");
                    $resultados['fallidos']++;
                }
                $stmt->bind_param('is', $id, $token); $stmt->execute(); $stmt->close();
            }
        } finally { $db->close(); }
        return $resultados;
    }

    public static function procesarAlTerminar(int $pedidoId): void {
        register_shutdown_function(static function () use ($pedidoId) {
            if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
            try { self::procesar(1, null, $pedidoId); }
            catch (Throwable $e) { error_log('No se pudo procesar la cola de avisos: '.get_class($e)); }
        });
    }
}
