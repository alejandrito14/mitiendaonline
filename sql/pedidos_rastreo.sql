ALTER TABLE `pedidos`
  ADD COLUMN `paqueteria` varchar(100) DEFAULT NULL AFTER `estado`,
  ADD COLUMN `numero_guia` varchar(100) DEFAULT NULL AFTER `paqueteria`,
  ADD COLUMN `url_rastreo` varchar(500) DEFAULT NULL AFTER `numero_guia`;
