<?php
// Recibir los datos enviados por el formulario de clientes.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /SIGA/modulos/comercial/cliente/cliente.php');
    exit;
}

require_once __DIR__ . '/../bd.php';
// Guardar los nombres y cada apellido en su propia columna.
$cliente = [
    'id_cliente'       => trim($_POST['id_cliente'] ?? ''),
    'nombre'           => trim($_POST['nombre'] ?? ''),
    'apellido_paterno' => trim($_POST['apellido_paterno'] ?? ''),
    'apellido_materno' => trim($_POST['apellido_materno'] ?? ''),
    'email'      => trim($_POST['email'] ?? ''),
    'telefono'   => trim($_POST['telefono'] ?? ''),
    'area'       => trim($_POST['area'] ?? ''),
    'sede_id'    => $_POST['sede_id'] ?? ''
];

// Guardar los campos opcionales vacíos como NULL y respetar los ceros del ID.
$sql = "INSERT INTO clientes (id_cliente, nombre, apellido_paterno, apellido_materno,
                              email, telefono, area, sede_id)
        VALUES (:id_cliente, :nombre, NULLIF(:apellido_paterno, ''), NULLIF(:apellido_materno, ''),
                NULLIF(:email, ''), NULLIF(:telefono, ''),
                NULLIF(:area, ''), NULLIF(:sede_id, ''))";
try {
    $consulta = $conexion->prepare($sql);
    $consulta->execute($cliente);
    // Evitar un segundo registro al actualizar la página.
    header('Location: /SIGA/modulos/comercial/cliente/cliente.php?guardado=1', true, 303);
    exit;
} catch (PDOException $e) {
    $error = 'No se pudo guardar el cliente. Inténtalo de nuevo.';
    if (($e->errorInfo[1] ?? null) === 1062) {
        $error = 'Ese ID de cliente ya está registrado. Ingresa otro ID.';
    } elseif (in_array($e->errorInfo[1] ?? null, [1048, 1452], true)) {
        $error = 'Selecciona una sede válida para el cliente.';
    }
}

$cliente['empresa_id'] = $_POST['empresa_id'] ?? '';

// Si hubo un error, volver a mostrar el formulario con los datos ingresados.
require __DIR__ . '/../modulos/comercial/cliente/cliente.php';
