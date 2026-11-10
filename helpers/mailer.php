<?php

// Composer carga PHPMailer cuando está instalado en el proyecto.
$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}
require_once __DIR__ . '/../models/Configuracion.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envía el enlace de recuperación sin exponer la configuración SMTP al usuario.
 */
function sendPasswordResetEmail(string $email, string $name, string $resetLink): bool
{
    $mailConfig = [
        'host' => SMTP_HOST,
        'port' => SMTP_PORT,
        'username' => SMTP_USERNAME,
        'password' => SMTP_PASSWORD,
        'encryption' => SMTP_ENCRYPTION,
        'from_email' => MAIL_FROM_ADDRESS,
        'from_name' => MAIL_FROM_NAME,
    ];

    // Permite usar el formato config/mail.php del otro proyecto.
    $mailConfigFile = __DIR__ . '/../config/mail.php';
    if (file_exists($mailConfigFile)) {
        $fileConfig = require $mailConfigFile;
        if (is_array($fileConfig)) {
            $mailConfig = array_merge($mailConfig, $fileConfig);
        }
    }

    // El nombre visible del remitente se mantiene sincronizado con la tienda.
    $storeName = trim((string)(new Configuracion())->getValue('nombre_empresa'));
    if ($storeName !== '') {
        $mailConfig['from_name'] = $storeName;
    }

    if (!class_exists(PHPMailer::class) || $mailConfig['host'] === '' || $mailConfig['from_email'] === '') {
        error_log('Recuperación de contraseña: PHPMailer o SMTP no está configurado.');
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $mailConfig['host'];
        $mail->Port = (int)$mailConfig['port'];
        $mail->SMTPAuth = $mailConfig['username'] !== '';
        $mail->Username = $mailConfig['username'];
        $mail->Password = $mailConfig['password'];
        $mail->CharSet = 'UTF-8';

        if (strtolower($mailConfig['encryption']) === 'ssl' || strtolower($mailConfig['encryption']) === 'smtps') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');
        $ttlMinutes = RESET_TOKEN_TTL_MINUTES;

        $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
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
        $mail->AltBody = "Hola {$name},\n\nRestablece tu contraseña en:\n{$resetLink}\n\nEste enlace caduca en " . RESET_TOKEN_TTL_MINUTES . " minutos y solo puede utilizarse una vez.";

        return $mail->send();
    } catch (Exception $exception) {
        error_log('Recuperación de contraseña: no se pudo enviar el correo: ' . $exception->getMessage());
        return false;
    }
}
