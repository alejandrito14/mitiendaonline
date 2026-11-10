<?php
require_once 'models/Pedido.php';
require_once 'models/Configuracion.php'; // IMPORTANTE: Añadir esto
require_once 'models/CodigoPostal.php';
require_once 'models/ZonaEnvio.php';
require_once 'models/ConfiguracionEnvio.php';

class PedidoController {
    private $db;

    public function __construct(){
        $this->db = Database::connect();
    }
    
    // ... (Los otros métodos hacer, add, confirmado, mis_pedidos, detalle se quedan igual) ...
    // Para ahorrar espacio, solo pongo los métodos que cambian o son necesarios, 
    // pero TÚ MANTÉN EL ARCHIVO COMPLETO COMO ESTABA, solo cambia 'factura'.
    
    // TE PASO EL CONTROLADOR COMPLETO PARA EVITAR ERRORES:
    
    public function hacer(){
        if(!isset($_SESSION['identity'])){
            header("Location:".base_url."usuario/login");
        }else{
            $cpModel = new CodigoPostal();
            $zonaModel = new ZonaEnvio();
            $confEnvio = new ConfiguracionEnvio();
            $config_envio = $confEnvio->getActive();
            require_once 'views/pedido/hacer.php';
        }
    }

    public function add(){
        if(isset($_SESSION['identity'])){
            $codigo_postal = isset($_POST['codigo_postal']) ? $_POST['codigo_postal'] : false;
            $provincia = isset($_POST['provincia']) ? $_POST['provincia'] : false;
            $localidad = isset($_POST['localidad']) ? $_POST['localidad'] : false;
            $ciudad = isset($_POST['ciudad']) ? $_POST['ciudad'] : false;
            $asentamiento = isset($_POST['asentamiento']) ? $_POST['asentamiento'] : false;
            $direccion = isset($_POST['direccion']) ? $_POST['direccion'] : false;
            $metodo_pago = isset($_POST['metodo_pago']) ? $_POST['metodo_pago'] : 'No especificado';

            if(!$codigo_postal || !$provincia || !$localidad || !$ciudad || !$direccion || empty($_SESSION['carrito'])){
                $_SESSION['pedido'] = 'failed';
                $_SESSION['payment_error'] = 'Completa los datos de envío y verifica que tu carrito tenga productos.';
                header("Location:".base_url."pedido/hacer");
                return;
            }
            
            $totales = $this->calcularTotalesPedido($codigo_postal);
            $subtotal = $totales['subtotal'];
            $coste_envio = $totales['envio'];
            $coste = $subtotal;
            $stripe_details = null;

            if($metodo_pago === 'Tarjeta de Crédito/Débito'){
                $payment_intent_id = isset($_POST['stripe_payment_id']) && is_string($_POST['stripe_payment_id'])
                    ? trim($_POST['stripe_payment_id'])
                    : '';
                $stripe_details = !empty($payment_intent_id)
                    && isset($_SESSION['stripe_payment_intent_id'])
                    && hash_equals($_SESSION['stripe_payment_intent_id'], $payment_intent_id)
                    ? $this->getStripeChargeDetails($payment_intent_id)
                    : null;

                unset($_SESSION['stripe_payment_intent_id']);

                $total_esperado_centavos = (int)round($totales['total'] * 100);
                $total_cobrado_centavos = $stripe_details && is_numeric($stripe_details['amount'])
                    ? (int)round((float)$stripe_details['amount'] * 100)
                    : -1;

                if(!$stripe_details
                    || $stripe_details['status'] !== 'succeeded'
                    || (int)$stripe_details['usuario_id'] !== (int)$_SESSION['identity']->id
                    || $total_cobrado_centavos !== $total_esperado_centavos
                    || strtolower($stripe_details['currency']) !== strtolower(STRIPE_CURRENCY)){
                    $_SESSION['pedido'] = 'failed';
                    $_SESSION['payment_error'] = 'No se pudo verificar el pago por el total del pedido. Intenta nuevamente.';
                    header("Location:".base_url."pedido/hacer");
                    return;
                }
            }
            
            if($codigo_postal && $provincia && $localidad && $ciudad && $direccion && !empty($_SESSION['carrito'])){
                $pedido = new Pedido();
                $pedido->setUsuario_id($_SESSION['identity']->id);
                $pedido->setProvincia($provincia);
                $pedido->setLocalidad($localidad);
                $pedido->setDireccion($direccion);
                $pedido->setCodigoPostal($codigo_postal);
                $pedido->setEstadoEnvio($provincia);
                $pedido->setMunicipioEnvio($localidad);
                $pedido->setCiudadEnvio($ciudad);
                $pedido->setAsentamientoEnvio($asentamiento);
                $pedido->setCoste($coste);
                $pedido->setCosteEnvio($coste_envio);
                $pedido->setMetodoPago($metodo_pago);
                
                $save = $pedido->save();
                $save_linea = $save ? $pedido->save_linea() : false;
                
                if($save && $save_linea){
                    if($stripe_details){
                        $payment_id = $this->db->real_escape_string($_POST['stripe_payment_id']);
                        $payment_status = 'succeeded';
                        $payment_amount = (float)$stripe_details['amount'];
                        $payment_currency = $this->db->real_escape_string($stripe_details['currency']);
                        $stripe_payment_method = 'card';
                        $stripe_brand = $this->db->real_escape_string($stripe_details['brand']);
                        $stripe_last4 = $this->db->real_escape_string($stripe_details['last4']);
                        $stripe_meta = $this->db->real_escape_string(json_encode([
                            'payment_intent' => $_POST['stripe_payment_id'],
                            'status' => $stripe_details['status']
                        ]));

                        $pedido_id = (int)$pedido->getId();
                        $sql_pay = "INSERT INTO pagos (pedido_id, pasarela, payment_id, estado, monto, moneda, payment_method, card_brand, card_last4, meta, created_at)
                                    VALUES ({$pedido_id}, 'stripe', '{$payment_id}', '{$payment_status}', {$payment_amount}, '{$payment_currency}', '{$stripe_payment_method}', '{$stripe_brand}', '{$stripe_last4}', '{$stripe_meta}', NOW())";
                        $this->db->query($sql_pay);
                    }

                    $_SESSION['pedido'] = "complete";
                    unset($_SESSION['carrito']);
                    unset($_SESSION['cupon']);
                    header("Location:".base_url."pedido/confirmado");
                }else{
                    $_SESSION['pedido'] = "failed";
                    header("Location:".base_url."pedido/hacer");
                }
            }else{
                $_SESSION['pedido'] = "failed";
                header("Location:".base_url."pedido/hacer");
            }
        }else{
            header("Location:".base_url);
        }
    }

