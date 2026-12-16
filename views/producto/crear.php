<?php 
    if (empty($_SESSION['producto_csrf'])) $_SESSION['producto_csrf'] = bin2hex(random_bytes(32));
    $titulo = "Crear nuevo producto";
    $url_action = base_url."producto/save";
    $nombre_val = "";
    $codigo_val = "";
    $desc_val = "";
    $precio_val = "";
    $cat_val = "";
    $oferta_val = "NO";
    
    $stocks_tallas = isset($stocks_tallas) ? $stocks_tallas : [];
    
    function getVal($data, $talla, $field){
        return isset($data[$talla][$field]) ? $data[$talla][$field] : 0;
    }
    
    $precios_mayoreo = $precios_mayoreo ?? [];
    $tipo_seleccionado = 'unico'; 

    if(isset($edit) && isset($pro) && is_object($pro)){
        $titulo = "Editar producto: " . $pro->nombre;
        $url_action = base_url."producto/save?id=".$pro->id;
        $nombre_val = $pro->nombre;
        $codigo_val = $pro->codigo ?? '';
        $desc_val = $pro->descripcion;
        $precio_val = $pro->precio;
        $cat_val = $pro->categoria_id;
        $oferta_val = $pro->oferta;
        
        $keys = array_keys($stocks_tallas);
        if(in_array('Única', $keys)) $tipo_seleccionado = 'unico';
        elseif(in_array('M', $keys)) $tipo_seleccionado = 'ropa_adulto';
        elseif(in_array('6', $keys)) $tipo_seleccionado = 'ropa_nino';
        elseif(in_array('40', $keys)) $tipo_seleccionado = 'calzado_adulto';
        elseif(in_array('30', $keys)) $tipo_seleccionado = 'calzado_nino';
    }
?>

<?php if(!empty($_SESSION['mayoreo_form'])):
    $form = $_SESSION['mayoreo_form'];
    $nombre_val = $form['nombre'] ?? $nombre_val;
    $codigo_val = is_string($form['codigo'] ?? null) ? $form['codigo'] : $codigo_val;
    $desc_val = $form['descripcion'] ?? $desc_val;
    $precio_val = $form['precio'] ?? $precio_val;
    $cat_val = $form['categoria'] ?? $cat_val;
    $oferta_val = $form['oferta'] ?? $oferta_val;
    $tipo_seleccionado = $form['tipo_variante'] ?? $tipo_seleccionado;
    $precios_mayoreo = [];
    foreach(($form['mayoreo_cantidad'] ?? []) as $i => $cantidad){
        $precios_mayoreo[] = ['cantidad_minima' => $cantidad, 'precio' => $form['mayoreo_precio'][$i] ?? ''];
    }
    foreach(['ropa_adulto', 'ropa_nino', 'calzado_adulto', 'calzado_nino'] as $tipo){
        foreach(($form['stock_'.$tipo] ?? []) as $talla => $stock){
            $stocks_tallas[$talla] = ['stock' => $stock, 'precio' => $form['precio_'.$tipo][$talla] ?? ''];
        }
    }
    if(isset($form['stock_unico'])) $stocks_tallas['Única']['stock'] = $form['stock_unico'];
    unset($_SESSION['mayoreo_form']);
endif; ?>
<h1 class="mb-4"><?=$titulo?></h1>
<?php if(!empty($_SESSION['mayoreo_error'])): ?>
    <div class="alert alert-danger"><?=htmlspecialchars($_SESSION['mayoreo_error'], ENT_QUOTES, 'UTF-8')?></div>
    <?php unset($_SESSION['mayoreo_error']); ?>
<?php endif; ?>

