# mitiendaonline

## Recuperación de contraseña

La recuperación usa PHPMailer por SMTP. El enlace contiene un token aleatorio de un solo uso; en la base de datos solo se guarda su hash y caduca en 30 minutos por defecto. La configuración guardada en la base de datos tiene prioridad sobre `config/mail.php` y las variables de entorno.

Instala las dependencias con:

```bash
composer install
```

Configura estas variables en el entorno de PHP/web server (puedes tomar `.env.example` como referencia):

```text
APP_BASE_URL=https://tu-dominio.com/
SMTP_HOST=smtp.tu-proveedor.com
SMTP_PORT=587
SMTP_USERNAME=tu-correo@tu-dominio.com
SMTP_PASSWORD=tu-clave-o-app-password
SMTP_ENCRYPTION=tls
MAIL_FROM_ADDRESS=tu-correo@tu-dominio.com
MAIL_FROM_NAME=Mi tienda online
RESET_TOKEN_TTL_MINUTES=30
```

También puedes copiar `config/mail.php.example` como `config/mail.php` y usar el formato de configuración de PHPMailer de este proyecto. Ese archivo está ignorado por Git y no debe subirse al repositorio. El campo `from_name` se reemplaza automáticamente por el valor `nombre_empresa` guardado en Configuración.

Para SMTP sobre SSL usa normalmente `SMTP_PORT=465` y `SMTP_ENCRYPTION=ssl`. En producción, `APP_BASE_URL` debe usar HTTPS.

## Estatus de categorías

Ejecuta una vez `sql/categorias_estatus.sql` en la base de datos. Las categorías existentes quedan activas. En Crear o Editar categoría se puede cambiar el estatus; las desactivadas se ocultan de los menús y de su página de categoría. Sus productos conservan su propio estatus y pueden seguir apareciendo en la tienda.

## Código de productos

Ejecuta una vez `sql/productos_codigo.sql` en la base de datos antes de usar el campo. El código es opcional y se captura al crear o editar un producto. En el detalle de un pedido solo lo ve el administrador; se muestra el código actual del producto, también en pedidos anteriores.

## Precios de mayoreo

Antes de utilizar esta función, ejecuta una vez `sql/precios_mayoreo.sql` en la base de datos de la tienda. La migración crea `productos_mayoreo` y agrega `precio_unitario` a `lineas_pedidos`; no modifica los precios de los productos existentes. Haz un respaldo antes de aplicar cambios al esquema.

En Crear o Editar producto, agrega opcionalmente niveles con cantidad mínima y precio por pieza. Las cantidades de todas las tallas de un producto se suman para alcanzar el nivel; el precio de la talla se conserva cuando es menor. Los precios no deben aumentar para niveles de mayor cantidad. Los cupones se aplican únicamente a líneas sin precio de mayoreo. El precio de cada línea se guarda al crear el pedido; para pedidos anteriores, cuyo precio histórico no se guardó, se sigue mostrando el precio actual del producto.

## Llaves de Stripe

Ejecuta `sql/stripe_configuracion.sql` en la base de datos para crear la tabla de configuración de Stripe. Después, en Configuración > Pagos, guarda la llave publicable y la llave secreta o restringida. Deben pertenecer a la misma cuenta y al mismo entorno (`test` o `live`). La llave secreta no se vuelve a mostrar en el formulario; deja un campo vacío para conservar su valor.

Las llaves de la tabla `stripe_configuracion` tienen prioridad sobre el antiguo archivo `config/stripe.php` y las variables de entorno `STRIPE_PUBLISHABLE_KEY` y `STRIPE_SECRET_KEY`. Si existe el archivo anterior, la tienda lo seguirá usando hasta guardar las llaves en la tabla; después se podrá eliminar el archivo de forma manual. Las llaves se guardan sin cifrar en la base de datos: restringe el acceso a la tabla y protege los respaldos.

## Confirmación de pagos de Stripe con webhook

Mientras se resuelve la configuración del webhook, la página de espera consulta directamente a Stripe desde el servidor y confirma el pedido cuando el PaymentIntent se encuentra pagado. Se comprueban el entorno, el importe, la moneda y la referencia antes de actualizarlo; los intentos duplicados no vuelven a descontar existencias. No es necesario tener configurado el secreto del webhook para iniciar pagos durante esta solución temporal. Si el cliente cierra la página antes de la confirmación, puede volver a Mis pedidos y pulsar «Revisar pago». La consulta utiliza las llaves actualmente configuradas, que deben corresponder a la misma cuenta y entorno del pago; no se ejecuta en segundo plano. Conserva o restablece el webhook para confirmar automáticamente los pagos cuando el cliente no regrese.

Instala las dependencias con `composer install` y ejecuta `sql/stripe_webhook.sql` y `sql/stripe_webhook_automatico.sql` después de las migraciones de precios de mayoreo, pagos y configuración de Stripe. Instala la tienda en su servidor público HTTPS. En Configuración > Pagos, guarda las llaves, indica la URL pública de la tienda y pulsa «Configurar webhook automáticamente». La tienda crea el destino para `payment_intent.succeeded` y `payment_intent.payment_failed` y guarda su secreto. Si el destino ya existe en Stripe, no se crea otro: guarda manualmente su secreto `whsec_` en la misma pantalla. Las llaves restringidas necesitan permisos para consultar y crear destinos de webhook.

