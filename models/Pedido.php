<?php
require_once __DIR__ . '/Inventario.php';
class Pedido {
    private $id;
    private $usuario_id;
    private $provincia;
    private $localidad;
    private $direccion;
    private $codigo_postal;
    private $estado_envio;
    private $municipio_envio;
    private $ciudad_envio;
    private $asentamiento_envio;
    private $coste;
    private $coste_envio;
    private $metodo_pago;
    private $estado;
    private $paqueteria;
    private $numero_guia;
    private $url_rastreo;
    private $fecha;
    private $hora;
    private $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    // SETTERS
    function setId($id) { $this->id = $id; }
    function setUsuario_id($usuario_id) { $this->usuario_id = $usuario_id; }
    function setProvincia($provincia) { $this->provincia = $this->db->real_escape_string($provincia); }
    function setLocalidad($localidad) { $this->localidad = $this->db->real_escape_string($localidad); }
    function setDireccion($direccion) { $this->direccion = $this->db->real_escape_string($direccion); }
    function setCodigoPostal($codigo_postal) { $this->codigo_postal = $this->db->real_escape_string($codigo_postal); }
    function setEstadoEnvio($estado_envio) { $this->estado_envio = $this->db->real_escape_string($estado_envio); }
    function setMunicipioEnvio($municipio_envio) { $this->municipio_envio = $this->db->real_escape_string($municipio_envio); }
    function setCiudadEnvio($ciudad_envio) { $this->ciudad_envio = $this->db->real_escape_string($ciudad_envio); }
    function setAsentamientoEnvio($asentamiento_envio) { $this->asentamiento_envio = $this->db->real_escape_string($asentamiento_envio); }
    function setCoste($coste) { $this->coste = $coste; }
    function setCosteEnvio($coste_envio) { $this->coste_envio = $coste_envio; }
    function setMetodoPago($metodo_pago) { $this->metodo_pago = $metodo_pago; }
    function setEstado($estado) { $this->estado = $estado; }
    function setPaqueteria($paqueteria) { $this->paqueteria = $this->db->real_escape_string($paqueteria); }
    function setNumeroGuia($numero_guia) { $this->numero_guia = $this->db->real_escape_string($numero_guia); }
    function setUrlRastreo($url_rastreo) { $this->url_rastreo = $this->db->real_escape_string($url_rastreo); }
    function setFecha($fecha) { $this->fecha = $fecha; }
    function setHora($hora) { $this->hora = $hora; }
    
    // GETTERS
    function getId() { return $this->id; }
    function getUsuario_id() { return $this->usuario_id; }
    function getProvincia() { return $this->provincia; }
    function getLocalidad() { return $this->localidad; }
    function getDireccion() { return $this->direccion; }
    function getCodigoPostal() { return $this->codigo_postal; }
    function getEstadoEnvio() { return $this->estado_envio; }
    function getMunicipioEnvio() { return $this->municipio_envio; }
    function getCiudadEnvio() { return $this->ciudad_envio; }
    function getAsentamientoEnvio() { return $this->asentamiento_envio; }
    function getCoste() { return $this->coste; }
    function getCosteEnvio() { return $this->coste_envio; }
    function getMetodoPago() { return $this->metodo_pago; }
    function getEstado() { return $this->estado; }
    function getFecha() { return $this->fecha; }
    function getHora() { return $this->hora; }

    public function save($estado_inicial = 'confirm'){
        if (!in_array($estado_inicial, ['confirm', 'pending_payment'], true)) return false;
        $codigo_postal = isset($this->codigo_postal) ? "'{$this->codigo_postal}'" : "NULL";
        $estado_envio = isset($this->estado_envio) ? "'{$this->estado_envio}'" : "NULL";
        $municipio_envio = isset($this->municipio_envio) ? "'{$this->municipio_envio}'" : "NULL";
        $ciudad_envio = isset($this->ciudad_envio) ? "'{$this->ciudad_envio}'" : "NULL";
        $asentamiento_envio = isset($this->asentamiento_envio) ? "'{$this->asentamiento_envio}'" : "NULL";
        $sql = "INSERT INTO pedidos (usuario_id, provincia, localidad, direccion, codigo_postal, estado_envio, municipio_envio, ciudad_envio, asentamiento_envio, coste, coste_envio, metodo_pago, estado, fecha, hora)
                VALUES ({$this->usuario_id}, '{$this->provincia}', '{$this->localidad}', '{$this->direccion}', {$codigo_postal}, {$estado_envio}, {$municipio_envio}, {$ciudad_envio}, {$asentamiento_envio}, {$this->coste}, {$this->coste_envio}, '{$this->metodo_pago}', '{$estado_inicial}', CURDATE(), CURTIME());";
        $save = $this->db->query($sql);
        if($save){
            $this->id = $this->db->insert_id;
        }
        return $save ? true : false;
    }

