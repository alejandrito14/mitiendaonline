-- Configuración SMTP y cola de avisos al administrador.
CREATE TABLE IF NOT EXISTS `smtp_configuracion` (
  `id` tinyint unsigned NOT NULL PRIMARY KEY,
  `servidor` varchar(255) NOT NULL,
  `puerto` int unsigned NOT NULL,
  `usuario` varchar(255) NOT NULL DEFAULT '',
  `contrasena` varchar(255) NOT NULL DEFAULT '',
  `cifrado` varchar(10) NOT NULL,
  `remitente` varchar(255) NOT NULL,
  `destinatario_admin` varchar(255) NOT NULL,
  `actualizado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `notificaciones_pedido` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pedido_id` int NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'pendiente',
  `intentos` int unsigned NOT NULL DEFAULT 0,
  `siguiente_intento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `procesando_desde` datetime DEFAULT NULL,
  `token_proceso` char(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `enviado_en` datetime DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_notificacion_pedido` (`pedido_id`),
  KEY `idx_notificacion_pendiente` (`estado`, `siguiente_intento`),
  CONSTRAINT `fk_notificacion_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
