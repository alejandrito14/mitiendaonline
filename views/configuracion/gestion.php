<h1 class="mb-4">Configuración del Sistema</h1>

<?php if(isset($_SESSION['config_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?=htmlspecialchars($_SESSION['config_success'], ENT_QUOTES, 'UTF-8')?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php Utils::deleteSession('config_success'); ?>
<?php endif; ?>

<?php if(isset($_SESSION['config_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?=htmlspecialchars($_SESSION['config_error'], ENT_QUOTES, 'UTF-8')?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php Utils::deleteSession('config_error'); ?>
<?php endif; ?>

<?php
    $config_old = $_SESSION['config_old'] ?? [];
    Utils::deleteSession('config_old');
    $whatsapp_activo = array_key_exists('whatsapp_activo', $config_old)
        ? (int)$config_old['whatsapp_activo']
        : (int)($config->whatsapp_activo ?? 0);
    $whatsapp_codigo_pais = $config_old['whatsapp_codigo_pais'] ?? ($config->whatsapp_codigo_pais ?? '');
    $whatsapp_numero = $config_old['whatsapp_numero'] ?? ($config->whatsapp_numero ?? '');
?>

<nav id="config-tabs" class="nav nav-tabs config-tabs" role="tablist" aria-label="Secciones de configuración">
    <a class="nav-link active" id="tab-empresa-link" data-bs-toggle="tab" href="#empresa" role="tab" aria-controls="empresa" aria-selected="true"><i class="bi bi-shop me-1"></i> Empresa</a>
    <a class="nav-link" id="tab-apariencia-link" data-bs-toggle="tab" href="#apariencia" role="tab" aria-controls="apariencia" aria-selected="false"><i class="bi bi-palette me-1"></i> Apariencia</a>
    <a class="nav-link" id="tab-correo-link" data-bs-toggle="tab" href="#correo" role="tab" aria-controls="correo" aria-selected="false"><i class="bi bi-envelope me-1"></i> Correo</a>
    <a class="nav-link" id="tab-pagos-link" data-bs-toggle="tab" href="#pagos" role="tab" aria-controls="pagos" aria-selected="false"><i class="bi bi-credit-card me-1"></i> Pagos</a>
    <a class="nav-link" id="tab-envio-link" data-bs-toggle="tab" href="#envio" role="tab" aria-controls="envio" aria-selected="false"><i class="bi bi-truck me-1"></i> Envíos</a>
</nav>
<div class="tab-content config-tab-content" id="config-tab-content">
    <div class="tab-pane fade show active" id="empresa" role="tabpanel" aria-labelledby="tab-empresa-link" tabindex="0">
<div class="row">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-dark text-white">Datos de la Empresa (Facturación)</div>
            <div class="card-body p-4">
                
                <form action="<?=base_url?>configuracion/save" method="POST" enctype="multipart/form-data">
                    
                    <h5 class="text-primary mb-3">Ajustes Generales</h5>
                    <div class="mb-4 row">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Símbolo de Moneda</label>
                            <select name="moneda" class="form-select">
                                <option value="$" <?= $config->moneda == '$' ? 'selected' : '' ?>>Dólar Americano ($)</option>
                                <option value="S/." <?= $config->moneda == 'S/.' ? 'selected' : '' ?>>Sol Peruano (S/.)</option>
                                <option value="€" <?= $config->moneda == '€' ? 'selected' : '' ?>>Euro (€)</option>
                                <option value="MXN" <?= $config->moneda == 'MXN' ? 'selected' : '' ?>>Peso Mexicano (MXN)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Logo de la Empresa</label>
                            <input type="file" accept="image/jpeg,image/png,image/gif" data-preview-images name="logo" class="form-control">
                            <div class="mt-2" data-image-preview aria-live="polite"></div>
                            <?php if(!empty($config->logo)): ?>
                                <div class="mt-2">
                                    <img src="<?=base_url?>assets/img/logo/<?=$config->logo?>" height="50" class="border rounded p-1">
                                    <small class="text-muted d-block">Logo actual</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <hr>

                    <h5 class="text-primary mb-3">Información Legal y Contacto</h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Razón Social / Nombre de la Tienda</label>
                        <input type="text" name="nombre_empresa" class="form-control" value="<?=$config->nombre_empresa?>" required>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">RUC / NIT / CIF</label>
                            <input type="text" name="ruc" class="form-control" value="<?=$config->ruc?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" class="form-control" value="<?=$config->telefono?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico de Contacto</label>
                        <input type="email" name="email" class="form-control" value="<?=$config->email?>">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Dirección Fiscal</label>
                        <textarea name="direccion" class="form-control" rows="2"><?=$config->direccion?></textarea>
                    </div>

                    <hr>

                    <h5 class="text-success mb-3"><i class="bi bi-whatsapp"></i> WhatsApp para productos</h5>
                    <input type="hidden" name="whatsapp_form" value="1">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="whatsapp_activo" id="whatsapp_activo" value="1" <?= $whatsapp_activo ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="whatsapp_activo">Activar botón de WhatsApp en las fichas de productos</label>
                    </div>

                    <div id="whatsapp_config_fields" class="row g-3 border rounded p-3 bg-light">
                        <div class="col-md-4">
                            <label class="form-label">Código de país</label>
                            <div class="input-group">
                                <span class="input-group-text">+</span>
                                <input type="text" name="whatsapp_codigo_pais" class="form-control" value="<?=htmlspecialchars($whatsapp_codigo_pais, ENT_QUOTES, 'UTF-8')?>" inputmode="numeric" maxlength="3" pattern="[0-9]{1,3}" title="Usa de 1 a 3 dígitos, por ejemplo 52">
                            </div>
                            <div class="form-text">Ejemplo para México: 52</div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Celular de WhatsApp</label>
                            <input type="text" name="whatsapp_numero" class="form-control" value="<?=htmlspecialchars($whatsapp_numero, ENT_QUOTES, 'UTF-8')?>" inputmode="numeric" maxlength="14" pattern="[0-9]{6,14}" title="Escribe únicamente entre 6 y 14 dígitos">
                            <div class="form-text">Solo dígitos, sin +, espacios ni guiones. Ejemplo: 5512345678</div>
                        </div>
                    </div>

                    <div class="d-grid mt-3">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-save"></i> Guardar Configuración
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-light border-info">
            <div class="card-body">
                <h5 class="card-title text-info"><i class="bi bi-info-circle"></i> Información</h5>
                <p class="card-text small">
                    Estos datos aparecerán automáticamente en:
                </p>
                <ul class="small text-muted">
                    <li>Encabezado de las Facturas PDF.</li>
                    <li>Pie de página del sitio web.</li>
                    <li>Correos electrónicos enviados (futuro).</li>
                </ul>
                <hr>
                <p class="small">El logo debe ser formato PNG o JPG, preferiblemente de fondo transparente.</p>
            </div>
        </div>
    </div>
</div>


    </div>
    <div class="tab-pane fade" id="apariencia" role="tabpanel" aria-labelledby="tab-apariencia-link" tabindex="0">
        <?php require 'views/configuracion/tema.php'; ?>
    </div>
    <div class="tab-pane fade" id="correo" role="tabpanel" aria-labelledby="tab-correo-link" tabindex="0">
        <div class="row"><div class="col-md-8">
            <div class="card shadow mt-4">
                <div class="card-header bg-dark text-white">Correo SMTP y avisos de pedidos</div>
                <div class="card-body p-4">
                    <p class="text-muted">La tienda enviará avisos al administrador cuando se registre una transferencia o Stripe confirme un pago. Esta configuración también se usa para recuperar contraseñas.</p>
                    <form action="<?=base_url?>configuracion/saveSmtp" method="POST" autocomplete="off">
                        <input type="hidden" name="smtp_csrf" value="<?=htmlspecialchars($_SESSION['smtp_csrf'], ENT_QUOTES, 'UTF-8')?>">
                        <div class="row g-3">
                            <div class="col-md-8"><label class="form-label" for="smtp-host">Servidor SMTP</label><input class="form-control" id="smtp-host" name="smtp_host" type="text" value="<?=htmlspecialchars((string)$smtp_display['host'], ENT_QUOTES, 'UTF-8')?>" placeholder="smtp.ejemplo.com" required></div>
                            <div class="col-md-4"><label class="form-label" for="smtp-port">Puerto</label><input class="form-control" id="smtp-port" name="smtp_port" type="text" inputmode="numeric" data-numeric="integer" data-min="1" data-max="65535" pattern="[0-9]+" value="<?=htmlspecialchars((string)$smtp_display['port'], ENT_QUOTES, 'UTF-8')?>" required></div>
                            <div class="col-md-8"><label class="form-label" for="smtp-user">Usuario SMTP</label><input class="form-control" id="smtp-user" name="smtp_username" type="text" value="<?=htmlspecialchars((string)$smtp_display['username'], ENT_QUOTES, 'UTF-8')?>" autocomplete="off"></div>
                            <div class="col-md-4"><label class="form-label" for="smtp-encryption">Cifrado</label><select class="form-select" id="smtp-encryption" name="smtp_encryption"><option value="tls" <?=strtolower((string)$smtp_display['encryption']) === 'tls' ? 'selected' : ''?>>TLS / STARTTLS</option><option value="ssl" <?=in_array(strtolower((string)$smtp_display['encryption']), ['ssl', 'smtps'], true) ? 'selected' : ''?>>SSL / SMTPS</option></select></div>
                            <div class="col-12"><label class="form-label" for="smtp-password">Contraseña SMTP</label><input class="form-control" id="smtp-password" name="smtp_password" type="password" autocomplete="new-password"><div class="form-text"><?=$smtp_has_password ? 'Hay una contraseña guardada. Déjala vacía para conservarla.' : 'Ingresa la contraseña si tu servidor requiere autenticación.'?></div></div>
                            <div class="col-md-6"><label class="form-label" for="smtp-from">Correo remitente</label><input class="form-control" id="smtp-from" name="smtp_from" type="email" value="<?=htmlspecialchars((string)$smtp_display['from_email'], ENT_QUOTES, 'UTF-8')?>" required></div>
                            <div class="col-md-6"><label class="form-label" for="smtp-admin">Correo del administrador</label><input class="form-control" id="smtp-admin" name="smtp_admin" type="email" value="<?=htmlspecialchars((string)$smtp_display['admin_email'], ENT_QUOTES, 'UTF-8')?>" required><div class="form-text">Aquí llegarán los avisos de nuevos pedidos.</div></div>
                        </div>
                        <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-save"></i> Guardar correo</button>
                    </form>
                    <hr>
                    <form action="<?=base_url?>configuracion/reintentarAvisosPedido" method="POST">
                        <input type="hidden" name="smtp_csrf" value="<?=htmlspecialchars($_SESSION['smtp_csrf'], ENT_QUOTES, 'UTF-8')?>">
                        <button class="btn btn-outline-secondary" type="submit">Reintentar avisos pendientes</button>
                    </form>
                </div>
            </div>
        </div></div>
    </div>
    <div class="tab-pane fade" id="pagos" role="tabpanel" aria-labelledby="tab-pagos-link" tabindex="0">
        <div class="row"><div class="col-md-8">
            <div class="card shadow mt-4">
                <div class="card-header bg-dark text-white">Configuración de Stripe</div>
                <div class="card-body p-4">
                    <?php if($stripe_configured): ?>
                        <p class="text-success"><i class="bi bi-check-circle-fill"></i> Llaves configuradas: modo <?=htmlspecialchars($stripe_mode, ENT_QUOTES, 'UTF-8')?>.</p>
                    <?php else: ?>
                        <p class="text-muted">Aún no hay un par de llaves de Stripe válido configurado.</p>
                    <?php endif; ?>
                    <form action="<?=base_url?>configuracion/saveStripe" method="POST" autocomplete="off">
                        <input type="hidden" name="stripe_csrf" value="<?=htmlspecialchars($_SESSION['stripe_csrf'], ENT_QUOTES, 'UTF-8')?>">
                        <div class="mb-3">
                            <label class="form-label fw-bold" for="stripe-public">Llave publicable</label>
                            <input type="text" class="form-control" id="stripe-public" name="stripe_publishable_key" placeholder="pk_test_… o pk_live_…" autocomplete="off" spellcheck="false">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold" for="stripe-secret">Llave secreta o restringida</label>
                            <input type="password" class="form-control" id="stripe-secret" name="stripe_secret_key" placeholder="sk_test_… o sk_live_…" autocomplete="new-password" spellcheck="false">
                            <div class="form-text">La llave secreta no vuelve a mostrarse. Deja un campo vacío para conservar su valor actual.</div>
                        </div>
                        <p class="small text-muted">Las llaves deben pertenecer a la misma cuenta y al mismo entorno. Las llaves de producción permiten realizar cobros reales.</p>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Guardar llaves</button>
                    </form>
                    <hr>
                    <h5>Confirmación de pagos con webhook</h5>
                    <p class="small text-muted">La tienda puede crear el webhook en Stripe con las llaves guardadas. La dirección debe ser pública y el webhook debe estar instalado en el servidor.</p>
                    <form action="<?=base_url?>configuracion/crearStripeWebhook" method="POST" class="mb-4">
                        <input type="hidden" name="stripe_csrf" value="<?=htmlspecialchars($_SESSION['stripe_csrf'], ENT_QUOTES, 'UTF-8')?>">
                        <label class="form-label fw-bold" for="stripe-store-url">URL pública de la tienda</label>
                        <input type="url" class="form-control mb-2" id="stripe-store-url" name="stripe_store_url" value="<?=htmlspecialchars($_SESSION['stripe_store_url'] ?? (strpos(base_url, 'https://') === 0 ? base_url : ''), ENT_QUOTES, 'UTF-8')?>" placeholder="https://tutienda.com/" required>
                        <div class="form-text mb-3">Se usará esta dirección para crear /stripe/webhook en el entorno <?=htmlspecialchars($stripe_mode, ENT_QUOTES, 'UTF-8')?>.</div>
                        <button class="btn btn-primary" type="submit" <?=$stripe_configured ? '' : 'disabled'?>>Configurar webhook automáticamente</button>
                    </form>
                    <p class="small text-muted">Si ya creaste un webhook en Stripe, también puedes guardar su secreto de firma manualmente. Usa el correspondiente al mismo entorno de las llaves.</p>
                    <p class="small"><?=$stripe_webhook_configured ? 'Secreto configurado.' : 'Secreto aún no configurado.'?></p>
                    <form action="<?=base_url?>configuracion/saveStripeWebhook" method="POST" autocomplete="off">
                        <input type="hidden" name="stripe_csrf" value="<?=htmlspecialchars($_SESSION['stripe_csrf'], ENT_QUOTES, 'UTF-8')?>">
                        <label class="form-label fw-bold" for="stripe-webhook-secret">Secreto de firma del webhook</label>
                        <input type="password" class="form-control mb-3" id="stripe-webhook-secret" name="stripe_webhook_secret" placeholder="whsec_…" autocomplete="new-password" required>
                        <button class="btn btn-outline-primary" type="submit">Guardar secreto de firma</button>
                    </form>
                </div>
            </div>
        </div></div>
    </div>
    <div class="tab-pane fade" id="envio" role="tabpanel" aria-labelledby="tab-envio-link" tabindex="0">
        <div class="row"><div class="col-12">
        <div class="card shadow mt-4">
            <div class="card-header bg-dark text-white">Configuración de Envío</div>
            <div class="card-body p-4">
                <form action="<?=base_url?>configuracion/save" method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Envío gratis desde</label>
                            <input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" name="envio_gratis_desde" class="form-control" value="<?= isset($config_envio->envio_gratis_desde) ? $config_envio->envio_gratis_desde : '0.00' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Envío base</label>
                            <input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" name="envio_base" class="form-control" value="<?= isset($config_envio->envio_base) ? $config_envio->envio_base : '0.00' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Código Postal Origen</label>
                            <input type="text" name="codigo_postal_origen" class="form-control" value="<?= isset($config_envio->codigo_postal_origen) ? $config_envio->codigo_postal_origen : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Dirección Origen</label>
                            <input type="text" name="direccion_origen" class="form-control" value="<?= isset($config_envio->direccion_origen) ? $config_envio->direccion_origen : '' ?>">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="envio_activo" id="envio_activo" <?= !isset($config_envio) || !$config_envio || !isset($config_envio->activo) || $config_envio->activo ? 'checked' : '' ?>>
                                <label class="form-check-label" for="envio_activo">Habilitar cálculo de envío</label>
                            </div>
                        </div>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-truck"></i> Guardar Envío
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </div></div>
<div class="card shadow mt-4">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <span>Zonas de Envío</span>
    </div>
    <div class="card-body p-4">
        <form action="<?=base_url?>configuracion/saveZona" method="POST" class="row g-3 mb-4">
            <input type="hidden" name="id" value="">
            <div class="col-md-3">
                <label class="form-label">Nombre</label>
                <input type="text" name="nombre" class="form-control" placeholder="Ej: Chiapas" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Estado</label>
                <input type="text" name="estado_zona" class="form-control" placeholder="Ej: Chiapas" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Municipio</label>
                <input type="text" name="municipio_zona" class="form-control" placeholder="Opcional">
            </div>
            <div class="col-md-2">
                <label class="form-label">Costo</label>
                <input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" name="costo" class="form-control" value="0.00" required>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="zona_activa" id="zona_activa" checked>
                    <label class="form-check-label" for="zona_activa">Activa</label>
                </div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Guardar Zona</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Nombre</th>
                        <th>Estado</th>
                        <th>Municipio</th>
                        <th>Costo</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(isset($zonas) && $zonas->num_rows > 0): ?>
                        <?php while($zona = $zonas->fetch_object()): ?>
                            <tr>
                                <td><?=$zona->nombre?></td>
                                <td><?=$zona->estado?></td>
                                <td><?=!empty($zona->municipio) ? $zona->municipio : 'General'?></td>
                                <td>$<?=number_format($zona->costo, 2)?></td>
                                <td>
                                    <?php if($zona->activo): ?>
                                        <span class="badge bg-success">Activa</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?=base_url?>configuracion/deleteZona?id=<?=$zona->id?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar zona?');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No hay zonas configuradas.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
    </div>
</div>

<script>
    (function () {
        const activo = document.getElementById('whatsapp_activo');
        const campos = document.getElementById('whatsapp_config_fields');
        const codigo = document.querySelector('[name="whatsapp_codigo_pais"]');
        const numero = document.querySelector('[name="whatsapp_numero"]');

        function actualizarWhatsApp() {
            const habilitado = activo.checked;
            campos.classList.toggle('d-none', !habilitado);
            codigo.required = habilitado;
            numero.required = habilitado;
            codigo.disabled = !habilitado;
            numero.disabled = !habilitado;
        }

        activo.addEventListener('change', actualizarWhatsApp);
        actualizarWhatsApp();
    })();
</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const triggers = Array.from(document.querySelectorAll('#config-tabs [data-bs-toggle="tab"]'));
        const triggerForHash = triggers.find((trigger) => trigger.getAttribute('href') === window.location.hash);
        if (triggerForHash && window.bootstrap && window.bootstrap.Tab) {
            window.bootstrap.Tab.getOrCreateInstance(triggerForHash).show();
        }

        triggers.forEach((trigger) => {
            trigger.addEventListener('shown.bs.tab', function (event) {
                const target = event.target.getAttribute('href');
                if (target && window.location.hash !== target) {
                    window.history.replaceState(null, '', target);
                }
            });
        });
    });
</script>
