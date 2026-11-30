<?php
    $tema_old = $_SESSION['tema_old'] ?? [];
    Utils::deleteSession('tema_old');
    foreach (TemaColores::DEFAULTS as $key => $default) {
        if (isset($tema_old[$key]) && TemaColores::validColor($tema_old[$key])) {
            $tema_colores[$key] = strtoupper($tema_old[$key]);
        }
    }
    $tema_nav_heredar = $tema_old !== []
        ? isset($tema_old['tema_nav_heredar'])
        : $tema_colores['tema_nav_fondo'] === '';
    $tema_campos = [
        'Encabezado' => [
            'tema_header_fondo' => 'Fondo',
            'tema_header_texto' => 'Texto e íconos',
        ],
        'Barra de navegación' => [
            'tema_nav_fondo' => 'Fondo',
            'tema_nav_texto' => 'Texto',
        ],
        'Pie de página' => [
            'tema_footer_fondo' => 'Fondo',
            'tema_footer_texto' => 'Texto',
        ],
        'Botones' => [
            'tema_boton_fondo' => 'Botón principal: fondo',
            'tema_boton_texto' => 'Botón principal: texto',
            'tema_boton_secundario_fondo' => 'Botón secundario: fondo',
            'tema_boton_secundario_texto' => 'Botón secundario: texto',
        ],
        'Contenido' => [
            'tema_fondo' => 'Fondo de página',
            'tema_texto' => 'Texto general',
            'tema_acento' => 'Color de acento',
            'tema_enlace' => 'Enlaces',
        ],
    ];
?>
<section id="apariencia-contenido" class="card shadow mb-4">
    <div class="card-header bg-dark text-white">Apariencia de la tienda</div>
    <div class="card-body p-4">
        <p class="text-muted">Los colores actuales son los originales. Puedes probar otra paleta aquí antes de guardarla; la estructura de la tienda se conserva.</p>
        <div class="row g-4">
            <div class="col-lg-7">
                <form action="<?=base_url?>configuracion/saveTema" method="POST" id="theme-form">
                    <input type="hidden" name="tema_csrf" value="<?=htmlspecialchars($_SESSION['tema_csrf'], ENT_QUOTES, 'UTF-8')?>">
                    <?php foreach ($tema_campos as $grupo => $campos): ?>
                        <fieldset class="theme-fieldset mb-4">
                            <legend class="fs-6 fw-bold mb-3"><?=htmlspecialchars($grupo, ENT_QUOTES, 'UTF-8')?></legend>
                            <div class="row g-3">
                                <?php foreach ($campos as $key => $label): ?>
                                    <?php $value = $tema_colores[$key] !== '' ? $tema_colores[$key] : $tema_colores['tema_header_fondo']; ?>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="<?=$key?>"><?=htmlspecialchars($label, ENT_QUOTES, 'UTF-8')?></label>
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="color" class="form-control form-control-color theme-color-input" name="<?=$key?>" id="<?=$key?>" value="<?=htmlspecialchars($value, ENT_QUOTES, 'UTF-8')?>" data-theme-key="<?=$key?>" <?=$key === 'tema_nav_fondo' && $tema_nav_heredar ? 'disabled' : ''?>>
                                            <output class="theme-color-code" for="<?=$key?>"><?=htmlspecialchars($value, ENT_QUOTES, 'UTF-8')?></output>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($grupo === 'Barra de navegación'): ?>
                                <div class="form-check mt-3">
                                    <input class="form-check-input" type="checkbox" name="tema_nav_heredar" id="tema_nav_heredar" value="1" <?=$tema_nav_heredar ? 'checked' : ''?>>
                                    <label class="form-check-label" for="tema_nav_heredar">Usar el fondo del encabezado</label>
                                </div>
                            <?php endif; ?>
                        </fieldset>
                    <?php endforeach; ?>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar colores</button>
                        <button type="submit" name="restaurar_tema" value="1" class="btn btn-outline-secondary" formnovalidate>Restaurar colores originales</button>
                    </div>
                </form>
            </div>
            <div class="col-lg-5">
                <div class="theme-preview-sticky">
                    <h2 class="fs-6">Vista previa</h2>
                    <div class="theme-preview" id="theme-preview">
                        <div class="theme-preview-header fw-bold">Tienda <span aria-hidden="true">♡ ◉</span></div>
                        <div class="theme-preview-nav">Inicio &nbsp; Ofertas &nbsp; Contacto</div>
                        <div class="theme-preview-body">
                            <strong>Productos para ti</strong>
                            <p class="mb-3">Así se verán los textos y <span class="theme-preview-link">enlaces</span>.</p>
                            <button class="theme-preview-primary" type="button">Comprar</button>
                            <button class="theme-preview-secondary" type="button">Ver más</button>
                        </div>
                        <div class="theme-preview-footer">Información y contacto</div>
                    </div>
                    <p class="form-text mt-2 mb-0" id="theme-contrast-message" role="status"></p>
                </div>
            </div>
        </div>
    </div>
