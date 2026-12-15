-- Ejecutar una vez sobre la base de datos de la tienda.
-- Las categorías existentes permanecen activas.
ALTER TABLE `categorias` ADD COLUMN `activo` tinyint(1) NOT NULL DEFAULT 1;
