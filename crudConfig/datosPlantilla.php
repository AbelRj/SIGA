<?php
// Las cotizaciones guardadas usan su versión. Las nuevas usan la última disponible.
if (isset($cot['plantilla_id'])) {
    $consultaPlantilla = $conexion->prepare('SELECT * FROM plantilla_cotizacion WHERE id = :id');
    $consultaPlantilla->execute(['id' => $cot['plantilla_id']]);
    $plantilla = $consultaPlantilla->fetch(PDO::FETCH_ASSOC);
} else {
    $plantilla = $conexion->query('SELECT * FROM plantilla_cotizacion ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
}
