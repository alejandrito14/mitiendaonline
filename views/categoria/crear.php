<?php $editando = isset($categoria) && is_object($categoria); ?>
<h1 class="mb-4"><?=$editando ? 'Editar categoría' : 'Crear nueva categoría'?></h1>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow p-4">
            <form action="<?=base_url?>categoria/<?=$editando ? 'editar' : 'save'?>" method="POST">
                <?php if($editando): ?><input type="hidden" name="id" value="<?=(int)$categoria->id?>"><?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Nombre de la categoría</label>
                    <input type="text" name="nombre" class="form-control" placeholder="Ej: Pantalones, Accesorios..." value="<?=htmlspecialchars($editando ? $categoria->nombre : '', ENT_QUOTES, 'UTF-8')?>" maxlength="100" required>
                </div>

                <div class="mb-3">
                    <label for="categoria-activo" class="form-label">Estatus</label>
                    <select id="categoria-activo" name="activo" class="form-select" required>
                        <option value="1" <?=!$editando || (int)$categoria->activo === 1 ? 'selected' : ''?>>Activo</option>
                        <option value="0" <?=$editando && (int)$categoria->activo === 0 ? 'selected' : ''?>>Desactivado</option>
                    </select>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="<?=base_url?>categoria/index" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
