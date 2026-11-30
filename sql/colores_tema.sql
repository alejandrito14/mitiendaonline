-- Inicializa la paleta predeterminada sin crear tablas ni columnas.
-- Se puede ejecutar más de una vez: solo agrega las claves que todavía no existen.
INSERT INTO `configuracion` (`nombre`, `valor`)
SELECT colores.`nombre`, colores.`valor`
FROM (
    SELECT 'tema_header_fondo' AS `nombre`, '#171717' AS `valor`
    UNION ALL SELECT 'tema_header_texto', '#FFFFFF'
    UNION ALL SELECT 'tema_nav_fondo', ''
    UNION ALL SELECT 'tema_nav_texto', '#FFFFFF'
    UNION ALL SELECT 'tema_footer_fondo', '#171717'
    UNION ALL SELECT 'tema_footer_texto', '#FFFFFF'
    UNION ALL SELECT 'tema_boton_fondo', '#FFC400'
    UNION ALL SELECT 'tema_boton_texto', '#171717'
    UNION ALL SELECT 'tema_boton_secundario_fondo', '#ED6A24'
    UNION ALL SELECT 'tema_boton_secundario_texto', '#FFFFFF'
    UNION ALL SELECT 'tema_texto', '#171717'
    UNION ALL SELECT 'tema_fondo', '#F4F4F1'
    UNION ALL SELECT 'tema_acento', '#FFC400'
    UNION ALL SELECT 'tema_enlace', '#2E5FA7'
) AS colores
WHERE NOT EXISTS (
    SELECT 1
    FROM `configuracion` AS existente
    WHERE existente.`nombre` = colores.`nombre`
);
