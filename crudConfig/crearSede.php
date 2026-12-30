<?php
// Recibir los datos del formulario de sede.
$lista = '/SIGA/modulos/configuracion/sedes.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $lista);
    exit;
}
require_once __DIR__ . '/../bd.php';
$sede = [
    'empresa_id' => trim($_POST['empresa_id'] ?? ''),
    'nombre' => trim($_POST['nombre'] ?? ''),
    'direccion' => trim($_POST['direccion'] ?? '')
];

// Guardar la nueva sede en la tabla compartida con Almacén.
$sql = "INSERT INTO sedes_empresa (empresa_id, nombre, direccion)
        VALUES (:empresa_id, :nombre, :direccion)";
try {
    $consulta = $conexion->prepare($sql);
    $consulta->execute($sede);
    header('Location: ' . $lista, true, 303);
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo 'Revisa la empresa y que la sede no esté repetida. <button onclick="history.back()">Volver</button>';
}
