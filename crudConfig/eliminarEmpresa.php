<?php
// La papelera envía el ID de la empresa seleccionada por POST.
$lista = '/SIGA/modulos/configuracion/empresas.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: ' . $lista);
    exit;
}

require_once __DIR__ . '/../bd.php';
$sql = "DELETE FROM empresas WHERE id = :id";
try {
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $consulta = $conexion->prepare($sql);
    $consulta->execute(['id' => $_POST['id']]);
    $resultado = $consulta->rowCount() === 1 ? 'eliminada' : 'error_eliminar';
} catch (PDOException $e) {
    // MySQL devuelve 1451 si otros registros dependen de esta empresa.
    $resultado = ($e->errorInfo[1] ?? null) === 1451 ? 'en_uso' : 'error_eliminar';
}

header('Location: ' . $lista . '?' . $resultado . '=1', true, 303);
exit;
