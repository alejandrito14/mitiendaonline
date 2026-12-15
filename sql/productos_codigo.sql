-- Ejecutar una vez sobre la base de datos de la tienda.
ALTER TABLE `productos` ADD COLUMN `codigo` varchar(100) DEFAULT NULL AFTER `nombre`;
