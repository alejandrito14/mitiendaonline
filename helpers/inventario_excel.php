<?php

class InventarioExcel {
    // Celdas de texto inline: Excel no interpreta nombres u observaciones como fórmulas.
    public static function crear(iterable $filas): string {
        if (!class_exists('ZipArchive') || !class_exists('XMLWriter')) throw new RuntimeException('Se requieren las extensiones ZIP y XMLWriter.');
        $hoja = tempnam(sys_get_temp_dir(), 'inventario_xml_');
        $archivo = tempnam(sys_get_temp_dir(), 'inventario_xlsx_');
        if ($hoja === false || $archivo === false) {
            if ($hoja !== false) unlink($hoja);
            if ($archivo !== false) unlink($archivo);
            throw new RuntimeException('No se pudo crear el archivo temporal.');
        }
        $exito = false;
        try {
            $xml = new XMLWriter();
            if (!$xml->openURI($hoja)) throw new RuntimeException('No se pudo crear la hoja de cálculo.');
            $xml->startDocument('1.0', 'UTF-8', 'yes');
            $xml->startElement('worksheet');
            $xml->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $xml->startElement('sheetViews'); $xml->startElement('sheetView'); $xml->writeAttribute('workbookViewId', '0');
            $xml->startElement('pane'); $xml->writeAttribute('ySplit', '1'); $xml->writeAttribute('topLeftCell', 'A2'); $xml->writeAttribute('activePane', 'bottomLeft'); $xml->writeAttribute('state', 'frozen'); $xml->endElement();
            $xml->endElement(); $xml->endElement();
            $xml->startElement('cols');
            foreach ([[1,1,22],[2,2,35],[3,3,14],[4,4,30],[5,8,18],[9,9,22],[10,10,45]] as [$min, $max, $width]) {
                $xml->startElement('col'); $xml->writeAttribute('min', (string)$min); $xml->writeAttribute('max', (string)$max); $xml->writeAttribute('width', (string)$width); $xml->writeAttribute('customWidth', '1'); $xml->endElement();
            }
            $xml->endElement();
            $xml->startElement('sheetData');
            $encabezados = ['Fecha', 'Producto', 'Talla', 'Motivo', 'Cambio', 'Existencia anterior', 'Existencia nueva', 'Pedido', 'Usuario', 'Observaciones'];
            self::fila($xml, $encabezados, 1, true);
            $numero = 1;
            foreach ($filas as $fila) {
                if (++$numero > 1048576) throw new RuntimeException('El resultado supera el límite de filas de Excel; reduce el rango de fechas.');
                self::fila($xml, $fila, $numero, false);
            }
            $xml->endElement();
            $xml->startElement('autoFilter'); $xml->writeAttribute('ref', 'A1:J'.$numero); $xml->endElement();
            $xml->endElement(); $xml->endDocument(); $xml->flush(); unset($xml);

            $zip = new ZipArchive();
            if ($zip->open($archivo, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('No se pudo crear el archivo Excel.');
            $partes = [
                '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
                '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
                'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Inventario" sheetId="1" r:id="rId1"/></sheets></workbook>',
                'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
                'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            ];
            foreach ($partes as $nombre => $contenido) if (!$zip->addFromString($nombre, $contenido)) throw new RuntimeException('No se pudo escribir el archivo Excel.');
            if (!$zip->addFile($hoja, 'xl/worksheets/sheet1.xml') || !$zip->close()) throw new RuntimeException('No se pudo terminar el archivo Excel.');
            $exito = true;
            return $archivo;
        } finally {
            if (is_file($hoja)) unlink($hoja);
            if (!$exito && is_file($archivo)) unlink($archivo);
        }
    }

    private static function fila(XMLWriter $xml, array $valores, int $numero, bool $encabezado): void {
        $xml->startElement('row'); $xml->writeAttribute('r', (string)$numero);
        foreach ($valores as $indice => $valor) {
            $xml->startElement('c'); $xml->writeAttribute('r', chr(65 + $indice).$numero);
            if ($encabezado) $xml->writeAttribute('s', '1');
            if (!$encabezado && is_int($valor)) {
                $xml->writeElement('v', (string)$valor);
            } else {
                $texto = mb_convert_encoding((string)$valor, 'UTF-8', 'UTF-8');
                $texto = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $texto);
                $xml->writeAttribute('t', 'inlineStr'); $xml->startElement('is'); $xml->startElement('t'); $xml->writeAttribute('xml:space', 'preserve'); $xml->text($texto); $xml->endElement(); $xml->endElement();
            }
            $xml->endElement();
        }
        $xml->endElement();
    }
}
