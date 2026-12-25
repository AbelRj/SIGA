<?php
// 1. Recibir los datos del formulario de cotizaciones.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: /SIGA/modulos/comercial/cotizacion/lista.php');
    exit;
}

require_once __DIR__ . '/../bd.php';
$conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// El lápiz envía el ID interno. Con él buscamos el número original en la base de datos.
$cotizacionId = (int) $_POST['id'];
$consulta = $conexion->prepare("SELECT numero_cotizacion FROM cotizaciones WHERE id = :id");
$consulta->execute(['id' => $cotizacionId]);
$numeroOriginal = $consulta->fetchColumn();
if ($numeroOriginal === false) {
    exit('No se encontró la cotización original.');
}

// Si cambia el número, crear otra cotización con los datos e ítems del formulario.
// Salimos aquí para que nunca se actualice ni se borre el detalle de la original.
if (!ctype_digit($_POST['numero'] ?? '')) {
    exit('Ingresa un número de cotización entero. <button onclick="history.back()">Volver</button>');
}
if ((int) $_POST['numero'] !== (int) $numeroOriginal) {
    require __DIR__ . '/crearCot.php';
    exit;
}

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
$cotizacion = [
    'id'                => $cotizacionId,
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

// Si se conserva el número, actualizar solo los demás datos de la cotización.
$sql = "UPDATE cotizaciones SET
            fecha = :fecha,
            cliente_id = :cliente_id,
            titulo = :titulo,
            subtotal = :subtotal,
            gastos_generales = :gastos_generales,
            total = :total,
            tipo_cotizacion = :tipo_cotizacion,
            tiempo_ejecucion = :tiempo_ejecucion,
            disponibilidad = :disponibilidad,
            nota = :nota
        WHERE id = :id";

try {
    // 4. Guardar la cotización y sus ítems juntos para evitar registros incompletos.
    $conexion->beginTransaction();
    $consulta = $conexion->prepare($sql);
    $consulta->execute($cotizacion);

    // Reemplazar solo el detalle de esta cotización para respetar el nuevo orden.
    $borrar = $conexion->prepare("DELETE FROM detalle_cotizaciones WHERE cotizacion_id = :id");
    $borrar->execute(['id' => $cotizacionId]);

    // 5. Insertar una fila por cada ítem y subítem del formulario.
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
    echo 'No se pudo guardar. Revisa el cliente y el número de cotización. ';
    echo '<button onclick="history.back()">Volver al formulario</button>';
}
