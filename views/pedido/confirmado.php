<?php if(isset($_SESSION['pedido']) && $_SESSION['pedido'] == 'complete'): ?>
    
    <div class="text-center mb-5">
        <h1 class="display-4 text-success"><i class="bi bi-check-circle-fill"></i> ¡Pedido Confirmado!</h1>
        <p class="lead">Tu pedido ha sido guardado con éxito. En breve recibirás tu envío.</p>
    </div>

    <?php if(isset($pedido)): ?>
        <div class="card shadow">
            <div class="card-header bg-dark text-white">
                Datos del Pedido
            </div>
            <div class="card-body">
                <h3>Número de pedido: <span class="text-primary">#<?=$pedido->id?></span></h3>
                <h3>Total a pagar: <span class="text-primary">$<?=$pedido->coste?></span></h3>
                
                <hr>
                
                <h4 class="mt-4 mb-3">Productos:</h4>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Imagen</th>
                            <th>Nombre</th>
                            <th>Precio</th>
                            <th>Unidades</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($producto = $productos->fetch_object()): ?>
                            <tr>
                                <td style="width: 100px;">
                                    <?php if($producto->imagen != null): ?>
                                        <img src="<?=base_url?>assets/img/<?=$producto->imagen?>" class="img-thumbnail" width="50">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/50" class="img-thumbnail">
                                    <?php endif; ?>
                                </td>
                                <td><?=$producto->nombre?></td>
                                <td>$<?=$producto->precio?></td>
                                <td><?=$producto->unidades?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

<?php elseif(isset($_SESSION['pedido']) && $_SESSION['pedido'] != 'complete'): ?>
    <div class="alert alert-danger">
        <h1>Tu pedido NO ha podido procesarse</h1>
    </div>
<?php endif; ?>