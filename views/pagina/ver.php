<?php
    $nombre_empresa = htmlspecialchars((string)($config->nombre_empresa ?? 'Tienda en línea'), ENT_QUOTES, 'UTF-8');
    $direccion = trim((string)($config->direccion ?? ''));
    $telefono = trim((string)($config->telefono ?? ''));
    $email = trim((string)($config->email ?? ''));
    $whatsapp_codigo = preg_replace('/[^0-9]/', '', (string)($config->whatsapp_codigo_pais ?? ''));
    $whatsapp_numero = preg_replace('/[^0-9]/', '', (string)($config->whatsapp_numero ?? ''));
    $whatsapp_activo = (string)($config->whatsapp_activo ?? '0') === '1'
        && preg_match('/^[0-9]{1,3}$/', $whatsapp_codigo)
        && preg_match('/^[0-9]{6,14}$/', $whatsapp_numero);
    $whatsapp_url = $whatsapp_activo ? 'https://wa.me/' . $whatsapp_codigo . $whatsapp_numero : '';
?>

<div class="content-page-layout py-3 py-lg-4">
    <div class="row g-4 justify-content-center">
        <main class="col-lg-8">
            <div class="card shadow-sm content-page-card">
                <div class="card-body p-4 p-lg-5">
                    <div class="content-page-kicker">Información para clientes</div>
                    <h1 class="mb-3">
                        <?php if(!empty($pagina->icono)): ?>
                            <i class="bi <?=htmlspecialchars($pagina->icono, ENT_QUOTES, 'UTF-8')?> text-warning me-2"></i>
                        <?php endif; ?>
                        <?=htmlspecialchars($pagina->titulo, ENT_QUOTES, 'UTF-8')?>
                    </h1>

                    <?php if(!empty($pagina->resumen)): ?>
                        <p class="lead text-muted mb-4"><?=htmlspecialchars($pagina->resumen, ENT_QUOTES, 'UTF-8')?></p>
                    <?php endif; ?>

                    <div class="content-page-body">
                        <?=$pagina->contenido?>
                    </div>
                </div>
            </div>
        </main>

        <aside class="col-lg-4">
            <div class="card shadow-sm content-help-card">
                <div class="card-body p-4">
                    <h2 class="h4 mb-3"><i class="bi bi-headset text-warning me-2"></i>¿Necesitas ayuda?</h2>
                    <p class="text-muted">Nuestro equipo puede orientarte antes o después de tu compra.</p>

                    <?php if($telefono !== ''): ?>
                        <p class="mb-2"><i class="bi bi-telephone me-2 text-warning"></i><?=htmlspecialchars($telefono, ENT_QUOTES, 'UTF-8')?></p>
                    <?php endif; ?>
                    <?php if($email !== ''): ?>
                        <p class="mb-2"><i class="bi bi-envelope me-2 text-warning"></i><?=htmlspecialchars($email, ENT_QUOTES, 'UTF-8')?></p>
                    <?php endif; ?>
                    <?php if($direccion !== ''): ?>
                        <p class="mb-3"><i class="bi bi-geo-alt me-2 text-warning"></i><?=htmlspecialchars($direccion, ENT_QUOTES, 'UTF-8')?></p>
                    <?php endif; ?>

                    <div class="d-grid gap-2">
                        <a href="<?=base_url?>contacto/index" class="btn btn-primary">
                            <i class="bi bi-chat-dots me-1"></i> Contactar
                        </a>
                        <?php if($whatsapp_url !== ''): ?>
                            <a href="<?=htmlspecialchars($whatsapp_url, ENT_QUOTES, 'UTF-8')?>" target="_blank" rel="noopener noreferrer" class="btn btn-success">
                                <i class="bi bi-whatsapp me-1"></i> Escribir por WhatsApp
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mt-4">
                <div class="card-body p-4">
                    <h2 class="h5">También puede interesarte</h2>
                    <div class="list-group list-group-flush">
                        <a href="<?=base_url?>contenido/como_comprar" class="list-group-item list-group-item-action px-0">Cómo comprar <i class="bi bi-arrow-right float-end"></i></a>
                        <a href="<?=base_url?>contenido/envios" class="list-group-item list-group-item-action px-0">Envíos y entregas <i class="bi bi-arrow-right float-end"></i></a>
                        <a href="<?=base_url?>contenido/garantias" class="list-group-item list-group-item-action px-0">Garantías y devoluciones <i class="bi bi-arrow-right float-end"></i></a>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
