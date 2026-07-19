<?php
class ConfiguracionEnvio {
    private $db;

    public function __construct(){
        $this->db = Database::connect();
    }

    public function getActive(){
        $sql = "SELECT * FROM configuracion_envio WHERE activo = 1 ORDER BY id DESC LIMIT 1";
        $res = $this->db->query($sql);
        return $res ? $res->fetch_object() : false;
    }

    public function saveOrUpdate($data){
        $existing = $this->getActive();
        $envio_gratis_desde = (float)($data['envio_gratis_desde'] ?? 0);
        $envio_base = (float)($data['envio_base'] ?? 0);
        $codigo_postal_origen = $this->db->real_escape_string($data['codigo_postal_origen'] ?? '');
        $direccion_origen = $this->db->real_escape_string($data['direccion_origen'] ?? '');
        $activo = isset($data['activo']) ? (int)$data['activo'] : 0;

        if($existing){
            $id = (int)$existing->id;
            $sql = "UPDATE configuracion_envio
                    SET envio_gratis_desde = {$envio_gratis_desde},
                        envio_base = {$envio_base},
                        codigo_postal_origen = '{$codigo_postal_origen}',
                        direccion_origen = '{$direccion_origen}',
                        activo = {$activo}
                    WHERE id = {$id}";
            return $this->db->query($sql);
        }

        $sql = "INSERT INTO configuracion_envio
                (envio_gratis_desde, envio_base, codigo_postal_origen, direccion_origen, activo, fecha)
                VALUES ({$envio_gratis_desde}, {$envio_base}, '{$codigo_postal_origen}', '{$direccion_origen}', {$activo}, CURDATE())";
        return $this->db->query($sql);
    }
}
