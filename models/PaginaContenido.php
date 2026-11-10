<?php
class PaginaContenido {
    private $db;

    public function __construct(){
        $this->db = Database::connect();
    }

    public function getBySlug($slug){
        $slug = $this->db->real_escape_string($slug);
        $sql = "SELECT * FROM paginas_contenido
                WHERE slug = '{$slug}' AND activo = 1
                LIMIT 1";
        $result = $this->db->query($sql);
        return $result ? $result->fetch_object() : false;
    }
}
