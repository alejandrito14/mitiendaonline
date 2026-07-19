<?php
class Banner {
    private $id;
    private $titulo;
    private $subtitulo;
    private $imagen;
    private $enlace;
    private $orden;
    private $activo;
    private $fecha;
    private $db;

    public function __construct(){
        $this->db = Database::connect();
    }

    function setId($id){ $this->id = (int)$id; }
    function setTitulo($titulo){ $this->titulo = $this->db->real_escape_string($titulo); }
    function setSubtitulo($subtitulo){ $this->subtitulo = $this->db->real_escape_string($subtitulo); }
    function setImagen($imagen){ $this->imagen = $imagen; }
    function setEnlace($enlace){ $this->enlace = $this->db->real_escape_string($enlace); }
    function setOrden($orden){ $this->orden = (int)$orden; }
    function setActivo($activo){ $this->activo = (int)$activo; }
    function setFecha($fecha){ $this->fecha = $fecha; }

    function getId(){ return $this->id; }
    function getTitulo(){ return $this->titulo; }
    function getSubtitulo(){ return $this->subtitulo; }
    function getImagen(){ return $this->imagen; }
    function getEnlace(){ return $this->enlace; }
    function getOrden(){ return $this->orden; }
    function getActivo(){ return $this->activo; }
    function getFecha(){ return $this->fecha; }

    public function getAll(){
        return $this->db->query("SELECT * FROM banners ORDER BY orden ASC, id DESC");
    }

    public function getActive(){
        return $this->db->query("SELECT * FROM banners WHERE activo = 1 ORDER BY orden ASC, id DESC");
    }

    public function getOne(){
        $sql = "SELECT * FROM banners WHERE id = {$this->id}";
        $result = $this->db->query($sql);
        return $result ? $result->fetch_object() : false;
    }

    public function save(){
        $sql = "INSERT INTO banners (titulo, subtitulo, imagen, enlace, orden, activo, fecha)
                VALUES ('{$this->titulo}', '{$this->subtitulo}', '{$this->imagen}', '{$this->enlace}', {$this->orden}, {$this->activo}, CURDATE())";
        $save = $this->db->query($sql);
        return $save ? $this->db->insert_id : false;
    }

    public function edit(){
        $sql = "UPDATE banners SET titulo='{$this->titulo}', subtitulo='{$this->subtitulo}', enlace='{$this->enlace}', orden={$this->orden}, activo={$this->activo}";
        if($this->imagen !== null){
            $sql .= ", imagen='{$this->imagen}'";
        }
        $sql .= " WHERE id={$this->id}";
        return $this->db->query($sql);
    }

    public function delete(){
        $sql = "DELETE FROM banners WHERE id={$this->id}";
        return $this->db->query($sql);
    }
}
