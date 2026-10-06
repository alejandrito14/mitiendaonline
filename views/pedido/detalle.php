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
        width: 25%;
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

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Detalle del pedido #<?= $pedido->id ?></h1>
    <div>
        <a href="<?=base_url?>pedido/factura?id=<?=$pedido->id?>" target="_blank" class="btn btn-outline-dark me-2">
            <i class="bi bi-printer"></i> Resumen de compra
        </a>
        
        <?php if($pedido->estado == 'confirm'): ?>
            <a href="<?=base_url?>pedido/cancelar?id=<?=$pedido->id?>" class="btn btn-outline-danger" onclick="return confirm('¿Seguro que quieres cancelar? El stock se devolverá.');">
                <i class="bi bi-x-circle"></i> Cancelar Pedido
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($pedido)): ?>
    
    <?php if($pedido->estado != 'cancelled'): ?>
        <div class="card mb-4 border-0">
            <div class="card-body">
                <div class="tracking-track">
                    <?php 
                        $width = '0%';
                        if($pedido->estado == 'confirm') $width = '25%';
                        elseif($pedido->estado == 'preparation') $width = '50%';
                        elseif($pedido->estado == 'ready') $width = '75%';
                        elseif($pedido->estado == 'sended') $width = '100%';
                    ?>
                    <div class="tracking-bar" style="width: <?=$width?>;"></div>
                    
                    <div class="tracking-step <?=($pedido->estado == 'confirm' || $pedido->estado == 'preparation' || $pedido->estado == 'ready' || $pedido->estado == 'sended') ? 'active' : ''?>">
                        <span class="icon"><i class="bi bi-check"></i></span>
                        <span class="text">Confirmado</span>
                    </div>
                    <div class="tracking-step <?=($pedido->estado == 'preparation' || $pedido->estado == 'ready' || $pedido->estado == 'sended') ? 'active' : ''?>">
                        <span class="icon"><i class="bi bi-box-seam"></i></span>
                        <span class="text">Preparando</span>
                    </div>
                    <div class="tracking-step <?=($pedido->estado == 'ready' || $pedido->estado == 'sended') ? 'active' : ''?>">
                        <span class="icon"><i class="bi bi-truck"></i></span>
                        <span class="text">Listo envío</span>
                    </div>
                    <div class="tracking-step <?=($pedido->estado == 'sended') ? 'active' : ''?>">
                        <span class="icon"><i class="bi bi-house-door"></i></span>
                        <span class="text">Entregado</span>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-danger text-center mb-4">
            <h4><i class="bi bi-x-octagon-fill"></i> ESTE PEDIDO HA SIDO CANCELADO</h4>
        </div>
    <?php endif; ?>
    <?php if(isset($_SESSION['admin'])): ?>
        <div class="card mb-4 border-primary">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-gear-fill"></i> Gestión Administrativa
            </div>
            <div class="card-body">
                <form action="<?=base_url?>pedido/estado" method="POST" class="row g-3 align-items-center">
                    <input type="hidden" name="pedido_id" value="<?=$pedido->id?>">
                    <div class="col-auto">
                        <select name="estado" class="form-select">
                            <option value="confirm" <?=$pedido->estado == "confirm" ? 'selected' : '';?>>Pendiente</option>
                            <option value="preparation" <?=$pedido->estado == "preparation" ? 'selected' : '';?>>En preparación</option>
                            <option value="ready" <?=$pedido->estado == "ready" ? 'selected' : '';?>>Preparado para enviar</option>
                            <option value="sended" <?=$pedido->estado == "sended" ? 'selected' : '';?>>Enviado</option>
                            <option value="cancelled" <?=$pedido->estado == "cancelled" ? 'selected' : '';?>>Cancelado</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">Actualizar Estado</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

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

<?php endif; ?>
