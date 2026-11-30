<?php $edit = isset($b) && is_object($b); ?>
<div class="card shadow p-4 mb-5">
    <h1 class="mb-4"><?= $edit ? 'Editar Banner' : 'Crear Banner' ?></h1>

    <form action="<?=base_url?>banner/save<?= $edit ? '?id='.$b->id : '' ?>" method="POST" enctype="multipart/form-data">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Título</label>
                <input type="text" name="titulo" class="form-control" value="<?= $edit ? htmlspecialchars($b->titulo) : '' ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Orden</label>
                <input type="text" inputmode="numeric" data-numeric="integer" pattern="[0-9]+" name="orden" class="form-control" value="<?= $edit ? (int)$b->orden : 0 ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Subtítulo</label>
                <textarea name="subtitulo" class="form-control" rows="3"><?= $edit ? htmlspecialchars($b->subtitulo) : '' ?></textarea>
            </div>
            <div class="col-md-8">
                <label class="form-label">Enlace</label>
                <input type="text" name="enlace" class="form-control" placeholder="https://..." value="<?= $edit ? htmlspecialchars($b->enlace) : '#' ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Imagen</label>
                <input type="file" data-preview-images name="imagen" class="form-control" accept="image/jpeg,image/png,image/gif" <?= $edit ? '' : 'required' ?>>
                <div class="mt-2" data-image-preview aria-live="polite"></div>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="activo" id="activo" <?= $edit ? ($b->activo ? 'checked' : '') : 'checked' ?>>
                    <label class="form-check-label" for="activo">Activo</label>
                </div>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-success">Guardar</button>
            <a href="<?=base_url?>banner/gestion" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>
