<?php
// Abrir la lista desde el menú y recuperar primero las cotizaciones más recientes.
$enCotizaciones = true;
$listaCotizaciones = true;
require __DIR__ . '/../../../templates/header.php';
require __DIR__ . '/../../../templates/sidebar.php';
// Cada filtro es opcional. Se pueden combinar los tres en una misma búsqueda.
$fecha = $_GET['fecha'] ?? '';
$numero = trim($_GET['numero'] ?? '');
$cliente = trim($_GET['cliente'] ?? '');
$filtros = [];
$parametros = [];
$sql = "
    SELECT q.id, q.numero_cotizacion, q.fecha, q.titulo, q.total,
           CONCAT_WS(' ', c.nombre, c.apellido_paterno, c.apellido_materno) AS cliente
    FROM cotizaciones q JOIN clientes c ON c.id_cliente = q.cliente_id";

// La fecha y el número son exactos. Para el cliente basta una parte del nombre o apellido.
if ($fecha !== '') {
    $filtros[] = 'q.fecha = :fecha';
    $parametros['fecha'] = $fecha;
}
if ($numero !== '') {
    $filtros[] = 'q.numero_cotizacion = :numero';
    $parametros['numero'] = $numero;
}
if ($cliente !== '') {
    $filtros[] = "LOCATE(:cliente, CONCAT_WS(' ', c.nombre, c.apellido_paterno, c.apellido_materno)) > 0";
    $parametros['cliente'] = $cliente;
}
if ($filtros) {
    $sql .= ' WHERE ' . implode(' AND ', $filtros);
}
$sql .= ' ORDER BY q.numero_cotizacion DESC';
$consulta = $conexion->prepare($sql);
$consulta->execute($parametros);
$lista = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>
<main class="bg-primary-subtle pb-5">
  <div class="bg-body px-4 py-3 shadow-sm">Comercial / <strong>Lista de cotizaciones</strong></div>
  <div class="p-3 p-xl-4 mb-5">
    <h1 class="h3 fw-bold mb-3">Lista de cotizaciones</h1>
    <?php if (isset($_GET['eliminada'])): ?>
      <div class="alert alert-success" role="status">Se eliminaron la cotización, sus ítems y su seguimiento.</div>
    <?php elseif (isset($_GET['error_eliminar'])): ?>
      <div class="alert alert-danger" role="alert">No se pudo eliminar la cotización. Recarga la lista e inténtalo de nuevo.</div>
    <?php endif ?>
    <div class="card shadow-sm rounded-3 p-3">
      <!-- La búsqueda queda en la URL para poder volver a los resultados. -->
      <form id="filtrosLista" method="get" role="search" class="row g-2 align-items-end mb-3">
        <label class="col-sm-6 col-xl-3">Fecha
          <input type="date" class="form-control" name="fecha" value="<?= htmlspecialchars($fecha, ENT_QUOTES) ?>">
        </label>
        <label class="col-sm-6 col-xl-3">Cotización N.º
          <input type="number" class="form-control" name="numero" placeholder="Ej. 52" value="<?= htmlspecialchars($numero, ENT_QUOTES) ?>">
        </label>
        <label class="col-xl">Cliente
          <input type="search" class="form-control" name="cliente" placeholder="Nombre o apellidos" value="<?= htmlspecialchars($cliente, ENT_QUOTES) ?>">
        </label>
        <div class="col-auto">
          <noscript><button class="btn btn-primary">Buscar</button></noscript>
          <a class="btn btn-outline-secondary" href="lista.php">Limpiar</a>
        </div>
      </form>
      <div id="errorBusqueda" class="text-danger" role="alert"></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-primary"><tr>
          <th>N.º</th><th>Fecha</th><th>Cliente</th><th>Trabajo</th><th>Total</th><th>Acciones</th>
        </tr></thead>
        <tbody id="resultadosLista" aria-live="polite">
          <?php if (!$lista): ?>
            <tr><td colspan="6" class="text-center py-4">
              <?= $filtros ? 'No se encontraron cotizaciones para esta búsqueda.' : 'Aún no hay cotizaciones.' ?>
            </td></tr>
          <?php endif ?>
          <?php foreach ($lista as $fila): ?>
            <tr>
              <td><?= $fila['numero_cotizacion'] ?></td>
              <td><?= date('d/m/Y', strtotime($fila['fecha'])) ?></td>
              <td><?= htmlspecialchars($fila['cliente']) ?></td>
              <td><?= htmlspecialchars($fila['titulo']) ?></td>
              <td class="text-nowrap">S/ <?= number_format($fila['total'], 2) ?></td>
              <td class="text-nowrap">
                <!-- El ojo abre la vista de la cotización para verla o imprimirla. -->
                <a href="ver.php?id=<?= $fila['id'] ?>" class="btn btn-sm btn-outline-success"
                   title="Ver cotización" aria-label="Ver cotización <?= $fila['numero_cotizacion'] ?>">
                  <i class="bi bi-eye" aria-hidden="true"></i>
                </a>
                <!-- El lápiz abre el mismo formulario con el ID de esta cotización. -->
                <a href="cotizacion.php?id=<?= $fila['id'] ?>" class="btn btn-sm btn-primary ms-2"
                   title="Editar cotización" aria-label="Editar cotización <?= $fila['numero_cotizacion'] ?>">
                  <i class="bi bi-pencil"></i>
                </a>
                <!-- Mostrar el número al confirmar y enviar el ID interno de la fila. -->
                <form class="d-inline" method="post" action="/SIGA/crudCot/eliminarCot.php"
                      onsubmit="return confirm('¿Eliminar la cotización N.º <?= $fila['numero_cotizacion'] ?>, sus ítems y su seguimiento? Esta acción no se puede deshacer.')">
                  <input type="hidden" name="id" value="<?= $fila['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger ms-2" title="Eliminar cotización"
                          aria-label="Eliminar cotización <?= $fila['numero_cotizacion'] ?>">
                    <i class="bi bi-trash" aria-hidden="true"></i>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
    </div>
  </div>
</main>
<script src="/SIGA/assets/js/filtrosLista.js"></script>
<?php require __DIR__ . '/../../../templates/footer.php'; ?>
