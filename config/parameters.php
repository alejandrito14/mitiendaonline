<?php
// Cambia esto si tu carpeta se llama diferente
define("base_url", "http://localhost:8888/mitiendaonline/");

// Definimos cuál será el controlador y acción por defecto al entrar a la web
define("controller_default", "ProductoController");
define("action_default", "index");

// Stripe: cargar desde variables de entorno o dejarlas vacías en el repo.
define('STRIPE_SECRET_KEY', getenv('STRIPE_SECRET_KEY') ?: '');
define('STRIPE_PUBLISHABLE_KEY', getenv('STRIPE_PUBLISHABLE_KEY') ?: '');
// Moneda para Stripe (código ISO en minúsculas, ej: 'usd', 'eur', 'pen')
define('STRIPE_CURRENCY', 'mxn');
