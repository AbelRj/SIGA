<?php
// Abrir Comercial > Clientes y marcar la lista en azul.
$formularioCliente = true;
$listaClientes = true;
require __DIR__ . '/../../../templates/header.php';
require __DIR__ . '/../../../crudC/listarC.php';
require __DIR__ . '/../../../templates/sidebar.php';
?>
<main class="bg-primary-subtle pb-5">
  <nav class="bg-body px-4 py-3 shadow-sm" aria-label="Ruta">
    <ol class="breadcrumb mb-0 small">
      <li class="breadcrumb-item">Comercial</li>
      <li class="breadcrumb-item fw-bold" aria-current="page">Lista de clientes</li>
    </ol>
  </nav>
  <div class="p-3 p-xl-4 mb-5">
    <h1 class="h3 fw-bold mb-3">Lista de clientes</h1>
    <?php if (isset($_GET['actualizado'])): ?>
      <div class="alert alert-success" role="status">Cliente actualizado correctamente.</div>
    <?php elseif (isset($_GET['eliminado'])): ?>
      <div class="alert alert-success" role="status">Cliente eliminado correctamente.</div>
    <?php elseif (isset($_GET['con_cotizaciones'])): ?>
      <div class="alert alert-warning" role="alert">No se puede eliminar al cliente porque tiene cotizaciones asociadas.</div>
    <?php elseif (isset($_GET['error_eliminar'])): ?>
      <div class="alert alert-danger" role="alert">No se pudo eliminar al cliente.</div>
    <?php endif ?>
    <div class="card shadow-sm rounded-3">
      <div class="card-body">
        <!-- Los filtros se envían por la URL y se aplican en listarC.php. -->
        <form id="filtrosLista" class="row g-2 mb-3" method="get" role="search">
          <div class="col-12 col-xl-4">
              <input class="form-control" type="search" name="buscar" value="<?= textoCliente($buscar) ?>"
                     placeholder="Buscar por nombre, ID, correo o RUC" aria-label="Buscar clientes">
          </div>
          <?php foreach (['empresa' => 'Empresa', 'sede' => 'Sede', 'area' => 'Área'] as $campo => $titulo): ?>
            <div class="col-md-4 col-xl">
              <select class="form-select" name="<?= $campo ?>" aria-label="<?= $titulo ?>">
                <option value=""><?= $titulo ?></option>
                <?php foreach ($opciones[$campo] as $valor): ?>
                  <option value="<?= textoCliente($valor) ?>" <?= ($_GET[$campo] ?? '') === $valor ? 'selected' : '' ?>>
                    <?= textoCliente($valor) ?>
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
        <!-- Actualizamos la tabla, la paginación y las fichas de los clientes juntos. -->
        <div id="resultadosLista" aria-live="polite">
        <div class="table-responsive border rounded-3">
          <table class="table table-hover align-middle small mb-0" aria-label="Clientes">
            <thead class="table-primary">
              <tr>
                <th class="ps-3">ID cliente</th><th>Cliente</th><th>Teléfono</th>
                <th>Empresa</th><th>Sede</th><th>Área</th><th class="text-center">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php
              // Mostrar las iniciales del nombre y del primer apellido.
              $colores = ['info', 'success', 'primary', 'warning', 'danger'];
              foreach ($clientes as $indice => $cliente):
                  $nombre = trim($cliente['nombre_completo']) ?: 'Sin nombre';
                  $iniciales = mb_substr($nombre, 0, 1) . mb_substr($cliente['apellido_paterno'] ?? '', 0, 1);
                  $color = $colores[$indice % count($colores)];
              ?>
                <tr>
                  <td class="ps-3"><?= textoCliente($cliente['id_cliente']) ?></td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold text-uppercase bg-<?= $color ?>-subtle text-<?= $color ?>-emphasis"
                            style="width:2.4rem;height:2.4rem" aria-hidden="true"><?= textoCliente($iniciales) ?></span>
                      <div>
                        <strong><?= textoCliente($nombre) ?></strong>
                        <small class="d-block text-body-secondary"><?= textoCliente($cliente['email']) ?></small>
                      </div>
                    </div>
                  </td>
                  <td class="text-nowrap"><?= textoCliente($cliente['telefono'] ?? '—') ?></td>
                  <td><?= textoCliente($cliente['nombre_empresa'] ?? 'Sin asignar') ?></td>
                  <td><?= textoCliente($cliente['sede'] ?? '—') ?></td>
                  <td><?= textoCliente($cliente['area'] ?? '—') ?></td>
                  <td class="text-center text-nowrap">
                    <!-- El ojo abre la ficha y el lápiz envía el código al formulario. -->
                    <button class="btn btn-sm btn-outline-success border-0" data-bs-toggle="modal"
                            data-bs-target="#ficha<?= $indice ?>" title="Ver ficha" aria-label="Ver ficha de <?= textoCliente($nombre) ?>">
                      <i class="bi bi-eye fs-5"></i>
                    </button>
                    <a href="cliente.php?id=<?= rawurlencode($cliente['id_cliente']) ?>" class="btn btn-primary"
                       title="Editar" aria-label="Editar a <?= textoCliente($nombre) ?>"><i class="bi bi-pencil"></i></a>
                    <!-- Confirmar el cliente de esta fila antes de enviar su ID por POST. -->
                    <form class="d-inline" method="post" action="/SIGA/crudC/eliminarC.php"
                          data-cliente="<?= textoCliente($nombre) ?>" onsubmit="return confirm('¿Eliminar a ' + this.dataset.cliente + ' (' + this.elements.id_cliente.value + ')? Esta acción no se puede deshacer.')">
                      <input type="hidden" name="id_cliente" value="<?= textoCliente($cliente['id_cliente']) ?>">
                      <button class="btn btn-danger" title="Eliminar" aria-label="Eliminar a <?= textoCliente($nombre) ?>">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach ?>
              <?php if (!$clientes): ?>
                <tr><td colspan="7" class="text-center py-5 text-body-secondary">No se encontraron clientes.</td></tr>
              <?php endif ?>
            </tbody>
          </table>
        </div>

        <!-- Conservar la búsqueda al cambiar de página. -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
          <small>Mostrando <?= $total ? $inicio + 1 : 0 ?> a <?= $inicio + count($clientes) ?> de <?= $total ?> <?= $total === 1 ? 'cliente' : 'clientes' ?></small>
          <nav aria-label="Páginas de clientes">
            <ul class="pagination pagination-sm gap-2 mb-0">
              <?php foreach (['Anterior' => $pagina - 1, 'Actual' => $pagina, 'Siguiente' => $pagina + 1] as $accion => $numero):
                  $url = '?' . http_build_query(['pagina' => $numero] + $_GET);
                  $flecha = $accion === 'Anterior' ? '‹' : '›';
              ?>
                <?php if ($accion === 'Actual'): ?>
                  <li class="page-item active"><span class="page-link rounded" aria-current="page"><?= $pagina ?></span></li>
                <?php elseif ($numero < 1 || $numero > $paginas): ?>
                  <li class="page-item disabled"><span class="page-link rounded"><?= $flecha ?></span></li>
                <?php else: ?>
                  <li class="page-item"><a class="page-link rounded" aria-label="<?= $accion ?>" href="<?= textoCliente($url) ?>"><?= $flecha ?></a></li>
                <?php endif ?>
              <?php endforeach ?>
            </ul>
          </nav>
        </div>

