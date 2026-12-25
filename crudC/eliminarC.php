<?php
// Solo la papelera envía el código del cliente por POST.
$lista = '/SIGA/modulos/comercial/cliente/lista.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id_cliente'])) {
    header('Location: ' . $lista);
    exit;
}

require_once __DIR__ . '/../bd.php';

// El WHERE limita la eliminación al cliente seleccionado.
$sql = "DELETE FROM clientes WHERE id_cliente = :id_cliente";
try {
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $consulta = $conexion->prepare($sql);
    $consulta->execute(['id_cliente' => $_POST['id_cliente']]);
    $resultado = $consulta->rowCount() === 1 ? 'eliminado' : 'error_eliminar';
} catch (PDOException $e) {
    // MySQL devuelve 1451 cuando una cotización todavía necesita ese cliente.
    $resultado = ($e->errorInfo[1] ?? null) === 1451 ? 'con_cotizaciones' : 'error_eliminar';
}

header('Location: ' . $lista . '?' . $resultado . '=1', true, 303);
exit;
