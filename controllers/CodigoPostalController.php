<?php
require_once 'models/CodigoPostal.php';

class CodigoPostalController {

    public function gestion(){
        Utils::isAdmin();
        require_once 'views/codigopostal/gestion.php';
    }

    public function estados(){
        header('Content-Type: application/json; charset=utf-8');
        $model = new CodigoPostal();
        $result = $model->getEstados();
        $items = [];
        if($result){
            while($row = $result->fetch_object()){
                $items[] = $row->estado;
            }
        }
        echo json_encode($items);
    }

    public function municipios(){
        header('Content-Type: application/json; charset=utf-8');
        $estado = $_GET['estado'] ?? '';
        $model = new CodigoPostal();
        $result = $model->getMunicipiosByEstado($estado);
        $items = [];
        if($result){
            while($row = $result->fetch_object()){
                $items[] = $row->municipio;
            }
        }
        echo json_encode($items);
    }

    public function ciudades(){
        header('Content-Type: application/json; charset=utf-8');
        $estado = $_GET['estado'] ?? '';
        $municipio = $_GET['municipio'] ?? '';
        $model = new CodigoPostal();
        $result = $model->getCiudadesByEstadoMunicipio($estado, $municipio);
        $items = [];
        if($result){
            while($row = $result->fetch_object()){
                $items[] = $row->ciudad;
            }
        }
        echo json_encode($items);
    }

    public function buscarCP(){
        header('Content-Type: application/json; charset=utf-8');
        $cp = $_GET['cp'] ?? '';
        $model = new CodigoPostal();
        $row = $model->getByCP($cp);
        echo json_encode($row ?: []);
    }

    public function asentamientos(){
        header('Content-Type: application/json; charset=utf-8');
        $cp = $_GET['cp'] ?? '';
        $model = new CodigoPostal();
        $result = $model->getAsentamientosByCP($cp);
        $items = [];
        if($result){
            while($row = $result->fetch_object()){
                $items[] = $row->asentamiento;
            }
        }
        echo json_encode($items);
    }

    public function importar(){
        Utils::isAdmin();

        try {
            if($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['archivo_cp'])){
                throw new Exception('No se recibió ningún archivo.');
            }

            $file = $_FILES['archivo_cp'];
            if($file['error'] !== UPLOAD_ERR_OK){
                throw new Exception('Error al subir el archivo.');
            }

            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if(!in_array($extension, ['xlsx', 'xls'])){
                throw new Exception('Sube un archivo .xlsx o .xls');
            }

            if($extension === 'xls'){
                throw new Exception('Tu archivo es .xls y este importador trabaja con .xlsx. Ábrelo y guárdalo como .xlsx para importarlo.');
            }

            $tmpFile = $file['tmp_name'];
            $parser = new SimpleXlsxReader($tmpFile);
            if(!$parser->isValid()){
                throw new Exception('No se pudo leer el Excel.');
            }

            $cpModel = new CodigoPostal();
            $cpModel->truncate();

            $inserted = 0;
            foreach($parser->getSheets() as $sheetName => $rows){
                if(empty($rows)) continue;

                $headers = array_map(function($value){
                    return $this->normalizeHeader($value);
                }, array_shift($rows));

                foreach($rows as $row){
                    if($this->isRowEmpty($row)) continue;

                    $assoc = [];
                    foreach($headers as $index => $header){
                        $assoc[$header] = isset($row[$index]) ? trim((string)$row[$index]) : '';
                    }

                    $data = [
                        'codigo_postal' => $assoc['d_codigo'] ?? $assoc['codigo_postal'] ?? '',
                        'asentamiento' => $assoc['d_asenta'] ?? '',
                        'tipo_asentamiento' => $assoc['d_tipo_asenta'] ?? '',
                        'municipio' => $assoc['d_mnpio'] ?? $assoc['d_municipio'] ?? '',
                        'estado' => $assoc['d_estado'] ?? '',
                        'ciudad' => $assoc['d_ciudad'] ?? '',
                        'zona' => $assoc['d_zona'] ?? '',
                        'clave_estado' => $assoc['c_estado'] ?? '',
                        'oficina' => $assoc['c_oficina'] ?? '',
                        'clave_tipo_asentamiento' => $assoc['c_tipo_asenta'] ?? '',
                        'clave_municipio' => $assoc['c_mnpio'] ?? '',
                        'id_asenta_cpcons' => $assoc['id_asenta_cpcons'] ?? '',
                        'clave_ciudad' => $assoc['c_cve_ciudad'] ?? '',
                        'hoja_origen' => $sheetName,
                    ];

                    if(!empty($data['codigo_postal'])){
                        if($cpModel->insert($data)){
                            $inserted++;
                        }
                    }
                }
            }

            $_SESSION['cp_import'] = 'complete';
            $_SESSION['cp_import_msg'] = "Importación lista: {$inserted} registros.";
            header("Location:".base_url."codigopostal/gestion");
        } catch (Throwable $e) {
            $_SESSION['cp_import'] = 'failed';
            $_SESSION['cp_import_msg'] = $e->getMessage();
            header("Location:".base_url."codigopostal/gestion");
        }
    }

    private function normalizeHeader($value){
        $value = trim((string)$value);
        return strtolower($value);
    }

    private function isRowEmpty($row){
        foreach($row as $cell){
            if(trim((string)$cell) !== ''){
                return false;
            }
        }
        return true;
    }
}

