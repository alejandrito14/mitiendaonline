<?php if(isset($banners) && $banners->num_rows > 0 && !isset($_GET['page']) && !isset($_GET['sort'])): ?>
    <div id="carouselBanners" class="carousel slide mb-5 shadow-lg rounded overflow-hidden" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <?php $bannerIndex = 0; while($bannerItem = $banners->fetch_object()): ?>
                <button type="button" data-bs-target="#carouselBanners" data-bs-slide-to="<?=$bannerIndex?>" class="<?= $bannerIndex === 0 ? 'active' : '' ?>" aria-label="Banner <?=$bannerIndex + 1?>"></button>
            <?php $bannerIndex++; endwhile; ?>
        </div>
        <div class="carousel-inner">
            <?php 
                $banners->data_seek(0);
                $activeBanner = true;
                while($banner = $banners->fetch_object()): 
            ?>
                <div class="carousel-item <?= $activeBanner ? 'active' : '' ?>" data-bs-interval="5000">
                    <a href="<?=!empty($banner->enlace) ? $banner->enlace : '#'?>" class="text-decoration-none">
                        <div class="position-relative" style="min-height: 320px; background: linear-gradient(135deg, #171717 0%, #242424 52%, #5a4700 100%);">
                            <img src="<?=base_url?>assets/img/banners/<?=$banner->imagen?>" class="w-100 h-100 position-absolute top-0 start-0" style="object-fit: cover; opacity: 0.38;" alt="<?=$banner->titulo?>">
                            <div class="position-relative container h-100 d-flex align-items-center py-5" style="min-height: 320px;">
                                <div class="row w-100 align-items-center">
                                    <div class="col-lg-7 text-white">
                                        <span class="badge bg-danger mb-3 px-3 py-2">Destacado</span>
                                        <h2 class="display-5 fw-bold mb-3 text-white"><?=$banner->titulo?></h2>
                                        <p class="lead mb-4"><?=nl2br(htmlspecialchars($banner->subtitulo))?></p>
                                        <?php if(!empty($banner->enlace) && $banner->enlace !== '#'): ?>
                                            <span class="btn btn-light btn-lg px-4">Ver más</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-lg-5 d-none d-lg-flex justify-content-center">
                                        <div class="bg-white bg-opacity-10 rounded-4 p-3 shadow" style="backdrop-filter: blur(6px);">
                                            <img src="<?=base_url?>assets/img/banners/<?=$banner->imagen?>" class="img-fluid rounded-3" style="max-height: 260px; object-fit: contain;" alt="<?=$banner->titulo?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php 
                $activeBanner = false;
                endwhile; 
            ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#carouselBanners" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Anterior</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carouselBanners" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Siguiente</span>
        </button>
    </div>
<?php endif; ?>

<?php if(isset($ofertas) && $ofertas->num_rows > 0 && !isset($_GET['page']) && !isset($_GET['sort'])): ?>
    <div id="carouselOfertas" class="carousel slide mb-5 shadow rounded overflow-hidden" data-bs-ride="carousel">
        <div class="carousel-inner">
            <?php 
                $active = true;
                while($oferta = $ofertas->fetch_object()): 
            ?>
                <div class="carousel-item <?= $active ? 'active' : '' ?>" data-bs-interval="4000">
                    <div class="d-flex bg-dark text-white align-items-center" style="min-height: 350px;">
                        
                        <div class="col-md-6 p-0 text-center bg-white h-100 d-flex align-items-center justify-content-center" style="min-height: 350px;">
                            <img src="<?=Utils::showImage($oferta->imagen)?>" class="img-fluid" style="max-height: 280px;" alt="<?=$oferta->nombre?>">
                        </div>
                        
                        <div class="col-md-6 p-5">
                            <span class="badge bg-danger mb-2">¡SÚPER OFERTA!</span>
                            <h2 class="display-5 fw-bold"><?=$oferta->nombre?></h2>
                            <p class="lead"><?=substr($oferta->descripcion, 0, 80)?>...</p>
                            
                            <h3 class="text-warning mb-3"><?=Utils::formatPrice($oferta->precio)?></h3>
                            
                            <a href="<?=base_url?>producto/ver?id=<?=$oferta->id?>" class="btn btn-light btn-lg px-4">Ver Oferta</a>
                        </div>
                    </div>
                </div>
            <?php 
                $active = false; 
                endwhile; 
            ?>
        </div>
        
        <button class="carousel-control-prev" type="button" data-bs-target="#carouselOfertas" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Anterior</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carouselOfertas" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Siguiente</span>
        </button>
    </div>
<?php endif; ?>


<h1 class="text-center mb-4">Catálogo de Productos</h1>

