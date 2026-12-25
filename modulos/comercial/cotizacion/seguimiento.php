<?php
// Mantener seleccionado Comercial > Cotizaciones > Seguimiento.
$enCotizaciones = true;
$enSeguimiento = true;
require __DIR__ . '/../../../templates/header.php';
require __DIR__ . '/../../../templates/sidebar.php';
require __DIR__ . '/../../../crudCot/listarSeguimiento.php';

function textoSeguimiento($valor) {
    return htmlspecialchars($valor ?? '—', ENT_QUOTES, 'UTF-8');
}

// Compartimos los nombres y el orden de los campos entre la tabla y el formulario.
$campos = [
    'fecha_envio' => 'Fecha de envío',
    'aprobada' => '¿Se aprobó?',
    'numero_oc' => 'N.º OC',
    'numero_hes' => 'N.º HES',
    'posicion' => 'Pos.',
    'fecha_emision_factura' => 'Fecha de emisión de factura',
    'numero_factura' => 'N.º factura',
    'fecha_prerregistro' => 'Fecha de prerregistro en plataforma del cliente',
    'forma_pago' => 'Forma de pago',
    'pagada' => '¿Se pagó?',
    'fecha_pago' => 'Fecha de pago'
];
?>
<main class="bg-primary-subtle pb-5">
  <div class="bg-body px-4 py-3 shadow-sm">Comercial / Cotizaciones / <strong>Seguimiento</strong></div>
  <div class="p-3 p-xl-4">
    <h1 class="h3 fw-bold mb-3">Seguimiento de cotizaciones</h1>
    <?php if (isset($_GET['guardado'])): ?>
      <div class="alert alert-success alert-dismissible" role="status">
        Seguimiento guardado correctamente.
        <button class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif ?>
    <div class="card shadow-sm p-3">
      <!-- Usamos el mismo buscador automático de las otras listas. -->
      <form id="filtrosLista" role="search" class="row g-2 align-items-end mb-3">
        <label class="col-xl-4">Buscar
          <input class="form-control" type="search" name="buscar" value="<?= textoSeguimiento($buscar) ?>"
                 placeholder="Cotización, contacto, área, servicio, OC, HES o factura">
        </label>
        <label class="col-md-4 col-xl">Fecha de envío
          <input class="form-control" type="date" name="fecha_envio" value="<?= textoSeguimiento($fechaEnvio) ?>">
        </label>
        <?php foreach ($estados as $campo => $etiqueta): ?>
          <label class="col-md-4 col-xl"><?= $etiqueta ?>
            <select class="form-select" name="<?= $campo ?>">
              <option value="">Todos</option>
              <?php foreach (['pendiente'=>'Pendiente', '1'=>'Sí', '0'=>'No'] as $valor => $nombre): ?>
                <option value="<?= $valor ?>" <?= ($_GET[$campo] ?? '') === (string) $valor ? 'selected' : '' ?>><?= $nombre ?></option>
              <?php endforeach ?>
            </select>
          </label>
        <?php endforeach ?>
        <div class="col-auto">
          <noscript><button class="btn btn-primary">Buscar</button></noscript>
          <a class="btn btn-outline-secondary" href="seguimiento.php">Limpiar</a>
        </div>
      </form>
      <div id="errorBusqueda" role="alert" class="text-danger"></div>
      <div id="resultadosLista" aria-live="polite">
        <div class="table-responsive rounded border" style="max-height:65vh" tabindex="0">
          <table class="table table-hover align-middle small mb-0" aria-label="Seguimiento de cotizaciones">
            <thead class="table-primary sticky-top align-middle">
              <tr>
                <th>Área</th><th>Contacto</th><th class="text-nowrap">N.º cotiz.</th>
                <th style="min-width:20rem">Descripción del servicio</th>
                <th>Fecha de envío</th><th>Moneda</th><th class="text-end text-nowrap">Monto (S/)</th>
                <?php foreach ($campos as $campo => $etiqueta): ?>
                  <?php if ($campo !== 'fecha_envio'): ?>
                    <th style="min-width:<?= strlen($etiqueta) > 18 ? 12 : 6 ?>rem"><?= $etiqueta ?></th>
                  <?php endif ?>
                <?php endforeach ?>
              </tr>
            </thead>
            <tbody>
              <?php if (!$filas): ?>
                <tr><td colspan="17" class="py-4">No se encontraron cotizaciones.</td></tr>
              <?php endif ?>
              <?php foreach ($filas as $fila): ?>
                <tr>
                  <td><?= textoSeguimiento($fila['area']) ?></td>
                  <td style="min-width:12rem"><?= textoSeguimiento($fila['contacto']) ?></td>
                  <td class="text-nowrap">
                    <!-- El lápiz usa los datos de su fila, incluso después de filtrar. -->
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#seguimiento"
                            data-fila="<?= textoSeguimiento(json_encode($fila)) ?>"
                            aria-label="Editar seguimiento <?= $fila['numero_cotizacion'] ?>" title="Editar seguimiento">
                      <i class="bi bi-pencil"></i>
                    </button>
                    <a href="ver.php?id=<?= $fila['id_original'] ?>"><?= $fila['numero_cotizacion'] ?></a>
                  </td>
                  <td class="text-break"><?= textoSeguimiento($fila['titulo']) ?></td>
                  <td><?= $fila['fecha_envio'] ? date('d/m/Y', strtotime($fila['fecha_envio'])) : '—' ?></td>
                  <td>PEN</td>
                  <td class="text-end"><?= number_format($fila['total'], 2) ?></td>
                  <?php foreach ($campos as $campo => $etiqueta): ?>
                    <?php
                    if ($campo === 'fecha_envio') continue;
                    $valor = $fila[$campo];
                    ?>
                    <td>
                      <?php if (isset($estados[$campo])): ?>
                        <!-- El icono se obtiene del estado y no se guarda en la base de datos. -->
                        <?php if ($valor === null): ?>
                          <span class="badge text-bg-secondary"><i class="bi bi-clock"></i> Pendiente</span>
                        <?php elseif ($valor): ?>
                          <span class="badge text-bg-success"><i class="bi bi-check-circle"></i> Sí</span>
                        <?php else: ?>
                          <span class="badge text-bg-danger"><i class="bi bi-x-circle"></i> No</span>
                        <?php endif ?>
                      <?php elseif ($valor && strpos($campo, 'fecha_') === 0): ?>
                        <?= date('d/m/Y', strtotime($valor)) ?>
                      <?php else: ?>
                        <?= textoSeguimiento($valor) ?>
                      <?php endif ?>
                    </td>
                  <?php endforeach ?>
                </tr>
              <?php endforeach ?>
            </tbody>
          </table>
        </div>
        <div class="small mt-2 text-body-secondary">Cotizaciones encontradas: <?= count($filas) ?></div>
      </div>
    </div>
  </div>
