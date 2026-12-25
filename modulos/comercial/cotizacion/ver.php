<?php
require_once __DIR__ . '/../../../bd.php';

// La cotización guarda el ID del cliente. Consultamos sus datos y los de su empresa.
$consulta = $conexion->prepare("
    SELECT q.*, CONCAT_WS(' ', c.nombre, c.apellido_paterno, c.apellido_materno) AS nombre,
           c.email, c.telefono, c.area, COALESCE(NULLIF(e.razon_social,''), e.nombre_empresa) AS empresa, s.nombre AS sede
    FROM cotizaciones q JOIN clientes c ON c.id_cliente = q.cliente_id
    JOIN sedes_empresa s ON s.id = c.sede_id
    JOIN empresas e ON e.id = s.empresa_id
    WHERE q.id = ?
");
$consulta->execute([$_GET['id'] ?? 0]);
$cot = $consulta->fetch(PDO::FETCH_ASSOC);
if (!$cot) {
    http_response_code(404);
    exit('Cotización no encontrada.');
}

// Ordenar por posición conserva 1.10 después de 1.9.
$detalle = $conexion->prepare("SELECT * FROM detalle_cotizaciones WHERE cotizacion_id = ? ORDER BY orden");
$detalle->execute([$cot['id']]);

// Proteger los textos al imprimirlos en HTML y quitar ceros sobrantes en las cantidades.
function texto($valor) {
    return nl2br(htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8'));
}
function cantidad($valor) {
    return rtrim(rtrim($valor, '0'), '.');
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cotización N.º <?= $cot['numero_cotizacion'] ?></title>
  <link rel="stylesheet" href="/SIGA/node_modules/bootstrap/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="/SIGA/assets/css/cotizacion.css">
</head>
<body>
  <!-- Los controles se ocultan al imprimir o guardar como PDF. -->
  <nav class="d-print-none d-flex justify-content-between my-3">
    <a href="lista.php" class="btn btn-outline-primary">Lista de cotizaciones</a>
    <button class="btn btn-primary" onclick="window.print()">Imprimir / Guardar PDF</button>
  </nav>
  <main>
    <header class="d-flex align-items-end justify-content-between mb-3">
      <div>
        <img src="/SIGA/img/empresa.jpg" width="85" alt="EL’ENMOLL"><br>
        Servicios y Mantenimiento EL’ENMOLL E.I.R.L.<br>
        20539782402<br>Calle Saénz Peña Mz 65 Lt 10, Razurí, Ascope, La Libertad<br>
        serviciosellen_@hotmail.com<br>981398147
      </div>
      <table class="text-end w-auto">
        <tr><th colspan="2">COTIZACIÓN</th></tr>
        <tr><td>FECHA</td><td><?= date('d/m/Y', strtotime($cot['fecha'])) ?></td></tr>
        <tr><td>COTIZACIÓN N.º</td><td><?= $cot['numero_cotizacion'] ?></td></tr>
        <tr><td>CLIENTE ID</td><td><?= texto($cot['cliente_id']) ?></td></tr>
      </table>
    </header>
    <table class="cliente mb-2">
      <tr><th colspan="2" class="text-center">CLIENTE</th></tr>
      <?php foreach (['nombre'=>'Nombre','email'=>'Email','telefono'=>'Teléfono','area'=>'Área','empresa'=>'Empresa','sede'=>'Sede'] as $campo => $etiqueta): ?>
        <tr><td><?= $etiqueta ?></td><td><?= texto($cot[$campo]) ?></td></tr>
      <?php endforeach ?>
    </table>
    <table class="detalle text-center">
      <thead>
        <tr><th colspan="6" class="text-uppercase"><?= texto($cot['titulo']) ?></th></tr>
        <tr><th>ÍTEM</th><th>DESCRIPCIÓN</th><th>UNIDAD DE MEDIDA</th><th>CANTIDAD</th><th>PRECIO UNITARIO (S/)</th><th>TOTAL (S/)</th></tr>
      </thead>
      <tbody>
        <?php foreach ($detalle as $fila): ?>
          <tr>
            <td><?= texto($fila['item']) ?></td>
            <?php if ($fila['total'] === null): ?>
              <td colspan="5" class="text-start fw-bold"><?= texto($fila['descripcion']) ?></td>
            <?php else: ?>
              <td class="text-start"><?= texto($fila['descripcion']) ?></td>
              <td><?= texto($fila['unidad_medida']) ?></td>
              <td><?= cantidad($fila['cantidad']) ?></td>
              <td class="text-end"><?= number_format($fila['precio_unitario'], 2) ?></td>
              <td class="text-end"><?= number_format($fila['total'], 2) ?></td>
            <?php endif ?>
          </tr>
        <?php endforeach ?>
      </tbody>
      <tbody class="text-end resumen">
        <tr><th colspan="5">SUBTOTAL</th><td><?= number_format($cot['subtotal'], 2) ?></td></tr>
        <tr><th colspan="5">GASTOS GENERALES (<?= cantidad($cot['gastos_generales']) ?>%)</th><td><?= number_format($cot['total'] - $cot['subtotal'], 2) ?></td></tr>
        <tr><th colspan="5">TOTAL</th><td class="destacado">S/ <?= number_format($cot['total'], 2) ?></td></tr>
      </tbody>
    </table>
    <!-- Condiciones fijas de la plantilla. Se imprimen en todas las cotizaciones. -->
    <?php require __DIR__ . '/condiciones.php'; ?>
    <p class="my-2">Servicios y Mantenimiento EL’ENMOLL proporcionará: <?= texto($proporcionaEmpresa) ?></p>
    <p>El cliente proporcionará: <?= texto($proporcionaCliente) ?> <?= texto($observaciones) ?></p>
    <footer>
      <strong>Datos adicionales</strong>
      <table>
        <?php foreach (['tipo_cotizacion'=>'Cotización','tiempo_ejecucion'=>'Tiempo de ejecución','disponibilidad'=>'Disponibilidad','nota'=>'Nota'] as $campo => $etiqueta): ?>
          <tr><th class="text-end"><?= $etiqueta ?></th><td><span class="<?= $campo === 'nota' ? 'destacado' : '' ?>"><?= texto($cot[$campo]) ?></span></td></tr>
        <?php endforeach ?>
      </table>
      <p>Quedamos a su disposición para atender sus órdenes de manera inmediata.</p>
      <div class="d-flex justify-content-between">
        <div class="w-50">HOMOLOGADO POR:<br><img class="w-100" src="/SIGA/img/homologacion.png" alt="Homologación"></div>
        <div style="width:34%">Atentamente,<br><img class="w-100" src="/SIGA/img/firma.png" alt="EL’ENMOLL"></div>
      </div>
    </footer>
  </main>
</body>
</html>
