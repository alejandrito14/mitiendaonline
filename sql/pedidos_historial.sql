CREATE TABLE IF NOT EXISTS `pedido_historial` (
  `id` int NOT NULL AUTO_INCREMENT,
  `pedido_id` int NOT NULL,
  `estado_anterior` varchar(20) DEFAULT NULL,
  `estado_nuevo` varchar(20) NOT NULL,
  `paqueteria` varchar(100) DEFAULT NULL,
  `numero_guia` varchar(100) DEFAULT NULL,
  `url_rastreo` varchar(500) DEFAULT NULL,
  `usuario_id` int DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pedido_historial_pedido_fecha` (`pedido_id`, `fecha`),
  CONSTRAINT `fk_pedido_historial_pedido`
    FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Registra el estado actual de los pedidos existentes como punto de partida.
INSERT INTO `pedido_historial`
  (`pedido_id`, `estado_anterior`, `estado_nuevo`, `paqueteria`, `numero_guia`, `url_rastreo`, `fecha`)
SELECT p.`id`, NULL, p.`estado`, p.`paqueteria`, p.`numero_guia`, p.`url_rastreo`,
       COALESCE(TIMESTAMP(p.`fecha`, p.`hora`), NOW())
FROM `pedidos` AS p
WHERE NOT EXISTS (
  SELECT 1 FROM `pedido_historial` AS h WHERE h.`pedido_id` = p.`id`
);
