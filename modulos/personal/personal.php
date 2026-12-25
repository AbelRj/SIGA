<?php
$formularioPersonal = true;
// Si la URL incluye un ID, mostramos la vista de edición.
$desdeLapiz = isset($_GET['id']);
$esEdicion = $desdeLapiz;

// Buscar el registro antes de mostrar la página.
if ($esEdicion) {
    require_once __DIR__ . '/../../bd.php';
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        http_response_code(400);
        exit('ID de trabajador inválido.');
    }
    // La sede guardada nos indica a qué fábrica pertenece el trabajador.
    $stmt = $conexion->prepare('SELECT p.*, s.empresa_id FROM personal p
                               LEFT JOIN sedes_empresa s ON s.id = p.sede_id
                               WHERE p.id = :id');
    $stmt->execute(['id' => $id]);
    $trabajador = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$trabajador) {
        http_response_code(404);
        exit('No se encontró al trabajador.');
    }
}

// El menú lee $listaPersonal antes de marcar la opción en azul.
// Desde el lápiz se marca «Lista de trabajadores». En el alta, «Nuevo trabajador».
$listaPersonal = $desdeLapiz;
require __DIR__ . '/../../templates/header.php';
// Cargar las fábricas en orden alfabético para el desplegable.
$sql = "SELECT id, nombre_empresa FROM empresas ORDER BY nombre_empresa ASC";
$fabricas = $conexion->query($sql)->fetchAll(PDO::FETCH_ASSOC);
$sedes = $conexion->query('SELECT id, empresa_id, nombre FROM sedes_empresa ORDER BY nombre')
                  ->fetchAll(PDO::FETCH_ASSOC);
require_once __DIR__ . '/../../templates/sidebar.php';




// Al editar, usar los datos guardados. Al registrar, empezar sin cargo
// ni fábrica y con el estado Activo.
$cargoActual = $trabajador['cargo'] ?? '';
$fabricaActual = $trabajador['empresa_id'] ?? null;
$sedeActual = $trabajador['sede_id'] ?? '';
$estadoActual = $trabajador['estado'] ?? 'activo';

// Si el trabajador no tiene foto, mostrar el avatar predeterminado.
$fotoActual = '/SIGA/assets/img/avatar.svg';
$textoFoto = 'Subir foto';
$tipoFoto = $trabajador['foto_mime'] ?? '';

// Convertir la foto de MySQL en una imagen que el navegador pueda mostrar.
if (!empty($trabajador['foto_contenido']) && in_array($tipoFoto, ['image/jpeg', 'image/png', 'image/webp'], true)) {
    $fotoActual = 'data:' . $tipoFoto . ';base64,' . base64_encode($trabajador['foto_contenido']);
    $textoFoto = 'Cambiar foto';
}


