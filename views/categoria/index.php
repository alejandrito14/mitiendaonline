<h1 class="mb-4">Gestionar Categorías</h1>

<div class="mb-4">
    <a href="<?=base_url?>categoria/crear" class="btn btn-success">
        <i class="bi bi-plus-circle"></i> Crear Categoría
    </a>
</div>

<div class="card shadow">
    <div class="card-body">
        <table class="table table-hover table-bordered text-center align-middle">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>NOMBRE</th>
                </tr>
            </thead>
            <tbody>
                <?php while($cat = $categorias->fetch_object()): ?>
                    <tr>
                        <td><?=$cat->id;?></td>
                        <td class="fw-bold"><?=$cat->nombre;?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>