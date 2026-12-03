<div class="d-flex justify-content-between align-items-center mb-4">
    <?php if(isset($gestion)): ?>
        <h1>Gestionar Pedidos</h1>
        <a href="<?=base_url?>pedido/exportar" class="btn btn-success">
            <i class="bi bi-file-earmark-spreadsheet"></i> Exportar a Excel
        </a>
    <?php else: ?>
        <h1>Mis Pedidos</h1>
    <?php endif; ?>
</div>

<?php if(isset($gestion)): ?>
<div class="card mb-4 bg-light border-0">
    <div class="card-body">
        <form action="<?=base_url?>pedido/gestion" method="POST" class="row g-3">
            <div class="col-md-4">
                <label class="form-label small text-muted">Buscar por ID:</label>
                <div class="input-group">
                    <span class="input-group-text">#</span>
                    <input type="text" inputmode="numeric" data-numeric="integer" pattern="[0-9]+" name="busquedaId" class="form-control" placeholder="Ej: 5" value="<?=isset($_POST['busquedaId']) ? $_POST['busquedaId'] : ''?>">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Filtrar por Estado:</label>
                <select name="filtroEstado" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Ver Todos --</option>
                    <option value="confirm" <?= (isset($_POST['filtroEstado']) && $_POST['filtroEstado'] == 'confirm') ? 'selected' : '' ?>>Pendientes</option>
                    <option value="preparation" <?= (isset($_POST['filtroEstado']) && $_POST['filtroEstado'] == 'preparation') ? 'selected' : '' ?>>En Preparación</option>
                    <option value="ready" <?= (isset($_POST['filtroEstado']) && $_POST['filtroEstado'] == 'ready') ? 'selected' : '' ?>>Listos para enviar</option>
                    <option value="sended" <?= (isset($_POST['filtroEstado']) && $_POST['filtroEstado'] == 'sended') ? 'selected' : '' ?>>Enviados</option>
                    <option value="delivered" <?= (isset($_POST['filtroEstado']) && $_POST['filtroEstado'] == 'delivered') ? 'selected' : '' ?>>Entregados</option>
                    <option value="cancelled" <?= (isset($_POST['filtroEstado']) && $_POST['filtroEstado'] == 'cancelled') ? 'selected' : '' ?>>Cancelados</option>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <a href="<?=base_url?>pedido/gestion" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise"></i> Limpiar Filtros
                </a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card shadow">
    <div class="card-body">
        <?php if($pedidos->num_rows == 0): ?>
            <div class="alert alert-warning text-center m-0">No se encontraron pedidos.</div>
        <?php else: ?>
            <table class="table table-hover table-bordered text-center align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Nº Pedido</th>
                        <th>Coste</th> <th>Fecha</th>
                        <th>Estado</th>
                        <th>Ver</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($ped = $pedidos->fetch_object()): ?>
                        <tr>
                            <td>
                                <a href="<?=base_url?>pedido/detalle?id=<?=$ped->id?>" class="text-primary fw-bold">
                                    #<?=$ped->id?>
                                </a>
                            </td>
                            
                            <td class="fw-bold"><?=Utils::formatPrice($ped->coste)?></td>
                            
                            <td><?=$ped->fecha?></td>
                            <td>
                                <?php if($ped->estado == 'pending_payment'): ?>
                                    <span class="badge bg-warning text-dark">Pendiente de pago</span>
                                <?php elseif($ped->estado == 'payment_failed'): ?>
                                    <span class="badge bg-danger">Pago no completado</span>
                                <?php elseif($ped->estado == 'payment_review'): ?>
                                    <span class="badge bg-warning text-dark">Pago en revisión</span>
                                <?php elseif($ped->estado == 'confirm'): ?>
                                    <span class="badge bg-warning text-dark">Pendiente</span>
                                <?php elseif($ped->estado == 'preparation'): ?>
                                    <span class="badge bg-info text-dark">En preparación</span>
                                <?php elseif($ped->estado == 'ready'): ?>
                                    <span class="badge bg-primary">Preparado</span>
                                <?php elseif($ped->estado == 'sended'): ?>
                                    <span class="badge bg-success">Enviado</span>
                                <?php elseif($ped->estado == 'delivered'): ?>
                                    <span class="badge bg-success">Entregado</span>
                                <?php elseif($ped->estado == 'cancelled'): ?>
                                    <span class="badge bg-danger">Cancelado</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?=$ped->estado?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?=base_url?>pedido/detalle?id=<?=$ped->id?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> Detalle
                                </a>
                                <?php if(in_array($ped->estado, ['pending_payment', 'payment_failed'], true) && $ped->metodo_pago === 'Tarjeta de Crédito/Débito'): ?>
                                    <a href="<?=base_url?>pedido/esperarPago?id=<?=(int)$ped->id?>" class="btn btn-sm btn-outline-secondary">Revisar pago</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
