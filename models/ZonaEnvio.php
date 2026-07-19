<?php
class ZonaEnvio {
    private $db;

    public function __construct(){
        $this->db = Database::connect();
    }

    public function getByEstado($estado){
        $estado = $this->db->real_escape_string($estado);
        $sql = "SELECT * FROM zonas_envio WHERE activo = 1 AND estado = '{$estado}' ORDER BY municipio IS NULL DESC, municipio ASC LIMIT 1";
        $res = $this->db->query($sql);
        return $res ? $res->fetch_object() : false;
    }

    public function getByEstadoMunicipio($estado, $municipio){
        $estado = $this->db->real_escape_string($estado);
        $municipio = $this->db->real_escape_string($municipio);
        $sql = "SELECT * FROM zonas_envio WHERE activo = 1 AND estado = '{$estado}' AND municipio = '{$municipio}' LIMIT 1";
        $res = $this->db->query($sql);
        return $res ? $res->fetch_object() : false;
    }

    public function getAll(){
        $sql = "SELECT * FROM zonas_envio ORDER BY activo DESC, estado ASC, municipio ASC, id DESC";
        return $this->db->query($sql);
    }

    public function getOne($id){
        $id = (int)$id;
        $sql = "SELECT * FROM zonas_envio WHERE id = {$id} LIMIT 1";
        $res = $this->db->query($sql);
        return $res ? $res->fetch_object() : false;
    }

    public function save($data){
        $nombre = $this->db->real_escape_string($data['nombre'] ?? '');
        $estado = $this->db->real_escape_string($data['estado'] ?? '');
        $municipio = $this->db->real_escape_string($data['municipio'] ?? '');
        $costo = (float)($data['costo'] ?? 0);
        $activo = isset($data['activo']) ? (int)$data['activo'] : 0;

        $sql = "INSERT INTO zonas_envio (nombre, estado, municipio, costo, activo, fecha)
                VALUES ('{$nombre}', '{$estado}', " . ($municipio !== '' ? "'{$municipio}'" : "NULL") . ", {$costo}, {$activo}, CURDATE())";
        return $this->db->query($sql);
    }

    public function update($id, $data){
        $id = (int)$id;
        $nombre = $this->db->real_escape_string($data['nombre'] ?? '');
        $estado = $this->db->real_escape_string($data['estado'] ?? '');
        $municipio = $this->db->real_escape_string($data['municipio'] ?? '');
        $costo = (float)($data['costo'] ?? 0);
        $activo = isset($data['activo']) ? (int)$data['activo'] : 0;

        $sql = "UPDATE zonas_envio SET nombre='{$nombre}', estado='{$estado}', municipio=" . ($municipio !== '' ? "'{$municipio}'" : "NULL") . ", costo={$costo}, activo={$activo} WHERE id={$id}";
        return $this->db->query($sql);
    }

    public function delete($id){
        $id = (int)$id;
        return $this->db->query("DELETE FROM zonas_envio WHERE id = {$id}");
    }
}
