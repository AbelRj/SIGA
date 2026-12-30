<?php
$grupoConfig = 'Sedes';
$paginaConfig = 'Lista de sedes';
require __DIR__ . '/../../templates/header.php';
require __DIR__ . '/../../templates/sidebar.php';

// El buscador automático conserva el texto en la URL.
$buscar = trim($_GET['buscar'] ?? '');
$sql = "SELECT s.id, e.nombre_empresa, s.nombre, s.direccion
        FROM sedes_empresa s JOIN empresas e ON e.id = s.empresa_id
        WHERE LOCATE(:buscar, CONCAT_WS(' ', e.nombre_empresa, s.nombre, s.direccion)) > 0
        ORDER BY e.nombre_empresa, s.nombre";
$consulta = $conexion->prepare($sql);
$consulta->execute(['buscar' => $buscar]);
$registros = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>
<main class="bg-primary-subtle pb-5">
  <div class="bg-body px-4 py-3 shadow-sm">Configuración / <strong><?= $paginaConfig ?></strong></div>
  <div class="p-3 p-xl-4">
    <h1 class="h3 fw-bold mb-3"><?= $paginaConfig ?></h1>
    <?php if (isset($_GET['eliminada'])): ?>
      <div class="alert alert-success" role="status">Sede eliminada correctamente.</div>
    <?php elseif (isset($_GET['en_uso'])): ?>
      <div class="alert alert-warning" role="alert">No se puede eliminar. Esta sede tiene clientes, trabajadores o ubicaciones de Almacén vinculados.</div>
    <?php elseif (isset($_GET['error_eliminar'])): ?>
      <div class="alert alert-danger" role="alert">No se pudo eliminar la sede.</div>
    <?php endif ?>
    <div class="card shadow-sm p-3">
      <form id="filtrosLista" class="d-flex gap-2 flex-wrap mb-3" role="search">
        <input class="form-control flex-grow-1 w-auto" type="search" name="buscar" aria-label="Buscar sedes"
               placeholder="Buscar por empresa, sede o dirección" value="<?= htmlspecialchars($buscar) ?>">
        <a href="sedes.php" class="btn btn-outline-secondary">Limpiar</a>
        <a href="sede.php" class="btn btn-primary">+ Nueva sede</a>
      </form>
      <div id="errorBusqueda" role="alert" class="text-danger"></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-primary"><tr><th>Empresa</th><th>Sede</th><th>Dirección</th><th>Acciones</th></tr></thead>
          <tbody id="resultadosLista" aria-live="polite">
            <?php if (!$registros): ?>
              <tr><td colspan="4">No se encontraron sedes.</td></tr>
            <?php endif ?>
            <?php foreach ($registros as $registro): ?>
              <tr>
                <td><?= htmlspecialchars($registro['nombre_empresa'] ?? '—') ?></td>
                <td><?= htmlspecialchars($registro['nombre'] ?? '—') ?></td>
                <td><?= htmlspecialchars($registro['direccion'] ?? '—') ?></td>
                <td class="text-nowrap">
                  <a href="sede.php?id=<?= $registro['id'] ?>" class="btn btn-primary btn-sm" aria-label="Editar sede"><i class="bi bi-pencil"></i></a>
                  <!-- Pedir confirmación antes de enviar el ID de esta fila. -->
                  <form class="d-inline" method="post" action="/SIGA/crudConfig/eliminarSede.php"
                        data-nombre="<?= htmlspecialchars($registro['nombre'] . ' (' . $registro['nombre_empresa'] . ')', ENT_QUOTES) ?>"
                        onsubmit="return confirm('¿Eliminar la sede ' + this.dataset.nombre + '? Esta acción no se puede deshacer.')">
                    <input type="hidden" name="id" value="<?= $registro['id'] ?>">
                    <button class="btn btn-danger btn-sm" title="Eliminar sede" aria-label="Eliminar sede <?= htmlspecialchars($registro['nombre'] . ' (' . $registro['nombre_empresa'] . ')', ENT_QUOTES) ?>">
                      <i class="bi bi-trash"></i>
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
<?php require __DIR__ . '/../../templates/footer.php'; ?>
