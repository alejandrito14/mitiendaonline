<?php if(isset($_SESSION['identity'])): ?>
    <?php $stripeCustomerName = htmlspecialchars($_SESSION['identity']->nombre ?? '', ENT_QUOTES, 'UTF-8'); ?>
    <h1 class="mb-4 text-center">Finalizar Compra</h1>
    
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-dark text-white">
                    <i class="bi bi-truck"></i> Datos de Envío y Pago
                </div>
                <div class="card-body p-4">

                    <?php if(!empty($payment_error)): ?>
                        <div class="alert alert-danger" role="alert"><?=htmlspecialchars($payment_error, ENT_QUOTES, 'UTF-8')?></div>
                    <?php endif; ?>
                    
                    <?php $stats = Utils::statsCarrito(); ?>
                    
                    <form action="<?=base_url?>pedido/add" method="POST">
                        <input type="hidden" name="stripe_checkout_csrf" value="<?=htmlspecialchars($_SESSION['stripe_checkout_csrf'], ENT_QUOTES, 'UTF-8')?>">
                        
                        <h5 class="mb-3 border-bottom pb-2">Dirección de Entrega</h5>
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Código Postal</label>
                                <input type="text" name="codigo_postal" id="codigo_postal" class="form-control" placeholder="Ej: 29060" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" autocomplete="postal-code" required>
                                <div id="codigo_postal_estado" class="form-text" role="status" aria-live="polite">Escribe 5 dígitos para buscar estado, municipio y ciudad.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Estado</label>
                                <select name="provincia" id="provincia" class="form-select" required>
                                    <option value="">-- Selecciona --</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Municipio</label>
                                <select name="localidad" id="localidad" class="form-select" required>
                                    <option value="">-- Selecciona --</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Ciudad</label>
                                <select name="ciudad" id="ciudad" class="form-select" required>
                                    <option value="">-- Selecciona --</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Colonia / Asentamiento</label>
                                <select name="asentamiento" id="asentamiento" class="form-select">
                                    <option value="">-- Selecciona colonia --</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Dirección Completa</label>
                            <input type="text" name="direccion" class="form-control" placeholder="Av. Larco 123, Dpto 401" required>
                        </div>

                        <?php $envio_inicial = isset($config_envio->envio_base) ? (float)$config_envio->envio_base : 0; ?>
                        <div class="alert alert-secondary mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    Subtotal: <strong class="text-dark">$<?=number_format($stats['total_con_descuento'], 2)?></strong>
                                    <?php if($stats['descuento'] > 0): ?>
                                        <small class="text-muted ms-2 text-decoration-line-through">$<?=number_format($stats['total'], 2)?></small>
                                        <span class="badge bg-info text-dark ms-1">Cupón aplicado</span>
                                    <?php endif; ?>
                                </div>
                                <a href="<?=base_url?>carrito/index" class="text-decoration-none small">Volver al carrito</a>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-top pt-2">
                                <span>Costo de envío</span>
                                <strong id="envio-preview">$<?=number_format($envio_inicial, 2)?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="fs-5 fw-bold">Total a pagar</span>
                                <strong id="total-preview" class="fs-4 text-success">$<?=number_format($stats['total_con_descuento'] + $envio_inicial, 2)?></strong>
                            </div>
                        </div>

                        <h5 class="mb-3 border-bottom pb-2">Método de Pago</h5>
                        
                        <div class="payment-options mb-4">
                            <div class="form-check p-3 border rounded mb-2 bg-light">
                                <input class="form-check-input" type="radio" name="metodo_pago" id="pago_tarjeta" value="Tarjeta de Crédito/Débito" required>
                                <label class="form-check-label w-100 fw-bold" for="pago_tarjeta">
                                    <i class="bi bi-credit-card-2-front-fill text-primary"></i> Tarjeta de Crédito / Débito
                                    <small class="d-block text-muted fw-normal">Visa, Mastercard, Amex</small>
                                </label>
                            </div>

                            <div class="form-check p-3 border rounded bg-light">
                                <input class="form-check-input" type="radio" name="metodo_pago" id="pago_transferencia" value="Transferencia Bancaria" required>
                                <label class="form-check-label w-100 fw-bold" for="pago_transferencia">
                                    <i class="bi bi-bank text-primary"></i> Transferencia Bancaria
                                    <small class="d-block text-muted fw-normal">BCP, Interbank, BBVA</small>
                                </label>
                            </div>
                        </div>

                        <div id="stripe-box" class="mb-4" hidden>
                            <label class="form-label fw-bold">Datos de la tarjeta</label>
                            <div id="card-element" class="form-control p-3" style="min-height: 48px;"></div>
                            <div id="card-errors" class="text-danger small mt-2"></div>
                        </div>

                        <input type="hidden" name="stripe_payment_id" id="stripe_payment_id">
                        <input type="hidden" name="stripe_status" id="stripe_status">
                        <input type="hidden" name="stripe_amount" id="stripe_amount" value="<?=number_format($stats['total_con_descuento'] + $envio_inicial, 2, '.', '')?>">
                        <input type="hidden" name="stripe_currency" id="stripe_currency" value="<?=STRIPE_CURRENCY?>">
                        <input type="hidden" name="stripe_payment_method" id="stripe_payment_method" value="card">
                        <input type="hidden" name="stripe_brand" id="stripe_brand">
                        <input type="hidden" name="stripe_last4" id="stripe_last4">
                        <input type="hidden" name="stripe_meta" id="stripe_meta">

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg" id="pay-button">Confirmar y Pagar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="text-center mt-5">
        <h1 class="mb-4">Necesitas identificarte</h1>
        <p class="lead">Para tramitar el pedido debes iniciar sesión.</p>
        <a href="<?=base_url?>usuario/login" class="btn btn-primary">Ir al Login</a>
    </div>
