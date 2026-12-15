<?php
class Categoria {
    // CAMBIO: Propiedades públicas para acceso directo desde la vista
    public $id;
    public $nombre;
    public $activo = 1;
    private $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    // Getters y Setters (Los mantenemos por buena práctica)
    function getId() { return $this->id; }
    function getNombre() { return $this->nombre; }
    function setId($id) { $this->id = (int)$id; }
    function setNombre($nombre) { $this->nombre = $this->db->real_escape_string($nombre); }
    function setActivo($activo) { $this->activo = (int)$activo; }

    // Listar todas las categorías
    public function getAll() {
        $categorias = $this->db->query("SELECT * FROM categorias ORDER BY id ASC");
        return $categorias;
    }

    public function getActivas() {
        return $this->db->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY id ASC");
    }

    // Listar categorías incluyendo la cantidad de productos asignados.
    public function getAllWithProductCount() {
        $sql = "SELECT c.*, COUNT(p.id) AS productos_asignados
                FROM categorias c
                LEFT JOIN productos p ON p.categoria_id = c.id
                GROUP BY c.id, c.nombre, c.activo
                ORDER BY c.id ASC";
        return $this->db->query($sql);
    }

    // Obtener una categoría específica
    public function getOne(){
        $sql = "SELECT * FROM categorias WHERE id={$this->id}";
        $categoria = $this->db->query($sql);
        return $categoria ? $categoria->fetch_object() : false;
    }

    // Contar productos asignados a esta categoría antes de eliminarla.
    public function getProductCount() {
        $sql = "SELECT COUNT(*) AS total FROM productos WHERE categoria_id={$this->id}";
        $result = $this->db->query($sql);
        return $result ? (int)$result->fetch_object()->total : 0;
    }

    // Guardar categoría
    public function save(){
        $sql = "INSERT INTO categorias (nombre, activo) VALUES ('{$this->nombre}', {$this->activo});";
        $save = $this->db->query($sql);
        return $save ? true : false;
    }
    
    // Editar categoría
    public function edit(){
        $sql = "UPDATE categorias SET nombre='{$this->nombre}', activo={$this->activo} WHERE id={$this->id}";
        $save = $this->db->query($sql);
        return $save ? true : false;
    }

    // El controlador valida primero que no haya productos asignados.
    public function delete(){
        $sql = "DELETE FROM categorias WHERE id={$this->id}";
        return $this->db->query($sql) ? true : false;
    }
}
