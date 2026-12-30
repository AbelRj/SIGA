<?php
require_once __DIR__ . '/../../bd.php';

// El lápiz envía el ID. Sin ID se muestra un formulario vacío.
$editar = isset($_GET['id']);
$registro = [];
if ($editar) {
    $consulta = $conexion->prepare('SELECT * FROM sedes_empresa WHERE id = :id');
    $consulta->execute(['id' => $_GET['id']]);
    $registro = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$registro) exit('Registro no encontrado.');
}
$empresas = $conexion->query('SELECT id, nombre_empresa FROM empresas ORDER BY nombre_empresa')->fetchAll(PDO::FETCH_ASSOC);
$grupoConfig = 'Sedes';
$paginaConfig = $editar ? 'Lista de sedes' : 'Nueva sede';
require __DIR__ . '/../../templates/header.php';
require __DIR__ . '/../../templates/sidebar.php';
?>
<main class="bg-primary-subtle pb-5">
  <div class="bg-body px-4 py-3 shadow-sm">Configuración / Sedes / <strong><?= $editar ? 'Editar' : 'Nueva sede' ?></strong></div>
  <form class="card m-3 m-xl-4 shadow-sm p-4" method="post" action="/SIGA/crudConfig/<?= $editar ? 'editar' : 'crear' ?>Sede.php">
    <h1 class="h5 fw-bold mb-3"><i class="bi bi-geo-alt me-2"></i>Datos de la sede</h1>
    <?php if ($editar): ?>
      <input type="hidden" name="id" value="<?= $registro['id'] ?>">
    <?php endif ?>
    <div class="row g-3">
      <label class="col-md-6">Empresa
        <!-- Una sede ya vinculada no debe mover los trabajadores de una empresa a otra. -->
        <select class="form-select" name="empresa_id" <?= $editar ? 'disabled' : '' ?>>
          <option value="">Seleccione una empresa</option>
          <?php foreach ($empresas as $empresa): ?>
            <option value="<?= $empresa['id'] ?>" <?= ($registro['empresa_id'] ?? '') == $empresa['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($empresa['nombre_empresa']) ?>
            </option>
          <?php endforeach ?>
        </select>
      </label>
      <label class="col-md-6">Nombre de sede
        <input class="form-control" name="nombre" maxlength="250" value="<?= htmlspecialchars($registro['nombre'] ?? '') ?>">
      </label>
      <label class="col-12">Dirección
        <input class="form-control" name="direccion" maxlength="250" value="<?= htmlspecialchars($registro['direccion'] ?? '') ?>">
      </label>
    </div>
    <div class="text-end mt-4">
      <a class="btn btn-outline-secondary" href="sedes.php">Cancelar</a>
      <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $editar ? 'Guardar cambios' : 'Guardar' ?></button>
    </div>
  </form>
</main>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