Configura por separado cada entorno de prueba y producción. La tienda conserva los secretos anteriores para poder recibir eventos de pagos pendientes. Para pruebas locales usa Stripe CLI y guarda manualmente su secreto; la configuración automática requiere una URL pública HTTPS. La creación automática registra el destino, pero no sustituye una compra de prueba ni verifica que el servidor público reciba los eventos.

La tienda guarda el pedido antes de cobrar y el webhook valida la firma, el importe y la moneda. El inventario no se reserva mientras se paga: si no hay existencias al confirmar el pago, el pedido queda en revisión; el administrador puede confirmar el pedido después de reponerlas. Si hay una discrepancia en el pago, debe revisarse en Stripe antes de continuar. Al instalar la integración, realiza pruebas completas en modo de prueba antes de habilitar cobros reales. La cancelación del pedido en la tienda no realiza un reembolso automático en Stripe.

Un código HTTP 200 solo indica que el webhook recibió el evento. En la respuesta, `payment_confirmed` indica que se confirmó el pedido; `payment_review` indica que requiere revisión; `unknown_payment_intent` significa que el intento no está asociado a un pedido de esta tienda; e `ignored_event` indica que no se procesa ese tipo de evento. Los eventos de prueba generados desde Stripe pueden tener un PaymentIntent ficticio y no actualizan un pedido existente. Para comprobar el flujo, realiza una compra completa en modo de prueba y revisa la entrega de `payment_intent.succeeded` correspondiente al PaymentIntent del pedido. Si ya se entregó un evento del pago correcto antes de corregir la configuración o instalar los cambios, puedes reenviarlo desde Stripe. Los eventos desconocidos también quedan registrados en el log de PHP con sus identificadores.

## SMTP y avisos al administrador

Ejecuta `sql/smtp_pedidos.sql` y captura el servidor SMTP, puerto, usuario, contraseña, cifrado, remitente y correo del administrador en Configuración > Correo. Deja la contraseña vacía para conservar la actual; al cambiar el usuario, ingresa su contraseña. La contraseña se guarda sin cifrar en la base de datos y no se vuelve a mostrar en el formulario. Protege el acceso a la tabla y a los respaldos.

Se genera un aviso por pedido al registrar una compra por transferencia o cuando Stripe confirma el pago. El aviso se intenta enviar al terminar la petición. Si falla, queda pendiente y se puede reintentar en Configuración > Correo. Para reintentos automáticos sin depender de que lleguen pedidos nuevos, programa `scripts/procesar_notificaciones.php` mediante cron, por ejemplo cada minuto:

```cron
* * * * * APP_BASE_URL=https://tutienda.example/ /usr/bin/php /ruta/absoluta/mitiendaonline/scripts/procesar_notificaciones.php
```

Ajusta el dominio, la ruta de PHP y la ruta de la instalación a tu servidor. El proceso necesita acceso a la base de datos y a la configuración de la aplicación. El enlace incluido en el correo usa `APP_BASE_URL`. Si un proceso se interrumpe justo después de que el servidor SMTP acepte el correo y antes de registrar su resultado, el reintento podría generar un aviso duplicado.

## Movimientos de inventario

Antes de actualizar la aplicación, respalda la base de datos y pausa las ventas y los cambios de productos. En la base de la tienda, ejecuta `sql/inventario_movimientos.sql` y después despliega el código. El script conserva las existencias por talla y registra un saldo inicial; no reconstruye movimientos anteriores. Ejecutarlo de nuevo no agrega un saldo inicial a una talla que ya tenga movimientos.

Antes de instalar, comprueba que no haya variantes duplicadas, existencias negativas o diferencias entre el total del producto y la suma de sus tallas. Corrige las diferencias antes de crear el saldo inicial:

```sql
SELECT producto_id, talla, COUNT(*) AS variantes FROM productos_tallas GROUP BY producto_id, talla HAVING COUNT(*) > 1;
SELECT id, producto_id, talla, stock FROM productos_tallas WHERE stock < 0;
SELECT p.id, p.nombre, p.stock AS total_producto, COALESCE(SUM(pt.stock), 0) AS total_tallas
FROM productos p LEFT JOIN productos_tallas pt ON pt.producto_id = p.id
GROUP BY p.id, p.nombre, p.stock HAVING p.stock <> COALESCE(SUM(pt.stock), 0);
```

En **Cuenta → Movimientos de inventario**, el administrador puede registrar entradas, salidas y devoluciones aptas para venta, y consultar las últimas 200 coincidencias. El botón **Exportar a Excel** descarga todas las coincidencias de los filtros aplicados en un archivo `.xlsx` (requiere las extensiones PHP ZIP y XMLWriter). Las devoluciones requieren un pedido enviado o entregado y no pueden superar las unidades vendidas pendientes de devolución. Para modificar existencias de productos existentes, utiliza esta pantalla; el formulario del producto conserva la edición de precios. Las ventas por transferencia se descuentan al crear el pedido y las de Stripe al confirmarse el pago. Un pedido confirmado puede cancelarse una sola vez y restaura sus unidades; los estados posteriores no retroceden. Los pedidos confirmados anteriores a la instalación se restauran según sus líneas. La devolución física y el reembolso de dinero son procesos separados; la cancelación no reembolsa automáticamente en Stripe.
