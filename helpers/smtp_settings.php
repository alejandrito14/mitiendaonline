<?php

class SmtpSettings {
    public static function load(): array {
        $config = [
            'host' => SMTP_HOST, 'port' => SMTP_PORT, 'username' => SMTP_USERNAME,
            'password' => SMTP_PASSWORD, 'encryption' => SMTP_ENCRYPTION,
            'from_email' => MAIL_FROM_ADDRESS, 'from_name' => MAIL_FROM_NAME, 'admin_email' => '',
        ];
        $legacy = __DIR__ . '/../config/mail.php';
        if (is_file($legacy)) {
            $file = require $legacy;
            if (is_array($file)) $config = array_merge($config, $file);
        }
        $db = Database::connect();
        try {
            try {
                $row = $db->query('SELECT servidor, puerto, usuario, contrasena, cifrado, remitente, destinatario_admin FROM smtp_configuracion WHERE id=1')->fetch_assoc();
                if ($row) {
                    $config = array_merge($config, [
                        'host' => $row['servidor'], 'port' => (int)$row['puerto'], 'username' => $row['usuario'],
                        'password' => $row['contrasena'], 'encryption' => $row['cifrado'],
                        'from_email' => $row['remitente'], 'admin_email' => $row['destinatario_admin'],
                    ]);
                }
            } catch (mysqli_sql_exception $e) {
                if ((int)$e->getCode() !== 1146) throw $e;
            }
            if ($config['admin_email'] === '') {
                $row = $db->query("SELECT valor FROM configuracion WHERE nombre='email' LIMIT 1")->fetch_assoc();
                $config['admin_email'] = $row['valor'] ?? '';
            }
            $row = $db->query("SELECT valor FROM configuracion WHERE nombre='nombre_empresa' LIMIT 1")->fetch_assoc();
            if (!empty($row['valor'])) $config['from_name'] = $row['valor'];
            $row = $db->query("SELECT valor FROM configuracion WHERE nombre='moneda' LIMIT 1")->fetch_assoc();
            $config['currency'] = $row['valor'] ?? '$';
        } finally { $db->close(); }
        return $config;
    }

    public static function validate(array $config): bool {
        $host = (string)($config['host'] ?? '');
        $port = $config['port'] ?? 0;
        $username = (string)($config['username'] ?? '');
        $password = (string)($config['password'] ?? '');
        return strlen($host) > 0 && strlen($host) <= 255 && preg_match('/^[a-zA-Z0-9.-]+$/', $host)
            && filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) !== false
            && strlen($username) <= 255 && !preg_match('/[\\r\\n]/', $username)
            && strlen($password) <= 255 && ($username === '' || $password !== '')
            && in_array($config['encryption'] ?? '', ['tls', 'ssl'], true)
            && strlen((string)($config['from_email'] ?? '')) <= 255 && filter_var($config['from_email'] ?? '', FILTER_VALIDATE_EMAIL) !== false
            && strlen((string)($config['admin_email'] ?? '')) <= 255 && filter_var($config['admin_email'] ?? '', FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function save(array $config): bool {
        if (!self::validate($config)) return false;
        $db = Database::connect();
        try {
            $stmt = $db->prepare('INSERT INTO smtp_configuracion (id, servidor, puerto, usuario, contrasena, cifrado, remitente, destinatario_admin) VALUES (1, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE servidor=VALUES(servidor), puerto=VALUES(puerto), usuario=VALUES(usuario), contrasena=VALUES(contrasena), cifrado=VALUES(cifrado), remitente=VALUES(remitente), destinatario_admin=VALUES(destinatario_admin)');
            $host = $config['host']; $port = (int)$config['port']; $username = $config['username']; $password = $config['password'];
            $encryption = $config['encryption']; $from = $config['from_email']; $admin = $config['admin_email'];
            $stmt->bind_param('sisssss', $host, $port, $username, $password, $encryption, $from, $admin);
            $ok = $stmt->execute(); $stmt->close(); return $ok;
        } catch (mysqli_sql_exception $e) {
            error_log('No se pudo guardar la configuración SMTP; código de base de datos: '.(int)$e->getCode());
            return false;
        } finally { $db->close(); }
    }
}
