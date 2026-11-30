<?php if(isset($pro)): ?>
    
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?=base_url?>">Inicio</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?=$pro->nombre?></li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="text-center position-relative">
                <?php if($pro->oferta == 'SI'): ?>
                    <span class="position-absolute top-0 start-0 badge bg-danger rounded-pill m-3 p-2 fs-6 shadow">¡OFERTA!</span>
                <?php endif; ?>
                
                <img id="mainImage" src="<?=Utils::showImage($pro->imagen)?>" class="img-fluid rounded shadow-sm border" style="max-height: 450px; width: 100%; object-fit: contain;">
            </div>

            <div class="d-flex justify-content-center mt-3 gap-2 overflow-auto">
                <img src="<?=Utils::showImage($pro->imagen)?>" class="img-thumbnail thumb-active" style="width: 70px; height: 70px; object-fit: cover; cursor: pointer;" onclick="changeImage(this)">
                
                <?php if(isset($galeria)): ?>
                    <?php while($img = $galeria->fetch_object()): ?>
                        <img src="<?=base_url?>assets/img/gallery/<?=$img->imagen?>" class="img-thumbnail" style="width: 70px; height: 70px; object-fit: cover; cursor: pointer;" onclick="changeImage(this)">
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-6">
            <h1 class="fw-bold mb-1"><?=$pro->nombre?></h1>
            
            <div class="mb-3 text-warning">
                <?php 
                    $media = round($stats_valoracion->media ?? 0);
                    for($i=1; $i<=5; $i++){ echo ($i <= $media) ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>'; }
                ?>
                <span class="text-muted small ms-2">(<?= $stats_valoracion->total ?> opiniones)</span>
            </div>

            <h2 class="text-primary my-3" id="productPrice"><?=Utils::formatPrice($pro->precio)?></h2>
            
            <?php if(!empty($precios_mayoreo)): ?>
                <div class="border rounded p-3 mb-3">
                    <strong>Precios de mayoreo</strong>
                    <ul class="mb-1 mt-2">
                        <?php foreach($precios_mayoreo as $nivel): ?>
                            <li>Desde <?=(int)$nivel['cantidad_minima']?> piezas: <?=Utils::formatPrice($nivel['precio'])?> por pieza</li>
                        <?php endforeach; ?>
                    </ul>
                    <small class="text-muted">Puedes combinar tallas de este producto. Si una talla tiene un precio menor, se conserva ese precio. No se acumula con cupones.</small>
                </div>
            <?php endif; ?>
            <p class="lead text-muted"><?=$pro->descripcion?></p>
            
            <div class="mt-4">
                <?php if($pro->stock > 0): ?>
                    <p class="text-success"><i class="bi bi-check-circle-fill"></i> Stock disponible: <?=$pro->stock?> unidades</p>
                    
                    <form action="<?=base_url?>carrito/add" method="POST" class="d-flex align-items-end">
                        <input type="hidden" name="producto_id" value="<?=$pro->id?>">
                        
                        <?php 
                            $mostrar_select = true;
                            if(isset($stocks_tallas) && count($stocks_tallas) == 1 && isset($stocks_tallas['Única'])){ $mostrar_select = false; }
                        ?>

                        <?php if($mostrar_select): ?>
                            <div class="me-3">
                                <label class="form-label fw-bold small">Selecciona Variante:</label>
                                <select name="talla" class="form-select" id="tallaSelect" onchange="updatePrice()">
                                    <?php foreach($stocks_tallas as $talla => $data): ?>
                                        <?php if($data['stock'] > 0): ?>
                                            <option value="<?=$talla?>" data-price="<?=Utils::formatPrice($data['precio'])?>">
                                                <?=$talla?> (Quedan: <?=$data['stock']?>)
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="talla" value="Única">
                        <?php endif; ?>

                        <div class="me-3" style="max-width: 100px;">
                            <label class="form-label fw-bold small" for="cantidadProducto">Cantidad:</label>
                            <input type="text" inputmode="numeric" data-numeric="integer" pattern="[0-9]+" class="form-control" id="cantidadProducto" name="cantidad" data-min="1" value="1" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg px-4">Añadir al Carrito</button>
                    </form>
                    <?php if(!empty($whatsapp_url)): ?>
                        <a href="<?=htmlspecialchars($whatsapp_url, ENT_QUOTES, 'UTF-8')?>" target="_blank" rel="noopener noreferrer" class="btn btn-success product-action-whatsapp btn-lg mt-3">
                            <i class="bi bi-whatsapp"></i> WhatsApp
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-danger fw-bold"><i class="bi bi-x-circle-fill"></i> Producto Agotado</p>
                    <button class="btn btn-secondary btn-lg px-5" disabled>Sin Stock</button>
                    <?php if(!empty($whatsapp_url)): ?>
                        <a href="<?=htmlspecialchars($whatsapp_url, ENT_QUOTES, 'UTF-8')?>" target="_blank" rel="noopener noreferrer" class="btn btn-success product-action-whatsapp btn-lg mt-3">
                            <i class="bi bi-whatsapp"></i> WhatsApp
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row mt-5">
        <div class="col-12">
            <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button">Opiniones y Reseñas</button>
                </li>
            </ul>
            <div class="tab-content p-4 border border-top-0 bg-light" id="myTabContent">
                <?php if(isset($_SESSION['identity'])): ?>
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Deja tu opinión</h5>
                            <form action="<?=base_url?>valoracion/save" method="POST">
                                <input type="hidden" name="producto_id" value="<?=$pro->id?>">
                                <div class="mb-2">
                                    <select name="nota" class="form-select w-auto"><option value="5">⭐⭐⭐⭐⭐</option><option value="4">⭐⭐⭐⭐</option><option value="3">⭐⭐⭐</option></select>
                                </div>
                                <div class="mb-2"><textarea name="comentario" class="form-control" placeholder="Escribe tu experiencia..." required></textarea></div>
                                <button type="submit" class="btn btn-dark btn-sm">Publicar Opinión</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if($opiniones->num_rows > 0): ?>
                    <?php while($op = $opiniones->fetch_object()): ?>
                        <div class="d-flex mb-3 border-bottom pb-3">
                            <div class="flex-shrink-0">
                                <img src="<?= $op->imagen ? base_url.'assets/img/users/'.$op->imagen : 'https://via.placeholder.com/50' ?>" class="rounded-circle" width="50" height="50" style="object-fit: cover;">
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-0"><?=$op->nombre?> <small class="text-muted ms-2"><?=$op->fecha?></small></h6>
                                <div class="text-warning small"><?php for($i=1; $i<=5; $i++){ echo ($i <= $op->nota) ? '★' : '☆'; } ?></div>
                                <p class="mb-0"><?=$op->comentario?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted">Aún no hay opiniones.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="mt-5 pt-5 border-top">
        <h3 class="mb-4">También te podría interesar</h3>
        <div class="row">
            <?php 
            $counter = 0;
            while($rel = $relacionados->fetch_object()): 
                if($rel->id == $pro->id) continue;
                if($counter >= 3) break;
                $counter++;
            ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="row g-0 align-items-center">
                            <div class="col-4 p-2 text-center">
                                <img src="<?=Utils::showImage($rel->imagen)?>" class="img-fluid rounded" style="max-height: 80px;">
                            </div>
                            <div class="col-8">
                                <div class="card-body p-2">
                                    <h6 class="card-title mb-1 small text-truncate"><?=$rel->nombre?></h6>
                                    <p class="card-text text-primary fw-bold mb-1"><?=Utils::formatPrice($rel->precio)?></p>
                                    <a href="<?=base_url?>producto/ver?id=<?=$rel->id?>" class="btn btn-sm btn-outline-dark stretched-link">Ver</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <?php if(isset($productos_historial) && $productos_historial && $productos_historial->num_rows > 0): ?>
    <div class="mt-5 pt-4 pb-4 px-4 bg-white rounded shadow-sm border">
        <h5 class="mb-3 text-secondary"><i class="bi bi-clock-history"></i> Visto Recientemente</h5>
        <div class="row flex-nowrap overflow-auto pb-2">
            <?php while($hist = $productos_historial->fetch_object()): ?>
                <div class="col-6 col-md-2">
                    <div class="card h-100 border-0">
                        <a href="<?=base_url?>producto/ver?id=<?=$hist->id?>">
                            <img src="<?=Utils::showImage($hist->imagen)?>" class="card-img-top rounded" style="height: 100px; object-fit: contain;">
                        </a>
                        <div class="card-body p-1 text-center">
                            <p class="card-title small text-truncate mb-0">
                                <a href="<?=base_url?>producto/ver?id=<?=$hist->id?>" class="text-decoration-none text-dark"><?=$hist->nombre?></a>
                            </p>
                            <p class="card-text text-danger small fw-bold"><?=Utils::formatPrice($hist->precio)?></p>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

<?php else: ?>
    <h1>El producto no existe</h1>
<?php endif; ?>

<script>
    // JS para cambiar imagen principal
    function changeImage(element) {
        document.getElementById('mainImage').src = element.src;
    }

    // JS para actualizar precio según talla
    function updatePrice() {
        var select = document.getElementById('tallaSelect');
        if(select){
            var selectedOption = select.options[select.selectedIndex];
            var newPrice = selectedOption.getAttribute('data-price');
            if(newPrice) {
                document.getElementById('productPrice').innerText = newPrice;
            }
        }
    }
    
    // Ejecutar al cargar
    window.onload = function() {
        updatePrice();
    };
</script>