<div class="card mb-4 bg-light border-0 catalog-filters">
    <div class="card-body">
        <form action="<?=base_url?>" method="GET" class="row g-3 align-items-end catalog-filter-form">
            
            <div class="col-md-3">
                <label class="form-label text-muted small">Precio Mínimo</label>
                <div class="input-group">
                    <span class="input-group-text"><?=Utils::getMonedaSymbol()?></span>
                    <input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" name="min_price" class="form-control" placeholder="0" value="<?= isset($_GET['min_price']) ? $_GET['min_price'] : '' ?>">
                </div>
            </div>
            
            <div class="col-md-3">
                <label class="form-label text-muted small">Precio Máximo</label>
                <div class="input-group">
                    <span class="input-group-text"><?=Utils::getMonedaSymbol()?></span>
                    <input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" name="max_price" class="form-control" placeholder="Max" value="<?= isset($_GET['max_price']) ? $_GET['max_price'] : '' ?>">
                </div>
            </div>
            
            <div class="col-md-4">
                <label class="form-label text-muted small">Ordenar por</label>
                <select name="sort" class="form-select">
                    <option value="new" <?= (isset($_GET['sort']) && $_GET['sort'] == 'new') ? 'selected' : '' ?>>Más Nuevos</option>
                    <option value="price_asc" <?= (isset($_GET['sort']) && $_GET['sort'] == 'price_asc') ? 'selected' : '' ?>>Precio: Menor a Mayor</option>
                    <option value="price_desc" <?= (isset($_GET['sort']) && $_GET['sort'] == 'price_desc') ? 'selected' : '' ?>>Precio: Mayor a Menor</option>
                    <option value="name_asc" <?= (isset($_GET['sort']) && $_GET['sort'] == 'name_asc') ? 'selected' : '' ?>>Nombre (A-Z)</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <button type="submit" class="btn btn-dark w-100"><i class="bi bi-funnel"></i> Filtrar</button>
            </div>
        </form>
        
        <?php if(isset($_GET['min_price']) || isset($_GET['sort'])): ?>
            <div class="mt-2 text-end">
                <a href="<?=base_url?>" class="text-danger text-decoration-none small"><i class="bi bi-x-circle"></i> Limpiar filtros</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <?php if($productos->num_rows == 0): ?>
        <div class="col-12 text-center text-muted py-5">
            <h3><i class="bi bi-search"></i> No se encontraron productos con estos filtros.</h3>
            <a href="<?=base_url?>" class="btn btn-outline-primary mt-3">Ver todo el catálogo</a>
        </div>
    <?php else: ?>
        <?php while($pro = $productos->fetch_object()): ?>
            
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm product-card <?=$pro->stock == 0 ? 'opacity-75' : ''?>">
                    
                    <?php if($pro->oferta == 'SI'): ?>
                        <span class="position-absolute top-0 start-0 badge bg-danger m-2">OFERTA</span>
                    <?php endif; ?>

                    <a href="<?=base_url?>producto/ver?id=<?=$pro->id?>">
                        <img src="<?=Utils::showImage($pro->imagen)?>" class="card-img-top p-3" alt="<?=$pro->nombre?>" style="height: 250px; object-fit: contain;">
                    </a>
                    
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title">
                            <a href="<?=base_url?>producto/ver?id=<?=$pro->id?>" class="text-decoration-none text-dark">
                                <?=$pro->nombre?>
                            </a>
                        </h5>
                        
                        <p class="card-text text-muted fs-5"><?=Utils::formatPrice($pro->precio)?></p>
                        
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <?php if($pro->stock > 0): ?>
                                <a href="<?=base_url?>producto/ver?id=<?=$pro->id?>" class="btn btn-primary flex-grow-1 me-2">
                                    <i class="bi bi-cart-plus"></i> Ver Opciones
                                </a>
                            <?php else: ?>
                                <button class="btn btn-danger flex-grow-1 me-2" disabled>AGOTADO</button>
                            <?php endif; ?>

                            <?php if($whatsapp_activo): ?>
                                <a href="https://wa.me/<?=$whatsapp_numero_completo?>?text=<?=rawurlencode('Hola, me interesa el producto: ' . $pro->nombre)?>" target="_blank" rel="noopener noreferrer" class="btn btn-success product-action-whatsapp me-2" title="WhatsApp" aria-label="WhatsApp">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                            <?php endif; ?>

                            <?php $is_favorito = isset($favoritos_ids) && in_array((int)$pro->id, $favoritos_ids); ?>
                            <a href="<?=base_url?>favorito/add?id=<?=$pro->id?>" class="js-fav-toggle btn <?=$is_favorito ? 'btn-danger' : 'btn-outline-danger'?>" title="<?=$is_favorito ? 'Quitar de favoritos' : 'Añadir a favoritos'?>">
                                <i class="bi <?=$is_favorito ? 'bi-heart-fill' : 'bi-heart'?>"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        <?php endwhile; ?>
    <?php endif; ?>
</div>

<?php
    $filtros_paginacion = array_intersect_key($_GET, array_flip(['min_price', 'max_price', 'sort']));
    $url_params = $filtros_paginacion ? '&amp;' . htmlspecialchars(http_build_query($filtros_paginacion), ENT_QUOTES, 'UTF-8') : '';
    $inicio_bloque = (int)(floor(($page - 1) / 10) * 10) + 1;
    $fin_bloque = min($inicio_bloque + 9, $total_pages);
?>

<?php if(isset($total_pages) && $total_pages > 1): ?>
    <nav aria-label="Navegación de páginas" class="d-flex justify-content-center w-100 mt-4">
        <ul class="pagination pagination-sm catalog-pagination justify-content-center flex-wrap mb-0">
            <?php if($inicio_bloque > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="<?=base_url?>producto/index?page=<?=($inicio_bloque-1)?><?=$url_params?>">Anterior</a>
                </li>
            <?php endif; ?>

            <?php for($i = $inicio_bloque; $i <= $fin_bloque; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="<?=base_url?>producto/index?page=<?=$i?><?=$url_params?>" <?=$i == $page ? 'aria-current="page"' : ''?>><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if($fin_bloque < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="<?=base_url?>producto/index?page=<?=($fin_bloque+1)?><?=$url_params?>">Siguiente</a>
                </li>
            <?php endif; ?>
            
        </ul>
    </nav>
<?php endif; ?>
