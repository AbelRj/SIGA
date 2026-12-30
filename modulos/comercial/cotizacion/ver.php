<?php
require_once __DIR__ . '/../../../bd.php';

// La vista previa utiliza datos de ejemplo sin crear un cliente ni una cotización.
if (!empty($vistaPrevia)) {
    $cot = [
        'numero_cotizacion'=>'Ejemplo', 'fecha'=>date('Y-m-d'), 'cliente_id'=>'001',
        'nombre'=>'Contacto de ejemplo', 'email'=>'cliente@example.com', 'telefono'=>'—',
        'area'=>'Mantenimiento', 'empresa'=>'Empresa de ejemplo', 'sede'=>'Malabrigo',
        'titulo'=>'Mantenimiento de instalaciones', 'subtotal'=>1000,
        'gastos_generales'=>$plantilla['gastos_generales'],
        'total'=>1000 + round(10 * (float) $plantilla['gastos_generales'], 2),
        'tipo_cotizacion'=>'A todo costo', 'tiempo_ejecucion'=>'07 días',
        'disponibilidad'=>'Inmediata', 'nota'=>'Precio no incluye IGV'
    ];
    $detalle = [
        ['item'=>'1', 'descripcion'=>'Trabajos de mantenimiento', 'total'=>null],
        ['item'=>'1.1', 'descripcion'=>'Servicio de mantenimiento', 'unidad_medida'=>'GLB',
         'cantidad'=>'1.000', 'precio_unitario'=>1000, 'total'=>1000]
    ];
} else {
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
    require __DIR__ . '/../../../crudConfig/datosPlantilla.php';
}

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
  <link rel="stylesheet" href="/SIGA/assets/css/cotizacion.css?v=<?= filemtime(__DIR__ . '/../../../assets/css/cotizacion.css') ?>">
  <!-- Aplicar únicamente los colores y el tamaño de la versión seleccionada. -->
  <style>
    main { font-size: <?= (int) $plantilla['tamano_letra'] ?>px; }
    th { background: <?= texto($plantilla['color_encabezado']) ?>; }
    .detalle tr:nth-child(odd) { background: <?= texto($plantilla['color_fila']) ?>; }
  </style>
</head>
<body>
  <!-- Los controles se ocultan al imprimir o guardar como PDF. -->
  <nav class="d-print-none d-flex justify-content-between my-3">
    <?php if (!empty($vistaPrevia)): ?>
      <strong>Vista previa · Datos de ejemplo</strong>
    <?php else: ?>
      <a href="lista.php" class="btn btn-outline-primary">Lista de cotizaciones</a>
    <?php endif ?>
    <button class="btn btn-primary" onclick="window.print()">Imprimir / Guardar PDF</button>
  </nav>
  <main>
    <header class="d-flex align-items-end justify-content-between mb-3">
      <div>
        <img src="<?= texto($plantilla['logo']) ?>" style="max-width:160px;max-height:58px" alt="Logotipo"><br>
        <?= texto($plantilla['razon_social']) ?><br>
        <?= texto($plantilla['ruc']) ?><br><?= texto($plantilla['direccion']) ?><br>
        <?= texto($plantilla['correo']) ?><br><?= texto($plantilla['telefono']) ?>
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
    <!-- Las condiciones pertenecen a la versión guardada con esta cotización. -->
    <p class="my-2"><?= texto($plantilla['razon_social']) ?> proporcionará: <?= texto($plantilla['proporciona_empresa']) ?></p>
    <p>El cliente proporcionará: <?= texto($plantilla['proporciona_cliente']) ?> <?= texto($plantilla['observaciones']) ?></p>
    <footer>
      <strong>Datos adicionales</strong>
      <table>
        <?php foreach (['tipo_cotizacion'=>'Cotización','tiempo_ejecucion'=>'Tiempo de ejecución','disponibilidad'=>'Disponibilidad','nota'=>'Nota'] as $campo => $etiqueta): ?>
          <tr><th class="text-end"><?= $etiqueta ?></th><td><span class="<?= $campo === 'nota' ? 'destacado' : '' ?>"><?= texto($cot[$campo]) ?></span></td></tr>
        <?php endforeach ?>
      </table>
      <p><?= texto($plantilla['despedida']) ?></p>
      <div class="d-flex justify-content-between">
        <div class="w-50">HOMOLOGADO POR:<br><img class="w-100" src="<?= texto($plantilla['homologacion']) ?>" alt="Homologación"></div>
        <div style="width:34%">Atentamente,<br><img class="w-100" src="<?= texto($plantilla['firma']) ?>" alt="Firma"></div>
      </div>
    </footer>
  </main>
</body>
</html>
