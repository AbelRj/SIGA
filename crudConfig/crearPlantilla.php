<?php
// La vista previa y el guardado reciben los mismos campos.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /SIGA/modulos/configuracion/plantilla.php');
    exit;
}
require_once __DIR__ . '/../bd.php';
require __DIR__ . '/datosPlantilla.php';

$datos = [
    'razon_social' => trim($_POST['razon_social'] ?? ''),
    'ruc' => trim($_POST['ruc'] ?? ''),
    'direccion' => trim($_POST['direccion'] ?? ''),
    'correo' => trim($_POST['correo'] ?? ''),
    'telefono' => trim($_POST['telefono'] ?? ''),
    'color_encabezado' => trim($_POST['color_encabezado'] ?? ''),
    'color_fila' => trim($_POST['color_fila'] ?? ''),
    'tamano_letra' => trim($_POST['tamano_letra'] ?? ''),
    'gastos_generales' => trim($_POST['gastos_generales'] ?? ''),
    'proporciona_empresa' => trim($_POST['proporciona_empresa'] ?? ''),
    'proporciona_cliente' => trim($_POST['proporciona_cliente'] ?? ''),
    'observaciones' => trim($_POST['observaciones'] ?? ''),
    'despedida' => trim($_POST['despedida'] ?? '')
];

// Los colores se usan directamente en el CSS del documento.
foreach (['color_encabezado', 'color_fila'] as $campo) {
    if (!preg_match('/^#[a-f0-9]{6}$/i', $datos[$campo])) exit('Color inválido.');
}
$datos['tamano_letra'] = max(8, min(16, (int) $datos['tamano_letra']));

// Si no se cambia una imagen, se conserva la anterior. Las nuevas se guardan
// dentro de la versión para que no sobrescriban el logo o la firma anterior.
foreach (['logo', 'firma', 'homologacion'] as $campo) {
    $datos[$campo] = $plantilla[$campo];
    $archivo = $_FILES[$campo] ?? null;
    if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) continue;
    if ($archivo['error'] !== UPLOAD_ERR_OK || $archivo['size'] > 1500000) {
        exit('No se pudo cargar la imagen. Usa archivos de hasta 1,5 MB.');
    }
    $tipo = mime_content_type($archivo['tmp_name']);
    if (!in_array($tipo, ['image/png', 'image/jpeg', 'image/webp'], true)) {
        exit('Usa imágenes PNG, JPG o WebP.');
    }
    $datos[$campo] = 'data:' . $tipo . ';base64,' . base64_encode(file_get_contents($archivo['tmp_name']));
}

// Usar el mismo documento de impresión sin insertar nada al previsualizar.
if (isset($_POST['vista_previa'])) {
    $plantilla = $datos;
    $vistaPrevia = true;
    require __DIR__ . '/../modulos/comercial/cotizacion/ver.php';
    exit;
}

// Insertar una versión nueva, sin modificar las anteriores.
$sql = "INSERT INTO plantilla_cotizacion
        (razon_social, ruc, direccion, correo, telefono, color_encabezado, color_fila,
         tamano_letra, gastos_generales, proporciona_empresa, proporciona_cliente,
         observaciones, despedida, logo, firma, homologacion)
        VALUES (:razon_social, :ruc, :direccion, :correo, :telefono, :color_encabezado, :color_fila,
                :tamano_letra, :gastos_generales, :proporciona_empresa, :proporciona_cliente,
                :observaciones, :despedida, :logo, :firma, :homologacion)";
$consulta = $conexion->prepare($sql);
$consulta->execute($datos);
header('Location: /SIGA/modulos/configuracion/plantilla.php?guardado=1', true, 303);
exit;
