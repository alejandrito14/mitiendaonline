# mitiendaonline

## Recuperación de contraseña

La recuperación usa PHPMailer por SMTP. El enlace contiene un token aleatorio de un solo uso; en la base de datos solo se guarda su hash y caduca en 30 minutos por defecto.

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