<?php endif; ?>

<script src="https://js.stripe.com/v3/"></script>
<script>
(function () {
    const form = document.querySelector('form[action="<?=base_url?>pedido/add"]');
    if (!form) return;

    const stripeBox = document.getElementById('stripe-box');
    const tarjetaRadio = document.getElementById('pago_tarjeta');
    const transferenciaRadio = document.getElementById('pago_transferencia');
    const payButton = document.getElementById('pay-button');
    const cardErrors = document.getElementById('card-errors');
    const codigoPostal = document.getElementById('codigo_postal');
    const codigoPostalEstado = document.getElementById('codigo_postal_estado');
    const provincia = document.getElementById('provincia');
    const localidad = document.getElementById('localidad');
    const ciudad = document.getElementById('ciudad');
    const asentamiento = document.getElementById('asentamiento');
    const stripePaymentId = document.getElementById('stripe_payment_id');
    const stripeStatus = document.getElementById('stripe_status');
    const stripeMeta = document.getElementById('stripe_meta');
    const stripePaymentMethod = document.getElementById('stripe_payment_method');
    const stripeBrand = document.getElementById('stripe_brand');
    const stripeLast4 = document.getElementById('stripe_last4');
    const stripeAmount = document.getElementById('stripe_amount');
    const stripeCurrency = document.getElementById('stripe_currency');
    const envioPreview = document.getElementById('envio-preview');
    const totalPreview = document.getElementById('total-preview');
    const subtotalBase = <?=json_encode((float)$stats['total_con_descuento'])?>;
    const envioBase = <?=json_encode($envio_inicial)?>;

    function toggleStripeBox() {
        const isCard = tarjetaRadio && tarjetaRadio.checked;
        stripeBox.hidden = !isCard;
    }

    if (tarjetaRadio) tarjetaRadio.addEventListener('change', toggleStripeBox);
    if (transferenciaRadio) transferenciaRadio.addEventListener('change', toggleStripeBox);
    toggleStripeBox();

    function fillSelect(select, values, placeholder){
        select.innerHTML = '<option value="">' + placeholder + '</option>';
        values.forEach((value) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            select.appendChild(option);
        });
    }

    async function loadEstados(){
        const response = await fetch('<?=base_url?>codigopostal/estados', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        return await response.json();
    }

    async function loadMunicipios(estado){
        const response = await fetch('<?=base_url?>codigopostal/municipios?estado=' + encodeURIComponent(estado), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        return await response.json();
    }

    async function loadCiudades(estado, municipio){
        const response = await fetch('<?=base_url?>codigopostal/ciudades?estado=' + encodeURIComponent(estado) + '&municipio=' + encodeURIComponent(municipio), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        return await response.json();
    }

    async function lookupCP(cp){
        const response = await fetch('<?=base_url?>codigopostal/buscarCP?cp=' + encodeURIComponent(cp), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        return await response.json();
    }

    async function loadAsentamientos(cp){
        const response = await fetch('<?=base_url?>codigopostal/asentamientos?cp=' + encodeURIComponent(cp), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        return await response.json();
    }

    async function calcularEnvio(cp){
        const formData = new FormData();
        formData.append('codigo_postal', cp);

        const response = await fetch('<?=base_url?>pedido/calcularEnvioAjax', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });

        return await response.json();
    }

    async function initEstados(){
        const estados = await loadEstados();
        fillSelect(provincia, estados, '-- Selecciona --');
    }

    const estadosReady = initEstados().catch(() => {});
    let ultimoCP = '';
    let busquedaVersion = 0;
    let busquedaTimer;

    function mensajeCP(texto, error = false){
        codigoPostalEstado.textContent = texto;
        codigoPostalEstado.classList.toggle('text-danger', error);
    }

    async function buscarCodigoPostal(cp){
        if(cp.length !== 5 || cp === ultimoCP) return;
        ultimoCP = cp;
        const version = busquedaVersion;
        const vigente = () => version === busquedaVersion && codigoPostal.value === cp;
        mensajeCP('Buscando código postal...');

        try {
            const data = await lookupCP(cp);
            if(!vigente()) return;

            if(data && data.codigo_postal){
                await estadosReady;
                if(!provincia.options.length || provincia.options.length === 1){
                    await initEstados();
                }
                if(!vigente()) return;

                provincia.value = data.estado || '';
                const municipios = await loadMunicipios(data.estado);
                if(!vigente()) return;
                fillSelect(localidad, municipios, '-- Selecciona --');
                localidad.value = data.municipio || '';

                const ciudades = await loadCiudades(data.estado, data.municipio);
                if(!vigente()) return;
                fillSelect(ciudad, ciudades, '-- Selecciona --');
                ciudad.value = data.ciudad || '';
                const asentamientos = await loadAsentamientos(cp);
                if(!vigente()) return;
                fillSelect(asentamiento, asentamientos, '-- Selecciona colonia --');
                asentamiento.value = asentamientos.includes(data.asentamiento) ? data.asentamiento : '';
                mensajeCP('Código postal encontrado. Revisa tu colonia y dirección.');
            } else {
                mensajeCP('No encontramos ese código postal. Selecciona tu estado, municipio y ciudad.', true);
            }

            const envioData = await calcularEnvio(cp);
            if(vigente() && envioData && typeof envioData.costo_envio !== 'undefined'){
                envioPreview.textContent = '$' + Number(envioData.costo_envio).toFixed(2);
                totalPreview.textContent = '$' + Number(envioData.total).toFixed(2);
                stripeAmount.value = Number(envioData.total).toFixed(2);
            }
        } catch (error) {
            if(vigente()){
                ultimoCP = '';
                mensajeCP('No se pudo consultar el código postal. Intenta de nuevo.', true);
            }
            console.error('Error buscando CP', error);
        }
    }

    codigoPostal.addEventListener('input', function(){
        const cp = codigoPostal.value.replace(/\D/g, '').slice(0, 5);
        codigoPostal.value = cp;
        clearTimeout(busquedaTimer);
        busquedaVersion++;
        ultimoCP = '';
        fillSelect(localidad, [], '-- Selecciona --');
        fillSelect(ciudad, [], '-- Selecciona --');
        fillSelect(asentamiento, [], '-- Selecciona colonia --');
        provincia.value = '';
        envioPreview.textContent = '$' + Number(envioBase).toFixed(2);
        totalPreview.textContent = '$' + Number(subtotalBase + envioBase).toFixed(2);
        stripeAmount.value = Number(subtotalBase + envioBase).toFixed(2);
        mensajeCP(cp.length === 5 ? 'Buscando código postal...' : 'Escribe 5 dígitos para buscar estado, municipio y ciudad.');
        if(cp.length === 5){
            busquedaTimer = setTimeout(() => buscarCodigoPostal(cp), 250);
        }
    });

    codigoPostal.addEventListener('blur', function(){
        clearTimeout(busquedaTimer);
        buscarCodigoPostal(codigoPostal.value.trim());
    });

    provincia.addEventListener('change', async function(){
        const estado = provincia.value;
        fillSelect(localidad, [], '-- Selecciona --');
        fillSelect(ciudad, [], '-- Selecciona --');
        if(!estado) return;
        const municipios = await loadMunicipios(estado);
        fillSelect(localidad, municipios, '-- Selecciona --');
    });

    localidad.addEventListener('change', async function(){
        const estado = provincia.value;
        const municipio = localidad.value;
        fillSelect(ciudad, [], '-- Selecciona --');
        if(!estado || !municipio) return;
        const ciudades = await loadCiudades(estado, municipio);
        fillSelect(ciudad, ciudades, '-- Selecciona --');
    });

    let stripe = null;
    let card = null;
    try {
        const stripeKey = <?=json_encode(STRIPE_PUBLISHABLE_KEY)?>;
        if(typeof Stripe !== 'function' || !stripeKey){
            throw new Error('El pago con tarjeta no está disponible en este momento.');
        }
        stripe = Stripe(stripeKey);
        card = stripe.elements().create('card', {
            hidePostalCode: true,
            style: {
                base: {
                    fontSize: '16px',
                    color: '#212529',
                    '::placeholder': { color: '#6c757d' }
                }
            }
        });
        card.mount('#card-element');
        card.on('change', function(event) {
            cardErrors.textContent = event.error ? event.error.message : '';
        });
    } catch (error) {
        cardErrors.textContent = error.message;
    }

    form.addEventListener('submit', async function(event) {
        if (!tarjetaRadio || !tarjetaRadio.checked) {
            return;
        }

        event.preventDefault();
        if(!stripe || !card){
            cardErrors.textContent = 'El pago con tarjeta no está disponible en este momento.';
            return;
        }
        payButton.disabled = true;
        payButton.textContent = 'Procesando pago...';
        cardErrors.textContent = '';

        let pedidoEnProceso = null;
        let confirmacionIniciada = false;
        try {
            const intentResponse = await fetch('<?=base_url?>pedido/createPaymentIntent', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            });

            const intentText = await intentResponse.text();
            let intentData;
            try {
                intentData = JSON.parse(intentText);
            } catch (parseError) {
                throw new Error('El servidor no devolvió JSON válido. Revisa el endpoint createPaymentIntent.');
            }

            if (intentData.error) {
                throw new Error(intentData.error.message || intentData.error || 'No se pudo crear el intento de pago.');
            }

            envioPreview.textContent = '$' + Number(intentData.costo_envio).toFixed(2);
            totalPreview.textContent = '$' + Number(intentData.total).toFixed(2);
            stripeAmount.value = Number(intentData.total).toFixed(2);

            pedidoEnProceso = intentData.pedido_id;
            confirmacionIniciada = true;
            const result = await stripe.confirmCardPayment(intentData.client_secret, {
                payment_method: {
                    card: card,
                    billing_details: {
                        name: '<?=$stripeCustomerName?>'
                    }
                }
            });

            if (result.error) {
                // Solo ofrecemos otro intento si Stripe confirma que no se realizó el pago.
                if (result.error.payment_intent && result.error.payment_intent.status === 'requires_payment_method') {
                    confirmacionIniciada = false;
                }
                throw new Error(result.error.message);
            }

            if (result.paymentIntent && ['succeeded', 'processing'].includes(result.paymentIntent.status)) {
                window.location.href = '<?=base_url?>pedido/esperarPago?id=' + encodeURIComponent(intentData.pedido_id);
                return;
            }

            throw new Error('El pago no pudo completarse.');
        } catch (error) {
            if (confirmacionIniciada && pedidoEnProceso) {
                window.location.href = '<?=base_url?>pedido/esperarPago?id=' + encodeURIComponent(pedidoEnProceso);
                return;
            }
            cardErrors.textContent = error.message || 'Ocurrió un error procesando la tarjeta.';
            payButton.disabled = false;
            payButton.textContent = 'Confirmar y Pagar';
        }
    });
})();
</script>
