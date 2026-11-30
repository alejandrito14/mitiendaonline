<?php

class StripeWebhookProvisioner {
    private $client;

    public function __construct($client) { $this->client = $client; }

    public static function endpointUrl(string $storeUrl): string {
        $storeUrl = trim($storeUrl);
        $parts = parse_url($storeUrl);
        if (strlen($storeUrl) > 1900 || !filter_var($storeUrl, FILTER_VALIDATE_URL) || !$parts
            || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new InvalidArgumentException('Ingresa la URL pública HTTPS de la tienda, sin usuario, contraseña, parámetros ni fragmentos.');
        }
        $host = strtolower(rtrim($parts['host'], '.'));
        $ip = trim($host, '[]');
        if ($host === 'localhost' || substr($host, -10) === '.localhost' || substr($host, -6) === '.local'
            || (filter_var($ip, FILTER_VALIDATE_IP) && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))) {
            throw new InvalidArgumentException('Para configurar Stripe necesitas la URL pública de la tienda.');
        }
        $path = rtrim($parts['path'] ?? '', '/');
        if (substr($path, -15) === '/stripe/webhook') throw new InvalidArgumentException('Ingresa la dirección de la tienda, sin agregar /stripe/webhook.');
        return rtrim($storeUrl, '/') . '/stripe/webhook';
    }

    public function create(string $storeUrl, string $public, string $secret, ?array &$attempt): string {
        if (!StripeSettings::validate($public, $secret)) throw new InvalidArgumentException('Primero guarda las llaves de Stripe del mismo entorno.');
        $url = self::endpointUrl($storeUrl);
        $mode = strpos($public, 'pk_live_') === 0 ? 'live' : 'test';
        // Evita que dos administradores creen simultáneamente el mismo destino.
        $lock = Database::connect();
        $lockName = 'stripe-wh-' . substr(hash('sha256', $mode . "\n" . $url), 0, 48);
        try {
            $stmt = $lock->prepare('SELECT GET_LOCK(?, 5) AS adquirido');
            $stmt->bind_param('s', $lockName); $stmt->execute(); $gotLock = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if ((int)($gotLock['adquirido'] ?? 0) !== 1) throw new RuntimeException('Otra configuración del webhook está en curso. Inténtalo de nuevo.');
            return $this->createLocked($url, $mode, $public, $attempt);
        } finally {
            if (!empty($gotLock['adquirido'])) {
                $stmt = $lock->prepare('SELECT RELEASE_LOCK(?)');
                $stmt->bind_param('s', $lockName); $stmt->execute(); $stmt->close();
            }
            $lock->close();
        }
    }

    private function createLocked(string $url, string $mode, string $public, ?array &$attempt): string {
        // Esta consulta también comprueba que la migración se aplicó antes de llamar a Stripe.
        $existingLocal = StripeSettings::webhookDestino($mode, $public);
        if ($existingLocal && $existingLocal['endpoint_id'] && $existingLocal['url'] === $url) {
            $remote = $this->client->webhookEndpoints->retrieve($existingLocal['endpoint_id'], []);
            $events = (array)$remote->enabled_events;
            if ($remote->url === $url && $remote->status === 'enabled'
                && (bool)$remote->livemode === ($mode === 'live')
                && in_array('payment_intent.succeeded', $events, true)
                && in_array('payment_intent.payment_failed', $events, true)) return 'existing';
            throw new RuntimeException('El webhook guardado no está activo o no contiene los eventos requeridos. Revísalo en Stripe.');
        }

        $identity = hash('sha256', $mode . "\n" . $url . "\n" . $public);
        $retry = is_array($attempt) && ($attempt['identity'] ?? '') === $identity && !empty($attempt['key'])
            && isset($attempt['created_at']) && (int)$attempt['created_at'] > time() - 23 * 3600;
        if (!$retry) {
            $endpoints = $this->client->webhookEndpoints->all(['limit' => 100]);
            foreach ($endpoints->autoPagingIterator() as $endpoint) {
                if ((string)$endpoint->url === $url && (bool)$endpoint->livemode === ($mode === 'live')) {
                    throw new RuntimeException('Ya existe un webhook para esta URL en Stripe. Para evitar duplicados, guarda manualmente su secreto de firma en esta pantalla.');
                }
            }
            $attempt = ['identity' => $identity, 'key' => 'store-webhook-' . bin2hex(random_bytes(24)), 'created_at' => time()];
        }

        $endpoint = $this->client->webhookEndpoints->create([
            'url' => $url,
            'enabled_events' => ['payment_intent.succeeded', 'payment_intent.payment_failed'],
            'description' => 'Confirmación de pagos de la tienda',
        ], ['idempotency_key' => $attempt['key']]);
        $signingSecret = (string)($endpoint->secret ?? '');
        $endpointId = (string)($endpoint->id ?? '');
        $events = (array)($endpoint->enabled_events ?? []);
        if (!preg_match('/^we_[A-Za-z0-9]+$/', $endpointId) || !preg_match('/^whsec_[A-Za-z0-9]+$/', $signingSecret)
            || (string)$endpoint->url !== $url || (string)$endpoint->status !== 'enabled' || (bool)$endpoint->livemode !== ($mode === 'live')
            || !in_array('payment_intent.succeeded', $events, true) || !in_array('payment_intent.payment_failed', $events, true)) {
            throw new RuntimeException('Stripe no devolvió un destino válido. Revisa el webhook en el panel de Stripe.');
        }
        StripeSettings::saveWebhookDestination($mode, $public, $signingSecret, $endpointId, $url);
        $attempt = null;
        return 'created';
    }
}
