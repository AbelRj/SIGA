<?php
// Recibir el ID interno de la cotización seleccionada en la lista.
$lista = '/SIGA/modulos/comercial/cotizacion/lista.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: ' . $lista);
    exit;
}

require_once __DIR__ . '/../bd.php';
$datos = ['id' => $_POST['id']];

try {
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->beginTransaction();

    // Primero borrar los registros que dependen de esta cotización.
    $sql = "DELETE FROM seguimiento_cotizaciones WHERE cotizacion_id = :id";
    $consulta = $conexion->prepare($sql);
    $consulta->execute($datos);

    $sql = "DELETE FROM detalle_cotizaciones WHERE cotizacion_id = :id";
    $consulta = $conexion->prepare($sql);
    $consulta->execute($datos);

    // Confirmar los tres cambios solo si se eliminó la cotización indicada.
    $sql = "DELETE FROM cotizaciones WHERE id = :id";
    $consulta = $conexion->prepare($sql);
    $consulta->execute($datos);
    if ($consulta->rowCount() !== 1) {
        throw new RuntimeException('La cotización ya no existe.');
    }

    $conexion->commit();
    header('Location: ' . $lista . '?eliminada=1', true, 303);
} catch (Exception $e) {
    // Si algo falla, recuperar también los ítems y el seguimiento.
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log($e->getMessage());
    header('Location: ' . $lista . '?error_eliminar=1', true, 303);
}
exit;
