<?php
// Recibir los datos del formulario de empresa.
$lista = '/SIGA/modulos/configuracion/empresas.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: ' . $lista);
    exit;
}
require_once __DIR__ . '/../bd.php';
$empresa = [
    'nombre_empresa' => trim($_POST['nombre_empresa'] ?? ''),
    'razon_social' => trim($_POST['razon_social'] ?? ''),
    'ruc' => trim($_POST['ruc'] ?? ''),
    'domicilio_fiscal_principal' => trim($_POST['domicilio_fiscal_principal'] ?? ''),
    'id' => trim($_POST['id'] ?? '')
];

// Actualizar únicamente el registro seleccionado con el lápiz.
$sql = "UPDATE empresas SET
            nombre_empresa = :nombre_empresa,
            razon_social = :razon_social,
            ruc = :ruc,
            domicilio_fiscal_principal = :domicilio_fiscal_principal
        WHERE id = :id";
try {
    $consulta = $conexion->prepare($sql);
    $consulta->execute($empresa);
    header('Location: ' . $lista, true, 303);
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo 'No se pudo guardar la empresa. <button onclick="history.back()">Volver</button>';
}
