-- Crear después de sql/stripe_webhook.sql.
CREATE TABLE IF NOT EXISTS `stripe_webhook_destinos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `modo` varchar(4) NOT NULL,
  `endpoint_id` varchar(255) COLLATE utf8mb4_bin DEFAULT NULL,
  `url` varchar(2048) DEFAULT NULL,
  `clave_publicable_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `secreto_firma` varchar(255) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modo_activo` varchar(4) GENERATED ALWAYS AS (CASE WHEN `activo` = 1 THEN `modo` ELSE NULL END) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stripe_webhook_endpoint` (`endpoint_id`),
  UNIQUE KEY `uq_stripe_webhook_modo_activo` (`modo_activo`),
  KEY `idx_stripe_webhook_modo` (`modo`, `activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Vincula el secreto anterior al entorno de las llaves actuales solo si aún no hay destinos.
-- Los valores se copian dentro de la base de datos y no se muestran.
INSERT INTO `stripe_webhook_destinos` (`modo`, `clave_publicable_hash`, `secreto_firma`, `activo`)
SELECT CASE WHEN LEFT(c.`llave_publicable`, 8) = 'pk_live_' THEN 'live' ELSE 'test' END,
       SHA2(c.`llave_publicable`, 256), w.`secreto_firma`, 1
FROM `stripe_configuracion` AS c
JOIN `stripe_webhook_configuracion` AS w ON w.`id` = 1
WHERE c.`id` = 1
  AND LEFT(c.`llave_publicable`, 8) IN ('pk_test_', 'pk_live_')
  AND w.`secreto_firma` REGEXP '^whsec_[A-Za-z0-9]+$'
  AND NOT EXISTS (SELECT 1 FROM `stripe_webhook_destinos`);
