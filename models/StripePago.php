<?php
require_once __DIR__ . '/../helpers/notificaciones_pedido.php';
require_once __DIR__ . '/Inventario.php';

class StripePago {
    private $db;

    public function __construct($db = null) { $this->db = $db ?: Database::connect(); }

    public function registrarPedidoPendiente(Pedido $pedido, int $totalCentavos, string $currency, bool $live): int {
        $db = $pedido->getDb();
        $db->begin_transaction();
        try {
            if (!$pedido->save('pending_payment') || !$pedido->save_linea(false)) throw new RuntimeException('No se pudo registrar el pedido.');
            $id = (int)$pedido->getId();
            $liveValue = $live ? 1 : 0;
            $stmt = $db->prepare("INSERT INTO stripe_intentos (pedido_id, importe_centavos, moneda, modo_produccion) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('iisi', $id, $totalCentavos, $currency, $liveValue);
            $stmt->execute();
            $stmt->close();
            $db->commit();
            return $id;
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    public function asociarIntento(int $pedidoId, string $intentId): void {
        $stmt = $this->db->prepare("UPDATE stripe_intentos SET payment_intent_id = ?, estado = 'pendiente' WHERE pedido_id = ? AND payment_intent_id IS NULL");
        $stmt->bind_param('si', $intentId, $pedidoId);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('No se pudo asociar el intento de pago.');
        $stmt->close();
    }

    public function procesarEvento($event): array {
        $type = (string)$event->type;
        if (!in_array($type, ['payment_intent.succeeded', 'payment_intent.payment_failed'], true)) return ['status' => 'ignored_event', 'pedido_id' => null];
        return $this->procesarIntento($event->data->object, (bool)$event->livemode, $type, (string)$event->id);
    }

    // Solo debe recibir un PaymentIntent consultado directamente a Stripe por el servidor.
    public function confirmarIntentoConsultado($intent): array {
        if (($intent->status ?? '') !== 'succeeded' || !isset($intent->livemode) || !is_bool($intent->livemode)) {
            throw new RuntimeException('El pago no está confirmado.');
        }
        return $this->procesarIntento($intent, $intent->livemode, 'payment_intent.succeeded', null);
    }

    private function procesarIntento($intent, bool $live, string $type, ?string $eventId): array {
        $intentId = (string)$intent->id;
        $db = $this->db;
        $db->begin_transaction();
        try {
            $stmt = $db->prepare('SELECT * FROM stripe_intentos WHERE payment_intent_id = ? FOR UPDATE');
            $stmt->bind_param('s', $intentId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row) {
                $db->commit();
                error_log('Evento de Stripe sin intento asociado: ' . json_encode(['evento' => $eventId, 'tipo' => $type, 'payment_intent' => $intentId]));
                return ['status' => 'unknown_payment_intent', 'pedido_id' => null];
            }
            $pedidoId = (int)$row['pedido_id'];
            if ((int)$live !== (int)$row['modo_produccion']) throw new RuntimeException('El entorno del pago no coincide.');
            $newEvent = true;
            if ($eventId !== null) {
                $stmt = $db->prepare('INSERT IGNORE INTO stripe_eventos (evento_id, tipo, payment_intent_id) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $eventId, $type, $intentId);
                $stmt->execute();
                $newEvent = $stmt->affected_rows === 1;
                $stmt->close();
            }
            if (!$newEvent || in_array($row['estado'], ['pagado', 'revision'], true)) {
                $db->commit();
                return ['status' => 'already_processed', 'pedido_id' => $type === 'payment_intent.succeeded' && in_array($row['estado'], ['pagado', 'revision'], true) ? $pedidoId : null];
            }
            if ($type === 'payment_intent.payment_failed') {
                $stmt = $db->prepare("UPDATE stripe_intentos SET estado='fallido' WHERE pedido_id=?");
                $stmt->bind_param('i', $pedidoId); $stmt->execute(); $stmt->close();
                $stmt = $db->prepare("UPDATE pedidos SET estado='payment_failed' WHERE id=? AND estado='pending_payment'");
                $stmt->bind_param('i', $pedidoId); $stmt->execute(); $stmt->close();
                $db->commit(); return ['status' => 'payment_failed', 'pedido_id' => null];
            }
            if ((string)$intent->status !== 'succeeded') throw new RuntimeException('El pago no está confirmado.');
            $monto = (int)$intent->amount_received;
            $moneda = strtolower((string)$intent->currency);
            $revision = null;
            if ($monto !== (int)$row['importe_centavos'] || $moneda !== strtolower($row['moneda']) || (int)($intent->metadata->pedido_id ?? 0) !== $pedidoId) {
                $revision = 'El importe, la moneda o la referencia del pago no coinciden.';
            }
            if (!$revision) $revision = $this->descontarExistencias($pedidoId);
            $estado = $revision ? 'revision' : 'pagado';
            $estadoPedido = $revision ? 'payment_review' : 'confirm';
            $stmt = $db->prepare('UPDATE stripe_intentos SET estado=?, detalle_revision=? WHERE pedido_id=?');
            $stmt->bind_param('ssi', $estado, $revision, $pedidoId); $stmt->execute(); $stmt->close();
            $stmt = $db->prepare('UPDATE pedidos SET estado=? WHERE id=?');
            $stmt->bind_param('si', $estadoPedido, $pedidoId); $stmt->execute(); $stmt->close();
            $montoPesos = number_format($monto / 100, 2, '.', '');
            $stmt = $db->prepare("INSERT INTO pagos (pedido_id, pasarela, payment_id, estado, monto, moneda, payment_method, created_at) VALUES (?, 'stripe', ?, 'succeeded', ?, ?, 'card', NOW())");
            $stmt->bind_param('isss', $pedidoId, $intentId, $montoPesos, $moneda); $stmt->execute(); $stmt->close();
            NotificacionesPedido::encolar($db, $pedidoId);
            $db->commit();
            return ['status' => $revision ? 'payment_review' : 'payment_confirmed', 'pedido_id' => $pedidoId];
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }
    // Se ejecuta dentro de una transacción; bloquea y valida todas las tallas antes de descontar.
    private function descontarExistencias(int $pedidoId): ?string {
        return (new Inventario($this->db))->venta($pedidoId);
    }

    public function resolverRevision(int $pedidoId): bool {
        $db = $this->db;
        $db->begin_transaction();
        try {
            $stmt = $db->prepare('SELECT estado, detalle_revision FROM stripe_intentos WHERE pedido_id=? FOR UPDATE');
            $stmt->bind_param('i', $pedidoId); $stmt->execute(); $intento = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$intento || $intento['estado'] !== 'revision' || $intento['detalle_revision'] !== 'No hay existencias suficientes para completar el pedido.') {
                $db->rollback(); return false;
            }
            if ($this->descontarExistencias($pedidoId) !== null) { $db->rollback(); return false; }
            $stmt = $db->prepare("UPDATE stripe_intentos SET estado='pagado', detalle_revision=NULL WHERE pedido_id=?");
            $stmt->bind_param('i', $pedidoId); $stmt->execute(); $stmt->close();
            $stmt = $db->prepare("UPDATE pedidos SET estado='confirm' WHERE id=? AND estado='payment_review'");
            $stmt->bind_param('i', $pedidoId); $stmt->execute();
            if ($stmt->affected_rows !== 1) throw new RuntimeException('El estado del pedido cambió.');
            $stmt->close(); $db->commit(); return true;
        } catch (Throwable $e) { $db->rollback(); throw $e; }
    }

}
