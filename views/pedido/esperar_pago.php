<div class="col-12">
    <div class="card shadow-sm p-4 text-center">
        <?php if(in_array($pedido->estado, ['confirm', 'preparation', 'ready', 'sended', 'delivered'], true)): ?>
            <h1 class="h3 text-success">Pago confirmado</h1>
            <p>Tu pedido #<?=(int)$pedido->id?> fue recibido correctamente.</p>
        <?php elseif($pedido->estado === 'payment_review'): ?>
            <h1 class="h3">Pago recibido, pedido en revisión</h1>
            <p>Recibimos tu pago. Revisaremos las existencias o los datos del pedido antes de prepararlo.</p>
        <?php elseif($pedido->estado === 'payment_failed'): ?>
            <h1 class="h3 text-danger">No se completó el pago</h1>
            <p>Puedes volver al carrito y realizar otro intento.</p>
        <?php else: ?>
            <h1 class="h3">Estamos confirmando tu pago</h1>
            <p>Tu pedido #<?=(int)$pedido->id?> está registrado. La confirmación puede tardar unos momentos; también puedes consultarlo en Mis pedidos.</p>
            <script>setTimeout(function(){ window.location.reload(); }, 5000);</script>
        <?php endif; ?>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a class="btn btn-primary" href="<?=base_url?>pedido/detalle?id=<?=(int)$pedido->id?>">Ver pedido</a>
            <a class="btn btn-outline-secondary" href="<?=base_url?>pedido/mis_pedidos">Mis pedidos</a>
        </div>
    </div>
</div>
