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

    public function findByEmail($email = null){
        $email = $email ?? $this->email;
        $stmt = $this->db->prepare('SELECT * FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows === 1 ? $result->fetch_object() : false;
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
    public function saveToken($plainToken, $ttlMinutes = 30, $email = null){
        // El token tiene alta entropía; SHA-256 permite buscarlo sin guardar el valor usable.
        $tokenHash = hash('sha256', $plainToken);
        $expiresAt = date('Y-m-d H:i:s', time() + ((int)$ttlMinutes * 60));
        $email = $email ?? $this->email;

        $stmt = $this->db->prepare('UPDATE usuarios SET token_reset = ?, fecha_token = ? WHERE email = ?');
        $stmt->bind_param('sss', $tokenHash, $expiresAt, $email);
        return $stmt->execute();
    }

    public function getByToken($plainToken = null){
        $plainToken = $plainToken ?: $this->token_reset;
        if (!is_string($plainToken) || !preg_match('/^[a-f0-9]{64}$/', $plainToken)) {
            return false;
        }

        $tokenHash = hash('sha256', $plainToken);
        $stmt = $this->db->prepare('SELECT * FROM usuarios WHERE token_reset = ? AND fecha_token > NOW() LIMIT 1');
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result->num_rows === 1 ? $result->fetch_object() : false;
    }

    public function updatePasswordByToken($plainToken, $newPasswordHash){
        $usuario = $this->getByToken($plainToken);
        if (!$usuario) {
            return false;
        }

        // La condición con el hash y la fecha evita reutilizar el token.
        $stmt = $this->db->prepare('UPDATE usuarios SET password = ?, token_reset = NULL, fecha_token = NULL WHERE id = ? AND token_reset = ? AND fecha_token > NOW()');
        $stmt->bind_param('sis', $newPasswordHash, $usuario->id, $usuario->token_reset);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    public function clearResetToken($email = null){
        $email = $email ?? $this->email;
        $stmt = $this->db->prepare('UPDATE usuarios SET token_reset = NULL, fecha_token = NULL WHERE email = ?');
        $stmt->bind_param('s', $email);
        return $stmt->execute();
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
