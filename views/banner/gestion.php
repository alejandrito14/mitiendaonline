<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Gestionar Banners</h1>
    <a href="<?=base_url?>banner/crear" class="btn btn-success">
        <i class="bi bi-plus-circle"></i> Crear Banner
    </a>
</div>

<?php if(isset($_SESSION['banner']) && $_SESSION['banner'] == 'complete'): ?>
    <div class="alert alert-success">Operación realizada correctamente</div>
<?php elseif(isset($_SESSION['banner']) && $_SESSION['banner'] == 'failed'): ?>
    <div class="alert alert-danger">No se pudo guardar el banner</div>
<?php endif; ?>
<?php Utils::deleteSession('banner'); ?>

<div class="card shadow">
    <div class="card-body">
        <?php if($banners->num_rows == 0): ?>
            <p class="text-center text-muted my-4">No hay banners creados.</p>
        <?php else: ?>
            <table class="table table-hover align-middle">
                <thead class="table-dark text-center">
                    <tr>
                        <th>ID</th>
                        <th>Imagen</th>
                        <th>Título</th>
                        <th>Orden</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($ban = $banners->fetch_object()): ?>
                        <tr>
                            <td class="text-center"><?=$ban->id?></td>
                            <td class="text-center" style="width: 160px;">
                                <img src="<?=base_url?>assets/img/banners/<?=$ban->imagen?>" class="img-fluid rounded" style="max-height: 60px; object-fit: cover;">
                            </td>
                            <td>
                                <strong><?=$ban->titulo?></strong>
                                <div class="small text-muted"><?=substr($ban->subtitulo, 0, 80)?></div>
                            </td>
                            <td class="text-center"><?=$ban->orden?></td>
                            <td class="text-center">
                                <?php if($ban->activo == 1): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <a href="<?=base_url?>banner/editar?id=<?=$ban->id?>" class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="<?=base_url?>banner/eliminar?id=<?=$ban->id?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Eliminar banner?');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
