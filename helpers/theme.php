<?php

class TemaColores {
    // Estos valores reproducen la apariencia actual de la ferretería.
    public const DEFAULTS = [
        'tema_header_fondo' => '#171717',
        'tema_header_texto' => '#FFFFFF',
        'tema_nav_fondo' => '', // Vacío: continúa el fondo del encabezado.
        'tema_nav_texto' => '#FFFFFF',
        'tema_footer_fondo' => '#171717',
        'tema_footer_texto' => '#FFFFFF',
        'tema_boton_fondo' => '#FFC400',
        'tema_boton_texto' => '#171717',
        'tema_boton_secundario_fondo' => '#ED6A24',
        'tema_boton_secundario_texto' => '#FFFFFF',
        'tema_texto' => '#171717',
        'tema_fondo' => '#F4F4F1',
        'tema_acento' => '#FFC400',
        'tema_enlace' => '#2E5FA7',
    ];

    public static function validColor($color): bool {
        return is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/D', $color) === 1;
    }

    public static function fromConfig($config): array {
        $colors = self::DEFAULTS;
        foreach ($colors as $key => $default) {
            $value = $config->$key ?? null;
            if ($key === 'tema_nav_fondo' && $value === '') {
                $colors[$key] = '';
            } elseif (self::validColor($value)) {
                $colors[$key] = strtoupper($value);
            }
        }
        return $colors;
    }

    private static function rgb(string $color): string {
        return hexdec(substr($color, 1, 2)) . ', '
            . hexdec(substr($color, 3, 2)) . ', '
            . hexdec(substr($color, 5, 2));
    }

    private static function adjust(string $color, int $amount): string {
        $parts = [];
        for ($i = 1; $i <= 5; $i += 2) {
            $parts[] = str_pad(dechex(max(0, min(255, hexdec(substr($color, $i, 2)) + $amount))), 2, '0', STR_PAD_LEFT);
        }
        return '#' . strtoupper(implode('', $parts));
    }

    // Solo se generan valores validados; no se admite CSS arbitrario desde la base de datos.
    public static function css(array $colors): string {
        $colors = array_replace(self::DEFAULTS, array_intersect_key($colors, self::DEFAULTS));
        foreach ($colors as $key => $value) {
            if ($key !== 'tema_nav_fondo' || $value !== '') {
                if (!self::validColor($value)) {
                    $colors[$key] = self::DEFAULTS[$key];
                }
            }
        }

        $header = $colors['tema_header_fondo'];
        $headerMid = $header === self::DEFAULTS['tema_header_fondo'] ? '#202020' : self::adjust($header, 9);
        $headerEnd = $header === self::DEFAULTS['tema_header_fondo'] ? '#111111' : self::adjust($header, -6);
        $accent = $colors['tema_acento'];
        $variables = [
            '--theme-header-bg' => $header,
            '--theme-header-bg-mid' => $headerMid,
            '--theme-header-bg-end' => $headerEnd,
            '--theme-header-text' => $colors['tema_header_texto'],
            '--theme-header-text-rgb' => self::rgb($colors['tema_header_texto']),
            '--theme-nav-bg' => $colors['tema_nav_fondo'] === '' ? 'transparent' : $colors['tema_nav_fondo'],
            '--theme-nav-text' => $colors['tema_nav_texto'],
            '--theme-nav-text-rgb' => self::rgb($colors['tema_nav_texto']),
            '--theme-footer-bg' => $colors['tema_footer_fondo'],
            '--theme-footer-text' => $colors['tema_footer_texto'],
            '--theme-footer-text-rgb' => self::rgb($colors['tema_footer_texto']),
            '--theme-button-bg' => $colors['tema_boton_fondo'],
            '--theme-button-text' => $colors['tema_boton_texto'],
            '--theme-button-hover-bg' => $colors['tema_texto'],
            '--theme-button-hover-text' => $colors['tema_acento'],
            '--theme-button-secondary-bg' => $colors['tema_boton_secundario_fondo'],
            '--theme-button-secondary-hover-bg' => $colors['tema_boton_secundario_fondo'] === self::DEFAULTS['tema_boton_secundario_fondo'] ? '#C95216' : self::adjust($colors['tema_boton_secundario_fondo'], -30),
            '--theme-button-secondary-text' => $colors['tema_boton_secundario_texto'],
            '--theme-body-bg' => $colors['tema_fondo'],
            '--theme-body-text' => $colors['tema_texto'],
            '--theme-content-text' => $colors['tema_texto'] === self::DEFAULTS['tema_texto'] ? '#343434' : $colors['tema_texto'],
            '--theme-link' => $colors['tema_enlace'],
            '--theme-accent' => $accent,
            '--theme-accent-rgb' => self::rgb($accent),
            '--theme-accent-dark' => $accent === self::DEFAULTS['tema_acento'] ? '#D99F00' : self::adjust($accent, -30),
            '--theme-accent-readable' => $accent === self::DEFAULTS['tema_acento'] ? '#9A7000' : self::adjust($accent, -60),
            '--theme-accent-outline' => $accent === self::DEFAULTS['tema_acento'] ? '#8B6500' : self::adjust($accent, -70),
            '--ferreteria-black' => $colors['tema_texto'],
            '--ferreteria-light' => $colors['tema_fondo'],
            '--ferreteria-yellow' => $accent,
            '--ferreteria-yellow-dark' => $accent === self::DEFAULTS['tema_acento'] ? '#D99F00' : self::adjust($accent, -30),
            '--ferreteria-orange' => $colors['tema_boton_secundario_fondo'],
            '--ferreteria-blue' => $colors['tema_enlace'],
            '--bs-primary' => $accent,
            '--bs-primary-rgb' => self::rgb($accent),
            '--bs-warning' => $accent,
            '--bs-warning-rgb' => self::rgb($accent),
            '--bs-info' => $colors['tema_enlace'],
            '--bs-info-rgb' => self::rgb($colors['tema_enlace']),
            '--bs-dark' => $colors['tema_texto'],
            '--bs-dark-rgb' => self::rgb($colors['tema_texto']),
            '--bs-light' => $colors['tema_fondo'],
        ];

        $css = ':root {';
        foreach ($variables as $name => $value) {
            $css .= $name . ': ' . $value . ';';
        }
        return $css . '}';
    }
}
