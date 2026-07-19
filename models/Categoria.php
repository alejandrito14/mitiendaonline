<?php
class Categoria {
    // CAMBIO: Propiedades públicas para acceso directo desde la vista
    public $id;
    public $nombre;
    private $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    // Getters y Setters (Los mantenemos por buena práctica)
    function getId() { return $this->id; }
    function getNombre() { return $this->nombre; }
    function setId($id) { $this->id = $id; }
    function setNombre($nombre) { $this->nombre = $this->db->real_escape_string($nombre); }

    // Listar todas las categorías
    public function getAll() {
        $categorias = $this->db->query("SELECT * FROM categorias ORDER BY id ASC");
        return $categorias;
    }

    // Obtener una categoría específica
    public function getOne(){
        $sql = "SELECT * FROM categorias WHERE id={$this->id}";
        $categoria = $this->db->query($sql);
        return $categoria->fetch_object();
    }

    // Guardar categoría
    public function save(){
        $sql = "INSERT INTO categorias VALUES(NULL, '{$this->nombre}');";
        $save = $this->db->query($sql);
        return $save ? true : false;
    }
    
    // Editar categoría
    public function edit(){
        $sql = "UPDATE categorias SET nombre='{$this->nombre}' WHERE id={$this->id}";
        $save = $this->db->query($sql);
        return $save ? true : false;
    }
}