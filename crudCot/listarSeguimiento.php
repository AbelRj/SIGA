<?php
// LEFT JOIN permite ver también las cotizaciones que aún no tienen seguimiento.
$sql = "SELECT s.*, q.id AS id_original, q.numero_cotizacion, q.titulo, q.total, c.area,
               CONCAT_WS(' ', c.nombre, c.apellido_paterno, c.apellido_materno) AS contacto
        FROM cotizaciones q
        JOIN clientes c ON c.id_cliente = q.cliente_id
        LEFT JOIN seguimiento_cotizaciones s ON s.cotizacion_id = q.id";

$buscar = trim($_GET['buscar'] ?? '');
$fechaEnvio = $_GET['fecha_envio'] ?? '';
$filtros = [];
$datos = [];

// Buscar por los datos de la cotización o los documentos del seguimiento.
if ($buscar !== '') {
    $filtros[] = "LOCATE(:buscar, CONCAT_WS(' ', q.numero_cotizacion, c.area, c.nombre,
                  c.apellido_paterno, c.apellido_materno, q.titulo, s.numero_oc, s.numero_hes, s.numero_factura)) > 0";
    $datos['buscar'] = $buscar;
}
if ($fechaEnvio !== '') {
    $filtros[] = 's.fecha_envio = :fecha_envio';
    $datos['fecha_envio'] = $fechaEnvio;
}

// Solo estos dos nombres de columna pueden formar parte del filtro de estado.
$estados = ['aprobada' => 'Aprobación', 'pagada' => 'Pago'];
foreach ($estados as $campo => $etiqueta) {
    $valor = $_GET[$campo] ?? '';
    if ($valor === 'pendiente') {
        $filtros[] = "s.$campo IS NULL";
    } elseif ($valor === '1' || $valor === '0') {
        $filtros[] = "s.$campo = :$campo";
        $datos[$campo] = $valor;
    }
}
if ($filtros) {
    $sql .= ' WHERE ' . implode(' AND ', $filtros);
}
$sql .= ' ORDER BY q.numero_cotizacion DESC';
$consulta = $conexion->prepare($sql);
$consulta->execute($datos);
$filas = $consulta->fetchAll(PDO::FETCH_ASSOC);
