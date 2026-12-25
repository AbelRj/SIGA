<?php
require_once __DIR__ . '/../bd.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id_original'])) {
    header('Location: /SIGA/modulos/comercial/cliente/lista.php');
    exit;
}

// El WHERE usa el ID original para encontrar al cliente aunque cambie su código.
$sql = "UPDATE clientes SET
            id_cliente = :id_cliente,
            nombre = :nombre,
            apellido_paterno = :apellido_paterno,
            apellido_materno = :apellido_materno,
            email = :email,
            telefono = :telefono,
            area = :area,
            sede_id = NULLIF(:sede_id, '')
        WHERE id_cliente = :id_original";

// Quitar espacios y guardar los campos opcionales vacíos como NULL.
$idOriginal = $_POST['id_original'];
$apellidoPaterno = trim($_POST['apellido_paterno']);
$apellidoMaterno = trim($_POST['apellido_materno']);
$email = trim($_POST['email']);
$telefono = trim($_POST['telefono']);
$area = trim($_POST['area']);

try {
    $consulta = $conexion->prepare($sql);
    $consulta->execute([
        'id_original'      => $idOriginal,
        'id_cliente'       => trim($_POST['id_cliente']),
        'nombre'           => trim($_POST['nombre']),
        'apellido_paterno' => $apellidoPaterno === '' ? null : $apellidoPaterno,
        'apellido_materno' => $apellidoMaterno === '' ? null : $apellidoMaterno,
        'email'            => $email === '' ? null : $email,
        'telefono'         => $telefono === '' ? null : $telefono,
        'area'             => $area === '' ? null : $area,
        'sede_id'          => $_POST['sede_id'] ?? ''
    ]);

    header('Location: /SIGA/modulos/comercial/cliente/lista.php?actualizado=1', true, 303);
    exit;
} catch (PDOException $e) {
    // Conservar lo escrito si MySQL rechaza los cambios.
    $cliente = $_POST;
    $error = 'No se pudieron guardar los cambios.';
    if (($e->errorInfo[1] ?? null) === 1062) {
        $error = 'Ese ID ya pertenece a otro cliente.';
    } elseif (in_array($e->errorInfo[1] ?? null, [1048, 1452], true)) {
        $error = 'Selecciona una sede válida para el cliente.';
    }
    require __DIR__ . '/../modulos/comercial/cliente/cliente.php';
}
