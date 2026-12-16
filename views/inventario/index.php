<?php
$h = static function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$tipos = ['saldo_inicial'=>'Saldo inicial', 'venta'=>'Venta', 'cancelacion'=>'Cancelación', 'entrada'=>'Entrada', 'salida'=>'Salida', 'devolucion'=>'Devolución'];
?>
<div class="container py-4">
    <h1>Movimientos de inventario</h1>
    <p class="text-muted">Consulta los cambios de existencias por producto y talla.</p>
    <?php if ($mensaje): ?><div class="alert alert-<?=$h($mensaje[0])?>"><?=$h($mensaje[1])?></div><?php endif; ?>
    <div class="card mb-4"><div class="card-header fw-bold">Registrar entrada o salida</div><div class="card-body">
        <form method="post" action="<?=base_url?>inventario/registrar" class="row g-3">
            <input type="hidden" name="csrf" value="<?=$h($_SESSION['inventario_csrf'])?>">
            <div class="col-md-5"><label class="form-label" for="talla_id">Producto y talla</label><select class="form-select" id="talla_id" name="talla_id" required><option value="">Selecciona una variante</option><?php foreach ($variantes as $v): ?><option value="<?=$h($v['id'])?>"><?=$h($v['nombre'])?> — <?=$h($v['talla'])?> (<?=$h($v['stock'])?> disponibles)</option><?php endforeach; ?></select></div>
            <div class="col-md-2"><label class="form-label" for="cantidad">Cantidad</label><input class="form-control" id="cantidad" type="number" min="1" max="2147483647" name="cantidad" required></div>
            <div class="col-md-5"><label class="form-label" for="motivo">Motivo</label><select class="form-select" id="motivo" name="motivo" required><option value="">Selecciona un motivo</option><?php foreach ($motivos as $clave => $datos): ?><option value="<?=$h($clave)?>"><?=$datos[1] > 0 ? '+ ' : '− '?><?=$h($datos[0])?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="form-label" for="pedido_id">Pedido de devolución</label><input class="form-control" id="pedido_id" type="number" min="1" name="pedido_id"><div class="form-text">Solo para devolución de cliente.</div></div>
            <div class="col-md-9"><label class="form-label" for="observaciones">Observaciones</label><input class="form-control" id="observaciones" name="observaciones" maxlength="255"><div class="form-text">Obligatorias al seleccionar otra entrada u otra salida. Una devolución suma artículos recibidos aptos para la venta; el reembolso se gestiona por separado.</div></div>
            <div><button class="btn btn-primary" type="submit">Registrar movimiento</button></div>
        </form>
    </div></div>
    <div class="card mb-4"><div class="card-body"><form method="get" action="<?=base_url?>inventario/index" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">Producto</label><select name="producto" class="form-select"><option value="">Todos</option><?php foreach ($productos as $p): ?><option value="<?=$h($p['id'])?>" <?=$producto === (int)$p['id'] ? 'selected' : ''?>><?=$h($p['nombre'])?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Talla</label><select name="talla" class="form-select"><option value="">Todas</option><?php foreach ($tallas as $opcion): ?><option value="<?=$h($opcion)?>" <?=$talla === (string)$opcion ? 'selected' : ''?>><?=$h($opcion)?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Tipo</label><select name="tipo" class="form-select"><option value="">Todos</option><?php foreach ($tipos as $id => $nombre): ?><option value="<?=$h($id)?>" <?=$tipo === $id ? 'selected' : ''?>><?=$h($nombre)?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Desde</label><input class="form-control" type="date" name="desde" value="<?=$h($desde)?>"></div><div class="col-md-2"><label class="form-label">Hasta</label><input class="form-control" type="date" name="hasta" value="<?=$h($hasta)?>"></div><div class="col-md-2"><button class="btn btn-outline-primary">Filtrar</button></div>
    </form></div></div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <p class="small text-muted mb-0">Se muestran hasta 200 movimientos recientes. La exportación incluye todos los movimientos que coinciden con los filtros aplicados.</p>
        <a class="btn btn-success" href="<?=base_url?>inventario/exportar?<?=$h(http_build_query($filtros))?>"><i class="bi bi-file-earmark-excel"></i> Exportar a Excel</a>
    </div>
    <div class="table-responsive"><table class="table table-striped align-middle"><thead><tr><th>Fecha</th><th>Producto</th><th>Talla</th><th>Motivo</th><th>Cambio</th><th>Antes → después</th><th>Pedido</th><th>Usuario</th><th>Observaciones</th></tr></thead><tbody>
    <?php foreach ($movimientos as $m): ?><tr><td><?=$h($m['fecha'])?></td><td><?=$h($m['nombre'] ?? ('Producto #'.$m['producto_id']))?></td><td><?=$h($m['talla'])?></td><td><?=$h($m['motivo'])?></td><td><?=(int)$m['cantidad'] > 0 ? '+' : ''?><?=$h($m['cantidad'])?></td><td><?=$h($m['stock_anterior'])?> → <?=$h($m['stock_nuevo'])?></td><td><?php if ($m['pedido_id']): ?><a href="<?=base_url?>pedido/detalle?id=<?=(int)$m['pedido_id']?>">#<?=$h($m['pedido_id'])?></a><?php else: ?>—<?php endif; ?></td><td><?=$h($m['usuario'] ?? 'Sistema')?></td><td><?=$h($m['observaciones'])?></td></tr><?php endforeach; ?>
    <?php if (!$movimientos): ?><tr><td colspan="9" class="text-center">No hay movimientos para mostrar.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
