<?php
class Usuario {
    private $id;
    private $nombre;
    private $apellidos;
    private $email;
    private $telefono;
    private $password;
    private $rol;
    private $imagen;
    private $token_reset;
    private $fecha_token;
    private $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    // GETTERS Y SETTERS
    function getId() { return $this->id; }
    function getNombre() { return $this->nombre; }
    function getApellidos() { return $this->apellidos; }
    function getEmail() { return $this->email; }
    function getTelefono() { return $this->telefono; }
    function getPassword() { return $this->password; }
    function getRol() { return $this->rol; }
    function getImagen() { return $this->imagen; }
    function getTokenReset() { return $this->token_reset; }

    function setId($id) { $this->id = $id; }
    function setNombre($nombre) { $this->nombre = $this->db->real_escape_string($nombre); }
    function setApellidos($apellidos) { $this->apellidos = $this->db->real_escape_string($apellidos); }
    function setEmail($email) { $this->email = $this->db->real_escape_string($email); }
    function setTelefono($telefono) { $this->telefono = $this->db->real_escape_string($telefono); }
    function setPassword($password) { $this->password = $password; }
    function setRol($rol) { $this->rol = $rol; }
    function setImagen($imagen) { $this->imagen = $imagen; }
    function setTokenReset($token_reset) { $this->token_reset = $token_reset; }

    // Guardar usuario
    public function emailExists(){
        $result = $this->db->query("SELECT id FROM usuarios WHERE email = '{$this->email}' LIMIT 1");
        return $result->num_rows > 0;
    }

    public function save(){
        $sql = "INSERT INTO usuarios (nombre, apellidos, email, telefono, password, rol) "
             . "VALUES ('{$this->nombre}', '{$this->apellidos}', '{$this->email}', '{$this->telefono}', '{$this->password}', 'user');";
        try {
            $save = $this->db->query($sql);
        } catch(mysqli_sql_exception $e) {
            if($e->getCode() === 1062){
                return 'email_exists';
            }
            throw $e;
        }
        return $save ? true : false;
    }

    // Login
    public function login($email, $password) {
        $result = false;
        $email = $this->db->real_escape_string($email);
        $sql = "SELECT * FROM usuarios WHERE email = '$email'";
        $login = $this->db->query($sql);
        
        if($login && $login->num_rows == 1) {
            $usuario = $login->fetch_object();
            if(password_verify($password, $usuario->password)) {
                $result = $usuario;
            }
        }
        return $result;
    }

    // Actualizar perfil
    public function update(){
        $sql = "UPDATE usuarios SET nombre='{$this->nombre}', apellidos='{$this->apellidos}', email='{$this->email}' ";
        if($this->password != null){ $sql .= ", password='{$this->password}'"; }
        if($this->imagen != null){ $sql .= ", imagen='{$this->imagen}'"; }
        $sql .= " WHERE id={$this->id};";
        $save = $this->db->query($sql);
        return $save ? true : false;
    }

    // Recuperación de contraseña
    public function saveToken(){
        $sql = "UPDATE usuarios SET token_reset='{$this->token_reset}', fecha_token=DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE email='{$this->email}'";
        $save = $this->db->query($sql);
        return $save ? true : false;
    }

    public function getByToken(){
        $sql = "SELECT * FROM usuarios WHERE token_reset='{$this->token_reset}' AND fecha_token > NOW()";
        $result = $this->db->query($sql);
        if($result && $result->num_rows == 1){ return $result->fetch_object(); }
        return false;
    }

    public function updatePasswordByToken(){
        $sql = "UPDATE usuarios SET password='{$this->password}', token_reset=NULL, fecha_token=NULL WHERE token_reset='{$this->token_reset}'";
        $save = $this->db->query($sql);
        return $save ? true : false;
    }

    // --- NUEVOS MÉTODOS PARA GESTIÓN DE USUARIOS ---

    // 1. Obtener todos los usuarios
    public function getAll(){
        $sql = "SELECT * FROM usuarios ORDER BY id DESC";
        return $this->db->query($sql);
    }

    // 2. Cambiar rol (Ascender/Degradar)
    public function updateRol(){
        $sql = "UPDATE usuarios SET rol='{$this->rol}' WHERE id={$this->id}";
        $save = $this->db->query($sql);
        return $save ? true : false;
    }
}