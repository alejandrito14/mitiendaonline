-- Configuración de Stripe para la tienda. Ejecutar una vez en la base de datos.
CREATE TABLE IF NOT EXISTS `stripe_configuracion` (
  `id` tinyint unsigned NOT NULL,
  `llave_publicable` varchar(255) NOT NULL,
  `llave_secreta` varchar(255) NOT NULL,
  `actualizado_en` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
