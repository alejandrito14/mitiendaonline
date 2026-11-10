<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if(isset($categoria)): ?>
    <h1 class="text-center mb-5"><?= $categoria->nombre ?></h1>
    
    <?php if($productos->num_rows == 0): ?>
        <div class="alert alert-warning">No hay productos para mostrar en esta categoría</div>
    <?php else: ?>
        
        <div class="row">
            <?php while($pro = $productos->fetch_object()): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm product-card <?=$pro->stock == 0 ? 'opacity-75' : ''?>">
                        
                        <?php if($pro->imagen != null): ?>
                            <img src="<?=base_url?>assets/img/<?=$pro->imagen?>" class="card-img-top p-3" alt="<?=$pro->nombre?>">
                        <?php else: ?>
                            <img src="https://via.placeholder.com/300x200?text=Sin+Imagen" class="card-img-top" alt="Sin imagen">
                        <?php endif; ?>
                        
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?=$pro->nombre?></h5>
                            <p class="card-text text-muted"><?=Utils::formatPrice($pro->precio)?></p>
                            
                            <?php if($pro->stock > 0): ?>
                                <p class="text-success" style="font-size: 0.9rem;">
                                    <i class="bi bi-box-seam"></i> Stock: <?=$pro->stock?>
                                </p>
                            <?php endif; ?>

                            <div class="d-flex gap-2 mt-auto">
                                <?php if($pro->stock > 0): ?>
                                    <a href="<?=base_url?>carrito/add?id=<?=$pro->id?>" class="btn btn-primary flex-grow-1">
                                        <i class="bi bi-cart-plus"></i> Comprar
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-danger flex-grow-1" disabled>
                                        <i class="bi bi-x-circle"></i> AGOTADO
                                    </button>
                                <?php endif; ?>

                                <?php if($whatsapp_activo): ?>
                                    <a href="https://wa.me/<?=$whatsapp_numero_completo?>?text=<?=rawurlencode('Hola, me interesa el producto: ' . $pro->nombre)?>" target="_blank" rel="noopener noreferrer" class="btn btn-success product-action-whatsapp" title="WhatsApp" aria-label="WhatsApp">
                                        <i class="bi bi-whatsapp"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        
    <?php endif; ?>

<?php else: ?>
    <h1>La categoría no existe</h1>
<?php endif; ?>
