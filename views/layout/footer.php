<?php
    $footer_nombre = (string)($empresa_data->nombre_empresa ?? 'Tienda en línea');
    $footer_logo = (string)($empresa_data->logo ?? '');
    $footer_descripcion = (string)($empresa_data->footer_descripcion ?? 'Productos y soluciones para tus proyectos, con atención personalizada y opciones de entrega.');
    $footer_horario = (string)($empresa_data->horario_atencion ?? 'Lunes a sábado, de 9:00 a 18:00');
    $footer_email = trim((string)($empresa_data->email ?? ''));
    $footer_telefono = trim((string)($empresa_data->telefono ?? ''));
    $footer_direccion = trim((string)($empresa_data->direccion ?? ''));
    $footer_codigo_pais = preg_replace('/[^0-9]/', '', (string)($empresa_data->whatsapp_codigo_pais ?? ''));
    $footer_whatsapp = preg_replace('/[^0-9]/', '', (string)($empresa_data->whatsapp_numero ?? ''));
    $footer_whatsapp_activo = (string)($empresa_data->whatsapp_activo ?? '0') === '1'
        && preg_match('/^[0-9]{1,3}$/', $footer_codigo_pais)
        && preg_match('/^[0-9]{6,14}$/', $footer_whatsapp);
    $footer_whatsapp_url = $footer_whatsapp_activo ? 'https://wa.me/' . $footer_codigo_pais . $footer_whatsapp : '';
    $footer_sociales = [
        ['url' => $empresa_data->facebook_url ?? '', 'icono' => 'bi-facebook', 'nombre' => 'Facebook'],
        ['url' => $empresa_data->instagram_url ?? '', 'icono' => 'bi-instagram', 'nombre' => 'Instagram'],
        ['url' => $empresa_data->tiktok_url ?? '', 'icono' => 'bi-tiktok', 'nombre' => 'TikTok']
    ];
?>
</div>
</div>

<footer class="site-footer mt-5">
    <div class="container py-5">
        <div class="row g-5">
            <div class="col-lg-4">
                <a href="<?=base_url?>" class="footer-brand d-inline-flex align-items-center text-decoration-none mb-3">
                    <?php if($footer_logo !== ''): ?>
                        <img src="<?=base_url?>assets/img/logo/<?=htmlspecialchars($footer_logo, ENT_QUOTES, 'UTF-8')?>" alt="Logo de <?=htmlspecialchars($footer_nombre, ENT_QUOTES, 'UTF-8')?>" height="48" class="me-3">
                    <?php else: ?>
                        <i class="bi bi-shop-window me-3 fs-1"></i>
                    <?php endif; ?>
                    <span><?=htmlspecialchars($footer_nombre, ENT_QUOTES, 'UTF-8')?></span>
                </a>
                <p class="footer-description mb-4"><?=htmlspecialchars($footer_descripcion, ENT_QUOTES, 'UTF-8')?></p>

                <?php if($footer_whatsapp_url !== ''): ?>
                    <a href="<?=htmlspecialchars($footer_whatsapp_url, ENT_QUOTES, 'UTF-8')?>" target="_blank" rel="noopener noreferrer" class="footer-whatsapp d-inline-flex align-items-center text-decoration-none mb-3">
                        <i class="bi bi-whatsapp fs-3 me-3"></i>
                        <span><small>Asesoría por WhatsApp</small><strong>Escríbenos ahora</strong></span>
                    </a>
                <?php endif; ?>

                <?php if($footer_email !== ''): ?>
                    <a href="mailto:<?=htmlspecialchars($footer_email, ENT_QUOTES, 'UTF-8')?>" class="footer-contact d-block text-decoration-none mb-2">
                        <i class="bi bi-envelope me-2"></i><?=htmlspecialchars($footer_email, ENT_QUOTES, 'UTF-8')?>
                    </a>
                <?php endif; ?>
                <?php if($footer_telefono !== ''): ?>
                    <a href="tel:<?=htmlspecialchars(preg_replace('/[^0-9+]/', '', $footer_telefono), ENT_QUOTES, 'UTF-8')?>" class="footer-contact d-block text-decoration-none mb-2">
                        <i class="bi bi-telephone me-2"></i><?=htmlspecialchars($footer_telefono, ENT_QUOTES, 'UTF-8')?>
                    </a>
                <?php endif; ?>
                <?php if($footer_direccion !== ''): ?>
                    <div class="footer-contact mb-2"><i class="bi bi-geo-alt me-2"></i><?=htmlspecialchars($footer_direccion, ENT_QUOTES, 'UTF-8')?></div>
                <?php endif; ?>
                <div class="footer-contact mb-3"><i class="bi bi-clock me-2"></i><?=htmlspecialchars($footer_horario, ENT_QUOTES, 'UTF-8')?></div>

                <div class="footer-socials d-flex gap-2">
                    <?php foreach($footer_sociales as $social): ?>
                        <?php if(preg_match('/^https?:\/\//i', (string)$social['url'])): ?>
                            <a href="<?=htmlspecialchars($social['url'], ENT_QUOTES, 'UTF-8')?>" target="_blank" rel="noopener noreferrer" aria-label="<?=htmlspecialchars($social['nombre'], ENT_QUOTES, 'UTF-8')?>">
                                <i class="bi <?=htmlspecialchars($social['icono'], ENT_QUOTES, 'UTF-8')?>"></i>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-6 col-lg-2">
                <h2>Mi cuenta</h2>
                <a href="<?=base_url?>usuario/mis_datos">Mi cuenta</a>
                <a href="<?=base_url?>pedido/mis_pedidos">Mis pedidos</a>
                <a href="<?=base_url?>pedido/mis_facturas">Mis facturas</a>
                <a href="<?=base_url?>favorito/index">Favoritos</a>
            </div>

            <div class="col-6 col-lg-3">
                <h2>Comprar</h2>
                <a href="<?=base_url?>contenido/como_comprar">Cómo comprar</a>
                <a href="<?=base_url?>contenido/metodos_pago">Métodos de pago</a>
                <a href="<?=base_url?>contenido/envios">Envíos y entregas</a>
                <a href="<?=base_url?>contenido/cobertura">Cobertura de entregas</a>
                <a href="<?=base_url?>contenido/garantias">Garantías y devoluciones</a>
                <a href="<?=base_url?>contenido/facturacion">Facturación</a>
            </div>

            <div class="col-12 col-lg-3">
                <h2>Ayuda y empresa</h2>
                <a href="<?=base_url?>contenido/centro_ayuda">Centro de ayuda</a>
                <a href="<?=base_url?>contacto/index">Asesoría y contacto</a>
                <a href="<?=base_url?>contenido/sucursales">Sucursales y horarios</a>
                <a href="<?=base_url?>contenido/terminos">Términos y condiciones</a>
                <a href="<?=base_url?>contenido/privacidad">Aviso de privacidad</a>
            </div>
        </div>
    </div>
    <div class="site-footer-bottom text-center py-3">
        © <?=date('Y')?> <?=htmlspecialchars($footer_nombre, ENT_QUOTES, 'UTF-8')?>. Todos los derechos reservados.
    </div>
