-- Ejecutar una vez antes de habilitar el código. Respaldar la base y pausar escrituras durante la instalación.
CREATE TABLE IF NOT EXISTS inventario_movimientos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  talla_id INT NOT NULL,
  talla VARCHAR(10) NOT NULL,
  tipo VARCHAR(30) NOT NULL,
  cantidad INT NOT NULL COMMENT 'Positiva: entrada; negativa: salida',
  stock_anterior INT NOT NULL,
  stock_nuevo INT NOT NULL,
  motivo VARCHAR(60) NOT NULL,
  observaciones VARCHAR(255) NOT NULL DEFAULT '',
  pedido_id INT DEFAULT NULL,
  usuario_id INT DEFAULT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  clave_operacion VARCHAR(100) DEFAULT NULL,
  UNIQUE KEY uq_inventario_operacion (clave_operacion),
  KEY idx_inventario_producto (producto_id, talla_id, fecha),
  KEY idx_inventario_pedido (pedido_id),
  KEY idx_inventario_fecha (fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Conserva las existencias actuales. Repetir el script no duplica los saldos iniciales.
INSERT INTO inventario_movimientos (producto_id,talla_id,talla,tipo,cantidad,stock_anterior,stock_nuevo,motivo,clave_operacion)
SELECT pt.producto_id,pt.id,pt.talla,'saldo_inicial',pt.stock,0,pt.stock,'Saldo inicial',CONCAT('inicial:',pt.id)
FROM productos_tallas pt
WHERE NOT EXISTS (SELECT 1 FROM inventario_movimientos m WHERE m.talla_id=pt.id);
