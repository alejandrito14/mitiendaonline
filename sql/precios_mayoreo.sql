-- Ejecutar una vez sobre la base de datos de la tienda antes de usar el mayoreo.
CREATE TABLE IF NOT EXISTS `productos_mayoreo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `producto_id` int NOT NULL,
  `cantidad_minima` int NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mayoreo_producto_cantidad` (`producto_id`, `cantidad_minima`),
  CONSTRAINT `fk_mayoreo_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- NULL identifica pedidos anteriores, cuyo precio histórico no se guardó.
ALTER TABLE `lineas_pedidos` ADD COLUMN `precio_unitario` decimal(10,2) DEFAULT NULL;
