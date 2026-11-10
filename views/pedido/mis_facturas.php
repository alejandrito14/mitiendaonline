<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Mis Facturas</h1>
    <a href="<?=base_url?>pedido/mis_pedidos" class="btn btn-outline-primary">
        <i class="bi bi-bag-check"></i> Ver mis pedidos
    </a>
</div>

<div class="card shadow">
    <div class="card-body">
        <?php if(!$pedidos || $pedidos->num_rows === 0): ?>
            <div class="alert alert-info text-center mb-0">
                Todavía no tienes pedidos con comprobante disponible.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Pedido</th>
                            <th>Fecha</th>
                            <th>Método de pago</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($pedido = $pedidos->fetch_object()): ?>
                            <tr>
                                <td class="fw-bold">#<?= (int)$pedido->id ?></td>
                                <td><?=htmlspecialchars((string)$pedido->fecha, ENT_QUOTES, 'UTF-8')?></td>
                                <td><?=htmlspecialchars((string)$pedido->metodo_pago, ENT_QUOTES, 'UTF-8')?></td>
                                <td class="text-end fw-bold"><?=Utils::formatPrice((float)$pedido->coste + (float)$pedido->coste_envio)?></td>
                                <td class="text-end">
                                    <a href="<?=base_url?>pedido/factura?id=<?=(int)$pedido->id?>" target="_blank" class="btn btn-sm btn-primary">
                                        <i class="bi bi-receipt"></i> Ver factura
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
