<h1 class="mb-4">Importar Códigos Postales</h1>

<?php if(isset($_SESSION['cp_import']) && $_SESSION['cp_import'] == 'complete'): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= $_SESSION['cp_import_msg'] ?? 'Importación completada.' ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php elseif(isset($_SESSION['cp_import']) && $_SESSION['cp_import'] == 'failed'): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= $_SESSION['cp_import_msg'] ?? 'No se pudo importar el archivo.' ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php Utils::deleteSession('cp_import'); ?>
<?php Utils::deleteSession('cp_import_msg'); ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow">
            <div class="card-body p-4">
                <form action="<?=base_url?>codigopostal/importar" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Archivo Excel (.xlsx)</label>
                        <input type="file" name="archivo_cp" class="form-control" accept=".xlsx" required>
                    </div>

                    <div class="alert alert-info small">
                        El archivo debe ser <code>.xlsx</code>. Si lo tienes en <code>.xls</code>, ábrelo en Excel y guárdalo como <code>.xlsx</code>.
                        Cada hoja se toma como un estado y se importan las columnas:
                        <code>d_codigo</code>, <code>d_asenta</code>, <code>d_tipo_asenta</code>, <code>D_mnpio</code>,
                        <code>d_estado</code>, <code>d_ciudad</code>, <code>d_zona</code>, <code>c_estado</code>,
                        <code>c_oficina</code>, <code>c_tipo_asenta</code>, <code>c_mnpio</code>, <code>id_asenta_cpcons</code>,
                        <code>c_cve_ciudad</code>.
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-upload"></i> Importar Excel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card bg-light border-secondary">
            <div class="card-body">
                <h5 class="card-title">Cómo funciona</h5>
                <ul class="small text-muted mb-0">
                    <li>Sube el archivo `.xlsx`.</li>
                    <li>Cada hoja se guarda como `hoja_origen`.</li>
                    <li>La tabla se limpia antes de importar.</li>
                    <li>Después podrás usar los CP para cotizar envíos por zona.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
