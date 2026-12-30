<?php
require_once __DIR__ . '/../../bd.php';

// El lápiz envía el ID. Sin ID se muestra un formulario vacío.
$editar = isset($_GET['id']);
$registro = [];
if ($editar) {
    $consulta = $conexion->prepare('SELECT * FROM empresas WHERE id = :id');
    $consulta->execute(['id' => $_GET['id']]);
    $registro = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$registro) exit('Registro no encontrado.');
}

$grupoConfig = 'Empresas';
$paginaConfig = $editar ? 'Lista de empresas' : 'Nueva empresa';
require __DIR__ . '/../../templates/header.php';
require __DIR__ . '/../../templates/sidebar.php';
?>
<main class="bg-primary-subtle pb-5">
  <div class="bg-body px-4 py-3 shadow-sm">Configuración / Empresas / <strong><?= $editar ? 'Editar' : 'Nueva empresa' ?></strong></div>
  <form class="card m-3 m-xl-4 shadow-sm p-4" method="post" action="/SIGA/crudConfig/<?= $editar ? 'editar' : 'crear' ?>Empresa.php">
    <h1 class="h5 fw-bold mb-3"><i class="bi bi-building me-2"></i>Datos de la empresa</h1>
    <?php if ($editar): ?>
      <input type="hidden" name="id" value="<?= $registro['id'] ?>">
    <?php endif ?>
    <div class="row g-3">
      <label class="col-md-6">Nombre comercial
        <input class="form-control" name="nombre_empresa" maxlength="250" value="<?= htmlspecialchars($registro['nombre_empresa'] ?? '') ?>">
      </label>
      <label class="col-md-6">Razón social
        <input class="form-control" name="razon_social" maxlength="250" value="<?= htmlspecialchars($registro['razon_social'] ?? '') ?>">
      </label>
      <label class="col-md-6">RUC
        <input class="form-control" name="ruc" maxlength="11" value="<?= htmlspecialchars($registro['ruc'] ?? '') ?>">
      </label>
      <label class="col-md-6">Domicilio fiscal
        <input class="form-control" name="domicilio_fiscal_principal" maxlength="250" value="<?= htmlspecialchars($registro['domicilio_fiscal_principal'] ?? '') ?>">
      </label>
    </div>
    <div class="text-end mt-4">
      <a class="btn btn-outline-secondary" href="empresas.php">Cancelar</a>
      <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $editar ? 'Guardar cambios' : 'Guardar' ?></button>
    </div>
  </form>
</main>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
