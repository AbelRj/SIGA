<?php
$formularioCliente = true;
// El lápiz envía el código del cliente. Puede incluir letras y ceros iniciales.
$esEdicion = isset($_GET['id']) || isset($idOriginal);
$listaClientes = $esEdicion;
$destino = $esEdicion ? 'editarC.php' : 'crearC.php';

if (isset($_GET['id']) && !isset($idOriginal)) {
    require_once __DIR__ . '/../../../bd.php';
    $idOriginal = $_GET['id'];
    $consulta = $conexion->prepare('SELECT c.*, s.empresa_id FROM clientes c JOIN sedes_empresa s ON s.id = c.sede_id WHERE c.id_cliente = ?');
    $consulta->execute([$idOriginal]);
    $cliente = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$cliente) {
        http_response_code(404);
        exit('No se encontró al cliente.');
    }
}

// Si crearC.php detectó un error, conservar el mensaje y los valores ingresados.
$error = $error ?? '';
$cliente = $cliente ?? [];

require __DIR__ . '/../../../templates/header.php';
$empresaActual = $cliente['empresa_id'] ?? '';
$sedeActual = $cliente['sede_id'] ?? '';
$consultaEmpresas = $conexion->prepare("
    SELECT id, nombre_empresa, razon_social, ruc FROM empresas
    WHERE UPPER(TRIM(nombre_empresa)) NOT IN ('ALMACEN', 'ALMACÉN', 'PERSONA EXTERNA', 'SIN ASIGNACION', 'SIN ASIGNACIÓN')
       OR id = :empresa_actual
    ORDER BY nombre_empresa
");
$consultaEmpresas->execute(['empresa_actual' => (int) $empresaActual]);
$empresas = $consultaEmpresas->fetchAll(PDO::FETCH_ASSOC);
$sedes = $conexion->query('SELECT id, empresa_id, nombre FROM sedes_empresa ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC);
require __DIR__ . '/../../../templates/sidebar.php';
?>
<main class="pb-5 bg-primary-subtle">
  <nav class="bg-body px-4 py-3 shadow-sm" aria-label="Ruta">
    <ol class="breadcrumb mb-0 small">
      <li class="breadcrumb-item">Comercial</li>
      <li class="breadcrumb-item">Clientes</li>
      <li class="breadcrumb-item fw-bold" aria-current="page"><?= $esEdicion ? 'Editar cliente' : 'Nuevo cliente' ?></li>
    </ol>
  </nav>

  <div class="container-fluid mx-auto p-3 p-md-4 mb-5" style="max-width: 1040px">
    <?php if ($error !== ''): ?>
      <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php elseif (isset($_GET['guardado'])): ?>
      <div class="alert alert-success" role="status">Cliente registrado correctamente.</div>
    <?php endif ?>

    <!-- Usar el mismo formulario para registrar y editar. -->
    <form method="post" action="/SIGA/crudC/<?= $destino ?>" class="card rounded-3 shadow-sm p-3 p-md-4">
      <?php if ($esEdicion): ?>
        <input type="hidden" name="id_original" value="<?= htmlspecialchars($idOriginal) ?>">
      <?php endif ?>
      <h1 class="fs-5 fw-bold mb-3">
        <i class="bi bi-person text-primary me-2" aria-hidden="true"></i>Datos del cliente
      </h1>
      <div class="row g-3">
        <label class="col-md-6 col-lg-3 fw-semibold">ID cliente
          <input class="form-control mt-1" name="id_cliente"
                 placeholder="Código del cliente" value="<?= htmlspecialchars($cliente['id_cliente'] ?? '') ?>">
        </label>
        <!-- Cada campo se envía por separado a crearC.php. -->
        <label class="col-md-6 col-lg-3 fw-semibold">Nombres
          <input class="form-control mt-1" name="nombre"
                 placeholder="Ej. Luis Alberto" value="<?= htmlspecialchars($cliente['nombre'] ?? '') ?>">
        </label>
        <label class="col-md-6 col-lg-3 fw-semibold">Apellido paterno
          <input class="form-control mt-1" name="apellido_paterno"
                 placeholder="Ej. García" value="<?= htmlspecialchars($cliente['apellido_paterno'] ?? '') ?>">
        </label>
        <label class="col-md-6 col-lg-3 fw-semibold">Apellido materno
          <input class="form-control mt-1" name="apellido_materno"
                 placeholder="Ej. Torres" value="<?= htmlspecialchars($cliente['apellido_materno'] ?? '') ?>">
        </label>
        <label class="col-md-7 fw-semibold">Correo electrónico
          <input class="form-control mt-1" type="text" inputmode="email" name="email"
                 placeholder="nombre@empresa.com" value="<?= htmlspecialchars($cliente['email'] ?? '') ?>">
        </label>
        <label class="col-md-5 fw-semibold">Teléfono
          <input class="form-control mt-1" type="tel" name="telefono"
                 placeholder="Número de contacto" value="<?= htmlspecialchars($cliente['telefono'] ?? '') ?>">
        </label>
      </div>

      <section class="border-top mt-4 pt-3">
        <h2 class="fs-5 fw-bold mb-3">
          <i class="bi bi-building text-primary me-2" aria-hidden="true"></i>Datos de la empresa
        </h2>
        <div class="row g-3">
          <label class="col-md-6 fw-semibold">Empresa
            <select id="empresa" name="empresa_id" class="form-select mt-1" required>
              <option value="">Seleccione una empresa</option>
              <?php foreach ($empresas as $empresa): ?>
                <option value="<?= (int) $empresa['id'] ?>"
                        data-razon="<?= htmlspecialchars($empresa['razon_social'] ?? '') ?>"
                        data-ruc="<?= htmlspecialchars($empresa['ruc'] ?? '') ?>"
                        <?= $empresaActual == $empresa['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($empresa['nombre_empresa']) ?>
                </option>
              <?php endforeach ?>
            </select>
          </label>
          <label class="col-md-6 fw-semibold">Sede
            <select id="sede" name="sede_id" class="form-select mt-1" required>
              <option value="">Seleccione una sede</option>
              <?php foreach ($sedes as $sede): ?>
                <option value="<?= (int) $sede['id'] ?>" data-empresa="<?= (int) $sede['empresa_id'] ?>"
                        <?= (int) $sedeActual === (int) $sede['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($sede['nombre'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach ?>
            </select>
          </label>
          <label class="col-md-6 fw-semibold">Razón social
            <input id="razonSocial" class="form-control mt-1" readonly>
          </label>
          <label class="col-md-3 fw-semibold">RUC
            <input id="ruc" class="form-control mt-1" readonly>
          </label>
          <label class="col-md-3 fw-semibold">Área
            <input class="form-control mt-1" name="area"
                   placeholder="Departamento" value="<?= htmlspecialchars($cliente['area'] ?? '') ?>">
          </label>
        </div>
      </section>
      <div class="d-flex justify-content-end gap-3 mt-4">
        <a class="btn btn-outline-secondary px-3" href="/SIGA/modulos/comercial/cliente/<?= $esEdicion ? 'lista.php' : 'cliente.php' ?>">Cancelar</a>
        <button type="submit" class="btn btn-primary fw-semibold px-3">
          <i class="bi bi-check-lg me-1" aria-hidden="true"></i><?= $esEdicion ? 'Guardar cambios' : 'Guardar' ?>
        </button>
      </div>
    </form>
  </div>
</main>
<script>
// Mostrar los datos de la opción elegida sin volver a consultar MySQL.
const empresa = document.getElementById('empresa')
const sede = document.getElementById('sede')
function mostrarEmpresa() {
  const opcion = empresa.selectedOptions[0]
  const razon = opcion.dataset.razon || 'Sin razón social registrada'
  document.getElementById('razonSocial').value = opcion.value ? razon : ''
  // Mostrar el RUC de la empresa elegida y limpiar el campo al quitar la selección.
  const ruc = opcion.dataset.ruc || 'Sin RUC registrado'
  document.getElementById('ruc').value = opcion.value ? ruc : ''
  for (const opcionSede of Array.from(sede.options).slice(1)) {
    const disponible = opcionSede.dataset.empresa === empresa.value
    if (!disponible && opcionSede.selected) sede.value = ''
    opcionSede.hidden = !disponible
    opcionSede.disabled = !disponible
  }
}

empresa.onchange = mostrarEmpresa
mostrarEmpresa()
</script>
<?php require __DIR__ . '/../../../templates/footer.php'; ?>
