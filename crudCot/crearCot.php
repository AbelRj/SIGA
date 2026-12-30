<?php
// 1. Recibir los datos del formulario de cotizaciones.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /SIGA/modulos/comercial/cotizacion/cotizacion.php');
    exit;
}

require_once __DIR__ . '/../bd.php';
$conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$items = $_POST['items'] ?? [];
if (!$items) {
    exit('No se recibieron los ítems. Vuelve al formulario.');
}

// 2. Sumar los importes. Los títulos de grupo no tienen cantidad ni precio.
$subtotal = 0;
foreach ($items as $numero => $item) {
    $items[$numero]['total'] = null;
    if (isset($item['cantidad'])) {
        $cantidad = round((float) $item['cantidad'], 3);
        $precio = round((float) $item['precio_unitario'], 2);
        $importe = round($cantidad * $precio, 2);
        $items[$numero]['total'] = $importe;
        $subtotal += $importe;
    }
}

// La nota de IGV es solo texto. Al subtotal se suman los gastos generales.
$porcentaje = round((float) $_POST['gastos_generales'], 2);
$total = $subtotal + round($subtotal * $porcentaje / 100, 2);

// 3. Cada clave corresponde a un parámetro de la consulta SQL.
// Una cotización nueva queda vinculada a la versión vigente al guardarla.
$plantillaId = $conexion->query('SELECT MAX(id) FROM plantilla_cotizacion')->fetchColumn();
$cotizacion = [
    'plantilla_id'      => $plantillaId,
    'numero_cotizacion' => $_POST['numero'],
    'fecha'             => $_POST['fecha'],
    'cliente_id'        => $_POST['cliente_id'],
    'titulo'            => trim($_POST['titulo']),
    'subtotal'          => $subtotal,
    'gastos_generales'  => $porcentaje,
    'total'             => $total,
    'tipo_cotizacion'   => trim($_POST['tipo_cotizacion']),
    'tiempo_ejecucion'  => trim($_POST['tiempo_ejecucion']),
    'disponibilidad'    => trim($_POST['disponibilidad']),
    'nota'              => $_POST['nota']
];

$sql = "INSERT INTO cotizaciones (plantilla_id, numero_cotizacion, fecha, cliente_id, titulo,
                                 subtotal, gastos_generales, total, tipo_cotizacion,
                                 tiempo_ejecucion, disponibilidad, nota)
        VALUES (:plantilla_id, :numero_cotizacion, :fecha, :cliente_id, :titulo,
                :subtotal, :gastos_generales, :total, :tipo_cotizacion,
                :tiempo_ejecucion, :disponibilidad, :nota)";

try {
    // 4. Guardar la cotización y sus ítems juntos para evitar registros incompletos.
    $conexion->beginTransaction();
    $consulta = $conexion->prepare($sql);
    $consulta->execute($cotizacion);

    // MySQL genera el ID que relaciona la cotización con sus ítems.
    $cotizacionId = $conexion->lastInsertId();

    // 5. Crear el seguimiento con el mismo ID. El envío, la aprobación y el pago
    // quedan pendientes hasta que se registren en la pantalla de Seguimiento.
    $sqlSeguimiento = "INSERT INTO seguimiento_cotizaciones (cotizacion_id)
                       VALUES (:cotizacion_id)";
    $seguimiento = $conexion->prepare($sqlSeguimiento);
    $seguimiento->execute(['cotizacion_id' => $cotizacionId]);

    // 6. Insertar una fila por cada ítem y subítem del formulario.
    $sqlDetalle = "INSERT INTO detalle_cotizaciones
                   (cotizacion_id, item, descripcion, unidad_medida, cantidad, precio_unitario, total, orden)
                   VALUES (:cotizacion_id, :item, :descripcion, :unidad_medida, :cantidad, :precio_unitario, :total, :orden)";
    $consultaDetalle = $conexion->prepare($sqlDetalle);
    $orden = 1;
    foreach ($items as $numero => $item) {
        $detalle = [
            'cotizacion_id'   => $cotizacionId,
            'item'            => $numero,
            'descripcion'     => $item['descripcion'],
            'unidad_medida'   => $item['unidad'] ?? null,
            'cantidad'        => isset($item['cantidad']) ? (float) $item['cantidad'] : null,
            'precio_unitario' => isset($item['precio_unitario']) ? (float) $item['precio_unitario'] : null,
            'total'           => $item['total'],
            'orden'           => $orden
        ];
        $consultaDetalle->execute($detalle);
        $orden++;
    }

    // Confirmar los cambios y abrir el documento guardado.
    $conexion->commit();
    header('Location: /SIGA/modulos/comercial/cotizacion/ver.php?id=' . $cotizacionId, true, 303);
    exit;
} catch (PDOException $e) {
    // Si falla un ítem, deshacer también los cambios en la cotización.
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log($e->getMessage());
    http_response_code(409);
    if (($e->errorInfo[1] ?? null) === 1062) {
        echo 'Ese número de cotización ya existe. Elige otro número. ';
    } else {
        echo 'No se pudo guardar. Revisa el cliente y el número de cotización. ';
    }
    echo '<button onclick="history.back()">Volver al formulario</button>';
}
