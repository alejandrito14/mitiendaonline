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
            <p>Para intentar nuevamente, agrega los productos al carrito.</p>
        <?php else: ?>
            <h1 class="h3">Estamos confirmando tu pago</h1>
            <p>Tu pedido #<?=(int)$pedido->id?> está registrado. La confirmación puede tardar unos momentos; también puedes consultarlo en Mis pedidos.</p>
        <?php endif; ?>
        <?php if(in_array($pedido->estado, ['pending_payment', 'payment_failed'], true)): ?>
            <p id="estado-consulta-pago" class="text-muted small">Estamos consultando el estado del pago.</p>
            <script>
            (function () {
                const datos = new URLSearchParams({pedido_id: <?=json_encode((string)$pedido->id)?>, stripe_sync_csrf: <?=json_encode($_SESSION['stripe_sync_csrf'])?>});
                async function consultarPago() {
                    try {
                        const respuesta = await fetch(<?=json_encode(base_url . 'pedido/sincronizarPago')?>, {method: 'POST', body: datos, credentials: 'same-origin'});
                        const resultado = await respuesta.json();
                        if (respuesta.ok && ['payment_confirmed', 'payment_review', 'already_processed', 'reload'].includes(resultado.status)) {
                            window.location.reload(); return;
                        }
                        if (respuesta.ok && resultado.estado_pedido && resultado.estado_pedido !== <?=json_encode($pedido->estado)?>) {
                            window.location.reload(); return;
                        }
                        if (!respuesta.ok) document.getElementById('estado-consulta-pago').textContent = 'No pudimos consultar el pago. Volveremos a intentarlo.';
                    } catch (error) {
                        document.getElementById('estado-consulta-pago').textContent = 'No pudimos consultar el pago. Volveremos a intentarlo.';
                    }
                    setTimeout(consultarPago, 5000);
                }
                consultarPago();
            })();
            </script>
        <?php endif; ?>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a class="btn btn-primary" href="<?=base_url?>pedido/detalle?id=<?=(int)$pedido->id?>">Ver pedido</a>
            <a class="btn btn-outline-secondary" href="<?=base_url?>pedido/mis_pedidos">Mis pedidos</a>
        </div>
    </div>
</div>
