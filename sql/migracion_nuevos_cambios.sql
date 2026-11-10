-- Migración de tablas, campos y configuraciones agregadas a la tienda.
-- Compatible con MySQL 8.x. No elimina información existente.

USE `tienda_master`;
SET NAMES utf8mb4;

-- =========================================================
-- Nuevas tablas
-- =========================================================

CREATE TABLE IF NOT EXISTS `banners` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(150) NOT NULL,
  `subtitulo` varchar(255) DEFAULT NULL,
  `imagen` varchar(255) NOT NULL,
  `enlace` varchar(255) DEFAULT '#',
  `orden` int NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_banners_activo_orden` (`activo`, `orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `codigos_postales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `codigo_postal` varchar(10) NOT NULL,
  `asentamiento` varchar(255) DEFAULT NULL,
  `tipo_asentamiento` varchar(100) DEFAULT NULL,
  `municipio` varchar(150) DEFAULT NULL,
  `estado` varchar(150) DEFAULT NULL,
  `ciudad` varchar(150) DEFAULT NULL,
  `zona` varchar(50) DEFAULT NULL,
  `clave_estado` varchar(10) DEFAULT NULL,
  `oficina` varchar(20) DEFAULT NULL,
  `clave_tipo_asentamiento` varchar(10) DEFAULT NULL,
  `clave_municipio` varchar(10) DEFAULT NULL,
  `id_asenta_cpcons` varchar(20) DEFAULT NULL,
  `clave_ciudad` varchar(10) DEFAULT NULL,
  `hoja_origen` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cp` (`codigo_postal`),
  KEY `idx_estado` (`estado`),
  KEY `idx_municipio` (`municipio`),
  KEY `idx_zona` (`zona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pagos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `pedido_id` int NOT NULL,
  `pasarela` varchar(30) NOT NULL DEFAULT 'stripe',
  `payment_id` varchar(255) NOT NULL,
  `estado` varchar(50) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `moneda` varchar(10) NOT NULL DEFAULT 'mxn',
  `payment_method` varchar(50) DEFAULT NULL,
  `card_brand` varchar(30) DEFAULT NULL,
  `card_last4` varchar(4) DEFAULT NULL,
  `meta` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pagos_pedido_id` (`pedido_id`),
  KEY `idx_pagos_payment_id` (`payment_id`),
  CONSTRAINT `fk_pagos_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `configuracion_envio` (
  `id` int NOT NULL AUTO_INCREMENT,
  `envio_gratis_desde` decimal(10,2) NOT NULL DEFAULT '0.00',
  `envio_base` decimal(10,2) NOT NULL DEFAULT '0.00',
  `codigo_postal_origen` varchar(10) DEFAULT NULL,
  `direccion_origen` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `zonas_envio` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `estado` varchar(150) DEFAULT NULL,
  `municipio` varchar(150) DEFAULT NULL,
  `costo` decimal(10,2) NOT NULL DEFAULT '0.00',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_zona_estado` (`estado`),
  KEY `idx_zona_municipio` (`municipio`),
  KEY `idx_zona_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `paginas_contenido` (
  `id` int NOT NULL AUTO_INCREMENT,
  `slug` varchar(100) NOT NULL,
  `titulo` varchar(160) NOT NULL,
  `resumen` varchar(255) DEFAULT NULL,
  `contenido` longtext NOT NULL,
  `icono` varchar(80) DEFAULT NULL,
  `orden` int NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `actualizado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_paginas_contenido_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- Campos nuevos en tablas existentes
-- =========================================================

ALTER TABLE `pedidos`
  ADD COLUMN IF NOT EXISTS `codigo_postal` varchar(10) DEFAULT NULL AFTER `direccion`,
  ADD COLUMN IF NOT EXISTS `estado_envio` varchar(150) DEFAULT NULL AFTER `codigo_postal`,
  ADD COLUMN IF NOT EXISTS `municipio_envio` varchar(150) DEFAULT NULL AFTER `estado_envio`,
  ADD COLUMN IF NOT EXISTS `ciudad_envio` varchar(150) DEFAULT NULL AFTER `municipio_envio`,
  ADD COLUMN IF NOT EXISTS `asentamiento_envio` varchar(255) DEFAULT NULL AFTER `ciudad_envio`,
  ADD COLUMN IF NOT EXISTS `coste_envio` decimal(10,2) NOT NULL DEFAULT '0.00' AFTER `coste`;

ALTER TABLE `usuarios`
  ADD COLUMN IF NOT EXISTS `telefono` varchar(30) DEFAULT NULL AFTER `email`;

-- =========================================================
-- Registros nuevos de configuración (la tabla usa nombre/valor)
-- =========================================================

INSERT INTO `configuracion` (`nombre`, `valor`)
SELECT 'whatsapp_activo', '0'
WHERE NOT EXISTS (SELECT 1 FROM `configuracion` WHERE `nombre` = 'whatsapp_activo');

INSERT INTO `configuracion` (`nombre`, `valor`)
SELECT 'whatsapp_codigo_pais', '52'
WHERE NOT EXISTS (SELECT 1 FROM `configuracion` WHERE `nombre` = 'whatsapp_codigo_pais');

INSERT INTO `configuracion` (`nombre`, `valor`)
SELECT 'whatsapp_numero', ''
WHERE NOT EXISTS (SELECT 1 FROM `configuracion` WHERE `nombre` = 'whatsapp_numero');

INSERT INTO `configuracion` (`nombre`, `valor`)
SELECT 'footer_descripcion', 'Productos y soluciones para tus proyectos, con atención personalizada y opciones de entrega.'
WHERE NOT EXISTS (SELECT 1 FROM `configuracion` WHERE `nombre` = 'footer_descripcion');

INSERT INTO `configuracion` (`nombre`, `valor`)
SELECT 'horario_atencion', 'Lunes a sábado, de 9:00 a 18:00'
WHERE NOT EXISTS (SELECT 1 FROM `configuracion` WHERE `nombre` = 'horario_atencion');

INSERT INTO `configuracion` (`nombre`, `valor`)
SELECT 'facebook_url', ''
WHERE NOT EXISTS (SELECT 1 FROM `configuracion` WHERE `nombre` = 'facebook_url');

INSERT INTO `configuracion` (`nombre`, `valor`)
SELECT 'instagram_url', ''
WHERE NOT EXISTS (SELECT 1 FROM `configuracion` WHERE `nombre` = 'instagram_url');

INSERT INTO `configuracion` (`nombre`, `valor`)
SELECT 'tiktok_url', ''
WHERE NOT EXISTS (SELECT 1 FROM `configuracion` WHERE `nombre` = 'tiktok_url');

-- =========================================================
-- Contenido inicial de las páginas informativas
-- =========================================================

INSERT INTO `paginas_contenido` (`slug`, `titulo`, `resumen`, `contenido`, `icono`, `orden`, `activo`) VALUES
('centro-ayuda', 'Centro de ayuda', 'Respuestas rápidas para comprar, recibir y cuidar tus productos.', '<p>En este centro encontrarás información práctica sobre compras, pagos, entregas, garantías y facturación.</p><h2>Preguntas frecuentes</h2><h3>¿Cómo puedo saber si un producto está disponible?</h3><p>La ficha de cada producto muestra su existencia actual. Si aparece como agotado, puedes contactarnos para consultar una próxima reposición.</p><h3>¿Cómo consulto el estado de mi pedido?</h3><p>Entra a <a href="{{base_url}}pedido/mis_pedidos">Mis pedidos</a> para revisar el estado y el detalle de tus compras.</p><h3>¿Necesitas una atención personalizada?</h3><p>Escríbenos desde la sección de contacto y comparte tu número de pedido si tu consulta está relacionada con una compra.</p>', 'bi-question-circle', 10, 1),
('como-comprar', 'Cómo comprar', 'Completa tu compra en pocos pasos.', '<ol><li><strong>Explora el catálogo:</strong> revisa las categorías o utiliza el buscador.</li><li><strong>Elige tu producto:</strong> consulta precio, existencias y variantes disponibles.</li><li><strong>Agrega al carrito:</strong> selecciona la cantidad y continúa con tu compra.</li><li><strong>Inicia sesión:</strong> si aún no tienes una cuenta, podrás registrarte.</li><li><strong>Captura tu dirección:</strong> escribe tu código postal y datos de entrega.</li><li><strong>Revisa el resumen:</strong> el sistema calculará el costo de envío según la cobertura.</li><li><strong>Elige el pago:</strong> selecciona tarjeta o transferencia, según las opciones disponibles.</li><li><strong>Confirma:</strong> recibirás la confirmación y podrás consultar tu pedido desde tu cuenta.</li></ol><div class="alert alert-warning"><i class="bi bi-lightbulb me-2"></i>Verifica tu teléfono, dirección y código postal antes de confirmar.</div>', 'bi-cart-check', 20, 1),
('metodos-pago', 'Métodos de pago', 'Opciones disponibles para pagar tu compra de forma segura.', '<h2>Tarjeta de crédito o débito</h2><p>El pago con tarjeta se procesa de forma segura mediante Stripe. La confirmación del pedido se realiza cuando el pago queda aprobado.</p><h2>Transferencia bancaria</h2><p>Si eliges transferencia, sigue las instrucciones que te proporcione el equipo de atención y conserva tu comprobante hasta que el pedido sea confirmado.</p><h2>Importante</h2><p>Nunca compartas contraseñas, códigos de seguridad ni datos completos de tu tarjeta por correo, WhatsApp o redes sociales.</p>', 'bi-credit-card', 30, 1),
('envios-y-entregas', 'Envíos y entregas', 'Conoce cómo calculamos y gestionamos la entrega de tu pedido.', '<h2>Cálculo del envío</h2><p>El costo se calcula durante el proceso de compra con base en tu código postal y la zona de entrega. Si el monto de tu compra alcanza el umbral configurado, el envío puede ser gratuito.</p><h2>Preparación</h2><p>Después de confirmar el pago, preparamos tus productos y actualizamos el estado del pedido desde tu cuenta.</p><h2>Entrega</h2><p>Procura que haya una persona disponible para recibir el pedido y revisa que los datos de contacto estén actualizados.</p><div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Si necesitas confirmar un costo antes de comprar, contáctanos con tu código postal.</div>', 'bi-truck', 40, 1),
('cobertura-entregas', 'Cobertura de entregas', 'Consulta la disponibilidad de envío para tu código postal.', '<p>La cobertura se valida con el código postal que capturas al finalizar tu compra.</p><ul><li>Si existe una zona específica para tu municipio, se aplica ese costo.</li><li>Si no existe una zona municipal, se utiliza la tarifa general de tu estado.</li><li>Si el código postal no está registrado, se muestra la tarifa base configurada.</li></ul><p>Si tu zona no aparece o el resultado no coincide con tu domicilio, escríbenos antes de confirmar el pedido para revisarlo.</p>', 'bi-geo-alt', 50, 1),
('garantias-devoluciones', 'Garantías y devoluciones', 'Te orientamos si recibes un producto con algún inconveniente.', '<h2>Antes de solicitar ayuda</h2><p>Conserva el número de pedido, comprobante de compra, empaque y accesorios del producto.</p><h2>Producto dañado o incorrecto</h2><p>Contáctanos lo antes posible y envía fotografías o una descripción clara del problema. Revisaremos el caso y te indicaremos los siguientes pasos.</p><h2>Devoluciones</h2><p>Las solicitudes se revisan de acuerdo con el estado del producto, el motivo de la devolución y las condiciones aplicables a cada artículo. No envíes un producto por tu cuenta sin recibir instrucciones.</p>', 'bi-shield-check', 60, 1),
('facturacion', 'Facturación', 'Solicita orientación sobre tu comprobante de compra.', '<p>Para solicitar información de facturación, comparte tu número de pedido y los datos fiscales que deban aparecer en el comprobante.</p><p>Si ya realizaste una compra, puedes consultar el resumen desde <a href="{{base_url}}pedido/mis_facturas">Mis facturas</a>. Para una solicitud especial, utiliza el formulario de contacto.</p><div class="alert alert-warning"><i class="bi bi-receipt me-2"></i>Revisa cuidadosamente tus datos fiscales antes de enviarlos.</div>', 'bi-receipt', 70, 1),
('sucursales-horarios', 'Sucursales y horarios', 'Encuentra nuestros datos de atención y ubicación.', '<p>Consulta la dirección, teléfono y horario vigente en la sección de contacto. Si planeas visitarnos para recoger un producto, confirma previamente la existencia y disponibilidad.</p><h2>Atención</h2><p>Nuestro equipo puede ayudarte a validar productos, cobertura de entrega y disponibilidad antes de que acudas a la tienda.</p><a class="btn btn-primary" href="{{base_url}}contacto/index"><i class="bi bi-geo-alt me-1"></i> Ver datos de contacto</a>', 'bi-shop', 80, 1),
('terminos-condiciones', 'Términos y condiciones', 'Condiciones generales para el uso de la tienda y la compra de productos.', '<h2>Uso del sitio</h2><p>Al utilizar esta tienda aceptas proporcionar información correcta y utilizar la plataforma de forma responsable.</p><h2>Productos y precios</h2><p>Los precios, existencias, imágenes y características pueden actualizarse sin previo aviso. La disponibilidad se confirma al procesar el pedido.</p><h2>Pedidos y pagos</h2><p>Un pedido queda sujeto a validación de datos, existencia y confirmación del pago. Si surge una incidencia, nos pondremos en contacto contigo.</p><h2>Contacto</h2><p>Para aclaraciones sobre estos términos, utiliza el formulario de contacto de la tienda.</p>', 'bi-file-earmark-text', 90, 1),
('aviso-privacidad', 'Aviso de privacidad', 'Información sobre el uso de los datos que compartes con la tienda.', '<h2>Datos que recopilamos</h2><p>Podemos solicitar datos necesarios para crear tu cuenta, procesar pedidos, entregar productos y responder consultas.</p><h2>Uso de la información</h2><p>Utilizamos tus datos para operar la tienda, dar seguimiento a tus pedidos, atenderte y mejorar el servicio.</p><h2>Protección</h2><p>No compartas contraseñas ni datos bancarios por canales de contacto. Si tienes dudas sobre el tratamiento de tu información, comunícate con nosotros.</p>', 'bi-shield-lock', 100, 1)
ON DUPLICATE KEY UPDATE `slug` = `slug`;
