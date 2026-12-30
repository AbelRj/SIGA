<?php
// Recibir el ID enviado por la papelera de la lista de trabajadores.
$lista = '/SIGA/modulos/personal/lista.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: ' . $lista);
    exit;
}

require_once __DIR__ . '/../bd.php';

// La base protege las cuentas de usuario. NOT EXISTS protege también
// el historial de herramientas, que perdería el responsable al eliminarlo.
$sql = "DELETE FROM personal
        WHERE id = :id
          AND NOT EXISTS (
              SELECT 1 FROM eliminados_herramientas
              WHERE responsable_personal_id = personal.id
          )";
try {
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $consulta = $conexion->prepare($sql);
    $consulta->execute(['id' => $_POST['id']]);
    $resultado = $consulta->rowCount() === 1 ? 'eliminado' : 'vinculado';
} catch (PDOException $e) {
    // El error 1451 indica que otra tabla aún utiliza este trabajador.
    $resultado = ($e->errorInfo[1] ?? null) === 1451 ? 'vinculado' : 'error_eliminar';
}

header('Location: ' . $lista . '?' . $resultado . '=1', true, 303);
exit;