?>
<main class="registro">
  <!-- Mostrar el título del formulario en la barra superior. -->
  <header class="bg-body px-4 py-3 shadow-sm">
    <?php if ($desdeLapiz): ?>
      <nav aria-label="Ruta">
        <ol class="breadcrumb mb-0 small">
          <li class="breadcrumb-item">Personal</li>
          <li class="breadcrumb-item">Lista de trabajadores</a></li>
          <li class="breadcrumb-item fw-bold" aria-current="page">Editar</li>
        </ol>
      </nav>
    <?php else: ?>
      <ol class="breadcrumb mb-0 small">
        <li class="breadcrumb-item">Personal</a></li>
          <li class="breadcrumb-item fw-bold" aria-current="page">Nuevo trabajador</li>
      </ol>
          
    <?php endif ?>
  </header>

  <div class="container-fluid mx-auto p-3 p-md-4" style="max-width: 1040px">
    <?php if (isset($_GET['guardado'])): ?>
      <div class="alert alert-success" role="status">Trabajador registrado correctamente.</div>
    <?php endif ?>
    <!-- El mismo formulario envía los cambios a editarp.php y los registros nuevos a crearP.php. -->
    <form class="card p-3 p-md-4 shadow-sm" method="post"
          action="/SIGA/crudP/<?= $esEdicion ? 'editarp.php' : 'crearP.php' ?>"
          enctype="multipart/form-data">

      <?php if ($esEdicion): ?>
        <!-- editarp.php recibe por POST el ID del trabajador seleccionado. -->
        <input type="hidden" name="id" value="<?= (int) $trabajador['id'] ?>">
      <?php endif; ?>
      <section>
        <h2>
          <svg viewBox="0 0 24 24">
            <circle cx="12" cy="7" r="5" />
            <path d="M2 22v-3a7 7 0 0 1 7-7h6a7 7 0 0 1 7 7v3Z" />
          </svg>
          Datos personales
        </h2>
        <div class="row g-3 align-items-center">
          <div class="col-md-3 text-center">
            <img id="vistaFoto" src="<?= $fotoActual ?>" alt="Foto del trabajador"
              width="112" height="112" class="rounded-circle d-block mx-auto mb-2 object-fit-cover">
            <label class="btn btn-outline-primary btn-sm px-3">
              <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" class="me-1">
                <path d="M12 16V3m-6 6 6-6 6 6M3 14v7h18v-7" />
              </svg>
              <!-- El texto cambia al seleccionar una imagen. -->
              <span id="textoFoto"><?= $textoFoto ?></span>
              <input id="foto" name="foto" type="file" class="visually-hidden" accept="image/jpeg,image/png,image/webp">
            </label>
          </div>
          <div class="col-md-9">
            <div class="row g-3">
              <label class="col-sm-6">DNI<input value="<?= htmlspecialchars($trabajador['dni'] ?? '') ?>" name="dni" class="form-control" inputmode="numeric" placeholder="Ingrese 8 dígitos"></label>
              <label class="col-sm-6">Nombres<input value="<?= htmlspecialchars($trabajador['nombres'] ?? '') ?>" name="nombres" class="form-control" placeholder="Ej. Luis Alberto"></label>
              <label class="col-sm-6">Apellido paterno<input value="<?= htmlspecialchars($trabajador['apellido_paterno'] ?? '') ?>" name="apellido_paterno" class="form-control" placeholder="Ej. García"></label>
              <label class="col-sm-6">Apellido materno<input value="<?= htmlspecialchars($trabajador['apellido_materno'] ?? '') ?>" name="apellido_materno" class="form-control" placeholder="Ej. Torres"></label>
            </div>
          </div>
        </div>
        <div class="row g-3 mt-0">
          <label class="col-md-2">Fecha de nacimiento<input value="<?= htmlspecialchars($trabajador['fecha_nacimiento'] ?? '') ?>" name="fecha_nacimiento" type="date" class="form-control"></label>
          <label class="col-md-2">Celular<input value="<?= htmlspecialchars($trabajador['telefono'] ?? '') ?>" type="tel" name="telefono" class="form-control" placeholder="Ej. 987 654 321"></label>
          <label class="col-md-4">Correo electrónico<input value="<?= htmlspecialchars($trabajador['email'] ?? '') ?>" type="text" inputmode="email" name="email" class="form-control" placeholder="Ej. usuario@example.com"></label>
          <label class="col-4">Dirección
            <input value="<?= htmlspecialchars($trabajador['direccion'] ?? '') ?>" class="form-control" name="direccion" autocomplete="street-address" placeholder="Calle, número, departamento y distrito">
          </label>
        </div>

      </section>
      <section class="border-top mt-4 pt-3">
        <h2>
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <rect x="1" y="6" width="22" height="16" rx="2"/>
            <path d="M7 6V3h10v3M1 13h22M12 11v4"/>
          </svg>
          Datos laborales
        </h2>
        <div class="row g-3">
          <label class="col-md-6 col-xl-3">Cargo
            <select name="cargo" class="form-select">
              <option value="">Seleccione un cargo</option>

              <?php foreach ($cargos as $cargo): ?>

                <!-- selected marca el cargo que coincide con el del trabajador. -->
                <option value="<?= htmlspecialchars($cargo) ?>"
                        <?= $cargoActual === $cargo ? 'selected' : '' ?>>
                  <?= htmlspecialchars(ucfirst($cargo)) ?>
                </option>

              <?php endforeach; ?>

            </select>
          </label>


          <!-- La fábrica solo filtra las opciones. Guardamos únicamente sede_id. -->
          <label class="col-md-6 col-xl-3">Fábrica
            <select id="fabrica" class="form-select">
              <option value="">Seleccione una fábrica</option>

              <?php foreach ($fabricas as $fabrica): ?>

                <!-- La fábrica se identifica por su ID. -->
                <option value="<?= $fabrica['id'] ?>"
                        <?= $fabricaActual == $fabrica['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($fabrica['nombre_empresa']) ?>
                </option>

              <?php endforeach; ?>
            </select>
          </label>

          <label class="col-md-6 col-xl-3">Sede
            <select id="sede" name="sede_id" class="form-select">
              <option value="">Seleccione una sede</option>
            </select>
          </label>

          <label class="col-md-6 col-xl-3">Estado
            <!-- crearP.php recibe el valor elegido en $_POST['estado']. -->
            <select name="estado" class="form-select">
              <option value="activo" <?= $estadoActual === 'activo' ? 'selected' : '' ?>>Activo</option>
              <option value="inactivo" <?= $estadoActual === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
            </select>
          </label>
        </div>





      </section>


      <!-- Datos de la persona a quien llamar en caso de emergencia. -->
      <section class="border-top mt-4 pt-3">
        <h2>
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M5 3h4l2 5-3 2a16 16 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2C10 21 3 14 3 5a2 2 0 0 1 2-2Z"/>
            <path d="M17 2v8m-4-4h8"/>
          </svg>
          Contacto de emergencia
        </h2>
        <div class="row g-3">
          <label class="col-md-6">Nombre completo
            <input value="<?= htmlspecialchars($trabajador['contacto_emergencia'] ?? '') ?>" class="form-control" name="contacto_emergencia" autocomplete="off" placeholder="Nombres y apellidos">
          </label>
          <label class="col-md-6">Teléfono de emergencia
            <input type="tel" value="<?= htmlspecialchars($trabajador['telefono_emergencia'] ?? '') ?>" class="form-control" name="telefono_emergencia" autocomplete="off" placeholder="Ej. 987 654 321">
          </label>
        </div>
      </section>

      <div class="d-flex flex-wrap justify-content-end gap-3 mt-4">
        <button type="reset" class="btn btn-outline-secondary px-3">Cancelar</button>
        <button type="submit" class="btn btn-primary fw-semibold px-3">
          <svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" class="me-1">
            <path d="m2 10 5 5L18 4" />
          </svg>
          Guardar
        </button>
      </div>
    </form>
  </div>
</main>
<script>
// Cargar las sedes una sola vez y mostrar únicamente las de la fábrica elegida.
const fabrica = document.getElementById('fabrica')
const sede = document.getElementById('sede')
const sedes = <?= json_encode($sedes, JSON_HEX_TAG) ?>;
const sedeOriginal = '<?= $sedeActual ?>'

function mostrarSedes(seleccionada) {
  const opciones = sedes.filter(s => String(s.empresa_id) === fabrica.value)
  sede.replaceChildren(new Option('Seleccione una sede', ''))
  for (const opcion of opciones) {
    sede.add(new Option(opcion.nombre, opcion.id))
  }
  sede.disabled = !fabrica.value
  // Si hay varias sedes, el usuario elige una. Si no hay fábrica, puede guardar sin sede.
  sede.required = Boolean(fabrica.value)
  sede.value = opciones.length === 1 ? opciones[0].id : seleccionada
}

fabrica.onchange = () => mostrarSedes('')
fabrica.form.addEventListener('reset', () => setTimeout(() => mostrarSedes(sedeOriginal), 0))
mostrarSedes(sedeOriginal)
</script>
<script src="/SIGA/assets/js/foto-personal.js?v=<?= filemtime(__DIR__ . '/../../assets/js/foto-personal.js') ?>"></script>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
