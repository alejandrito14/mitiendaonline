ALTER TABLE `pedidos`
  ADD COLUMN `codigo_postal` varchar(10) DEFAULT NULL AFTER `direccion`,
  ADD COLUMN `estado_envio` varchar(150) DEFAULT NULL AFTER `codigo_postal`,
  ADD COLUMN `municipio_envio` varchar(150) DEFAULT NULL AFTER `estado_envio`,
  ADD COLUMN `ciudad_envio` varchar(150) DEFAULT NULL AFTER `municipio_envio`,
  ADD COLUMN `asentamiento_envio` varchar(255) DEFAULT NULL AFTER `ciudad_envio`;
