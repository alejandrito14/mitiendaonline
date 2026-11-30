<h1 class="text-center mb-4">Carrito de la compra</h1>

<?php if(isset($_SESSION['carrito_error'])): ?>
    <div class="alert alert-warning text-center alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle-fill"></i> <?=htmlspecialchars($_SESSION['carrito_error'], ENT_QUOTES, 'UTF-8')?>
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

    <div class="cart-items">
        <?php foreach($carrito as $indice => $elemento): ?>
            <?php
                $producto = $elemento['producto'];
                $productoStock = new Producto();
                $productoStock->setId($producto->id);
                $stockActual = $productoStock->getOne();
            ?>
            <article class="cart-item-card">
                <div class="cart-item-image">
                    <?php if($producto->imagen != null): ?>
                        <img src="<?=base_url?>assets/img/<?=$producto->imagen?>" alt="<?=htmlspecialchars($producto->nombre, ENT_QUOTES, 'UTF-8')?>">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/120" alt="Producto sin imagen">
                    <?php endif; ?>
                </div>

                <div class="cart-item-content">
                    <div class="cart-item-heading">
                        <div>
                            <a href="<?=base_url?>producto/ver?id=<?=$producto->id?>" class="cart-item-title">
                                <?=$producto->nombre?>
                            </a>
                            <div class="cart-item-meta">
                                Stock: <?=isset($stockActual->stock) ? $stockActual->stock : '?'?> · Talla: <?=htmlspecialchars($elemento['talla'], ENT_QUOTES, 'UTF-8')?>
                            </div>
                        </div>
                        <div class="text-end">
                            <strong class="cart-item-price"><?=Utils::formatPrice($elemento['precio'])?> / pieza</strong>
                            <?php if(!empty($elemento['mayoreo'])): ?><div><span class="badge bg-success">Mayoreo</span></div><?php endif; ?>
                            <small>Subtotal: <?=Utils::formatPrice($elemento['precio'] * $elemento['unidades'])?></small>
                        </div>
                    </div>

                    <div class="cart-item-footer">
                        <div class="cart-item-controls" aria-label="Controles de producto">
                            <a href="<?=base_url?>carrito/delete?index=<?=$indice?>" class="cart-item-delete" title="Eliminar producto" aria-label="Eliminar producto">
                                <i class="bi bi-trash"></i>
                            </a>
                            <a href="<?=base_url?>carrito/down?index=<?=$indice?>" class="cart-quantity-button" title="Disminuir cantidad" aria-label="Disminuir cantidad">−</a>
                            <span class="cart-quantity-value"><?=$elemento['unidades']?></span>
                            <a href="<?=base_url?>carrito/up?index=<?=$indice?>" class="cart-quantity-button" title="Aumentar cantidad" aria-label="Aumentar cantidad">+</a>
                        </div>
                        <span class="cart-item-unit-label">Unidad<?=((int)$elemento['unidades'] === 1) ? '' : 'es'?></span>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="row g-4 mt-4 cart-summary-row">
        <div class="col-md-6">
            <a href="<?=base_url?>carrito/delete_all" class="btn btn-outline-danger mb-4" onclick="return confirm('¿Estás seguro?');">
                <i class="bi bi-x-lg"></i> Vaciar Carrito
            </a>

            <div class="card shadow-sm border-info">
                <div class="card-body">
                    <h6 class="card-title text-info"><i class="bi bi-ticket-perforated-fill"></i> ¿Tienes un cupón?</h6>
                    <p class="small text-muted">El cupón solo se aplica a productos sin precio de mayoreo.</p>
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
