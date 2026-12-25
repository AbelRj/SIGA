<?php
require_once __DIR__ . '/../bd.php';
$destino = '/SIGA/modulos/comercial/cotizacion/seguimiento.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $destino);
    exit;
}

// Un campo vacío queda pendiente. El valor 0 significa que se eligió No.
function datoSeguimiento($campo) {
    $valor = trim($_POST[$campo] ?? '');
    return $valor === '' ? null : $valor;
}

$datos = [
    'cotizacion_id' => $_POST['cotizacion_id'],
    'fecha_envio' => datoSeguimiento('fecha_envio'),
    'aprobada' => datoSeguimiento('aprobada'),
    'numero_oc' => datoSeguimiento('numero_oc'),
    'numero_hes' => datoSeguimiento('numero_hes'),
    'posicion' => datoSeguimiento('posicion'),
    'fecha_emision_factura' => datoSeguimiento('fecha_emision_factura'),
    'numero_factura' => datoSeguimiento('numero_factura'),
    'fecha_prerregistro' => datoSeguimiento('fecha_prerregistro'),
    'forma_pago' => datoSeguimiento('forma_pago'),
    'pagada' => datoSeguimiento('pagada'),
    'fecha_pago' => datoSeguimiento('fecha_pago')
];

// crearCot.php ya creó el seguimiento. Aquí solo actualizamos la fila seleccionada.
$sql = "UPDATE seguimiento_cotizaciones SET
            fecha_envio = :fecha_envio,
            aprobada = :aprobada,
            numero_oc = :numero_oc,
            numero_hes = :numero_hes,
            posicion = :posicion,
            fecha_emision_factura = :fecha_emision_factura,
            numero_factura = :numero_factura,
            fecha_prerregistro = :fecha_prerregistro,
            forma_pago = :forma_pago,
            pagada = :pagada,
            fecha_pago = :fecha_pago
        WHERE cotizacion_id = :cotizacion_id";

try {
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $consulta = $conexion->prepare($sql);
    $consulta->execute($datos);
    header('Location: ' . $destino . '?guardado=1', true, 303);
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'No se pudo guardar el seguimiento. <button onclick="history.back()">Volver</button>';
}
