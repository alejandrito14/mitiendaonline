<?php
    $registro_completado = isset($_SESSION['register']) && $_SESSION['register'] === 'complete';
    $correo_existente = isset($_SESSION['register']) && $_SESSION['register'] === 'email_exists';
    $password_corta = isset($_SESSION['register']) && $_SESSION['register'] === 'password_short';
    $email_registro = $_SESSION['register_email'] ?? '';
?>

<h2 class="text-center mb-4"><?=$registro_completado ? 'Cuenta creada' : 'Registrarse'?></h2>

<?php if($registro_completado): ?>
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="alert alert-success text-center p-4" role="status">
                <i class="bi bi-check-circle display-5"></i>
                <p class="mt-3 mb-3">Registro completado correctamente. Tu cuenta ya está lista.</p>
                <a href="<?=base_url?>usuario/login" class="btn btn-success">
                    <i class="bi bi-box-arrow-in-right"></i> Iniciar sesión
                </a>
            </div>
        </div>
    </div>
<?php elseif(isset($_SESSION['register']) && $_SESSION['register'] == 'failed'): ?>
    <div class="alert alert-danger">Registro fallido, introduce bien los datos.</div>
<?php endif; ?>
<?php Utils::deleteSession('register'); ?>
<?php Utils::deleteSession('register_email'); ?>

<?php if(!$registro_completado): ?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-body">
                <form action="<?=base_url?>usuario/save" method="POST">
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="apellidos" class="form-label">Apellidos</label>
                        <input type="text" name="apellidos" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" class="form-control <?=$correo_existente ? 'is-invalid' : ''?>" value="<?=htmlspecialchars($email_registro, ENT_QUOTES, 'UTF-8')?>" required>
                        <?php if($correo_existente): ?>
                            <div class="invalid-feedback d-block">Este correo ya existe. Prueba con otro o <a href="<?=base_url?>usuario/login">inicia sesión</a>.</div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="telefono" class="form-label">Celular</label>
                        <input type="tel" name="telefono" class="form-control" inputmode="numeric" maxlength="14" autocomplete="tel" pattern="\([0-9]{3}\) [0-9]{3}-[0-9]{4}" title="Ingresa un celular de 10 dígitos." required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Contraseña</label>
                        <input type="password" name="password" class="form-control <?=$password_corta ? 'is-invalid' : ''?>" minlength="8" required>
                        <?php if($password_corta): ?>
                            <div class="invalid-feedback d-block">La contraseña debe tener al menos 8 caracteres.</div>
                        <?php endif; ?>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Crear cuenta</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const telefono = document.querySelector('input[name="telefono"]');

function formatearTelefono(digitos) {
    const area = digitos.slice(0, 3);
    let formato = area ? `(${area}` : '';

    if (digitos.length >= 3) formato += ')';
    if (digitos.length > 3) formato += ` ${digitos.slice(3, 6)}`;
    if (digitos.length > 6) formato += `-${digitos.slice(6, 10)}`;

    return formato;
}

if (telefono) telefono.addEventListener('input', () => {
    const digitosAntesDelCursor = telefono.value
        .slice(0, telefono.selectionStart)
        .replace(/\D/g, '').length;
    const digitos = telefono.value.replace(/\D/g, '').slice(0, 10);

    telefono.value = formatearTelefono(digitos);
    const posicionCursor = formatearTelefono(digitos.slice(0, digitosAntesDelCursor)).length;
    telefono.setSelectionRange(posicionCursor, posicionCursor);
});
</script>