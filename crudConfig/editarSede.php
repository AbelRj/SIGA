<?php
// Recibir los datos del formulario de sede.
$lista = '/SIGA/modulos/configuracion/sedes.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: ' . $lista);
    exit;
}
require_once __DIR__ . '/../bd.php';
$sede = [
    'nombre' => trim($_POST['nombre'] ?? ''),
    'direccion' => trim($_POST['direccion'] ?? ''),
    'id' => trim($_POST['id'] ?? '')
];

// Actualizar únicamente el registro seleccionado con el lápiz.
$sql = "UPDATE sedes_empresa SET
            nombre = :nombre,
            direccion = :direccion
        WHERE id = :id";
try {
    $consulta = $conexion->prepare($sql);
    $consulta->execute($sede);
    header('Location: ' . $lista, true, 303);
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo 'Revisa la empresa y que la sede no esté repetida. <button onclick="history.back()">Volver</button>';
}
