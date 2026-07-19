<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Inventario - <?=date('d/m/Y')?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #525659; padding: 30px; font-family: Arial, sans-serif; }
        .page {
            background: white;
            width: 21cm;
            min-height: 29.7cm;
            margin: 0 auto;
            padding: 2cm;
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
        }
        .header { border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        .title { font-size: 24px; font-weight: bold; text-transform: uppercase; }
        .meta { font-size: 14px; color: #666; text-align: right; }
        
        table { font-size: 12px; width: 100%; }
        th { background: #f0f0f0 !important; }
        
        .total-box {
            margin-top: 20px;
            text-align: right;
            font-size: 16px;
            font-weight: bold;
            border-top: 1px solid #333;
            padding-top: 10px;
        }

        @media print {
            body { background: white; padding: 0; }
            .page { box-shadow: none; margin: 0; width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="text-center mb-3 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-lg shadow">Imprimir Reporte</button>
        <button onclick="window.close()" class="btn btn-secondary btn-lg shadow ms-2">Cerrar</button>
    </div>

    <div class="page">
        <div class="row header align-items-center">
            <div class="col-8">
                <div class="title">Reporte de Inventario</div>
                <div class="fs-5"><?=$empresa->nombre_empresa?></div>
                <div class="small text-muted">RUC: <?=$empresa->ruc?></div>
            </div>
            <div class="col-4 meta">
                Fecha: <?=date('d/m/Y')?><br>
                Hora: <?=date('H:i')?><br>
                Generado por: <?=$_SESSION['identity']->nombre?>
            </div>
        </div>

        <table class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Producto</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Stock</th>
                    <th class="text-end">Precio Unit.</th>
                    <th class="text-end">Valor Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total_stock = 0;
                $total_valor = 0;
                
                while($pro = $productos->fetch_object()): 
                    $valor_producto = $pro->precio * $pro->stock;
                    $total_valor += $valor_producto;
                    $total_stock += $pro->stock;
                ?>
                    <tr>
                        <td><?=$pro->id?></td>
                        <td><?=$pro->nombre?></td>
                        <td class="text-center">
                            <?= ($pro->activo == 1) ? 'Activo' : 'Inactivo' ?>
                        </td>
                        <td class="text-center <?= ($pro->stock < 5) ? 'fw-bold text-danger' : '' ?>">
                            <?=$pro->stock?>
                        </td>
                        
                        <td class="text-end"><?=Utils::formatPrice($pro->precio)?></td>
                        <td class="text-end"><?=Utils::formatPrice($valor_producto)?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="total-box">
            <p>Total Unidades en Almacén: <?=$total_stock?></p>
            <p class="text-success">VALORIZACIÓN TOTAL DEL INVENTARIO: <?=Utils::formatPrice($total_valor)?></p>
        </div>
        
        <div class="text-center mt-5 small text-muted">
            --- Fin del Reporte ---
        </div>
    </div>

</body>
</html>