    // Endpoint AJAX para crear un PaymentIntent en Stripe y devolver client_secret
    public function createPaymentIntent(){
        header('Content-Type: application/json; charset=utf-8');
        ob_clean();

        try {
            if($_SERVER['REQUEST_METHOD'] !== 'POST'){
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
                return;
            }

            if(!function_exists('curl_init')){
                http_response_code(500);
                echo json_encode(['error' => 'La extensión cURL no está habilitada en PHP.']);
                return;
            }

            if(empty($_SESSION['identity']) || empty($_SESSION['carrito'])){
                http_response_code(400);
                echo json_encode(['error' => 'Tu carrito está vacío o tu sesión expiró.']);
                return;
            }

            $codigo_postal = trim($_POST['codigo_postal'] ?? '');
            if($codigo_postal === ''){
                http_response_code(400);
                echo json_encode(['error' => 'Ingresa tu código postal para calcular el envío.']);
                return;
            }

            $totales = $this->calcularTotalesPedido($codigo_postal);
            $amount_cents = (int)round($totales['total'] * 100);
            if($amount_cents <= 0){
                http_response_code(400);
                echo json_encode(['error' => 'El total del pedido debe ser mayor a cero.']);
                return;
            }

            $secret_key = STRIPE_SECRET_KEY;
            $currency = STRIPE_CURRENCY;

            $data = http_build_query([
                'amount' => $amount_cents,
                'currency' => $currency,
                'payment_method_types[]' => 'card',
                'metadata[usuario_id]' => (string)$_SESSION['identity']->id
            ]);

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.stripe.com/v1/payment_intents');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_USERPWD, $secret_key . ':');
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
            $result = curl_exec($ch);
            $err = curl_error($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if($err){
                http_response_code(500);
                echo json_encode(['error' => $err]);
                return;
            }

            $decoded = json_decode($result, true);
            if(!is_array($decoded)){
                http_response_code(500);
                echo json_encode(['error' => 'Stripe respondió algo inesperado.', 'raw' => $result]);
                return;
            }

            if($http_code >= 400){
                http_response_code($http_code);
                echo json_encode(['error' => $decoded['error']['message'] ?? 'Error creando el intento de pago.', 'stripe' => $decoded]);
                return;
            }

            if(empty($decoded['id']) || empty($decoded['client_secret'])){
                http_response_code(500);
                echo json_encode(['error' => 'Stripe no devolvió un intento de pago válido.']);
                return;
            }

            $_SESSION['stripe_payment_intent_id'] = $decoded['id'];
            $decoded['subtotal'] = $totales['subtotal'];
            $decoded['costo_envio'] = $totales['envio'];
            $decoded['total'] = $totales['total'];
            echo json_encode($decoded);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function calcularEnvioAjax(){
        header('Content-Type: application/json; charset=utf-8');
        if($_SERVER['REQUEST_METHOD'] !== 'POST'){
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            return;
        }

        $codigo_postal = trim($_POST['codigo_postal'] ?? '');
        $totales = $this->calcularTotalesPedido($codigo_postal);

        echo json_encode([
            'codigo_postal' => $codigo_postal,
            'subtotal' => $totales['subtotal'],
            'costo_envio' => $totales['envio'],
            'total' => $totales['total']
        ]);
    }

    private function getStripeChargeDetails($payment_intent_id){
        $secret_key = STRIPE_SECRET_KEY;
        if(empty($secret_key) || empty($payment_intent_id)){
            return null;
        }

        $url = 'https://api.stripe.com/v1/payment_intents/' . rawurlencode($payment_intent_id) . '?expand[]=latest_charge';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $secret_key . ':');
        $result = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if($err || !$result){
            return null;
        }

        $decoded = json_decode($result, true);
        if(!is_array($decoded)){
            return null;
        }

        $charge = $decoded['latest_charge'] ?? null;
        if(is_array($charge)){
            $card = $charge['payment_method_details']['card'] ?? [];
            return [
                'brand' => $card['brand'] ?? '',
                'last4' => $card['last4'] ?? '',
                'status' => $decoded['status'] ?? '',
                'usuario_id' => $decoded['metadata']['usuario_id'] ?? 0,
                'currency' => $decoded['currency'] ?? STRIPE_CURRENCY,
                'amount' => isset($decoded['amount_received']) ? ((float)$decoded['amount_received'] / 100) : null,
            ];
        }

        return null;
    }

    private function calcularEnvio($codigo_postal, $subtotal){
        $subtotal = (float)$subtotal;
        $confEnvio = new ConfiguracionEnvio();
        $config = $confEnvio->getActive();
        $gratisDesde = $config && isset($config->envio_gratis_desde) ? (float)$config->envio_gratis_desde : 0;
        $envioBase = $config && isset($config->envio_base) ? (float)$config->envio_base : 0;

        if($gratisDesde > 0 && $subtotal >= $gratisDesde){
            return 0;
        }

        $cpModel = new CodigoPostal();
        $cp = $cpModel->getByCP($codigo_postal);
        if(!$cp){
            return $envioBase;
        }

        $zonaModel = new ZonaEnvio();
        $zona = false;
        if(!empty($cp->municipio)){
            $zona = $zonaModel->getByEstadoMunicipio($cp->estado, $cp->municipio);
        }
        if(!$zona){
            $zona = $zonaModel->getByEstado($cp->estado);
        }

        if($zona && isset($zona->costo)){
            return (float)$zona->costo;
        }

        return $envioBase;
    }

    private function calcularTotalesPedido($codigo_postal){
        $stats = Utils::statsCarrito();
        $subtotal = round((float)$stats['total_con_descuento'], 2);
        $envio = round($this->calcularEnvio($codigo_postal, $subtotal), 2);

        return [
            'subtotal' => $subtotal,
            'envio' => $envio,
            'total' => round($subtotal + $envio, 2)
        ];
    }

    public function confirmado(){
        if(isset($_SESSION['identity'])){
            $identity = $_SESSION['identity'];
            $pedido = new Pedido();
            $pedido->setUsuario_id($identity->id);
            $pedido = $pedido->getOneByUser();
            $pedido_productos = new Pedido();
            $productos = $pedido_productos->getProductosByPedido($pedido->id);
        }
        require_once 'views/pedido/confirmado.php';
    }

    public function mis_pedidos(){
        if(isset($_SESSION['identity'])){
            $usuario_id = $_SESSION['identity']->id;
            $pedido = new Pedido();
            $pedido->setUsuario_id($usuario_id);
            $pedidos = $pedido->getAllByUser();
            require_once 'views/pedido/mis_pedidos.php';
        }else{
            header("Location:".base_url."usuario/login");
        }
    }

    public function mis_facturas(){
        if(isset($_SESSION['identity'])){
            $pedido = new Pedido();
            $pedido->setUsuario_id($_SESSION['identity']->id);
            $pedidos = $pedido->getAllByUser();
            require_once 'views/pedido/mis_facturas.php';
        }else{
            header("Location:".base_url."usuario/login");
        }
    }

    public function detalle(){
        if(isset($_SESSION['identity'])){
            if(isset($_GET['id'])){
                $id = $_GET['id'];
                $pedido = new Pedido();
                $pedido->setId($id);
                $pedido = $pedido->getOne();
                if(!$pedido){
                    header("Location:".base_url."pedido/mis_pedidos");
                    return;
                }

                if(!isset($_SESSION['admin']) && $pedido->usuario_id != $_SESSION['identity']->id){
                    header("Location:".base_url."pedido/mis_pedidos");
                    return;
                }

                $pedido_productos = new Pedido();
                $productos = $pedido_productos->getProductosByPedido($id);
                require_once 'views/pedido/detalle.php';
            }else{
                header("Location:".base_url."pedido/mis_pedidos");
            }
        }else{
            header("Location:".base_url."usuario/login");
        }
    }

    // --- FACTURA CON DATOS DE CONFIGURACIÓN ---
    public function factura(){
        if(!isset($_SESSION['identity'])){
            header("Location:".base_url."usuario/login");
            return;
        }

        if(!isset($_GET['id'])){
            header("Location:".base_url."pedido/mis_facturas");
            return;
        }

        $id = (int)$_GET['id'];
        $pedido = new Pedido();
        $pedido->setId($id);
        $pedido = $pedido->getOne();

        if(!$pedido || (!isset($_SESSION['admin']) && (int)$pedido->usuario_id !== (int)$_SESSION['identity']->id)){
            header("Location:".base_url."pedido/mis_facturas");
            return;
        }

        $pedido_productos = new Pedido();
        $productos = $pedido_productos->getProductosByPedido($id);

        $confModel = new Configuracion();
        $empresa = $confModel->getAll();

        require_once 'views/pedido/factura.php';
    }
    // ------------------------------------------

    public function gestion(){
        Utils::isAdmin();
        $gestion = true;
        $pedido = new Pedido();
        
        if(isset($_POST['busquedaId']) && !empty($_POST['busquedaId'])){
            $pedidos = $pedido->getById($_POST['busquedaId']);
        } elseif(isset($_POST['filtroEstado']) && $_POST['filtroEstado'] != ''){
            $pedidos = $pedido->getByStatus($_POST['filtroEstado']);
        } else {
            $pedidos = $pedido->getAll();
        }
        
        require_once 'views/pedido/mis_pedidos.php';
            $payment_error = $_SESSION['payment_error'] ?? '';
            unset($_SESSION['payment_error']);
    }

    public function estado(){
        Utils::isAdmin();
        if(isset($_POST['pedido_id']) && isset($_POST['estado'])){
            $id = $_POST['pedido_id'];
            $estado = $_POST['estado'];
            $pedido = new Pedido();
            $pedido->setId($id);
            $pedido->setEstado($estado);
            $pedido->edit();
            header("Location:".base_url.'pedido/detalle?id='.$id);
        }else{
            header("Location:".base_url);
        }
    }

    public function cancelar(){
        if(isset($_SESSION['identity']) && isset($_GET['id'])){
            $id = $_GET['id'];
            $pedido = new Pedido();
            $pedido->setId($id);
            $ped = $pedido->getOne();
            
            if($ped->usuario_id == $_SESSION['identity']->id || isset($_SESSION['admin'])){
                if($ped->estado == 'confirm'){
                    $pedido->cancelar();
                }
            }
            header("Location:".base_url.'pedido/detalle?id='.$id);
        }else{
            header("Location:".base_url);
        }
    }

    public function exportar(){
        Utils::isAdmin();
        while (ob_get_level()) { ob_end_clean(); }
        $filename = "pedidos_" . date('Y-m-d') . ".csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        fputs($output, $bom =(chr(0xEF) . chr(0xBB) . chr(0xBF)));
        fputcsv($output, array('ID Pedido', 'Usuario ID', 'Provincia', 'Ciudad', 'Direccion', 'Coste Total', 'Coste Envio', 'Metodo Pago', 'Estado', 'Fecha', 'Hora'));
        $pedido = new Pedido();
        $pedidos = $pedido->getAll();
        while($fila = $pedidos->fetch_assoc()){
            fputcsv($output, $fila);
        }
        fclose($output);
        exit();
    }
}
