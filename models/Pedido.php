<?php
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

    public function save(){
        $codigo_postal = isset($this->codigo_postal) ? "'{$this->codigo_postal}'" : "NULL";
        $estado_envio = isset($this->estado_envio) ? "'{$this->estado_envio}'" : "NULL";
        $municipio_envio = isset($this->municipio_envio) ? "'{$this->municipio_envio}'" : "NULL";
        $ciudad_envio = isset($this->ciudad_envio) ? "'{$this->ciudad_envio}'" : "NULL";
        $asentamiento_envio = isset($this->asentamiento_envio) ? "'{$this->asentamiento_envio}'" : "NULL";
        $sql = "INSERT INTO pedidos (usuario_id, provincia, localidad, direccion, codigo_postal, estado_envio, municipio_envio, ciudad_envio, asentamiento_envio, coste, coste_envio, metodo_pago, estado, fecha, hora)
                VALUES ({$this->usuario_id}, '{$this->provincia}', '{$this->localidad}', '{$this->direccion}', {$codigo_postal}, {$estado_envio}, {$municipio_envio}, {$ciudad_envio}, {$asentamiento_envio}, {$this->coste}, {$this->coste_envio}, '{$this->metodo_pago}', 'confirm', CURDATE(), CURTIME());";
        $save = $this->db->query($sql);
        if($save){
            $this->id = $this->db->insert_id;
        }
        return $save ? true : false;
    }

    public function getDb(){
        return $this->db;
    }

    public function save_linea(){
        $sql = "SELECT LAST_INSERT_ID() as 'pedido';";
        $query = $this->db->query($sql);
        $pedido_id = $query->fetch_object()->pedido;
        
        foreach($_SESSION['carrito'] as $elemento){
            $producto = $elemento['producto'];
            $talla = $elemento['talla'];
            $unidades = $elemento['unidades'];
            
            $insert = "INSERT INTO lineas_pedidos VALUES(NULL, {$pedido_id}, {$producto->id}, {$unidades}, '{$talla}')";
            $this->db->query($insert);
            
            $sql_talla = "UPDATE productos_tallas SET stock = stock - {$unidades} WHERE producto_id={$producto->id} AND talla='{$talla}'";
            $this->db->query($sql_talla);

            $sql_global = "UPDATE productos SET stock = stock - {$unidades} WHERE id={$producto->id}";
            $this->db->query($sql_global);
        }
        return true;
    }

    public function restaurarStock(){
        $productos = $this->getProductosByPedido($this->id);
        while($pro = $productos->fetch_object()){
            $talla = $pro->talla;
            $unidades = $pro->unidades;
            
            $sql_talla = "UPDATE productos_tallas SET stock = stock + {$unidades} WHERE producto_id={$pro->id} AND talla='{$talla}'";
            $this->db->query($sql_talla);

            $sql_global = "UPDATE productos SET stock = stock + {$unidades} WHERE id={$pro->id}";
            $this->db->query($sql_global);
        }
    }

    public function getOneByUser(){
        $sql = "SELECT * FROM pedidos WHERE usuario_id = {$this->usuario_id} ORDER BY id DESC LIMIT 1";
        $pedido = $this->db->query($sql);
        return $pedido->fetch_object();
    }

    public function getProductosByPedido($id){
        $sql = "SELECT pr.*, lp.unidades, lp.talla FROM productos pr "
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
        $sql = "SELECT p.*, u.nombre AS usuario_nombre, u.apellidos AS usuario_apellidos, u.email AS usuario_email "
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

    public function edit(){
        $sql = "UPDATE pedidos SET estado='{$this->estado}' WHERE id={$this->id}";
        $save = $this->db->query($sql);
        return $save ? true : false;
    }

    public function getTotalVentas(){
        $sql = "SELECT SUM(coste) as 'total' FROM pedidos";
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
                WHERE fecha >= DATE(NOW()) - INTERVAL 7 DAY 
                GROUP BY fecha 
                ORDER BY fecha ASC";
        return $this->db->query($sql);
    }

    public function cancelar(){
        $sql = "UPDATE pedidos SET estado='cancelled' WHERE id={$this->id}";
        $save = $this->db->query($sql);
        if($save){
            $this->restaurarStock();
        }
        return $save ? true : false;
    }

    // --- NUEVO: TOP 5 PRODUCTOS MÁS VENDIDOS ---
    public function getBestSellers(){
        $sql = "SELECT p.nombre, p.imagen, SUM(lp.unidades) as total_vendido 
                FROM lineas_pedidos lp 
                INNER JOIN productos p ON lp.producto_id = p.id 
                GROUP BY p.id 
                ORDER BY total_vendido DESC 
                LIMIT 5";
        return $this->db->query($sql);
    }
}
