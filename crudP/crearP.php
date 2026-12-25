<?php
// 1. Procesar únicamente los envíos del formulario de registro.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

// bd.php crea la variable $conexion que usaremos para guardar al trabajador.
require_once __DIR__ . '/../bd.php';

if (!isset($conexion)) {
    http_response_code(503);
    exit('No se pudo conectar a la base de datos.');
}

// Recibir las opciones seleccionadas en el formulario.
$cargo = $_POST['cargo'] ?? '';
$estado = $_POST['estado'] ?? 'activo';

// 2. Preparar los campos opcionales.
// La fábrica se consulta desde la sede. Sin asignación guardamos NULL.
$sedeId = ($_POST['sede_id'] ?? '') ?: null;
// Los campos únicos sin valor se guardan como NULL para evitar falsos duplicados.
$dni = trim($_POST['dni'] ?? '');
if ($dni === '') {
    $dni = null;
}

$email = trim($_POST['email'] ?? '');
if ($email === '') {
    $email = null;
}

// Una fecha vacía no es una fecha válida para MySQL.
$fechaNacimiento = $_POST['fecha_nacimiento'] ?? '';
if ($fechaNacimiento === '') {
    $fechaNacimiento = null;
}

// 3. La foto es opcional. Si no se eligió una, ambas columnas quedan en NULL.
$tipoFoto = null;
$contenidoFoto = null;
$foto = $_FILES['foto'] ?? null;

if ($foto !== null && $foto['error'] !== UPLOAD_ERR_NO_FILE) {
    // MEDIUMBLOB es el tipo de columna que almacena la foto en la tabla personal.
    $limiteEnBytes = 16777215;
    if ($foto['error'] !== UPLOAD_ERR_OK || $foto['size'] > $limiteEnBytes) {
        http_response_code(422);
        exit('No se pudo subir la foto. Prueba con una imagen más pequeña.');
    }

    // PHP guarda el archivo en una ruta temporal mientras procesa el formulario.
    $archivoTemporal = $foto['tmp_name'];
    if (!is_uploaded_file($archivoTemporal)) {
        http_response_code(422);
        exit('No se recibió una foto válida.');
    }

    // Comprobar el formato por el contenido del archivo, no por su extensión.
    $detector = new finfo(FILEINFO_MIME_TYPE);
    $tipoFoto = $detector->file($archivoTemporal);
    $formatosPermitidos = ['image/jpeg', 'image/png', 'image/webp'];

    if (!in_array($tipoFoto, $formatosPermitidos, true)) {
        http_response_code(422);
        exit('Selecciona una imagen JPG, PNG o WebP.');
    }

    $contenidoFoto = file_get_contents($archivoTemporal);
    if ($contenidoFoto === false) {
        http_response_code(500);
        exit('No se pudo leer la foto.');
    }
}

// 4. Cada clave de $datos corresponde a un parámetro de la consulta.
// Por ejemplo, el valor de $datos['dni'] se guarda donde aparece :dni.
$datos = [
    'dni'                 => $dni,
    'nombres'             => $_POST['nombres'],
    'apellido_paterno'    => $_POST['apellido_paterno'],
    'apellido_materno'    => $_POST['apellido_materno'],
    'fecha_nacimiento'    => $fechaNacimiento,
    'telefono'            => $_POST['telefono'],
    'email'               => $email,
    'direccion'           => $_POST['direccion'],
    'contacto_emergencia' => $_POST['contacto_emergencia'],
    'telefono_emergencia' => $_POST['telefono_emergencia'],
    'cargo'               => $cargo,
    'sede_id'             => $sedeId,
    'estado'              => $estado,
    'foto_mime'           => $tipoFoto,
    'foto_contenido'      => $contenidoFoto,
];

$sql = "INSERT INTO personal (
            dni, nombres, apellido_paterno, apellido_materno,
            fecha_nacimiento, telefono, email, direccion,
            contacto_emergencia, telefono_emergencia, cargo,
            sede_id, estado, foto_mime, foto_contenido
        ) VALUES (
            :dni, :nombres, :apellido_paterno, :apellido_materno,
            :fecha_nacimiento, :telefono, :email, :direccion,
            :contacto_emergencia, :telefono_emergencia, :cargo,
            :sede_id, :estado, :foto_mime, :foto_contenido
        )";

// 5. PDO prepara la consulta y recibe los valores por separado.
try {
    $consulta = $conexion->prepare($sql);
    $consulta->execute($datos);

    // Volver al formulario evita repetir el registro al actualizar la página.
    header('Location: /SIGA/modulos/personal/personal.php?guardado=1', true, 303);
    exit;
} catch (PDOException $error) {
    // MySQL usa el código 1062 cuando se repite un valor único.
    // El nombre del índice indica si se repitió el DNI o el correo.
    $codigoMySQL = $error->errorInfo[1] ?? null;
    if ($codigoMySQL === 1062 && str_contains($error->getMessage(), 'uq_personal_dni')) {
        http_response_code(409);
        exit('Ese DNI ya está registrado. Revisa el número o busca al trabajador en el listado.');
    }
    if ($codigoMySQL === 1062 && str_contains($error->getMessage(), 'uq_personal_email')) {
        http_response_code(409);
        exit('Ese correo electrónico ya está registrado. Vuelve al formulario y utiliza otro correo.');
    }

    // Guardar los detalles en el registro del servidor sin mostrarlos en pantalla.
    error_log($error->getMessage());
    http_response_code(500);
    exit('Error al registrar trabajador.');
}
