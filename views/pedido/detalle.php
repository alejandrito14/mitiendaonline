<?php if (empty($_SESSION['pedido_csrf'])) $_SESSION['pedido_csrf'] = bin2hex(random_bytes(32)); ?>
<style>
    /* ESTILOS PARA LA LÍNEA DE TIEMPO (TRACKING) */
    .tracking-track {
        position: relative;
        background-color: #ddd;
        height: 5px;
        display: flex;
        margin-bottom: 50px;
        margin-top: 25px;
    }
    .tracking-step {
        flex-grow: 1;
        width: 20%;
        margin-top: -12px;
        text-align: center;
        position: relative;
    }
    .tracking-step .icon {
        display: inline-block;
        width: 30px;
        height: 30px;
        line-height: 30px;
        position: relative;
        border-radius: 100%;
        background: #ddd;
        color: #fff;
    }
    .tracking-step .text {
        display: block;
        margin-top: 7px;
        font-size: 12px;
        color: #999;
    }
    /* Estado Activo */
    .tracking-step.active .icon {
        background: #0d6efd; /* Azul Bootstrap */
    }
    .tracking-step.active .text {
        font-weight: bold;
        color: #000;
    }
    /* Barra de progreso */
    .tracking-bar {
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        background-color: #0d6efd;
        width: 0%;
        transition: width 0.5s;
    }
</style>

<?php if(isset($_SESSION['admin'])): ?>
    <div class="mb-3">
        <a href="<?=base_url?>pedido/gestion" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Regresar a pedidos
        </a>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Detalle del pedido #<?= $pedido->id ?></h1>
    <div>
        <a href="<?=base_url?>pedido/factura?id=<?=$pedido->id?>" target="_blank" class="btn btn-outline-dark me-2">
            <i class="bi bi-printer"></i> Resumen de compra
        </a>
        
        <?php if($pedido->estado == 'confirm'): ?>
            <form action="<?=base_url?>pedido/cancelar" method="post" class="d-inline" onsubmit="return confirm('¿Seguro que quieres cancelar? El stock se devolverá.');">
                <input type="hidden" name="id" value="<?=(int)$pedido->id?>">
                <input type="hidden" name="pedido_csrf" value="<?=htmlspecialchars($_SESSION['pedido_csrf'], ENT_QUOTES, 'UTF-8')?>">
                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Cancelar Pedido</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if(isset($_SESSION['admin']) && !empty($_SESSION['pedido_estado_success'])): ?>
    <div class="col-12"><div class="alert alert-success"><?=htmlspecialchars($_SESSION['pedido_estado_success'], ENT_QUOTES, 'UTF-8')?></div></div>
    <?php unset($_SESSION['pedido_estado_success']); ?>
<?php endif; ?>
<?php if(!empty($_SESSION['pedido_estado_error']) && (!isset($_SESSION['admin']) || in_array($pedido->estado, ['pending_payment', 'payment_failed', 'payment_review'], true))): ?>
    <div class="col-12"><div class="alert alert-danger"><?=htmlspecialchars($_SESSION['pedido_estado_error'], ENT_QUOTES, 'UTF-8')?></div></div>
    <?php unset($_SESSION['pedido_estado_error']); ?>
<?php endif; ?>