</footer>

    <div id="favorite-feedback" class="alert d-none position-fixed bottom-0 end-0 m-3 shadow" role="status" aria-live="polite" style="z-index: 1100; min-width: 260px;"></div>

    <script src="<?=base_url?>assets/js/numeric-inputs.js"></script>
    <script src="<?=base_url?>assets/js/image-preview.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    const favoriteFeedback = document.getElementById('favorite-feedback');
    let favoriteFeedbackTimeout;

    function showFavoriteFeedback(status) {
        const added = status === 'added';
        favoriteFeedback.textContent = added ? 'Se agregó a Mis favoritos' : 'Eliminaste de Mis favoritos';
        favoriteFeedback.classList.remove('d-none', 'alert-success', 'alert-warning');
        favoriteFeedback.classList.add(added ? 'alert-success' : 'alert-warning');
        favoriteFeedback.style.backgroundColor = added ? '#00a650' : '#0b3d91';
        favoriteFeedback.style.borderColor = added ? '#00a650' : '#0b3d91';
        favoriteFeedback.style.color = added ? '#1f2937' : '#fff';

        clearTimeout(favoriteFeedbackTimeout);
        favoriteFeedbackTimeout = setTimeout(() => favoriteFeedback.classList.add('d-none'), 3000);
    }

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('.js-fav-toggle');
        if (!button) return;

        event.preventDefault();

        try {
            const response = await fetch(button.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (!response.ok || !['added', 'removed'].includes(data.status)) {
                throw new Error('No se pudo actualizar el favorito.');
            }

            const favoriteCard = button.closest('.js-favorite-card');
            if (data.status === 'removed' && favoriteCard) {
                showFavoriteFeedback(data.status);
                favoriteCard.remove();
                const favoritesList = document.querySelector('.js-favorites-list');
                if (favoritesList && !favoritesList.querySelector('.js-favorite-card')) {
                    favoritesList.remove();
                    document.querySelector('.js-favorites-empty')?.classList.remove('d-none');
                }
                return;
            }

            const added = data.status === 'added';
            button.classList.toggle('btn-danger', added);
            button.classList.toggle('btn-outline-danger', !added);
            button.querySelector('i')?.classList.toggle('bi-heart-fill', added);
            button.querySelector('i')?.classList.toggle('bi-heart', !added);
            button.setAttribute('title', added ? 'Quitar de favoritos' : 'Añadir a favoritos');
            showFavoriteFeedback(data.status);
        } catch (error) {
            window.location = button.href;
        }
    });

    document.querySelectorAll('input[type="password"]').forEach((input) => {
        if (input.closest('.password-toggle')) return;

        const wrapper = document.createElement('div');
        wrapper.className = 'password-toggle';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);
        input.classList.add('pe-5');

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'password-toggle-button';
        toggle.setAttribute('aria-label', 'Mostrar contraseña');
        toggle.setAttribute('aria-pressed', 'false');
        toggle.innerHTML = '<i class="bi bi-eye" aria-hidden="true"></i>';
        wrapper.appendChild(toggle);

        toggle.addEventListener('click', () => {
            const mostrar = input.type === 'password';
            input.type = mostrar ? 'text' : 'password';
            toggle.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
            toggle.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
            toggle.querySelector('i').className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });
    </script>
</body>
</html>
