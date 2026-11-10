-- Configuración de WhatsApp para el botón de consulta en productos.
-- Ejecutar una vez en bases existentes.
INSERT INTO configuracion (nombre, valor)
SELECT 'whatsapp_activo', '0'
WHERE NOT EXISTS (SELECT 1 FROM configuracion WHERE nombre = 'whatsapp_activo');

INSERT INTO configuracion (nombre, valor)
SELECT 'whatsapp_codigo_pais', '52'
WHERE NOT EXISTS (SELECT 1 FROM configuracion WHERE nombre = 'whatsapp_codigo_pais');

INSERT INTO configuracion (nombre, valor)
SELECT 'whatsapp_numero', ''
WHERE NOT EXISTS (SELECT 1 FROM configuracion WHERE nombre = 'whatsapp_numero');
