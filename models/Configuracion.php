<?php
class Configuracion {
    private $id;
    private $nombre;
    private $valor;
    private $db;

    public function __construct() {
       
        $this->db = Database::connect();
    }

    // --- MÉTODOS CRUD GENÉRICOS ---

    // Obtener TODA la configuración como un objeto simple
    // Ejemplo de uso: $config->nombre_empresa
    public function getAll() {
        $sql = "SELECT * FROM configuracion";
       
        $result = $this->db->query($sql);
        
        $settings = [];
        if($result){
            while($row = $result->fetch_object()){
                $settings[$row->nombre] = $row->valor;
            }
        }
        // Convertimos el array en objeto para usarlo como $config->moneda
        return (object)$settings;
    }

    // Obtener un valor específico
    public function getValue($key) {
        $sql = "SELECT valor FROM configuracion WHERE nombre = '$key'";
        $res = $this->db->query($sql);
        if($res && $res->num_rows > 0){
            return $res->fetch_object()->valor;
        }
        return null;
    }

    // Actualizar un valor específico
    public function setValue($key, $val) {
        $key = $this->db->real_escape_string($key);
        $val = $this->db->real_escape_string($val);
        $exists = $this->db->query("SELECT id FROM configuracion WHERE nombre = '$key' LIMIT 1");

        if($exists && $exists->num_rows > 0){
            $sql = "UPDATE configuracion SET valor = '$val' WHERE nombre = '$key'";
        } else {
            $sql = "INSERT INTO configuracion (nombre, valor) VALUES ('$key', '$val')";
        }

        return $this->db->query($sql);
    }

    // Guarda una paleta completa sin dejar colores a medias si falla una consulta.
    public function setValues(array $values): bool {
        try {
            $this->db->begin_transaction();
            foreach ($values as $key => $value) {
                if (!$this->setValue($key, $value)) {
                    $this->db->rollback();
                    return false;
                }
            }
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollback();
            return false;
        }
    }

    // Método legacy para mantener compatibilidad con el helper
    public function getMoneda() {
        return $this->getValue('moneda');
    }
}