<?php if (isset($pedido)): ?>
    
    <?php if(in_array($pedido->estado, ['pending_payment', 'payment_failed', 'payment_review'], true)): ?>
        <div class="col-12 mb-4"><div class="alert alert-warning mb-0">
            <?php if($pedido->estado === 'pending_payment'): ?>Este pedido está pendiente de confirmación de pago.
            <?php elseif($pedido->estado === 'payment_failed'): ?>El pago no se completó. Para intentar nuevamente, agrega los productos al carrito.
            <?php else: ?>El pago se recibió, pero el pedido necesita revisión de existencias o datos antes de prepararse.
                <?php if(isset($_SESSION['admin']) && !empty($revision_pago)): ?>
                    <div class="mt-2"><strong>Motivo:</strong> <?=htmlspecialchars($revision_pago, ENT_QUOTES, 'UTF-8')?></div>
                    <?php if($revision_pago === 'No hay existencias suficientes para completar el pedido.'): ?>
                        <form action="<?=base_url?>pedido/resolverRevisionPago" method="POST" class="mt-3">
                            <input type="hidden" name="pedido_id" value="<?=(int)$pedido->id?>">
                            <input type="hidden" name="stripe_review_csrf" value="<?=htmlspecialchars($_SESSION['stripe_review_csrf'], ENT_QUOTES, 'UTF-8')?>">
                            <button class="btn btn-outline-dark" type="submit">Confirmar después de reponer stock</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div></div>
    <?php elseif($pedido->estado != 'cancelled'): ?>
        <div class="col-12 mb-4">
        <div class="card border-0">
            <div class="card-body">
                <div class="tracking-track">
                    <?php 
                        $width = '0%';
                        if($pedido->estado == 'confirm') $width = '20%';
                        elseif($pedido->estado == 'preparation') $width = '40%';
                        elseif($pedido->estado == 'ready') $width = '60%';
                        elseif($pedido->estado == 'sended') $width = '80%';
                        elseif($pedido->estado == 'delivered') $width = '100%';
                    ?>
                    <div class="tracking-bar" style="width: <?=$width?>;"></div>
                    
                    <div class="tracking-step <?=in_array($pedido->estado, ['confirm', 'preparation', 'ready', 'sended', 'delivered'], true) ? 'active' : ''?>">
                        <span class="icon"><i class="bi bi-check"></i></span>
                        <span class="text">Confirmado</span>
                    </div>
                    <div class="tracking-step <?=in_array($pedido->estado, ['preparation', 'ready', 'sended', 'delivered'], true) ? 'active' : ''?>">
                        <span class="icon"><i class="bi bi-box-seam"></i></span>
                        <span class="text">Preparando</span>
                    </div>
                    <div class="tracking-step <?=in_array($pedido->estado, ['ready', 'sended', 'delivered'], true) ? 'active' : ''?>">
                        <span class="icon"><i class="bi bi-truck"></i></span>
                        <span class="text">Listo para enviar</span>
                    </div>
                    <div class="tracking-step <?=in_array($pedido->estado, ['sended', 'delivered'], true) ? 'active' : ''?>">
                        <span class="icon"><i class="bi bi-truck"></i></span>
                        <span class="text">Enviado</span>
                    </div>
                    <div class="tracking-step <?=($pedido->estado == 'delivered') ? 'active' : ''?>">
                        <span class="icon"><i class="bi bi-house-door"></i></span>
                        <span class="text">Entregado</span>
                    </div>
                </div>
            </div>
        </div>
        </div>
    <?php else: ?>
        <div class="alert alert-danger text-center mb-4">
            <h4><i class="bi bi-x-octagon-fill"></i> ESTE PEDIDO HA SIDO CANCELADO</h4>
        </div>
    <?php endif; ?>
    <?php if(isset($_SESSION['admin']) && !in_array($pedido->estado, ['pending_payment', 'payment_failed', 'payment_review'], true)): ?>
        <div class="col-12 mb-4">
        <div class="card border-primary">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-gear-fill"></i> Gestión Administrativa
            </div>
            <div class="card-body">
                <?php if(!empty($_SESSION['pedido_estado_error'])): ?>
                    <div class="alert alert-danger" role="alert"><?=htmlspecialchars($_SESSION['pedido_estado_error'], ENT_QUOTES, 'UTF-8')?></div>
                    <?php unset($_SESSION['pedido_estado_error']); ?>
                <?php endif; ?>
                <form action="<?=base_url?>pedido/estado" method="POST" class="row g-3 align-items-end" id="pedido-estado-form">
                    <input type="hidden" name="pedido_id" value="<?=$pedido->id?>">
                    <input type="hidden" name="pedido_csrf" value="<?=htmlspecialchars($_SESSION['pedido_csrf'], ENT_QUOTES, 'UTF-8')?>">
                    <div class="col-md-4">
                        <label class="form-label" for="pedido-estado">Estado del pedido</label>
                        <select name="estado" id="pedido-estado" class="form-select">
                            <option value="confirm" <?=$pedido->estado == "confirm" ? 'selected' : '';?>>Pendiente</option>
                            <option value="preparation" <?=$pedido->estado == "preparation" ? 'selected' : '';?>>En preparación</option>
                            <option value="ready" <?=$pedido->estado == "ready" ? 'selected' : '';?>>Preparado para enviar</option>
                            <option value="sended" <?=$pedido->estado == "sended" ? 'selected' : '';?>>Enviado</option>
                            <option value="delivered" <?=$pedido->estado == "delivered" ? 'selected' : '';?>>Entregado</option>
                            <option value="cancelled" <?=$pedido->estado == "cancelled" ? 'selected' : '';?>>Cancelado</option>
                        </select>
                        <div class="form-text">Solo los pedidos confirmados pueden cancelarse; los estados no pueden retroceder.</div>
                    </div>
                    <div class="col-md-4" id="datos-rastreo" <?=in_array($pedido->estado, ['sended', 'delivered'], true) ? '' : 'hidden'?> >
                        <label class="form-label" for="paqueteria">Paquetería</label>
                        <input type="text" name="paqueteria" id="paqueteria" class="form-control" maxlength="100" value="<?=htmlspecialchars($pedido->paqueteria ?? '', ENT_QUOTES, 'UTF-8')?>" placeholder="Ej. Estafeta">
                    </div>
                    <div class="col-md-4" id="guia-rastreo" <?=in_array($pedido->estado, ['sended', 'delivered'], true) ? '' : 'hidden'?> >
                        <label class="form-label" for="numero-guia">Número de guía</label>
                        <input type="text" name="numero_guia" id="numero-guia" class="form-control" maxlength="100" value="<?=htmlspecialchars($pedido->numero_guia ?? '', ENT_QUOTES, 'UTF-8')?>" placeholder="Número de rastreo">
                    </div>
                    <div class="col-md-8" id="url-rastreo-container" <?=in_array($pedido->estado, ['sended', 'delivered'], true) ? '' : 'hidden'?> >
                        <label class="form-label" for="url-rastreo">Enlace de rastreo (opcional)</label>
                        <input type="url" name="url_rastreo" id="url-rastreo" class="form-control" maxlength="500" value="<?=htmlspecialchars($pedido->url_rastreo ?? '', ENT_QUOTES, 'UTF-8')?>" placeholder="https://...">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary">Actualizar Estado</button>
                    </div>
                </form>
            </div>
        </div>
        </div>
    <?php endif; ?>

    <?php if($historial_pedido === false && isset($_SESSION['admin'])): ?>
        <div class="alert alert-warning">El historial de movimientos no está disponible. Para activarlo, ejecuta la migración sql/pedidos_historial.sql.</div>
    <?php endif; ?>

    <?php if($historial_pedido && $historial_pedido->num_rows > 0): ?>
        <?php $etiquetas_estado_pedido = [
            'confirm' => 'Pendiente',
            'preparation' => 'En preparación',
            'ready' => 'Preparado para enviar',
            'sended' => 'Enviado',
            'delivered' => 'Entregado',
            'cancelled' => 'Cancelado'
        ]; ?>
        <div class="col-12 mb-4">
        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-clock-history me-1"></i> Historial de movimientos</div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <?php while($movimiento = $historial_pedido->fetch_object()): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between flex-wrap gap-2">
                                <strong>
                                    <?php if(empty($movimiento->estado_anterior)): ?>
                                        Pedido creado: <?=htmlspecialchars($etiquetas_estado_pedido[$movimiento->estado_nuevo] ?? $movimiento->estado_nuevo, ENT_QUOTES, 'UTF-8')?>
                                    <?php else: ?>
                                        <?=htmlspecialchars($etiquetas_estado_pedido[$movimiento->estado_anterior] ?? $movimiento->estado_anterior, ENT_QUOTES, 'UTF-8')?>
                                        <i class="bi bi-arrow-right mx-1"></i>
                                        <?=htmlspecialchars($etiquetas_estado_pedido[$movimiento->estado_nuevo] ?? $movimiento->estado_nuevo, ENT_QUOTES, 'UTF-8')?>
                                    <?php endif; ?>
                                </strong>
                                <time class="text-muted small" datetime="<?=htmlspecialchars($movimiento->fecha, ENT_QUOTES, 'UTF-8')?>"><?=htmlspecialchars(date('d/m/Y H:i', strtotime($movimiento->fecha)), ENT_QUOTES, 'UTF-8')?></time>
                            </div>
                            <?php if(!empty($movimiento->paqueteria) || !empty($movimiento->numero_guia)): ?>
                                <small class="text-muted">
                                    <?=htmlspecialchars($movimiento->paqueteria ?: 'Paquetería no especificada', ENT_QUOTES, 'UTF-8')?>
                                    <?php if(!empty($movimiento->numero_guia)): ?> · Guía <?=htmlspecialchars($movimiento->numero_guia, ENT_QUOTES, 'UTF-8')?><?php endif; ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        </div>
    <?php endif; ?>

    <?php if(isset($_SESSION['admin'])): ?>
    <div class="col-12 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <i class="bi bi-person-lines-fill"></i> Información de contacto
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><strong>Nombre:</strong> <?=htmlspecialchars(trim(($pedido->usuario_nombre ?? '') . ' ' . ($pedido->usuario_apellidos ?? '')) ?: 'No disponible', ENT_QUOTES, 'UTF-8')?></div>
                    <div class="col-md-4"><strong>Correo:</strong> <?=htmlspecialchars(trim($pedido->usuario_email ?? '') ?: 'No disponible', ENT_QUOTES, 'UTF-8')?></div>
                    <div class="col-md-4"><strong>Teléfono o celular:</strong> <?=htmlspecialchars(trim($pedido->usuario_telefono ?? '') ?: 'No disponible', ENT_QUOTES, 'UTF-8')?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="col-12">
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-dark text-white">
                    <i class="bi bi-truck"></i> Datos de envío
                </div>
                <div class="card-body">
                    <p><strong>Estado Actual:</strong> <?=strtoupper($pedido->estado)?></p>
                    
                    <p><strong>Método de Pago:</strong> <?=strtoupper($pedido->metodo_pago ?? 'No especificado')?></p>
                    
                    <hr>
                    <p><strong>Estado:</strong> <?= !empty($pedido->estado_envio) ? $pedido->estado_envio : $pedido->provincia ?></p>
                    <p><strong>Municipio:</strong> <?= !empty($pedido->municipio_envio) ? $pedido->municipio_envio : $pedido->localidad ?></p>
                    <p><strong>Ciudad:</strong> <?= !empty($pedido->ciudad_envio) ? $pedido->ciudad_envio : $pedido->localidad ?></p>
                    <p><strong>Código Postal:</strong> <?= !empty($pedido->codigo_postal) ? $pedido->codigo_postal : 'N/D' ?></p>
                    <p><strong>Colonia / Asentamiento:</strong> <?= !empty($pedido->asentamiento_envio) ? $pedido->asentamiento_envio : 'N/D' ?></p>
                    <p><strong>Dirección:</strong> <?= $pedido->direccion ?></p>
                    <?php if(!empty($pedido->paqueteria) || !empty($pedido->numero_guia)): ?>
                        <hr>
                        <h6>Rastreo del envío</h6>
                        <?php if(!empty($pedido->paqueteria)): ?><p><strong>Paquetería:</strong> <?=htmlspecialchars($pedido->paqueteria, ENT_QUOTES, 'UTF-8')?></p><?php endif; ?>
                        <?php if(!empty($pedido->numero_guia)): ?><p><strong>Número de guía:</strong> <?=htmlspecialchars($pedido->numero_guia, ENT_QUOTES, 'UTF-8')?></p><?php endif; ?>
                        <?php if(!empty($pedido->url_rastreo) && filter_var($pedido->url_rastreo, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($pedido->url_rastreo, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)): ?>
                            <a href="<?=htmlspecialchars($pedido->url_rastreo, ENT_QUOTES, 'UTF-8')?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm">Rastrear envío</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8 mb-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-dark text-white">
                    <i class="bi bi-basket"></i> Resumen
                </div>
                <div class="card-body">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Imagen</th>
                                <th>Nombre</th>
                                <?php if(isset($_SESSION['admin'])): ?><th>Código</th><?php endif; ?>
                                <th>Precio</th>
                                <th>Unidades</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($producto = $productos->fetch_object()): ?>
                                <tr>
                                    <td class="text-center" style="width: 80px;">
                                        <img src="<?=Utils::showImage($producto->imagen)?>" class="img-fluid rounded" width="50">
                                    </td>
                                    <td>
                                        <a href="<?= base_url ?>producto/ver?id=<?= $producto->id ?>" class="text-decoration-none text-dark">
                                            <?= $producto->nombre ?>
                                        </a>
                                        <?php if(isset($producto->talla) && $producto->talla != 'Única'): ?>
                                            <br><span class="badge bg-secondary text-light mt-1">Talla: <?=$producto->talla?></span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if(isset($_SESSION['admin'])): ?>
                                        <td><?=htmlspecialchars((string)($producto->codigo ?? ''), ENT_QUOTES, 'UTF-8')?></td>
                                    <?php endif; ?>
                                    
                                    <td><?=Utils::formatPrice($producto->precio)?></td>
                                    
                                    <td><?= $producto->unidades ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    
                    <div class="text-end mt-3">
                        <div class="d-flex justify-content-between mb-2 text-muted">
                            <span>Subtotal:</span>
                            <span><?=Utils::formatPrice($pedido->coste)?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 text-muted">
                            <span>Envío:</span>
                            <span><?=Utils::formatPrice($pedido->coste_envio)?></span>
                        </div>
                        <div class="d-flex justify-content-between mt-3 pt-2 border-top fw-bold text-success">
                            <span>Total:</span>
                            <span><?=Utils::formatPrice($pedido->coste + $pedido->coste_envio)?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>

<?php endif; ?>

<?php if(isset($_SESSION['admin'])): ?>
<script>
(function(){
    const estado = document.getElementById('pedido-estado');
    const form = document.getElementById('pedido-estado-form');
    const numeroGuia = document.getElementById('numero-guia');
    const camposRastreo = [
        document.getElementById('datos-rastreo'),
        document.getElementById('guia-rastreo'),
        document.getElementById('url-rastreo-container')
    ];
    if(!estado) return;
    function actualizarCamposRastreo(){
        const requiereRastreo = estado.value === 'sended' || estado.value === 'delivered';
        camposRastreo.forEach(campo => campo.hidden = !requiereRastreo);
    }
    form.addEventListener('submit', function(event){
        const requiereRastreo = estado.value === 'sended' || estado.value === 'delivered';
        if(requiereRastreo && numeroGuia.value.trim() === ''){
            const continuar = confirm('Este pedido no tiene número de guía. ¿Seguro que quieres cambiar su estado sin número de guía?');
            if(!continuar) event.preventDefault();
        }
    });
    estado.addEventListener('change', actualizarCamposRastreo);
    actualizarCamposRastreo();
})();
</script>
<?php endif; ?>
