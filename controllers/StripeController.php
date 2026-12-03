<?php
require_once 'vendor/autoload.php';
require_once 'models/StripePago.php';

class StripeController {
    public function webhook() {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo '{"error":"method"}'; return; }
        $secrets = StripeSettings::webhookSecrets();
        if (!$secrets) { http_response_code(503); echo '{"error":"not configured"}'; return; }
        $payload = file_get_contents('php://input');
        $signature = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        $event = null;
        foreach ($secrets as $secret) {
            try {
                $event = \Stripe\Webhook::constructEvent($payload, $signature, $secret);
                break;
            } catch (\UnexpectedValueException | \Stripe\Exception\SignatureVerificationException $e) {
                continue;
            }
        }
        if (!$event) { http_response_code(400); echo '{"error":"invalid event"}'; return; }
        try {
            $resultado = (new StripePago())->procesarEvento($event);
            http_response_code(200); echo json_encode(['received' => true, 'status' => $resultado['status']]);
            if ($resultado['pedido_id'] !== null) NotificacionesPedido::procesarAlTerminar($resultado['pedido_id']);
        } catch (Throwable $e) {
            error_log('No se pudo procesar un evento de Stripe: ' . get_class($e));
            http_response_code(500); echo '{"error":"processing"}';
        }
    }
}