</main>

<!-- Un solo formulario sirve para registrar y modificar el seguimiento. -->
<div class="modal fade" id="seguimiento" tabindex="-1" aria-labelledby="tituloSeguimiento">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form class="modal-content" method="post" action="/SIGA/crudCot/guardarSeguimiento.php">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="tituloSeguimiento"></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="cotizacion_id">
        <p id="servicio" class="text-body-secondary"></p>
        <div class="row g-3 align-items-end">
          <?php foreach ($campos as $campo => $etiqueta): ?>
            <label class="col-sm-6"><?= $etiqueta ?>
              <?php if (isset($estados[$campo])): ?>
                <select class="form-select" name="<?= $campo ?>">
                  <option value="">Pendiente</option>
                  <option value="1">Sí</option>
                  <option value="0">No</option>
                </select>
              <?php else: ?>
                <input class="form-control" type="<?= strpos($campo, 'fecha_') === 0 ? 'date' : 'text' ?>" name="<?= $campo ?>">
              <?php endif ?>
            </label>
          <?php endforeach ?>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button class="btn btn-primary">Guardar seguimiento</button>
      </div>
    </form>
  </div>
</div>
<script src="/SIGA/assets/js/filtrosLista.js"></script>
<script>
// Cargar los datos de la cotización seleccionada y limpiar los que estén pendientes.
document.querySelector('#seguimiento').addEventListener('show.bs.modal', function (evento) {
  const fila = JSON.parse(evento.relatedTarget.dataset.fila)
  document.querySelector('#tituloSeguimiento').textContent = 'Seguimiento de cotización N.º ' + fila.numero_cotizacion
  document.querySelector('#servicio').textContent = fila.contacto + ' · ' + fila.titulo
  const formulario = this.querySelector('form')
  for (const campo of formulario.querySelectorAll('input, select')) {
    campo.value = fila[campo.name] ?? ''
  }
  formulario.elements.cotizacion_id.value = fila.id_original
})
</script>
<?php require __DIR__ . '/../../../templates/footer.php'; ?>
