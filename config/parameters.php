    <?php
// Cambia esto si tu carpeta se llama diferente
define("base_url", rtrim(getenv('APP_BASE_URL') ?: "http://localhost:8888/mitiendaonline/", '/') . '/');

// Correo SMTP: configurar en el entorno, nunca subir credenciales al repositorio.
define('SMTP_HOST', getenv('SMTP_HOST') ?: '');
define('SMTP_PORT', (int)(getenv('SMTP_PORT') ?: 587));
define('SMTP_USERNAME', getenv('SMTP_USERNAME') ?: '');
define('SMTP_PASSWORD', getenv('SMTP_PASSWORD') ?: '');
define('SMTP_ENCRYPTION', strtolower(getenv('SMTP_ENCRYPTION') ?: 'tls'));
define('MAIL_FROM_ADDRESS', getenv('MAIL_FROM_ADDRESS') ?: SMTP_USERNAME);
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'Mi tienda online');
define('RESET_TOKEN_TTL_MINUTES', max(10, (int)(getenv('RESET_TOKEN_TTL_MINUTES') ?: 30)));

// Definimos cuál será el controlador y acción por defecto al entrar a la web
define("controller_default", "ProductoController");
define("action_default", "index");

// Las llaves guardadas en administración tienen prioridad sobre el entorno.
require_once __DIR__ . '/../helpers/stripe_settings.php';
$stripeSettings = StripeSettings::load();
define('STRIPE_SECRET_KEY', $stripeSettings['secret_key']);
define('STRIPE_PUBLISHABLE_KEY', $stripeSettings['publishable_key']);
unset($stripeSettings);
// Moneda para Stripe (código ISO en minúsculas, ej: 'usd', 'eur', 'pen')
define('STRIPE_CURRENCY', 'mxn');
