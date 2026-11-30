<?php
class CodigoPostal {
    private $db;

    public function __construct(){
        $this->db = Database::connect();
    }

    public function truncate(){
        return $this->db->query("TRUNCATE TABLE codigos_postales");
    }

    public function insert($data){
        $codigo_postal = $this->db->real_escape_string($data['codigo_postal'] ?? '');
        $asentamiento = $this->db->real_escape_string($data['asentamiento'] ?? '');
        $tipo_asentamiento = $this->db->real_escape_string($data['tipo_asentamiento'] ?? '');
        $municipio = $this->db->real_escape_string($data['municipio'] ?? '');
        $estado = $this->db->real_escape_string($data['estado'] ?? '');
        $ciudad = $this->db->real_escape_string($data['ciudad'] ?? '');
        $zona = $this->db->real_escape_string($data['zona'] ?? '');
        $clave_estado = $this->db->real_escape_string($data['clave_estado'] ?? '');
        $oficina = $this->db->real_escape_string($data['oficina'] ?? '');
        $clave_tipo_asentamiento = $this->db->real_escape_string($data['clave_tipo_asentamiento'] ?? '');
        $clave_municipio = $this->db->real_escape_string($data['clave_municipio'] ?? '');
        $id_asenta_cpcons = $this->db->real_escape_string($data['id_asenta_cpcons'] ?? '');
        $clave_ciudad = $this->db->real_escape_string($data['clave_ciudad'] ?? '');
        $hoja_origen = $this->db->real_escape_string($data['hoja_origen'] ?? '');

        $sql = "INSERT INTO codigos_postales
            (codigo_postal, asentamiento, tipo_asentamiento, municipio, estado, ciudad, zona, clave_estado, oficina, clave_tipo_asentamiento, clave_municipio, id_asenta_cpcons, clave_ciudad, hoja_origen)
            VALUES
            ('{$codigo_postal}', '{$asentamiento}', '{$tipo_asentamiento}', '{$municipio}', '{$estado}', '{$ciudad}', '{$zona}', '{$clave_estado}', '{$oficina}', '{$clave_tipo_asentamiento}', '{$clave_municipio}', '{$id_asenta_cpcons}', '{$clave_ciudad}', '{$hoja_origen}')";
        return $this->db->query($sql);
    }

    public function getByCP($cp){
        $cp = $this->db->real_escape_string($cp);
        $sql = "SELECT * FROM codigos_postales WHERE codigo_postal = '{$cp}' LIMIT 1";
        $res = $this->db->query($sql);
        $row = $res ? $res->fetch_object() : false;
        if($row && (empty($row->ciudad) || $row->ciudad === null) && !empty($row->municipio)){
            $row->ciudad = $row->municipio;
        }
        return $row;
    }

    public function getAsentamientosByCP($cp){
        $cp = $this->db->real_escape_string($cp);
        return $this->db->query("SELECT DISTINCT asentamiento FROM codigos_postales WHERE codigo_postal = '{$cp}' AND asentamiento <> '' ORDER BY asentamiento ASC");
    }

    public function getEstados(){
        return $this->db->query("SELECT DISTINCT estado FROM codigos_postales WHERE estado <> '' ORDER BY estado ASC");
    }

    public function getMunicipiosByEstado($estado){
        $estado = $this->db->real_escape_string($estado);
        $sql = "SELECT DISTINCT municipio FROM codigos_postales WHERE estado = '{$estado}' AND municipio <> '' ORDER BY municipio ASC";
        return $this->db->query($sql);
    }

    public function getCiudadesByEstadoMunicipio($estado, $municipio){
        $estado = $this->db->real_escape_string($estado);
        $municipio = $this->db->real_escape_string($municipio);
        $sql = "SELECT DISTINCT COALESCE(NULLIF(ciudad, ''), municipio) AS ciudad
                FROM codigos_postales
                WHERE estado = '{$estado}' AND municipio = '{$municipio}'
                ORDER BY ciudad ASC";
        return $this->db->query($sql);
    }

    public function getRecordsByFilters($estado = null, $municipio = null, $ciudad = null){
        $where = " WHERE 1=1 ";
        if(!empty($estado)){
            $estado = $this->db->real_escape_string($estado);
            $where .= " AND estado = '{$estado}' ";
        }
        if(!empty($municipio)){
            $municipio = $this->db->real_escape_string($municipio);
            $where .= " AND municipio = '{$municipio}' ";
        }
        if(!empty($ciudad)){
            $ciudad = $this->db->real_escape_string($ciudad);
            $where .= " AND ciudad = '{$ciudad}' ";
        }
        $sql = "SELECT * FROM codigos_postales {$where} ORDER BY asentamiento ASC";
        return $this->db->query($sql);
    }
}
