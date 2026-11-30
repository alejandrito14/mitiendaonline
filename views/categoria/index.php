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
                                $form_editar_id = 'editar-categoria-' . $categoria_id;
                            ?>
                            <tr>
                                <td>
                                    <form id="<?=$form_editar_id?>" action="<?=base_url?>categoria/editar" method="POST">
                                        <input type="hidden" name="id" value="<?=$categoria_id?>">
                                        <label class="visually-hidden" for="nombre-categoria-<?=$categoria_id?>">Nombre de la categoría</label>
                                        <input type="text" id="nombre-categoria-<?=$categoria_id?>" name="nombre" class="form-control" value="<?=htmlspecialchars($categoria->nombre, ENT_QUOTES, 'UTF-8')?>" maxlength="100" required>
                                    </form>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?=$productos_asignados > 0 ? 'bg-primary' : 'bg-secondary'?>">
                                        <?=$productos_asignados?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="submit" form="<?=$form_editar_id?>" class="btn btn-sm btn-primary" title="Guardar nombre">
                                        <i class="bi bi-pencil"></i> Guardar
                                    </button>
                                    <form action="<?=base_url?>categoria/eliminar" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta categoría? Solo se puede eliminar si no tiene productos asignados.');">
                                        <input type="hidden" name="id" value="<?=$categoria_id?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Eliminar categoría">
                                            <i class="bi bi-trash"></i> Eliminar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">No hay categorías registradas.</td>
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
