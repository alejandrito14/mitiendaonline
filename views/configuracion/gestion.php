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
                            <input type="file" name="logo" class="form-control">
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

        <div class="card shadow mt-4">
            <div class="card-header bg-primary text-white">Configuración de Envío</div>
            <div class="card-body p-4">
                <form action="<?=base_url?>configuracion/save" method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Envío gratis desde</label>
                            <input type="number" step="0.01" name="envio_gratis_desde" class="form-control" value="<?= isset($config_envio->envio_gratis_desde) ? $config_envio->envio_gratis_desde : '0.00' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Envío base</label>
                            <input type="number" step="0.01" name="envio_base" class="form-control" value="<?= isset($config_envio->envio_base) ? $config_envio->envio_base : '0.00' ?>">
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

<div class="card shadow mt-4">
    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
        <span>Gestión de Categorías</span>
        <a href="<?=base_url?>categoria/crear" class="btn btn-light btn-sm">
            <i class="bi bi-plus-circle"></i> Nueva categoría
        </a>
    </div>
    <div class="card-body p-4">
        <form action="<?=base_url?>configuracion/saveCategoria" method="POST" class="row g-2 mb-4">
            <div class="col-md-8">
                <label for="nueva_categoria" class="form-label">Nombre de la categoría</label>
                <input type="text" id="nueva_categoria" name="nombre" class="form-control" maxlength="100" placeholder="Ej: Pantalones, Accesorios..." required>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-save"></i> Crear categoría
                </button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Nombre</th>
                        <th class="text-center">Productos asignados</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(isset($categorias) && $categorias->num_rows > 0): ?>
                        <?php while($categoria = $categorias->fetch_object()): ?>
                            <?php
                                $categoria_id = (int)$categoria->id;
                                $productos_asignados = (int)$categoria->productos_asignados;
                                $form_editar_id = 'editar-categoria-' . $categoria_id;
                            ?>
                            <tr>
                                <td>
                                    <form id="<?=$form_editar_id?>" action="<?=base_url?>configuracion/editarCategoria" method="POST">
                                        <input type="hidden" name="id" value="<?=$categoria_id?>">
                                        <label class="visually-hidden" for="nombre-categoria-<?=$categoria_id?>">Nombre de la categoría</label>
                                        <input type="text" id="nombre-categoria-<?=$categoria_id?>" name="nombre" class="form-control" value="<?=htmlspecialchars($categoria->nombre, ENT_QUOTES, 'UTF-8')?>" maxlength="100" required>
                                    </form>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?=$productos_asignados > 0 ? 'bg-primary' : 'bg-secondary'?>">
                                        <?=$productos_asignados?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="submit" form="<?=$form_editar_id?>" class="btn btn-sm btn-primary" title="Guardar nombre">
                                        <i class="bi bi-pencil"></i> Editar
                                    </button>
                                    <form action="<?=base_url?>configuracion/eliminarCategoria" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta categoría? La eliminación solo será posible si no tiene productos asignados.');">
                                        <input type="hidden" name="id" value="<?=$categoria_id?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Eliminar categoría">
                                            <i class="bi bi-trash"></i> Eliminar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">No hay categorías registradas.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="form-text mt-3">
            Antes de eliminar se verifica que la categoría no tenga productos asignados.
        </div>
    </div>
</div>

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
                <input type="number" step="0.01" name="costo" class="form-control" value="0.00" required>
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
