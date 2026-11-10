<h1 class="text-center mb-4">Recuperar Contraseña</h1>

<div class="row justify-content-center">
    <div class="col-md-6">
        
        <?php if(isset($_SESSION['reset_status']) && $_SESSION['reset_status'] == 'sent'): ?>
            <div class="alert alert-success">Si existe una cuenta asociada a ese correo, recibirás un enlace para restablecer la contraseña. Revisa también tu carpeta de spam.</div>
        <?php endif; ?>
        <?php Utils::deleteSession('reset_status'); ?>

        <div class="card shadow p-4">
            <p class="text-muted">Introduce tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.</p>
            
            <form action="<?=base_url?>usuario/send_reset" method="POST">
                <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['reset_csrf'] ?? '', ENT_QUOTES, 'UTF-8')?>">
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">Enviar enlace</button>
                    <a href="<?=base_url?>usuario/login" class="btn btn-outline-secondary">Volver al Login</a>
                </div>
            </form>
        </div>
    </div>
</div>