<!-- Bootstrap abre la ficha correspondiente a la fila seleccionada. -->
<?php
$camposFicha = [
    'ID cliente' => 'id_cliente', 'Correo' => 'email', 'Teléfono' => 'telefono',
    'Empresa' => 'nombre_empresa', 'Razón social' => 'razon_social', 'RUC' => 'ruc',
    'Sede' => 'sede', 'Área' => 'area'
];
foreach ($clientes as $indice => $cliente): ?>
  <div class="modal fade" id="ficha<?= $indice ?>" tabindex="-1" aria-labelledby="titulo<?= $indice ?>">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h2 class="modal-title fs-5" id="titulo<?= $indice ?>">Ficha del cliente</h2>
          <button class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body text-break">
          <h3 class="fs-5 mb-3"><?= textoCliente(trim($cliente['nombre_completo']) ?: 'Sin nombre') ?></h3>
          <dl class="row mb-0">
            <?php foreach ($camposFicha as $titulo => $campo): ?>
              <dt class="col-4"><?= $titulo ?></dt>
              <dd class="col-8"><?= textoCliente($cliente[$campo] ?? '—') ?></dd>
            <?php endforeach ?>
          </dl>
        </div>
      </div>
    </div>
  </div>
<?php endforeach ?>
        </div>
      </div>
    </div>
  </div>
</main>
<script src="/SIGA/assets/js/filtrosLista.js"></script>
<?php require __DIR__ . '/../../../templates/footer.php'; ?>
