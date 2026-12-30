<?php
// El menú usa esta variable para marcar «Lista de trabajadores» en azul.
$listaPersonal = true;
// Primero se carga la conexión, luego se consultan los trabajadores.
require __DIR__ . '/../../templates/header.php';
require __DIR__ . '/../../crudP/listarP.php';
require __DIR__ . '/../../templates/sidebar.php';
?>
<main class="bg-primary-subtle pb-5">
  <nav class="bg-body px-4 py-3 shadow-sm" aria-label="Ruta">
    <ol class="breadcrumb mb-0 small">
      <li class="breadcrumb-item">Personal</li>
      <li class="breadcrumb-item fw-bold" aria-current="page">Lista de trabajadores</li>
    </ol>
  </nav>
  <div class="p-3 p-xl-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h1 class="h3 fw-bold mb-0">Lista de trabajadores</h1>
    </div>
    <?php if (isset($_GET['eliminado'])): ?>
      <div class="alert alert-success" role="status">Trabajador eliminado correctamente.</div>
    <?php elseif (isset($_GET['vinculado'])): ?>
      <div class="alert alert-warning" role="alert">No se puede eliminar al trabajador porque tiene una cuenta de usuario o figura como responsable en el historial de Almacén.</div>
    <?php elseif (isset($_GET['error_eliminar'])): ?>
      <div class="alert alert-danger" role="alert">No se pudo eliminar al trabajador.</div>
    <?php endif ?>
    <div class="card shadow-sm rounded-3">
      <div class="card-body">
        <!-- La búsqueda y los filtros viajan en la URL. listarP.php los lee con $_GET. -->
        <form id="filtrosLista" class="row g-2 mb-3" method="get" role="search">
          <div class="col-12 col-xl-4">
              <input class="form-control" type="search" name="buscar" value="<?= textoLista($buscar) ?>"
                     placeholder="Buscar por nombre o DNI" aria-label="Buscar por nombre o DNI">
          </div>
          <?php
          // Cada lista contiene el título y las opciones del desplegable.
          // Para los cargos se envía el mismo nombre que se muestra.
          $listas = [
              'empresa_id' => ['Fábrica', $fabricas],
              'cargo' => ['Cargo', array_combine($cargos, $cargos)],
              'estado' => ['Estado', $estados],
          ];
          foreach ($listas as $campo => [$titulo, $opciones]): ?>
            <div class="col-12 col-md-4 col-xl">
              <select class="form-select" name="<?= $campo ?>" aria-label="<?= $titulo ?>">
                <option value=""><?= $titulo ?></option>
                <?php foreach ($opciones as $valor => $nombre): ?>
                  <option value="<?= textoLista($valor) ?>" <?= ($_GET[$campo] ?? '') === (string) $valor ? 'selected' : '' ?>>
                    <?= textoLista(ucfirst($nombre)) ?>
                  </option>
                <?php endforeach ?>
              </select>
            </div>
          <?php endforeach ?>
          <div class="col-auto">
            <noscript><button class="btn btn-primary">Buscar</button></noscript>
            <a class="btn btn-outline-secondary" href="lista.php">Limpiar</a>
          </div>
        </form>
        <div id="errorBusqueda" class="text-danger" role="alert"></div>
        <!-- Al filtrar se actualizan juntos la tabla, el contador y la paginación. -->
        <div id="resultadosLista" aria-live="polite">
        <div class="table-responsive border rounded-3">
          <table class="table table-hover align-middle small mb-0" aria-label="Trabajadores">
            <thead class="table-primary">
              <tr>
                <th class="ps-3">Trabajador</th><th>DNI</th><th>Cargo</th><th>Fábrica</th><th>Sede</th>
                <th>Estado</th><th class="text-center">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php
              // Cada trabajador conserva el mismo color aunque cambie el orden de la lista.
              $colores = ['success', 'primary', 'warning', 'danger', 'info'];
              foreach ($trabajadores as $persona):
                  $nombre = trim($persona['nombres'].' '.$persona['apellido_paterno'].' '.$persona['apellido_materno']);
                  $iniciales = mb_substr($persona['nombres'], 0, 1) . mb_substr($persona['apellido_paterno'] ?? '', 0, 1);
                  $indiceColor = $persona['id'] % count($colores);
                  $color = $colores[$indiceColor];
                  $estadoColor = $persona['estado'] === 'activo' ? 'success' : 'secondary';

                  // La tabla y la ficha muestran el mismo DNI completo.
                  $dni = $persona['dni'];
                  if ($dni === null || $dni === '') {
                      $dni = 'Sin DNI';
                  }
              ?>
                <tr>
                  <td class="ps-3">
                    <div class="d-flex align-items-center gap-2">
                      <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold text-uppercase bg-<?= $color ?>-subtle text-<?= $color ?>-emphasis" style="width:2.4rem;height:2.4rem" aria-hidden="true"><?= textoLista($iniciales) ?></span>
                      <strong><?= textoLista($nombre) ?></strong>
                    </div>
                  </td>
                  <td class="text-nowrap"><?= textoLista($dni) ?></td>
                  <td><?= textoLista(ucfirst($persona['cargo'])) ?></td>
                  <td><?= textoLista($persona['nombre_empresa'] ?? '—') ?></td>
                  <td><?= textoLista($persona['sede'] ?? '—') ?></td>
                  <td><span class="badge rounded-pill bg-<?= $estadoColor ?>-subtle text-<?= $estadoColor ?>-emphasis"><?= textoLista(ucfirst($persona['estado'])) ?></span></td>
                  <td class="text-center text-nowrap">
                    <button class="btn btn-sm btn-outline-success border-0" data-bs-toggle="modal" data-bs-target="#ficha"
                            aria-label="Ver ficha de <?= textoLista($nombre) ?>" title="Ver ficha">
                      <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M1 12Q12-5 23 12Q12 29 1 12Z"/><circle cx="12" cy="12" r="3.5"/>
                      </svg>
                    </button>
                    <!-- El lápiz envía el ID del trabajador de esta fila. -->
                    <a href="personal.php?id=<?= $persona['id']; ?>" class="btn btn-primary"
                       title="Editar" aria-label="Editar trabajador">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <!-- Confirmar el nombre antes de enviar el ID de esta fila. -->
                    <form class="d-inline" method="post" action="/SIGA/crudP/eliminarP.php"
                          data-nombre="<?= textoLista($nombre) ?>"
                          onsubmit="return confirm('¿Eliminar a ' + this.dataset.nombre + '? Esta acción no se puede deshacer.')">
                      <input type="hidden" name="id" value="<?= $persona['id'] ?>">
                      <button type="submit" class="btn btn-danger" title="Eliminar trabajador" aria-label="Eliminar a <?= textoLista($nombre) ?>">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach ?>
              <?php if (!$total): ?>
                <tr><td colspan="7" class="text-center py-5 text-body-secondary">No se encontraron trabajadores.</td></tr>
              <?php endif ?>
            </tbody>
          </table>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between mt-3 gap-2">
          <small>Mostrando <?= $primero ?> a <?= $ultimo ?> de <?= $total ?> <?= $total === 1 ? 'trabajador' : 'trabajadores' ?></small>
          <nav aria-label="Páginas de trabajadores">
            <ul class="pagination pagination-sm gap-2 mb-0">
              <?php
              // Desactivar las flechas cuando no existe otra página en esa dirección.
              $botones = ['Anterior' => $pagina - 1, 'Actual' => $pagina, 'Siguiente' => $pagina + 1];
              foreach ($botones as $accion => $numero):
                  $desactivado = $numero < 1 || $numero > $paginas;
                  // Conservar los filtros y cambiar solo el número de página.
                  $parametros = $_GET;
                  $parametros['pagina'] = $numero;
                  $url = '?' . http_build_query($parametros);
                  $flecha = $accion === 'Anterior' ? '‹' : '›';
              ?>
                <?php if ($accion === 'Actual'): ?>
                  <li class="page-item active"><span class="page-link rounded" aria-current="page"><?= $pagina ?></span></li>
                <?php else: ?>
                  <li class="page-item <?= $desactivado ? 'disabled' : '' ?>">
                    <?php if ($desactivado): ?>
                      <span class="page-link rounded" aria-disabled="true" aria-label="<?= $accion ?>"><?= $flecha ?></span>
                    <?php else: ?>
                      <a class="page-link rounded" aria-label="<?= $accion ?>" href="<?= textoLista($url) ?>"><?= $flecha ?></a>
                    <?php endif ?>
                  </li>
                <?php endif ?>
              <?php endforeach ?>
            </ul>
          </nav>
        </div>
        </div>
      </div>
    </div>
  </div>
