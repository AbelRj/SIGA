<?php
require_once __DIR__ . '/../bd.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

// Si no se elige otra foto, COALESCE conserva la que ya está guardada.
$tipoFoto = null;
$foto = null;
if (!empty($_FILES['foto']['tmp_name'])) {
    $archivo = $_FILES['foto']['tmp_name'];
    $tipoFoto = mime_content_type($archivo);
    if (!in_array($tipoFoto, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        exit('Selecciona una imagen JPG, PNG o WebP.');
    }
    $foto = file_get_contents($archivo);
}

// WHERE id = :id actualiza únicamente al trabajador seleccionado.
$sql = "UPDATE personal SET
            dni = :dni,
            nombres = :nombres,
            apellido_paterno = :apellido_paterno,
            apellido_materno = :apellido_materno,
            fecha_nacimiento = :fecha_nacimiento,
            telefono = :telefono,
            email = :email,
            direccion = :direccion,
            contacto_emergencia = :contacto_emergencia,
            telefono_emergencia = :telefono_emergencia,
            cargo = :cargo,
            fabrica_id = :fabrica_id,
            estado = :estado,
            foto_mime = COALESCE(:foto_mime, foto_mime),
            foto_contenido = COALESCE(:foto_contenido, foto_contenido)
        WHERE id = :id";

// Enviar a MySQL los valores del formulario. El DNI y el correo vacíos se guardan como NULL.
$dni = trim($_POST['dni']);
$email = trim($_POST['email']);

try {
    $consulta = $conexion->prepare($sql);
    $consulta->execute([
        'id'                  => $_POST['id'],
        'dni'                 => $dni === '' ? null : $dni,
        'nombres'             => $_POST['nombres'],
        'apellido_paterno'    => $_POST['apellido_paterno'],
        'apellido_materno'    => $_POST['apellido_materno'],
        'fecha_nacimiento'    => $_POST['fecha_nacimiento'] ?: null,
        'telefono'            => $_POST['telefono'],
        'email'               => $email === '' ? null : $email,
        'direccion'           => $_POST['direccion'],
        'contacto_emergencia' => $_POST['contacto_emergencia'],
        'telefono_emergencia' => $_POST['telefono_emergencia'],
        'cargo'               => $_POST['cargo'],
        'fabrica_id'          => $_POST['fabrica_id'] ?: null,
        'estado'              => $_POST['estado'],
        'foto_mime'           => $tipoFoto,
        'foto_contenido'      => $foto
    ]);

    header('Location: /SIGA/modulos/personal/lista.php', true, 303);
    exit;
} catch (PDOException $error) {
    if (($error->errorInfo[1] ?? null) === 1062) {
        http_response_code(409);
        exit('El DNI o el correo ya pertenece a otro trabajador.');
    }
    http_response_code(500);
    exit('No se pudieron guardar los cambios.');
}