    public function getDb(){
        return $this->db;
    }

    public function save_linea($descontar_stock = true){
        $sql = "SELECT LAST_INSERT_ID() as 'pedido';";
        $query = $this->db->query($sql);
        $pedido_id = $query->fetch_object()->pedido;
        
        foreach($_SESSION['carrito'] as $elemento){
            $producto = $elemento['producto'];
            $talla = $this->db->real_escape_string($elemento['talla']);
            $unidades = (int)$elemento['unidades'];
            $precio = number_format((float)$elemento['precio'], 2, '.', '');

            $insert = "INSERT INTO lineas_pedidos (pedido_id, producto_id, unidades, talla, precio_unitario) VALUES ({$pedido_id}, {$producto->id}, {$unidades}, '{$talla}', {$precio})";
            $this->db->query($insert);
            
        }
        if ($descontar_stock) {
            $error = (new Inventario($this->db))->venta((int)$pedido_id, isset($_SESSION['identity']->id) ? (int)$_SESSION['identity']->id : null);
            if ($error !== null) throw new RuntimeException($error);
        }
        return true;
    }

    public function getOneByUser(){
        $sql = "SELECT * FROM pedidos WHERE usuario_id = {$this->usuario_id} ORDER BY id DESC LIMIT 1";
        $pedido = $this->db->query($sql);
        return $pedido->fetch_object();
    }

    public function getProductosByPedido($id){
        $sql = "SELECT pr.*, lp.unidades, lp.talla, COALESCE(lp.precio_unitario, pr.precio) AS precio FROM productos pr "
             . "INNER JOIN lineas_pedidos lp ON pr.id = lp.producto_id "
             . "WHERE lp.pedido_id={$id}";
        $productos = $this->db->query($sql);
        return $productos;
    }

    public function getAllByUser(){
        $sql = "SELECT * FROM pedidos WHERE usuario_id = {$this->usuario_id} ORDER BY id DESC";
        $pedidos = $this->db->query($sql);
        return $pedidos;
    }

    public function getOne(){
        $sql = "SELECT p.*, u.nombre AS usuario_nombre, u.apellidos AS usuario_apellidos, u.email AS usuario_email, u.telefono AS usuario_telefono "
             . "FROM pedidos p INNER JOIN usuarios u ON p.usuario_id = u.id "
             . "WHERE p.id = {$this->id}";
        $pedido = $this->db->query($sql);
        return $pedido->fetch_object();
    }

    public function getAll(){
        $sql = "SELECT * FROM pedidos ORDER BY id DESC";
        $pedidos = $this->db->query($sql);
        return $pedidos;
    }

    public function getById($id){
        $id = $this->db->real_escape_string($id);
        $sql = "SELECT * FROM pedidos WHERE id = {$id}";
        return $this->db->query($sql);
    }

    public function getByStatus($status){
        $status = $this->db->real_escape_string($status);
        $sql = "SELECT * FROM pedidos WHERE estado = '{$status}' ORDER BY id DESC";
        return $this->db->query($sql);
    }

    public function getHistorial($pedido_id){
        $pedido_id = (int)$pedido_id;
        try {
            return $this->db->query("SELECT * FROM pedido_historial WHERE pedido_id = {$pedido_id} ORDER BY fecha ASC, id ASC");
        } catch (mysqli_sql_exception $e) {
            if((int)$e->getCode() === 1146) return false;
            throw $e;
        }
    }

