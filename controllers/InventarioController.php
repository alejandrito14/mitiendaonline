<?php
require_once 'models/Inventario.php';
class InventarioController {
    private const MOTIVOS = [
        'compra_proveedor' => ['Compra a proveedor', 1],
        'devolucion_cliente' => ['Devolución de cliente', 1],
        'ajuste_entrada' => ['Ajuste por conteo: entrada', 1],
        'otra_entrada' => ['Otra entrada', 1],
        'danado' => ['Producto dañado o defectuoso', -1],
        'perdida' => ['Pérdida o extravío', -1],
        'uso_interno' => ['Uso interno o muestra', -1],
        'devolucion_proveedor' => ['Devolución a proveedor', -1],
        'ajuste_salida' => ['Ajuste por conteo: salida', -1],
        'otra_salida' => ['Otra salida', -1],
    ];
    private function admin(): bool {
        if (empty($_SESSION['admin'])) { http_response_code(403); return false; }
        return true;
    }
    public function index() {
        if (!$this->admin()) return;
        $db = Database::connect();
        if (empty($_SESSION['inventario_csrf'])) $_SESSION['inventario_csrf'] = bin2hex(random_bytes(32));
        $motivos = self::MOTIVOS;
        $variantes = $db->query('SELECT pt.id,pt.talla,pt.stock,p.nombre FROM productos_tallas pt JOIN productos p ON p.id=pt.producto_id ORDER BY p.nombre,pt.talla')->fetch_all(MYSQLI_ASSOC);
        $filtros = $this->filtros();
        extract($filtros);
        $q = $this->consultarMovimientos($db, $filtros, true);
        $movimientos = $q->get_result()->fetch_all(MYSQLI_ASSOC); $q->close();
        $productos = $db->query('SELECT id,nombre FROM productos ORDER BY nombre')->fetch_all(MYSQLI_ASSOC);
        $tallas = array_values(array_unique(array_column($variantes, 'talla'))); sort($tallas, SORT_NATURAL); 
        $mensaje = $_SESSION['inventario_mensaje'] ?? null; unset($_SESSION['inventario_mensaje']);
        require 'views/inventario/index.php';
    }
    private function filtros(): array {
        $producto = filter_var($_GET['producto'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $tipo = is_string($_GET['tipo'] ?? null) ? $_GET['tipo'] : '';
        if (!in_array($tipo, ['saldo_inicial','venta','cancelacion','entrada','salida','devolucion'], true)) $tipo = '';
        $talla = is_string($_GET['talla'] ?? null) ? $_GET['talla'] : '';
        if (mb_strlen($talla) > 10) $talla = '';
        $fechas = [];
        foreach (['desde', 'hasta'] as $key) {
            $valor = is_string($_GET[$key] ?? null) ? $_GET[$key] : '';
            $fecha = DateTime::createFromFormat('!Y-m-d', $valor);
            $fechas[$key] = $fecha && $fecha->format('Y-m-d') === $valor ? $valor : '';
        }
        return ['producto' => $producto, 'talla' => $talla, 'tipo' => $tipo, 'desde' => $fechas['desde'], 'hasta' => $fechas['hasta']];
    }

    private function consultarMovimientos($db, array $filtros, bool $limitar) {
        $where = []; $params = []; $types = '';
        if ($filtros['producto']) { $where[] = 'm.producto_id=?'; $types .= 'i'; $params[] = $filtros['producto']; }
        if ($filtros['talla'] !== '') { $where[] = 'm.talla=?'; $types .= 's'; $params[] = $filtros['talla']; }
        if ($filtros['tipo'] !== '') { $where[] = 'm.tipo=?'; $types .= 's'; $params[] = $filtros['tipo']; }
        if ($filtros['desde'] !== '') { $where[] = 'm.fecha>=?'; $types .= 's'; $params[] = $filtros['desde']; }
        if ($filtros['hasta'] !== '') { $where[] = 'm.fecha<DATE_ADD(?, INTERVAL 1 DAY)'; $types .= 's'; $params[] = $filtros['hasta']; }
        $sql = 'SELECT m.fecha, m.producto_id, m.talla, m.motivo, m.cantidad, m.stock_anterior, m.stock_nuevo, m.pedido_id, m.observaciones, p.nombre, u.nombre usuario FROM inventario_movimientos m LEFT JOIN productos p ON p.id=m.producto_id LEFT JOIN usuarios u ON u.id=m.usuario_id'.($where ? ' WHERE '.implode(' AND ', $where) : '').' ORDER BY m.id DESC'.($limitar ? ' LIMIT 200' : '');
        $q = $db->prepare($sql);
        if ($params) $q->bind_param($types, ...$params);
        $q->execute();
        return $q;
    }

    public function exportar() {
        if (!$this->admin()) return;
        require_once 'helpers/inventario_excel.php';
        $archivo = null;
        try {
            $db = Database::connect();
            $q = $this->consultarMovimientos($db, $this->filtros(), false);
            $q->bind_result($fecha, $productoId, $talla, $motivo, $cantidad, $anterior, $nuevo, $pedidoId, $observaciones, $nombre, $usuario);
            $filas = (static function () use ($q, &$fecha, &$productoId, &$talla, &$motivo, &$cantidad, &$anterior, &$nuevo, &$pedidoId, &$observaciones, &$nombre, &$usuario) {
                while ($q->fetch()) yield [$fecha, $nombre ?? ('Producto #'.$productoId), $talla, $motivo, (int)$cantidad, (int)$anterior, (int)$nuevo, $pedidoId === null ? '' : (int)$pedidoId, $usuario ?? 'Sistema', $observaciones];
            })();
            $archivo = InventarioExcel::crear($filas);
            $q->close();
            if (ob_get_level() > 0) ob_end_clean();
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="inventario_'.date('Y-m-d').'.xlsx"');
            header('Content-Length: '.filesize($archivo));
            header('X-Content-Type-Options: nosniff');
            readfile($archivo);
        } catch (Throwable $e) {
            error_log('Error al exportar inventario: '.get_class($e).' '.$e->getMessage());
            http_response_code(500);
            $detalle = $e instanceof RuntimeException && !($e instanceof mysqli_sql_exception) ? $e->getMessage() : 'Inténtalo nuevamente.';
            echo 'No se pudo generar el archivo de inventario. '.htmlspecialchars($detalle, ENT_QUOTES, 'UTF-8');
        } finally {
            if ($archivo !== null && is_file($archivo)) unlink($archivo);
        }
    }

    public function registrar() {
        if (!$this->admin()) return;
        $token = $_POST['csrf'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token) || empty($_SESSION['inventario_csrf']) || !hash_equals($_SESSION['inventario_csrf'], $token)) { http_response_code(400); return; }
        $tallaId = filter_var($_POST['talla_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $cantidad = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>2147483647]]);
        $motivo = $_POST['motivo'] ?? ''; $obs = trim((string)($_POST['observaciones'] ?? ''));
        $pedidoId = filter_var($_POST['pedido_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: null;
        try {
            if (!$tallaId || !$cantidad || !is_string($motivo) || !isset(self::MOTIVOS[$motivo]) || mb_strlen($obs) > 255) throw new RuntimeException('Revisa la variante, cantidad, motivo y observaciones.');
            if (in_array($motivo, ['otra_entrada','otra_salida'], true) && $obs === '') throw new RuntimeException('Describe el motivo en observaciones.');
            if ($motivo === 'devolucion_cliente' && !$pedidoId) throw new RuntimeException('Indica el número de pedido de la devolución.');
            if ($motivo !== 'devolucion_cliente' && $pedidoId) throw new RuntimeException('El número de pedido solo aplica a devoluciones de clientes.');
            $db = Database::connect(); $db->begin_transaction();
            if ($pedidoId) {
                $q = $db->prepare('SELECT estado FROM pedidos WHERE id=? FOR UPDATE'); $q->bind_param('i', $pedidoId); $q->execute(); $pedido = $q->get_result()->fetch_assoc(); $q->close();
                if (!$pedido || !in_array($pedido['estado'], ['sended','delivered'], true)) throw new RuntimeException('La devolución requiere un pedido enviado o entregado.');
                $q = $db->prepare('SELECT COALESCE(SUM(lp.unidades),0) total FROM lineas_pedidos lp JOIN productos_tallas pt ON pt.producto_id=lp.producto_id AND pt.talla=lp.talla WHERE lp.pedido_id=? AND pt.id=?');
                $q->bind_param('ii', $pedidoId, $tallaId); $q->execute(); $vendido = (int)$q->get_result()->fetch_assoc()['total']; $q->close();
                $q = $db->prepare("SELECT COALESCE(SUM(cantidad),0) total FROM inventario_movimientos WHERE pedido_id=? AND talla_id=? AND tipo='devolucion'");
                $q->bind_param('ii', $pedidoId, $tallaId); $q->execute(); $devuelto = (int)$q->get_result()->fetch_assoc()['total']; $q->close();
                if ($cantidad > $vendido - $devuelto) throw new RuntimeException('La cantidad supera las unidades pendientes de devolución en ese pedido.');
            }
            [$etiqueta, $signo] = self::MOTIVOS[$motivo];
            $tipo = $pedidoId ? 'devolucion' : ($signo > 0 ? 'entrada' : 'salida');
            (new Inventario($db))->mover($tallaId, $cantidad * $signo, $tipo, $etiqueta, $obs, $pedidoId, isset($_SESSION['identity']->id) ? (int)$_SESSION['identity']->id : null, 'manual:'.hash('sha256', $token));
            $db->commit(); unset($_SESSION['inventario_csrf']);
            $_SESSION['inventario_mensaje'] = ['success', 'Movimiento registrado correctamente.'];
        } catch (Throwable $e) {
            if (isset($db)) $db->rollback();
            error_log('Inventario: '.get_class($e).' '.$e->getMessage());
            $_SESSION['inventario_mensaje'] = ['danger', $e instanceof RuntimeException && !($e instanceof mysqli_sql_exception) ? $e->getMessage() : 'No se pudo registrar el movimiento. Verifica que el SQL esté instalado.'];
        }
        header('Location:'.base_url.'inventario/index');
    }
}
