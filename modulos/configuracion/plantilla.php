<?php
$grupoConfig = 'Plantillas';
$paginaConfig = 'Cotización';
require __DIR__ . '/../../templates/header.php';
require __DIR__ . '/../../templates/sidebar.php';
require __DIR__ . '/../../crudConfig/datosPlantilla.php';

// Mostrar los textos actuales sin interpretar HTML.
function valorPlantilla($campo) {
    global $plantilla;
    return htmlspecialchars($plantilla[$campo], ENT_QUOTES, 'UTF-8');
}
?>
<main class="bg-primary-subtle pb-5">
  <div class="bg-body px-4 py-3 shadow-sm">Configuración / Plantillas / <strong>Cotización</strong></div>
  <div class="p-3 p-xl-4">
    <h1 class="h3 fw-bold mb-3">Plantilla de cotización</h1>
    <?php if (isset($_GET['guardado'])): ?>
      <div class="alert alert-success" role="status">Nueva versión guardada.</div>
    <?php endif ?>
    <form class="card p-4 shadow-sm" method="post" action="/SIGA/crudConfig/crearPlantilla.php" enctype="multipart/form-data">
      <p class="text-body-secondary">Versión <?= $plantilla['id'] ?> · Los cambios se aplicarán a las nuevas cotizaciones.</p>
      <h2 class="h5 fw-bold">Datos de mi empresa</h2>
      <div class="row g-3">
        <?php foreach (['razon_social'=>'Razón social','ruc'=>'RUC','direccion'=>'Dirección','correo'=>'Correo electrónico','telefono'=>'Teléfono'] as $campo=>$titulo): ?>
          <label class="col-md-6"><?= $titulo ?>
            <input class="form-control" name="<?= $campo ?>" value="<?= valorPlantilla($campo) ?>" maxlength="<?= $campo === 'ruc' ? 11 : ($campo === 'telefono' ? 32 : 250) ?>">
          </label>
        <?php endforeach ?>
      </div>
      <hr class="my-4">
      <h2 class="h5 fw-bold">Diseño del PDF</h2>
      <div class="row g-3">
        <?php foreach (['color_encabezado'=>'Encabezados','color_fila'=>'Filas alternas'] as $campo=>$titulo): ?>
          <label class="col-sm-6 col-xl-3"><?= $titulo ?>
            <input class="form-control form-control-color w-100" type="color" name="<?= $campo ?>" value="<?= valorPlantilla($campo) ?>">
          </label>
        <?php endforeach ?>
        <label class="col-sm-6 col-xl-3">Tamaño de letra (px)
          <input class="form-control" type="number" min="8" max="16" name="tamano_letra" value="<?= valorPlantilla('tamano_letra') ?>">
        </label>
        <label class="col-sm-6 col-xl-3">Gastos generales (%)
          <input class="form-control" type="number" min="0" max="999.99" step="0.01" name="gastos_generales" value="<?= valorPlantilla('gastos_generales') ?>">
        </label>
      </div>
      <hr class="my-4">
      <h2 class="h5 fw-bold">Condiciones y pie de página</h2>
      <div class="row g-3">
        <?php foreach (['proporciona_empresa'=>'La empresa proporcionará','proporciona_cliente'=>'El cliente proporcionará','observaciones'=>'Observaciones','despedida'=>'Despedida'] as $campo=>$titulo): ?>
          <label class="col-md-6"><?= $titulo ?>
            <textarea rows="3" class="form-control" name="<?= $campo ?>"><?= valorPlantilla($campo) ?></textarea>
          </label>
        <?php endforeach ?>
        <?php foreach (['logo'=>'Logotipo','firma'=>'Firma','homologacion'=>'Homologación'] as $campo=>$titulo): ?>
          <label class="col-lg-4"><?= $titulo ?>
            <img class="d-block bg-white rounded border w-100 my-2 object-fit-contain" height="90" src="<?= valorPlantilla($campo) ?>" alt="<?= $titulo ?>">
            <input type="file" class="form-control" name="<?= $campo ?>" accept="image/jpeg,image/png,image/webp">
          </label>
        <?php endforeach ?>
      </div>
      <p class="form-text">PNG, JPG o WebP de hasta 1,5 MB por imagen. Deja el archivo vacío para conservar la imagen actual.</p>
      <div class="d-flex gap-2 justify-content-end flex-wrap">
        <button class="btn btn-outline-primary" name="vista_previa" value="1" formtarget="_blank"><i class="bi bi-eye"></i> Vista previa PDF</button>
        <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Guardar cambios</button>
      </div>
    </form>
  </div>
</main>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
