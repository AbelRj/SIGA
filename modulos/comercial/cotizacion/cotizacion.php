<?php
require_once __DIR__ . '/../../../bd.php';

// El lápiz envía el ID interno. Sin ID abrimos una cotización nueva.
$esEdicion = isset($_GET['id']);
$cot = [];
$itemsGuardados = [];
if ($esEdicion) {
    $consulta = $conexion->prepare("SELECT * FROM cotizaciones WHERE id = ?");
    $consulta->execute([$_GET['id']]);
    $cot = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$cot) {
        http_response_code(404);
        exit('Cotización no encontrada.');
    }
    $numero = $cot['numero_cotizacion'];
    $fecha = $cot['fecha'];

    // Recuperamos las filas en el mismo orden en que se guardaron.
    $detalle = $conexion->prepare("SELECT item, descripcion, unidad_medida, cantidad, precio_unitario
        FROM detalle_cotizaciones WHERE cotizacion_id = ? ORDER BY orden");
    $detalle->execute([$cot['id']]);
    $itemsGuardados = $detalle->fetchAll(PDO::FETCH_ASSOC);
} else {
    $numero = $conexion->query("SELECT COALESCE(MAX(numero_cotizacion), 0) + 1 FROM cotizaciones")->fetchColumn();
    $fecha = (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m-d');
}

// Al editar mantenemos seleccionada la lista en el menú.
$enCotizaciones = true;
$listaCotizaciones = $esEdicion;
require __DIR__ . '/../../../templates/header.php';
require __DIR__ . '/../../../templates/sidebar.php';
require __DIR__ . '/../../../crudConfig/datosPlantilla.php';

// Leemos la empresa desde la relación que ya tiene cada cliente.
$clientes = $conexion->query("
    SELECT c.id_cliente, CONCAT_WS(' ', c.nombre, c.apellido_paterno, c.apellido_materno) AS nombre,
           c.email, c.telefono, c.area, e.razon_social, e.nombre_empresa, s.nombre AS sede
    FROM clientes c JOIN sedes_empresa s ON s.id = c.sede_id
    JOIN empresas e ON e.id = s.empresa_id
    ORDER BY c.nombre
")->fetchAll(PDO::FETCH_ASSOC);

function texto($valor) {
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<main class="bg-primary-subtle pb-5">
  <div class="bg-body px-4 py-3 shadow-sm">Comercial / <?= $esEdicion ? 'Lista de cotizaciones' : 'Cotizaciones' ?> / <strong><?= $esEdicion ? 'Editar' : 'Nueva cotización' ?></strong></div>
  <form action="/SIGA/crudCot/<?= $esEdicion ? 'editarCot.php' : 'crearCot.php' ?>" method="post" class="card shadow-sm m-2 m-lg-4 p-3 p-lg-4" novalidate>
    <?php if ($esEdicion): ?>
      <input type="hidden" name="id" value="<?= $cot['id'] ?>">
    <?php endif ?>
    <!-- Los datos de contacto se muestran para consulta. Solo enviamos el ID del cliente. -->
    <h2 class="h5 fw-bold mb-3"><i class="bi bi-person text-primary me-2"></i>Cliente</h2>
    <div class="row g-3">
      <label class="col-lg-6">Cliente
        <select class="form-select" id="cliente" name="cliente_id">
          <option value="">Seleccione un cliente</option>
          <?php foreach ($clientes as $cliente): ?>
            <option value="<?= texto($cliente['id_cliente']) ?>"
                    <?= ($cot['cliente_id'] ?? '') === $cliente['id_cliente'] ? 'selected' : '' ?>
                    data-email="<?= texto($cliente['email']) ?>"
                    data-telefono="<?= texto($cliente['telefono']) ?>"
                    data-area="<?= texto($cliente['area']) ?>"
                    data-empresa="<?= texto($cliente['razon_social'] ?: $cliente['nombre_empresa']) ?>"
                    data-sede="<?= texto($cliente['sede']) ?>">
              <?= texto($cliente['nombre']) ?> · <?= texto($cliente['id_cliente']) ?>
            </option>
          <?php endforeach ?>
        </select>
      </label>
      <label class="col-6 col-lg-3">Fecha<input class="form-control" type="date" name="fecha" value="<?= $fecha ?>"></label>
      <div class="col-6 col-lg-3">
        <label for="numeroCotizacion">Cotización N.º</label>
        <div class="input-group">
          <!-- readonly permite enviar el número al guardar aunque esté bloqueado. -->
          <input class="form-control" type="number" id="numeroCotizacion" name="numero"
                 value="<?= $numero ?>" <?= $esEdicion ? 'readonly' : '' ?>>
          <?php if ($esEdicion): ?>
            <button class="btn btn-outline-secondary" type="button" id="candadoNumero"
                    title="Desbloquear número para crear una copia" aria-label="Desbloquear número para crear una copia">
              <i class="bi bi-lock" aria-hidden="true"></i>
            </button>
          <?php endif ?>
        </div>
      </div>
    </div>
    <div class="row g-2 mt-2 small bg-body-tertiary rounded p-2">
      <?php foreach (['empresa'=>'Empresa', 'sede'=>'Sede', 'area'=>'Área', 'email'=>'Correo', 'telefono'=>'Teléfono'] as $campo => $nombre): ?>
        <div class="col-sm"><strong><?= $nombre ?></strong><div class="text-break" data-campo="<?= $campo ?>">—</div></div>
      <?php endforeach ?>
    </div>

    <!-- JavaScript copia la plantilla de abajo por cada ítem. -->
    <hr class="my-4">
    <label class="fw-bold mb-3">Título del trabajo
      <input class="form-control mt-1" name="titulo" value="<?= texto($cot['titulo'] ?? '') ?>" placeholder="Descripción general del trabajo">
    </label>
    <div class="table-responsive">
      <table class="table align-middle table-sm" style="min-width: 800px">
        <thead class="table-primary"><tr>
          <th>Ítem</th><th>Descripción</th><th>Unidad</th><th>Cantidad</th>
          <th>P. unitario (S/)</th><th class="text-end">Total (S/)</th><th></th>
        </tr></thead>
        <tbody id="detalle"></tbody>
      </table>
    </div>
    <?php
    // La clave es la abreviatura que se guarda y el texto explica cada unidad.
    $unidades = [
        'und' => 'Unidad',
        'ml' => 'Metro lineal',
        'm²' => 'Metro cuadrado',
        'm³' => 'Metro cúbico',
        'GLB' => 'Global',
        'kg' => 'Kilogramo',
        't' => 'Tonelada',
        'l' => 'Litro',
        'gal' => 'Galón',
        'pza' => 'Pieza',
        'jgo' => 'Juego',
        'par' => 'Par',
        'caja' => 'Caja',
        'rollo' => 'Rollo',
        'bolsa' => 'Bolsa',
    ];
    ?>
    <template id="plantilla">
      <tr>
        <th scope="row" class="numero"></th>
        <td style="width:38%"><input aria-label="Descripción" class="form-control descripcion"></td>
        <td style="min-width: 15rem">
          <!-- Cada ítem y subítem tiene su propio selector de unidad. -->
          <select aria-label="Unidad" class="form-select unidad">
            <option value="">Seleccione</option>
            <?php foreach ($unidades as $abreviatura => $nombreUnidad): ?>
              <option value="<?= $abreviatura ?>"><?= $abreviatura ?> - <?= $nombreUnidad ?></option>
            <?php endforeach ?>
          </select>
        </td>
        <td style="width:13%"><input aria-label="Cantidad" class="form-control cantidad" type="number" step="0.001"></td>
        <td style="width:16%"><input aria-label="Precio unitario" class="form-control precio_unitario" type="number" step="0.01"></td>
        <td class="importe text-end"></td>
        <td class="text-nowrap text-end">
          <button type="button" class="btn btn-sm btn-outline-success insertar" title="Insertar debajo al mismo nivel" aria-label="Insertar debajo al mismo nivel"><i class="bi bi-plus-lg"></i></button>
          <button type="button" class="btn btn-sm btn-outline-primary agregar" title="Agregar subítem" aria-label="Agregar subítem"><i class="bi bi-node-plus"></i></button>
          <button type="button" class="btn btn-sm btn-outline-danger quitar" title="Eliminar" aria-label="Eliminar"><i class="bi bi-trash"></i></button>
        </td>
      </tr>
    </template>
    <div class="d-flex flex-wrap justify-content-between gap-3 align-items-start">
      <p class="form-text"><i class="bi bi-plus-lg text-success"></i> Inserta debajo al mismo nivel.<br>
        <i class="bi bi-node-plus text-primary"></i> Agrega un subítem y convierte la fila en título.</p>
      <div class="ms-auto text-end">
        <div>Subtotal <strong id="subtotal" class="ms-3"></strong></div>
        <label class="my-2">Gastos generales
          <input class="form-control form-control-sm d-inline-block" style="width:5rem" type="number" step="0.01" name="gastos_generales" value="<?= $cot['gastos_generales'] ?? $plantilla['gastos_generales'] ?>"> %
        </label>
        <strong id="gastos" class="ms-3"></strong>
        <div class="bg-warning-subtle rounded p-2 fw-bold">Total <span class="ms-3" id="total"></span></div>
      </div>
    </div>

    <hr class="my-4">
    <h2 class="h5 fw-bold mb-3"><i class="bi bi-file-text text-primary me-2"></i>Datos adicionales</h2>
    <div class="row g-3">
      <!-- Las condiciones fijas se muestran como texto y se ajustan al ancho disponible. -->
      <div class="col-lg-6">
        <strong>La empresa proporcionará</strong>
        <p class="mb-0"><?= texto($plantilla['proporciona_empresa']) ?></p>
      </div>
      <div class="col-lg-6">
        <strong>El cliente proporcionará</strong>
        <p class="mb-0"><?= texto($plantilla['proporciona_cliente']) ?></p>
      </div>
      <div class="col-12">
        <strong>Observaciones</strong>
        <p class="mb-0"><?= texto($plantilla['observaciones']) ?></p>
      </div>
      <label class="col-md-6 col-xl-3">Cotización<input class="form-control" name="tipo_cotizacion" value="<?= texto($cot['tipo_cotizacion'] ?? 'A todo costo') ?>"></label>
      <label class="col-md-6 col-xl-3">Tiempo de ejecución<input class="form-control" name="tiempo_ejecucion" value="<?= texto($cot['tiempo_ejecucion'] ?? '') ?>" placeholder="Ej. 07 días"></label>
      <label class="col-md-6 col-xl-3">Disponibilidad<input class="form-control" name="disponibilidad" value="<?= texto($cot['disponibilidad'] ?? 'Inmediata') ?>"></label>
      <label class="col-md-6 col-xl-3">Nota
        <select class="form-select" name="nota">
          <option>Precio no incluye IGV</option>
          <option <?= ($cot['nota'] ?? '') === 'Precio incluye IGV' ? 'selected' : '' ?>>Precio incluye IGV</option>
        </select>
      </label>
    </div>
    <div class="mt-4 text-end">
      <a class="btn btn-outline-secondary" href="lista.php">Cancelar</a>
      <button class="btn btn-primary"><i class="bi bi-check-lg"></i>
        <span id="textoGuardar"><?= $esEdicion ? 'Guardar cambios' : 'Guardar cotización' ?></span>
      </button>
    </div>
  </form>
</main>
<!-- JavaScript usa estos datos para reconstruir los ítems al editar. -->
<script type="application/json" id="itemsGuardados"><?= json_encode($itemsGuardados, JSON_HEX_TAG) ?></script>
<script src="/SIGA/assets/js/cotizacion.js?v=<?= filemtime(__DIR__ . '/../../../assets/js/cotizacion.js') ?>"></script>
<?php require __DIR__ . '/../../../templates/footer.php'; ?>
