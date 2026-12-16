<?php
class Inventario {
    private $db;
    public function __construct($db) { $this->db = $db; }

    // El llamador abre y confirma la transacción. Se bloquea primero el producto y después la talla.
    public function mover(int $tallaId, int $cantidad, string $tipo, string $motivo, string $observaciones = '', ?int $pedidoId = null, ?int $usuarioId = null, ?string $clave = null): void {
        if ($cantidad === 0) throw new RuntimeException('La cantidad debe ser mayor que cero.');
        $q = $this->db->prepare('SELECT producto_id FROM productos_tallas WHERE id=?');
        $q->bind_param('i', $tallaId); $q->execute(); $ref = $q->get_result()->fetch_assoc(); $q->close();
        if (!$ref) throw new RuntimeException('La variante seleccionada ya no existe.');
        $producto = (int)$ref['producto_id'];
        $q = $this->db->prepare('SELECT id FROM productos WHERE id=? FOR UPDATE');
        $q->bind_param('i', $producto); $q->execute(); $exists = $q->get_result()->fetch_assoc(); $q->close();
        if (!$exists) throw new RuntimeException('El producto ya no existe.');
        $q = $this->db->prepare('SELECT talla,stock FROM productos_tallas WHERE id=? AND producto_id=? FOR UPDATE');
        $q->bind_param('ii', $tallaId, $producto); $q->execute(); $row = $q->get_result()->fetch_assoc(); $q->close();
        if (!$row) throw new RuntimeException('La variante seleccionada ya no existe.');
        $anterior = (int)$row['stock']; $nuevo = $anterior + $cantidad;
        if ($nuevo < 0) throw new RuntimeException('No hay existencias suficientes para esta operación.');
        if ($nuevo > 2147483647) throw new RuntimeException('La existencia supera el máximo permitido.');
        $talla = $row['talla'];
        $q = $this->db->prepare('UPDATE productos_tallas SET stock=? WHERE id=?');
        $q->bind_param('ii', $nuevo, $tallaId); $q->execute(); $q->close();
        $q = $this->db->prepare('UPDATE productos SET stock=(SELECT COALESCE(SUM(stock),0) FROM productos_tallas WHERE producto_id=?) WHERE id=?');
        $q->bind_param('ii', $producto, $producto); $q->execute(); $q->close();
        $q = $this->db->prepare('INSERT INTO inventario_movimientos (producto_id,talla_id,talla,tipo,cantidad,stock_anterior,stock_nuevo,motivo,observaciones,pedido_id,usuario_id,clave_operacion) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
        $q->bind_param('iissiiissiis', $producto, $tallaId, $talla, $tipo, $cantidad, $anterior, $nuevo, $motivo, $observaciones, $pedidoId, $usuarioId, $clave);
        $q->execute(); $q->close();
    }

    // Se valida todo antes de cambiar cualquier talla, importante para la revisión de Stripe.
    public function venta(int $pedidoId, ?int $usuarioId = null): ?string {
        $q = $this->db->prepare('SELECT producto_id,talla,SUM(unidades) unidades FROM lineas_pedidos WHERE pedido_id=? GROUP BY producto_id,talla ORDER BY producto_id,talla');
        $q->bind_param('i', $pedidoId); $q->execute(); $lineas = $q->get_result()->fetch_all(MYSQLI_ASSOC); $q->close();
        if (!$lineas) return 'El pedido no tiene productos.';
        $items = [];
        foreach ($lineas as $linea) {
            $producto = (int)$linea['producto_id']; $talla = $linea['talla']; $cantidad = (int)$linea['unidades'];
            if ($cantidad <= 0) return 'El pedido contiene una cantidad inválida.';
            $q = $this->db->prepare('SELECT id FROM productos WHERE id=? FOR UPDATE');
            $q->bind_param('i', $producto); $q->execute(); $p = $q->get_result()->fetch_assoc(); $q->close();
            $q = $this->db->prepare('SELECT id,stock FROM productos_tallas WHERE producto_id=? AND talla=? FOR UPDATE');
            $q->bind_param('is', $producto, $talla); $q->execute(); $rows = $q->get_result()->fetch_all(MYSQLI_ASSOC); $q->close();
            if (!$p || count($rows) !== 1 || (int)$rows[0]['stock'] < $cantidad) return 'No hay existencias suficientes para completar el pedido.';
            $items[] = [(int)$rows[0]['id'], $cantidad];
        }
        foreach ($items as [$id, $cantidad]) $this->mover($id, -$cantidad, 'venta', 'Venta', '', $pedidoId, $usuarioId, "venta:$pedidoId:$id");
        return null;
    }

    public function cancelarPedido(int $pedidoId, ?int $usuarioId): void {
        // Los pedidos anteriores a la instalación no tienen una salida histórica; se usa su detalle.
        $q = $this->db->prepare('SELECT producto_id,talla,SUM(unidades) unidades FROM lineas_pedidos WHERE pedido_id=? GROUP BY producto_id,talla ORDER BY producto_id,talla');
        $q->bind_param('i', $pedidoId); $q->execute(); $lineas = $q->get_result()->fetch_all(MYSQLI_ASSOC); $q->close();
        if (!$lineas) throw new RuntimeException('El pedido no tiene productos.');
        foreach ($lineas as $linea) {
            $p = (int)$linea['producto_id']; $t = $linea['talla']; $n = (int)$linea['unidades'];
            $q = $this->db->prepare('SELECT id FROM productos_tallas WHERE producto_id=? AND talla=?');
            $q->bind_param('is', $p, $t); $q->execute(); $rows = $q->get_result()->fetch_all(MYSQLI_ASSOC); $q->close();
            if (count($rows) !== 1 || $n <= 0) throw new RuntimeException('No se pudo identificar una variante del pedido.');
            $id = (int)$rows[0]['id'];
            $this->mover($id, $n, 'cancelacion', 'Cancelación de venta', '', $pedidoId, $usuarioId, "cancelacion:$pedidoId:$id");
        }
    }
}