<div class="card shadow p-4 mb-5">
    <form action="<?=$url_action?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="producto_csrf" value="<?=htmlspecialchars($_SESSION['producto_csrf'], ENT_QUOTES, 'UTF-8')?>">
        
        <div class="mb-3">
            <label class="form-label">Nombre</label>
            <input type="text" name="nombre" class="form-control" value="<?=htmlspecialchars((string)$nombre_val, ENT_QUOTES, 'UTF-8')?>" required>
        </div>

        <div class="mb-3">
            <label for="codigo" class="form-label">Código (opcional)</label>
            <input type="text" id="codigo" name="codigo" class="form-control" maxlength="100" value="<?=htmlspecialchars((string)$codigo_val, ENT_QUOTES, 'UTF-8')?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Descripción</label>
            <textarea name="descripcion" class="form-control" rows="3"><?=htmlspecialchars((string)$desc_val, ENT_QUOTES, 'UTF-8')?></textarea>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Precio Base (General)</label>
                <div class="input-group">
                    <span class="input-group-text"><?=Utils::getMonedaSymbol()?></span>
                    <input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" name="precio" class="form-control" value="<?=htmlspecialchars((string)$precio_val, ENT_QUOTES, 'UTF-8')?>" required>
                </div>
                <div class="form-text">Este precio se usará si no especificas uno por talla.</div>
            </div>
            
            <div class="col-md-6 mb-3">
                <label class="form-label">¿En Oferta?</label>
                <select name="oferta" class="form-select">
                    <option value="NO" <?= $oferta_val == 'NO' ? 'selected' : '' ?>>No</option>
                    <option value="SI" <?= $oferta_val == 'SI' ? 'selected' : '' ?>>Sí</option>
                </select>
            </div>
        </div>

        <div class="card mb-3 border-info">
            <div class="card-header fw-bold">Precios de mayoreo (opcional)</div>
            <div class="card-body">
                <p class="form-text mt-0">Agrega niveles por cantidad. Se suman las tallas del mismo producto; el precio es por pieza y se aplica a todas las tallas. Si una talla cuesta menos, conserva su precio menor. Los cupones no se acumulan con mayoreo. El precio no debe aumentar al subir la cantidad.</p>
                <div id="niveles-mayoreo">
                    <?php foreach($precios_mayoreo as $nivel): ?>
                        <div class="row g-2 align-items-end mb-2 nivel-mayoreo">
                            <div class="col-sm-4"><label class="form-label">Desde piezas</label><input type="text" inputmode="numeric" data-numeric="integer" pattern="[0-9]+" class="form-control" name="mayoreo_cantidad[]" data-min="2" value="<?=htmlspecialchars((string)$nivel['cantidad_minima'], ENT_QUOTES, 'UTF-8')?>"></div>
                            <div class="col-sm-4"><label class="form-label">Precio por pieza</label><input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" class="form-control" name="mayoreo_precio[]" data-min="0.01" value="<?=htmlspecialchars((string)$nivel['precio'], ENT_QUOTES, 'UTF-8')?>"></div>
                            <div class="col-sm-3"><button type="button" class="btn btn-outline-danger quitar-nivel">Quitar</button></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm" id="agregar-mayoreo">Agregar nivel</button>
            </div>
        </div>

        <div class="card bg-light mb-3 border-secondary">
            <div class="card-header fw-bold bg-secondary text-white">Stock y Precios por Variante</div>
            <div class="card-body">
                <?php if (!empty($edit)): ?><div class="alert alert-info">Para cambiar las existencias, utiliza <a href="<?=base_url?>inventario/index">Movimientos de inventario</a>.</div><?php endif; ?>
                <div class="mb-3">
                    <label class="form-label fw-bold">Tipo de Producto:</label>
                    <select name="tipo_variante" id="tipo_variante" class="form-select" onchange="mostrarStock()">
                        <option value="unico" <?= $tipo_seleccionado == 'unico' ? 'selected' : '' ?>>Accesorio / Talla Única</option>
                        <option value="ropa_adulto" <?= $tipo_seleccionado == 'ropa_adulto' ? 'selected' : '' ?>>Ropa Adultos (XS - XXL)</option>
                        <option value="ropa_nino" <?= $tipo_seleccionado == 'ropa_nino' ? 'selected' : '' ?>>Ropa Niños (Talla 2 - 16)</option>
                        <option value="calzado_adulto" <?= $tipo_seleccionado == 'calzado_adulto' ? 'selected' : '' ?>>Calzado Adultos (35 - 45)</option>
                        <option value="calzado_nino" <?= $tipo_seleccionado == 'calzado_nino' ? 'selected' : '' ?>>Calzado Niños (18 - 34)</option>
                    </select>
                </div>

                <div id="block_ropa_adulto" class="stock-block" style="display:none;">
                    <div class="row text-center">
                        <?php $tallas = ['XS','S','M','L','XL','XXL','3XL']; foreach($tallas as $t): 
                            $stock = getVal($stocks_tallas, $t, 'stock'); $price = getVal($stocks_tallas, $t, 'precio'); ?>
                        <div class="col-3 col-md-2 mb-3 border p-2 bg-white">
                            <label class="fw-bold mb-1"><?=$t?></label>
                            <input type="text" inputmode="numeric" data-numeric="integer" pattern="[0-9]+" name="stock_ropa_adulto[<?=$t?>]" class="form-control text-center mb-1 form-control-sm" placeholder="Stock" value="<?=$stock?>" <?=!empty($edit) ? "readonly" : ""?> data-min="0">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><?=Utils::getMonedaSymbol()?></span>
                                <input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" name="precio_ropa_adulto[<?=$t?>]" class="form-control text-center" placeholder="Precio" value="<?=$price?>">
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="block_ropa_nino" class="stock-block" style="display:none;">
                    <div class="row text-center">
                        <?php $tallas = ['2','4','6','8','10','12','14','16']; foreach($tallas as $t): 
                             $stock = getVal($stocks_tallas, $t, 'stock'); $price = getVal($stocks_tallas, $t, 'precio'); ?>
                        <div class="col-3 col-md-2 mb-3 border p-2 bg-white">
                            <label class="fw-bold">T-<?=$t?></label>
                            <input type="text" inputmode="numeric" data-numeric="integer" pattern="[0-9]+" name="stock_ropa_nino[<?=$t?>]" class="form-control text-center mb-1 form-control-sm" placeholder="Stock" value="<?=$stock?>" <?=!empty($edit) ? "readonly" : ""?> data-min="0">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><?=Utils::getMonedaSymbol()?></span>
                                <input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" name="precio_ropa_nino[<?=$t?>]" class="form-control text-center" placeholder="Precio" value="<?=$price?>">
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="block_calzado_adulto" class="stock-block" style="display:none;">
                    <div class="row text-center">
                        <?php for($i=35; $i<=45; $i++): 
                             $stock = getVal($stocks_tallas, $i, 'stock'); $price = getVal($stocks_tallas, $i, 'precio'); ?>
                        <div class="col-3 col-md-2 mb-3 border p-2 bg-white">
                            <label class="fw-bold"><?=$i?></label>
                            <input type="text" inputmode="numeric" data-numeric="integer" pattern="[0-9]+" name="stock_calzado_adulto[<?=$i?>]" class="form-control text-center mb-1 form-control-sm" placeholder="Stock" value="<?=$stock?>" <?=!empty($edit) ? "readonly" : ""?> data-min="0">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><?=Utils::getMonedaSymbol()?></span>
                                <input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" name="precio_calzado_adulto[<?=$i?>]" class="form-control text-center" placeholder="Precio" value="<?=$price?>">
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div id="block_calzado_nino" class="stock-block" style="display:none;">
                    <div class="row text-center">
                        <?php for($i=18; $i<=34; $i++): 
                             $stock = getVal($stocks_tallas, $i, 'stock'); $price = getVal($stocks_tallas, $i, 'precio'); ?>
                        <div class="col-3 col-md-2 mb-3 border p-2 bg-white">
                            <label class="fw-bold"><?=$i?></label>
                            <input type="text" inputmode="numeric" data-numeric="integer" pattern="[0-9]+" name="stock_calzado_nino[<?=$i?>]" class="form-control text-center mb-1 form-control-sm" placeholder="Stock" value="<?=$stock?>" <?=!empty($edit) ? "readonly" : ""?> data-min="0">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><?=Utils::getMonedaSymbol()?></span>
                                <input type="text" inputmode="decimal" data-numeric="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" name="precio_calzado_nino[<?=$i?>]" class="form-control text-center" placeholder="Precio" value="<?=$price?>">
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div id="block_unico" class="stock-block" style="display:none;">
                    <label class="form-label">Stock General:</label>
                    <input type="text" inputmode="numeric" data-numeric="integer" pattern="[0-9]+" name="stock_unico" class="form-control" value="<?=(isset($stocks_tallas['Única']['stock']) ? $stocks_tallas['Única']['stock'] : 0)?>" <?=!empty($edit) ? "readonly" : ""?> data-min="0">
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Categoría</label>
            <select name="categoria" class="form-select" required>
                <option value="">Seleccione...</option>
                <?php 
                    $categorias = Utils::showCategorias();
                    while($cat = $categorias->fetch_object()): 
                        $selected = ($cat->id == $cat_val) ? 'selected' : '';
                ?>
                    <option value="<?=$cat->id?>" <?=$selected?>><?=$cat->nombre?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Imagen Principal</label>
                <?php if(isset($pro) && is_object($pro) && !empty($pro->imagen)): ?>
                    <div class="mb-2"><img src="<?=Utils::showImage($pro->imagen)?>" width="100"></div>
                <?php endif; ?>
                <input type="file" accept="image/jpeg,image/png,image/gif" data-preview-images name="imagen" class="form-control">
                <div class="mt-2" data-image-preview aria-live="polite"></div>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-bold text-primary"><i class="bi bi-images"></i> Galería (Opcional)</label>
                <input type="file" data-preview-images name="galeria[]" class="form-control" multiple accept="image/jpeg,image/png,image/gif">
                <div class="mt-2" data-image-preview aria-live="polite"></div>
            </div>
        </div>
        
        <?php if(isset($galeria_imagenes) && $galeria_imagenes->num_rows > 0): ?>
            <div class="card mb-4 border-light bg-white">
                <div class="card-header bg-white fw-bold">Imágenes de la Galería</div>
                <div class="card-body">
                    <div class="d-flex gap-3 overflow-auto">
                        <?php while($img = $galeria_imagenes->fetch_object()): ?>
                            <div class="position-relative">
                                <img src="<?=base_url?>assets/img/gallery/<?=$img->imagen?>" class="img-thumbnail" style="width: 100px; height: 100px; object-fit: cover;">
                                <a href="<?=base_url?>producto/eliminarImagen?id=<?=$img->id?>&pro_id=<?=$pro->id?>" class="position-absolute top-0 end-0 badge rounded-pill bg-danger text-white text-decoration-none m-1" onclick="return confirm('¿Borrar esta imagen?')"><i class="bi bi-x-lg"></i></a>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="d-flex justify-content-between mt-4">
            <a href="<?=base_url?>producto/gestion" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar Producto</button>
        </div>
    </form>