</main>
<script src="/SIGA/assets/js/filtrosLista.js"></script>

<div class="modal fade" id="ficha" tabindex="-1" aria-labelledby="tituloFicha">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 id="tituloFicha" class="modal-title fs-5">Ficha del trabajador</h2>
        <button class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <h3 class="fs-5" id="nombreFicha"></h3>
        <p id="dniFicha" class="text-body-secondary"></p>
        <dl class="row mb-0">
          <dt class="col-4">Cargo</dt><dd class="col-8" id="cargoFicha"></dd>
          <dt class="col-4">Fábrica</dt><dd class="col-8" id="fabricaFicha"></dd>
          <dt class="col-4">Sede</dt><dd class="col-8" id="sedeFicha"></dd>
          <dt class="col-4">Estado</dt><dd class="col-8" id="estadoFicha"></dd>
        </dl>
      </div>
    </div>
  </div>
</div>
<script>
// Al abrir la ficha, copiar los datos de la fila seleccionada.
document.getElementById('ficha').addEventListener('show.bs.modal', function (evento) {
  // Bootstrap indica qué botón abrió la ficha. Buscamos la fila de ese botón.
  const boton = evento.relatedTarget
  const fila = boton.closest('tr')

  // Los nombres siguen el orden de las columnas de la tabla.
  const [trabajador, dni, cargo, fabrica, sede, estado] = fila.cells
  document.getElementById('nombreFicha').textContent = trabajador.querySelector('strong').textContent
  document.getElementById('dniFicha').textContent = dni.textContent === 'Sin DNI' ? 'Sin DNI' : 'DNI: ' + dni.textContent
  document.getElementById('cargoFicha').textContent = cargo.textContent
  document.getElementById('fabricaFicha').textContent = fabrica.textContent
  document.getElementById('sedeFicha').textContent = sede.textContent
  document.getElementById('estadoFicha').textContent = estado.textContent
})
</script>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
