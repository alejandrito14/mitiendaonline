<?php

class StripeSettings {
    // Compatibilidad con llaves guardadas antes de utilizar la tabla.
    private const LEGACY_CONFIG_PATH = __DIR__ . '/../config/stripe.php';

    public static function load(): array {
        $db = Database::connect();
        try {
            $result = $db->query('SELECT llave_publicable, llave_secreta FROM stripe_configuracion WHERE id = 1');
            $row = $result->fetch_assoc();
            if ($row) {
                return ['publishable_key' => $row['llave_publicable'], 'secret_key' => $row['llave_secreta']];
            }
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() !== 1146) throw $e;
        } finally {
            $db->close();
        }

        if (is_file(self::LEGACY_CONFIG_PATH)) {
            $stored = require self::LEGACY_CONFIG_PATH;
            if (is_array($stored)) {
                return [
                    'publishable_key' => (string)($stored['publishable_key'] ?? ''),
                    'secret_key' => (string)($stored['secret_key'] ?? ''),
                ];
            }
        }
        return [
            'publishable_key' => (string)(getenv('STRIPE_PUBLISHABLE_KEY') ?: ''),
            'secret_key' => (string)(getenv('STRIPE_SECRET_KEY') ?: ''),
        ];
    }

    public static function webhookSecret(): string {
        $public = defined('STRIPE_PUBLISHABLE_KEY') ? STRIPE_PUBLISHABLE_KEY : self::load()['publishable_key'];
        $mode = strpos($public, 'pk_live_') === 0 ? 'live' : 'test';
        $fingerprint = hash('sha256', $public);
        $db = Database::connect();
        try {
            try {
                $stmt = $db->prepare('SELECT secreto_firma, clave_publicable_hash FROM stripe_webhook_destinos WHERE modo=? AND activo=1 ORDER BY id DESC LIMIT 1');
                $stmt->bind_param('s', $mode); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
                if ($row) return hash_equals($row['clave_publicable_hash'], $fingerprint) ? (string)$row['secreto_firma'] : '';
                // Si ya se configuró un destino por entorno, no reutilizar el secreto heredado para otro entorno.
                if ((int)$db->query('SELECT COUNT(*) AS n FROM stripe_webhook_destinos')->fetch_assoc()['n'] > 0) return '';
            } catch (mysqli_sql_exception $e) { if ((int)$e->getCode() !== 1146) throw $e; }
            try {
                $row = $db->query('SELECT secreto_firma FROM stripe_webhook_configuracion WHERE id = 1')->fetch_assoc();
                if ($row) return (string)$row['secreto_firma'];
            } catch (mysqli_sql_exception $e) { if ((int)$e->getCode() !== 1146) throw $e; }
        } finally { $db->close(); }
        return (string)(getenv('STRIPE_WEBHOOK_SECRET') ?: '');
    }

    // Mantener secretos anteriores permite confirmar pagos iniciados antes de un cambio de entorno o destino.
    public static function webhookSecrets(): array {
        $secrets = [];
        $db = Database::connect();
        try {
            try {
                $result = $db->query('SELECT secreto_firma FROM stripe_webhook_destinos');
                while ($row = $result->fetch_assoc()) $secrets[] = (string)$row['secreto_firma'];
            } catch (mysqli_sql_exception $e) { if ((int)$e->getCode() !== 1146) throw $e; }
            try {
                $row = $db->query('SELECT secreto_firma FROM stripe_webhook_configuracion WHERE id = 1')->fetch_assoc();
                if ($row) $secrets[] = (string)$row['secreto_firma'];
            } catch (mysqli_sql_exception $e) { if ((int)$e->getCode() !== 1146) throw $e; }
        } finally { $db->close(); }
        $env = (string)(getenv('STRIPE_WEBHOOK_SECRET') ?: '');
        if ($env !== '') $secrets[] = $env;
        return array_values(array_unique(array_filter($secrets)));
    }

    public static function webhookDestino(string $mode, string $public): ?array {
        $db = Database::connect();
        try {
            $stmt = $db->prepare('SELECT endpoint_id, url, clave_publicable_hash FROM stripe_webhook_destinos WHERE modo=? AND activo=1 ORDER BY id DESC LIMIT 1');
            $stmt->bind_param('s', $mode); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$row || !hash_equals($row['clave_publicable_hash'], hash('sha256', $public))) return null;
            return $row;
        } finally { $db->close(); }
    }

    public static function saveWebhookDestination(string $mode, string $public, string $secret, ?string $endpointId, ?string $url): void {
        if (!in_array($mode, ['test', 'live'], true) || !preg_match('/^whsec_[A-Za-z0-9]+$/', $secret) || strlen($secret) > 255) throw new InvalidArgumentException('Secreto inválido.');
        $hash = hash('sha256', $public);
        $db = Database::connect();
        $db->begin_transaction();
        try {
            $stmt = $db->prepare('UPDATE stripe_webhook_destinos SET activo=0 WHERE modo=?');
            $stmt->bind_param('s', $mode); $stmt->execute(); $stmt->close();
            $stmt = $db->prepare('INSERT INTO stripe_webhook_destinos (modo, endpoint_id, url, clave_publicable_hash, secreto_firma, activo) VALUES (?, ?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE modo=VALUES(modo), url=VALUES(url), clave_publicable_hash=VALUES(clave_publicable_hash), secreto_firma=VALUES(secreto_firma), activo=1');
            $stmt->bind_param('sssss', $mode, $endpointId, $url, $hash, $secret); $stmt->execute(); $stmt->close();
            $db->commit();
        } catch (Throwable $e) { $db->rollback(); throw $e; }
        finally { $db->close(); }
    }

    public static function saveWebhookSecret(string $secret): bool {
        if (!preg_match('/^whsec_[A-Za-z0-9]+$/', $secret) || strlen($secret) > 255) return false;
        $public = defined('STRIPE_PUBLISHABLE_KEY') ? STRIPE_PUBLISHABLE_KEY : self::load()['publishable_key'];
        if (!preg_match('/^pk_(test|live)_[A-Za-z0-9]+$/', $public, $match)) return false;
        try {
            self::saveWebhookDestination($match[1], $public, $secret, null, null);
            return true;
        } catch (mysqli_sql_exception $e) {
            error_log('No se pudo guardar el secreto del webhook; código: ' . (int)$e->getCode());
            return false;
        }
    }

    public static function validate(string $publishable, string $secret): bool {
        return strlen($publishable) <= 255 && strlen($secret) <= 255
            && preg_match('/^pk_(test|live)_[A-Za-z0-9]+$/', $publishable, $publicMatch)
            && preg_match('/^(?:sk|rk)_(test|live)_[A-Za-z0-9]+$/', $secret, $secretMatch)
            && $publicMatch[1] === $secretMatch[1];
    }

    public static function save(string $publishable, string $secret): bool {
        if (!self::validate($publishable, $secret)) return false;
        $db = Database::connect();
        try {
            $stmt = $db->prepare('INSERT INTO stripe_configuracion (id, llave_publicable, llave_secreta) VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE llave_publicable = VALUES(llave_publicable), llave_secreta = VALUES(llave_secreta)');
            $stmt->bind_param('ss', $publishable, $secret);
            $success = $stmt->execute();
            $stmt->close();
            return $success;
        } catch (mysqli_sql_exception $e) {
            error_log('No se pudo guardar la configuración de Stripe; código de base de datos: ' . (int)$e->getCode());
            return false;
        } finally {
            $db->close();
        }
    }
}