</div>

<script>
    const nivelesMayoreo = document.getElementById('niveles-mayoreo');
    document.getElementById('agregar-mayoreo').addEventListener('click', function(){
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-end mb-2 nivel-mayoreo';
        row.innerHTML = '<div class="col-sm-4"><label class="form-label">Desde piezas</label><input type="text" inputmode="numeric" data-numeric="integer" data-min="2" pattern="[0-9]+" class="form-control" name="mayoreo_cantidad[]"></div><div class="col-sm-4"><label class="form-label">Precio por pieza</label><input type="text" inputmode="decimal" data-numeric="decimal" data-min="0.01" pattern="[0-9]+(\\.[0-9]{1,2})?" class="form-control" name="mayoreo_precio[]"></div><div class="col-sm-3"><button type="button" class="btn btn-outline-danger quitar-nivel">Quitar</button></div>';
        nivelesMayoreo.appendChild(row);
    });
    nivelesMayoreo.addEventListener('click', function(event){
        if(event.target.classList.contains('quitar-nivel')) event.target.closest('.nivel-mayoreo').remove();
    });
    function mostrarStock(){
        var tipo = document.getElementById('tipo_variante').value;
        var bloques = document.getElementsByClassName('stock-block');
        for(var i=0; i<bloques.length; i++){ bloques[i].style.display = 'none'; }
        document.getElementById('block_' + tipo).style.display = 'block';
    }
    window.onload = function() { mostrarStock(); };
</script>
