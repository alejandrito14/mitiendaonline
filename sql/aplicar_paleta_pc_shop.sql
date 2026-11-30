-- Crea las claves de tema que falten y aplica la paleta PC SHOP Azul tecnológico.
-- Se puede ejecutar varias veces sin crear claves duplicadas.
START TRANSACTION;

INSERT INTO `configuracion` (`nombre`, `valor`)
SELECT paleta.`nombre`, paleta.`valor`
FROM (
    SELECT 'tema_header_fondo' AS `nombre`, '#202B65' AS `valor`
    UNION ALL SELECT 'tema_header_texto', '#FFFFFF'
    UNION ALL SELECT 'tema_nav_fondo', '#0B8FBE'
    UNION ALL SELECT 'tema_nav_texto', '#FFFFFF'
    UNION ALL SELECT 'tema_footer_fondo', '#1C234D'
    UNION ALL SELECT 'tema_footer_texto', '#FFFFFF'
    UNION ALL SELECT 'tema_boton_fondo', '#0879A4'
    UNION ALL SELECT 'tema_boton_texto', '#FFFFFF'
    UNION ALL SELECT 'tema_boton_secundario_fondo', '#563474'
    UNION ALL SELECT 'tema_boton_secundario_texto', '#FFFFFF'
    UNION ALL SELECT 'tema_texto', '#34343A'
    UNION ALL SELECT 'tema_fondo', '#F4F7FB'
    UNION ALL SELECT 'tema_acento', '#0B8FBE'
    UNION ALL SELECT 'tema_enlace', '#30368F'
) AS paleta
WHERE NOT EXISTS (
    SELECT 1
    FROM `configuracion` AS existente
    WHERE existente.`nombre` = paleta.`nombre`
);

UPDATE `configuracion`
SET `valor` = CASE `nombre`
    WHEN 'tema_header_fondo' THEN '#202B65'
    WHEN 'tema_header_texto' THEN '#FFFFFF'
    WHEN 'tema_nav_fondo' THEN '#0B8FBE'
    WHEN 'tema_nav_texto' THEN '#FFFFFF'
    WHEN 'tema_footer_fondo' THEN '#1C234D'
    WHEN 'tema_footer_texto' THEN '#FFFFFF'
    WHEN 'tema_boton_fondo' THEN '#0879A4'
    WHEN 'tema_boton_texto' THEN '#FFFFFF'
    WHEN 'tema_boton_secundario_fondo' THEN '#563474'
    WHEN 'tema_boton_secundario_texto' THEN '#FFFFFF'
    WHEN 'tema_texto' THEN '#34343A'
    WHEN 'tema_fondo' THEN '#F4F7FB'
    WHEN 'tema_acento' THEN '#0B8FBE'
    WHEN 'tema_enlace' THEN '#30368F'
    ELSE `valor`
END
WHERE `nombre` IN (
    'tema_header_fondo', 'tema_header_texto',
    'tema_nav_fondo', 'tema_nav_texto',
    'tema_footer_fondo', 'tema_footer_texto',
    'tema_boton_fondo', 'tema_boton_texto',
    'tema_boton_secundario_fondo', 'tema_boton_secundario_texto',
    'tema_texto', 'tema_fondo', 'tema_acento', 'tema_enlace'
);

COMMIT;

SELECT `nombre`, `valor`
FROM `configuracion`
WHERE `nombre` IN (
    'tema_header_fondo', 'tema_header_texto',
    'tema_nav_fondo', 'tema_nav_texto',
    'tema_footer_fondo', 'tema_footer_texto',
    'tema_boton_fondo', 'tema_boton_texto',
    'tema_boton_secundario_fondo', 'tema_boton_secundario_texto',
    'tema_texto', 'tema_fondo', 'tema_acento', 'tema_enlace'
)
ORDER BY `nombre`;
