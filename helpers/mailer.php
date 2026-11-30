<?php

$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($composerAutoload)) require_once $composerAutoload;
require_once __DIR__ . '/smtp_settings.php';

use PHPMailer\PHPMailer\PHPMailer;

function buildSmtpMailer(array $config): ?PHPMailer {
    if (!class_exists(PHPMailer::class) || empty($config['host']) || empty($config['from_email'])) return null;
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $config['host'];
    $mail->Port = (int)$config['port'];
    $mail->SMTPAuth = $config['username'] !== '';
    $mail->Username = $config['username'];
    $mail->Password = $config['password'];
    $mail->CharSet = 'UTF-8';
    $mail->Timeout = 8;
    $mail->SMTPSecure = in_array(strtolower($config['encryption']), ['ssl', 'smtps'], true)
        ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->setFrom($config['from_email'], $config['from_name']);
    return $mail;
}

function sendPasswordResetEmail(string $email, string $name, string $resetLink): bool {
    try {
        $mail = buildSmtpMailer(SmtpSettings::load());
        if (!$mail) { error_log('Recuperación de contraseña: SMTP no está configurado.'); return false; }
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');
        $ttlMinutes = RESET_TOKEN_TTL_MINUTES;
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = 'Recuperación de contraseña';
        $mail->Body = <<<HTML
            <p>Hola {$safeName},</p>
            <p>Recibimos una solicitud para cambiar la contraseña de tu cuenta.</p>
            <p><a href="{$safeLink}">Restablecer mi contraseña</a></p>
            <p>Este enlace caduca en {$ttlMinutes} minutos y solo puede utilizarse una vez.</p>
            <p>Si no solicitaste este cambio, puedes ignorar este correo.</p>
        HTML;
        $mail->AltBody = "Hola {$name},\n\nRestablece tu contraseña en:\n{$resetLink}\n\nEste enlace caduca en {$ttlMinutes} minutos y solo puede utilizarse una vez.";
        return $mail->send();
    } catch (Throwable $e) {
        error_log('Recuperación de contraseña: no se pudo enviar el correo ('.get_class($e).').');
        return false;
    }
}

function sendOrderAdminEmail(int $pedidoId): bool {
    try {
        $config = SmtpSettings::load();
        if (!filter_var($config['admin_email'], FILTER_VALIDATE_EMAIL)) return false;
        $db = Database::connect();
        try {
            $stmt = $db->prepare('SELECT id, coste, coste_envio, metodo_pago, estado FROM pedidos WHERE id=?');
            $stmt->bind_param('i', $pedidoId); $stmt->execute(); $pedido = $stmt->get_result()->fetch_assoc(); $stmt->close();
        } finally { $db->close(); }
        if (!$pedido) return false;
        $mail = buildSmtpMailer($config);
        if (!$mail) return false;
        $estado = $pedido['estado'] === 'cancelled' ? 'Pedido cancelado; revisa el pago' :
            ($pedido['estado'] === 'payment_review' ? 'Pago recibido; pedido en revisión' :
            ($pedido['metodo_pago'] === 'Transferencia Bancaria' ? 'Transferencia pendiente de revisión' : 'Pago con tarjeta confirmado'));
        $total = (string)$config['currency'] . ' ' . number_format((float)$pedido['coste'] + (float)$pedido['coste_envio'], 2, '.', ',');
        $safeTotal = htmlspecialchars($total, ENT_QUOTES, 'UTF-8');
        $url = base_url . 'pedido/detalle?id=' . $pedidoId;
        $safeEstado = htmlspecialchars($estado, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $mail->addAddress($config['admin_email']);
        $mail->isHTML(true);
        $mail->Subject = 'Nuevo pedido #' . $pedidoId;
        $mail->Body = "<p>Se registró el pedido <strong>#{$pedidoId}</strong>.</p><p>Estado: {$safeEstado}<br>Total: {$safeTotal}</p><p><a href=\"{$safeUrl}\">Ver pedido en administración</a></p>";
        $mail->AltBody = "Se registró el pedido #{$pedidoId}.\nEstado: {$estado}\nTotal: {$total}\nVer pedido: {$url}";
        return $mail->send();
    } catch (Throwable $e) {
        error_log('Notificación de pedido: no se pudo enviar el correo ('.get_class($e).').');
        return false;
    }
}