class SimpleXlsxReader {
    private $zip;
    private $sharedStrings = [];
    private $valid = false;
    private $sheets = [];

    public function __construct($filePath){
        if(!class_exists('ZipArchive')){
            return;
        }
        $this->zip = new ZipArchive();
        if($this->zip->open($filePath) === true){
            $this->valid = true;
            $this->loadSharedStrings();
            $this->loadSheets();
            $this->zip->close();
        }
    }

    public function isValid(){
        return $this->valid;
    }

    public function getSheets(){
        return $this->sheets;
    }

    private function loadSharedStrings(){
        $xml = $this->zip->getFromName('xl/sharedStrings.xml');
        if(!$xml) return;
        $dom = new DOMDocument();
        $dom->loadXML($xml);
        foreach($dom->getElementsByTagName('si') as $si){
            $text = '';
            foreach($si->getElementsByTagName('t') as $t){
                $text .= $t->nodeValue;
            }
            $this->sharedStrings[] = $text;
        }
    }

    private function loadSheets(){
        $workbookXml = $this->zip->getFromName('xl/workbook.xml');
        $relsXml = $this->zip->getFromName('xl/_rels/workbook.xml.rels');
        if(!$workbookXml || !$relsXml) return;

        $workbook = new DOMDocument();
        $workbook->loadXML($workbookXml);
        $rels = new DOMDocument();
        $rels->loadXML($relsXml);

        $relsMap = [];
        foreach($rels->getElementsByTagName('Relationship') as $rel){
            $relsMap[$rel->getAttribute('Id')] = 'xl/' . ltrim($rel->getAttribute('Target'), '/');
        }

        foreach($workbook->getElementsByTagName('sheet') as $sheet){
            $name = $sheet->getAttribute('name');
            $rid = $sheet->getAttribute('r:id');
            $path = $relsMap[$rid] ?? null;
            if(!$path) continue;
            $sheetXml = $this->zip->getFromName($path);
            if(!$sheetXml) continue;
            $this->sheets[$name] = $this->parseSheet($sheetXml);
        }
    }

    private function parseSheet($xml){
        $dom = new DOMDocument();
        $dom->loadXML($xml);
        $rows = [];

        foreach($dom->getElementsByTagName('row') as $rowNode){
            $row = [];
            foreach($rowNode->getElementsByTagName('c') as $cell){
                $ref = $cell->getAttribute('r');
                $colIndex = $this->columnIndexFromRef($ref);
                $type = $cell->getAttribute('t');
                $valueNode = $cell->getElementsByTagName('v')->item(0);
                $value = $valueNode ? $valueNode->nodeValue : '';
                if($type === 's' && isset($this->sharedStrings[(int)$value])){
                    $value = $this->sharedStrings[(int)$value];
                }
                $row[$colIndex] = $value;
            }
            if(!empty($row)){
                ksort($row);
                $rows[] = array_values($row);
            }
        }

        return $rows;
    }

    private function columnIndexFromRef($ref){
        preg_match('/([A-Z]+)(\d+)/', $ref, $matches);
        $letters = $matches[1] ?? 'A';
        $index = 0;
        for($i = 0; $i < strlen($letters); $i++){
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return $index - 1;
    }
}
