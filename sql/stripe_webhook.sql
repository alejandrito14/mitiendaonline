-- Ejecuta después de stripe_configuracion.sql, pagos_stripe.sql y precios_mayoreo.sql.
CREATE TABLE IF NOT EXISTS `stripe_webhook_configuracion` (
  `id` tinyint unsigned NOT NULL PRIMARY KEY,
  `secreto_firma` varchar(255) NOT NULL,
  `actualizado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `stripe_intentos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pedido_id` int NOT NULL,
  `payment_intent_id` varchar(255) COLLATE utf8mb4_bin DEFAULT NULL,
  `importe_centavos` bigint unsigned NOT NULL,
  `moneda` varchar(10) NOT NULL,
  `modo_produccion` tinyint(1) NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'creando',
  `detalle_revision` varchar(255) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stripe_intento_pedido` (`pedido_id`),
  UNIQUE KEY `uq_stripe_payment_intent` (`payment_intent_id`),
  CONSTRAINT `fk_stripe_intento_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `stripe_eventos` (
  `evento_id` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `tipo` varchar(100) NOT NULL,
  `payment_intent_id` varchar(255) COLLATE utf8mb4_bin NOT NULL,
  `fecha_procesado` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`evento_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
