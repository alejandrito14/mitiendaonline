<h1 class="mb-4">Gestionar Categorías</h1>

<?php if(isset($_SESSION['categoria_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?=htmlspecialchars($_SESSION['categoria_success'], ENT_QUOTES, 'UTF-8')?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php Utils::deleteSession('categoria_success'); ?>
<?php endif; ?>

<?php if(isset($_SESSION['categoria_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?=htmlspecialchars($_SESSION['categoria_error'], ENT_QUOTES, 'UTF-8')?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php Utils::deleteSession('categoria_error'); ?>
<?php endif; ?>

<div class="card shadow">
    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
        <span>Listado de categorías</span>
        <a href="<?=base_url?>categoria/crear" class="btn btn-light btn-sm">
            <i class="bi bi-plus-circle"></i> Nueva categoría
        </a>
    </div>
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Nombre</th>
                        <th>Estatus</th>
                        <th class="text-center">Productos asignados</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(isset($categorias) && $categorias->num_rows > 0): ?>
                        <?php while($categoria = $categorias->fetch_object()): ?>
                            <?php
                                $categoria_id = (int)$categoria->id;
                                $productos_asignados = (int)$categoria->productos_asignados;
                            ?>
                            <tr>
                                <td>
                                    <?=htmlspecialchars($categoria->nombre, ENT_QUOTES, 'UTF-8')?>
                                </td>
                                <td><span class="badge <?=(int)$categoria->activo === 1 ? 'bg-success' : 'bg-secondary'?>"><?=(int)$categoria->activo === 1 ? 'Activo' : 'Desactivado'?></span></td>
                                <td class="text-center">
                                    <span class="badge <?=$productos_asignados > 0 ? 'bg-primary' : 'bg-secondary'?>">
                                        <?=$productos_asignados?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?=base_url?>categoria/editar?id=<?=$categoria_id?>" class="btn btn-sm btn-primary" title="Editar categoría">
                                        <i class="bi bi-pencil"></i> Editar
                                    </a>
                                    <form action="<?=base_url?>categoria/eliminar" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta categoría? Solo se puede eliminar si no tiene productos asignados.');">
                                        <button type="submit" name="id" value="<?=$categoria_id?>" class="btn btn-sm btn-danger" title="Eliminar categoría">
                                            <i class="bi bi-trash"></i> Eliminar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">No hay categorías registradas.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="form-text mt-3">
            Antes de eliminar, se verifica que la categoría no tenga productos asignados.
        </div>
    </div>
</div>
