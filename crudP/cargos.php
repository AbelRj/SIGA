<?php
// Leer las opciones del ENUM para usar la misma lista al mostrar y guardar.
$consultaCargos = $conexion->query("SHOW COLUMNS FROM personal LIKE 'cargo'");
$columna = $consultaCargos->fetch(PDO::FETCH_ASSOC);
$opciones = substr($columna['Type'], 5, -1);
$cargos = str_getcsv($opciones, ',', "'", '\\');
