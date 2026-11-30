<h1 class="mb-4">Mis Datos</h1>

<?php if(isset($_SESSION['user_update']) && $_SESSION['user_update'] == 'complete'): ?>
    <div class="alert alert-success">Tus datos se han actualizado correctamente.</div>
<?php elseif(isset($_SESSION['user_update']) && $_SESSION['user_update'] == 'failed'): ?>
    <div class="alert alert-danger">Error al actualizar tus datos.</div>
<?php endif; ?>
<?php Utils::deleteSession('user_update'); ?>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-body p-4">
                <form action="<?=base_url?>usuario/save_changes" method="POST" enctype="multipart/form-data">
                    
                    <div class="row mb-3">
                        <div class="col">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="nombre" class="form-control" value="<?=$_SESSION['identity']->nombre?>" required>
                        </div>
                        <div class="col">
                            <label class="form-label">Apellidos</label>
                            <input type="text" name="apellidos" class="form-control" value="<?=$_SESSION['identity']->apellidos?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?=$_SESSION['identity']->email?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Cambiar Contraseña <span class="text-muted small">(Déjalo vacío si no quieres cambiarla)</span></label>
                        <input type="password" name="password" class="form-control">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Avatar / Foto de perfil</label>
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <?php if(isset($_SESSION['identity']->imagen) && !empty($_SESSION['identity']->imagen)): ?>
                                    <img src="<?=base_url?>assets/img/users/<?=$_SESSION['identity']->imagen?>" class="rounded-circle border" width="60" height="60" style="object-fit: cover;">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/60" class="rounded-circle border">
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" accept="image/jpeg,image/png,image/gif" data-preview-images name="imagen" class="form-control">
                                <div class="mt-2" data-image-preview aria-live="polite"></div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </form>
            </div>
        </div>
    </div>
</div>