</section>
<script>
(() => {
    const form = document.getElementById('theme-form');
    const preview = document.getElementById('theme-preview');
    const inherit = document.getElementById('tema_nav_heredar');
    const navColor = document.getElementById('tema_nav_fondo');
    const message = document.getElementById('theme-contrast-message');
    if (!form || !preview) return;

    const value = key => form.elements[key].value;
    const luminance = hex => {
        const channels = [1, 3, 5].map(index => parseInt(hex.slice(index, index + 2), 16) / 255);
        const linear = channels.map(channel => channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4);
        return linear[0] * 0.2126 + linear[1] * 0.7152 + linear[2] * 0.0722;
    };
    const contrast = (a, b) => {
        const first = luminance(a);
        const second = luminance(b);
        return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05);
    };
    const render = () => {
        navColor.disabled = inherit.checked;
        if (inherit.checked) navColor.value = value('tema_header_fondo');
        const colors = {};
        form.querySelectorAll('.theme-color-input').forEach(input => {
            colors[input.name] = input.value;
            input.nextElementSibling.value = input.value.toUpperCase();
        });
        preview.style.setProperty('--preview-header-bg', colors.tema_header_fondo);
        preview.style.setProperty('--preview-header-text', colors.tema_header_texto);
        preview.style.setProperty('--preview-nav-bg', inherit.checked ? colors.tema_header_fondo : colors.tema_nav_fondo);
        preview.style.setProperty('--preview-nav-text', colors.tema_nav_texto);
        preview.style.setProperty('--preview-footer-bg', colors.tema_footer_fondo);
        preview.style.setProperty('--preview-footer-text', colors.tema_footer_texto);
        preview.style.setProperty('--preview-button-bg', colors.tema_boton_fondo);
        preview.style.setProperty('--preview-button-text', colors.tema_boton_texto);
        preview.style.setProperty('--preview-secondary-bg', colors.tema_boton_secundario_fondo);
        preview.style.setProperty('--preview-secondary-text', colors.tema_boton_secundario_texto);
        preview.style.setProperty('--preview-body-bg', colors.tema_fondo);
        preview.style.setProperty('--preview-body-text', colors.tema_texto);
        preview.style.setProperty('--preview-accent', colors.tema_acento);
        preview.style.setProperty('--preview-link', colors.tema_enlace);
        const pairs = [
            ['encabezado', colors.tema_header_texto, colors.tema_header_fondo],
            ['navegación', colors.tema_nav_texto, inherit.checked ? colors.tema_header_fondo : colors.tema_nav_fondo],
            ['pie de página', colors.tema_footer_texto, colors.tema_footer_fondo],
            ['contenido', colors.tema_texto, colors.tema_fondo],
            ['botón principal', colors.tema_boton_texto, colors.tema_boton_fondo],
            ['botón secundario', colors.tema_boton_secundario_texto, colors.tema_boton_secundario_fondo],
        ];
        const low = pairs.filter(([, text, background]) => contrast(text, background) < 3).map(([name]) => name);
        message.textContent = low.length ? 'Revisa el contraste en: ' + low.join(', ') + '.' : 'La combinación de colores se ve legible en la vista previa.';
        message.classList.toggle('text-danger', low.length > 0);
    };

    form.addEventListener('input', render);
    inherit.addEventListener('change', render);
    render();
})();
</script>
