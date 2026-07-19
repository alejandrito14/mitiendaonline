<h1 class="text-center mb-4">Carrito de la compra</h1>

<?php if(isset($_SESSION['carrito_error'])): ?>
    <div class="alert alert-warning text-center alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill"></i> <?=$_SESSION['carrito_error']?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php Utils::deleteSession('carrito_error'); ?>
<?php endif; ?>

<?php if(isset($_SESSION['cupon_error'])): ?>
    <div class="alert alert-danger text-center alert-dismissible fade show">
        <i class="bi bi-x-circle"></i> <?=$_SESSION['cupon_error']?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php Utils::deleteSession('cupon_error'); ?>
<?php endif; ?>

<?php if(isset($_SESSION['cupon_success'])): ?>
    <div class="alert alert-success text-center alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?=$_SESSION['cupon_success']?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php Utils::deleteSession('cupon_success'); ?>
<?php endif; ?>


<?php if(isset($_SESSION['carrito']) && count($_SESSION['carrito']) >= 1): ?>

    <table class="table table-bordered table-hover align-middle">
        <thead class="table-dark text-center">
            <tr>
                <th>Imagen</th>
                <th>Producto</th>
                <th>Talla</th> <th>Precio</th>
                <th>Unidades</th>
                <th>Eliminar</th>
            </tr>
        </thead>
        <tbody>
            <?php 
                foreach($carrito as $indice => $elemento): 
                $producto = $elemento['producto'];
            ?>
            <tr>
                <td class="text-center">
                    <?php if($producto->imagen != null): ?>
                        <img src="<?=base_url?>assets/img/<?=$producto->imagen?>" class="img-thumbnail" width="60">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/60" class="img-thumbnail">
                    <?php endif; ?>
                </td>
                <td>
                    <a href="<?=base_url?>producto/ver?id=<?=$producto->id?>" class="text-decoration-none text-dark fw-bold">
                        <?=$producto->nombre?>
                    </a>
                    <?php
                        $productoStock = new Producto();
                        $productoStock->setId($producto->id);
                        $stockActual = $productoStock->getOne();
                    ?>
                    <div class="text-muted small">Stock: <?=isset($stockActual->stock) ? $stockActual->stock : '?' ?></div>
                </td>
                
                <td class="text-center fw-bold text-uppercase">
                    <?=$elemento['talla']?>
                </td>
                
                <td class="text-center"><?=Utils::formatPrice($elemento['precio'])?></td>
                <td class="text-center">
                    <div class="btn-group" role="group">
                        <a href="<?=base_url?>carrito/down?index=<?=$indice?>" class="btn btn-sm btn-outline-secondary">-</a>
                        <button type="button" class="btn btn-sm btn-light" disabled><?=$elemento['unidades']?></button>
                        <a href="<?=base_url?>carrito/up?index=<?=$indice?>" class="btn btn-sm btn-outline-secondary">+</a>
                    </div>
                </td>
                <td class="text-center">
                    <a href="<?=base_url?>carrito/delete?index=<?=$indice?>" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="row mt-4">
        <div class="col-md-6">
            <a href="<?=base_url?>carrito/delete_all" class="btn btn-outline-danger mb-4" onclick="return confirm('¿Estás seguro?');">
                <i class="bi bi-x-lg"></i> Vaciar Carrito
            </a>

            <div class="card shadow-sm border-info">
                <div class="card-body">
                    <h6 class="card-title text-info"><i class="bi bi-ticket-perforated-fill"></i> ¿Tienes un cupón?</h6>
                    <?php if(!isset($_SESSION['cupon'])): ?>
                        <form action="<?=base_url?>carrito/aplicarCupon" method="POST" class="input-group">
                            <input type="text" name="codigo" class="form-control" placeholder="Ingresa tu código" required>
                            <button class="btn btn-info text-white" type="submit">Aplicar</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-success mb-0 d-flex justify-content-between align-items-center">
                            <span>
                                <strong><?=$_SESSION['cupon']['codigo']?></strong> aplicado (<?=$_SESSION['cupon']['porcentaje']?>% Dto.)
                            </span>
                            <a href="<?=base_url?>carrito/borrarCupon" class="btn btn-sm btn-outline-danger"><i class="bi bi-x"></i></a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card bg-light">
                <div class="card-body">
                    <?php $stats = Utils::statsCarrito(); ?>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span><?=Utils::formatPrice($stats['total'])?></span>
                    </div>

                    <?php if(isset($_SESSION['cupon'])): ?>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Descuento (<?=$_SESSION['cupon']['porcentaje']?>%):</span>
                            <span>- <?=Utils::formatPrice($stats['descuento'])?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <h3 class="fw-bold">Total Final:</h3>
                            <h3 class="fw-bold text-primary"><?=Utils::formatPrice($stats['total_con_descuento'])?></h3>
                        </div>
                    <?php else: ?>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <h3 class="fw-bold">Total:</h3>
                            <h3 class="fw-bold text-primary"><?=Utils::formatPrice($stats['total'])?></h3>
                        </div>
                    <?php endif; ?>

                    <div class="d-grid">
                        <a href="<?=base_url?>pedido/hacer" class="btn btn-success btn-lg">
                            Confirmar Pedido <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="alert alert-info text-center p-5">
        <i class="bi bi-cart-x display-1"></i>
        <h4 class="mt-3">El carrito está vacío</h4>
        <p>Añade algún producto para comenzar</p>
        <a href="<?=base_url?>" class="btn btn-primary">Ver productos</a>
    </div>
<?php endif; ?>