    public function registrarMovimiento($estado_anterior, $estado_nuevo, $usuario_id = null){
        $pedido_id = (int)$this->id;
        $usuario_sql = $usuario_id === null ? 'NULL' : (string)(int)$usuario_id;
        $estado_anterior_sql = $estado_anterior === null ? 'NULL' : "'" . $this->db->real_escape_string($estado_anterior) . "'";
        $estado_nuevo = $this->db->real_escape_string($estado_nuevo);
        $paqueteria = $this->paqueteria ?? '';
        $numero_guia = $this->numero_guia ?? '';
        $url_rastreo = $this->url_rastreo ?? '';
        try {
            return $this->db->query("INSERT INTO pedido_historial (pedido_id, estado_anterior, estado_nuevo, paqueteria, numero_guia, url_rastreo, usuario_id, fecha)
                VALUES ({$pedido_id}, {$estado_anterior_sql}, '{$estado_nuevo}', '{$paqueteria}', '{$numero_guia}', '{$url_rastreo}', {$usuario_sql}, NOW())");
        } catch (Throwable $e) {
            return false;
        }
    }

    public function edit(){
        $id = (int)$this->id;
        $this->db->begin_transaction();
        try {
            $q = $this->db->prepare('SELECT estado FROM pedidos WHERE id=? FOR UPDATE');
            $q->bind_param('i', $id); $q->execute(); $row = $q->get_result()->fetch_assoc(); $q->close();
            $orden = ['confirm'=>0, 'preparation'=>1, 'ready'=>2, 'sended'=>3, 'delivered'=>4];
            if (!$row || !isset($orden[$row['estado']], $orden[$this->estado]) || $orden[$this->estado] < $orden[$row['estado']]) {
                $this->db->rollback(); return false;
            }
            $sql = "UPDATE pedidos SET estado='{$this->estado}', paqueteria='".($this->paqueteria ?? '')."', numero_guia='".($this->numero_guia ?? '')."', url_rastreo='".($this->url_rastreo ?? '')."' WHERE id={$id}";
            $this->db->query($sql);
            $this->db->commit(); return true;
        } catch (Throwable $e) { $this->db->rollback(); throw $e; }
    }

    public function getTotalVentas(){
        $sql = "SELECT SUM(coste) as 'total' FROM pedidos WHERE estado NOT IN ('pending_payment', 'payment_failed', 'cancelled')";
        $result = $this->db->query($sql);
        return $result->fetch_object()->total;
    }

    public function getCountPedidos(){
        $sql = "SELECT COUNT(id) as 'total' FROM pedidos";
        $result = $this->db->query($sql);
        return $result->fetch_object()->total;
    }

    public function getVentasUltimaSemana(){
        $sql = "SELECT fecha, SUM(coste) as total 
                FROM pedidos 
                WHERE fecha >= DATE(NOW()) - INTERVAL 7 DAY AND estado NOT IN ('pending_payment', 'payment_failed', 'cancelled') 
                GROUP BY fecha 
                ORDER BY fecha ASC";
        return $this->db->query($sql);
    }

    public function cancelar(){
        $id = (int)$this->id;
        $this->db->begin_transaction();
        try {
            $q = $this->db->prepare('SELECT estado FROM pedidos WHERE id=? FOR UPDATE');
            $q->bind_param('i', $id); $q->execute(); $pedido = $q->get_result()->fetch_assoc(); $q->close();
            if (!$pedido || $pedido['estado'] !== 'confirm') { $this->db->rollback(); return false; }
            (new Inventario($this->db))->cancelarPedido($id, isset($_SESSION['identity']->id) ? (int)$_SESSION['identity']->id : null);
            $q = $this->db->prepare("UPDATE pedidos SET estado='cancelled' WHERE id=? AND estado='confirm'");
            $q->bind_param('i', $id); $q->execute(); $q->close();
            $this->db->commit(); return true;
        } catch (Throwable $e) { $this->db->rollback(); throw $e; }
    }

    // --- NUEVO: TOP 5 PRODUCTOS MÁS VENDIDOS ---
    public function getBestSellers(){
        $sql = "SELECT p.nombre, p.imagen, SUM(lp.unidades) as total_vendido 
                FROM lineas_pedidos lp 
                INNER JOIN productos p ON lp.producto_id = p.id 
                INNER JOIN pedidos ped ON ped.id = lp.pedido_id
                WHERE ped.estado NOT IN ('pending_payment', 'payment_failed', 'cancelled')
                GROUP BY p.id 
                ORDER BY total_vendido DESC 
                LIMIT 5";
        return $this->db->query($sql);
    }
}
