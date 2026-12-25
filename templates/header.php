<?php
require_once __DIR__ . '/../bd.php';

require __DIR__ . '/../crudP/cargos.php';

?>

<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SIGA</title>
  <script src="/SIGA/assets/js/color-modes.js?v=<?= filemtime(__DIR__ . '/../assets/js/color-modes.js') ?>"></script>
  <!-- Estilos compartidos por todas las páginas -->
  <link rel="stylesheet" href="/SIGA/node_modules/bootstrap/dist/css/bootstrap.min.css">
  <!-- Iconos de Bootstrap para los botones de SIGA. -->
  <link rel="stylesheet" href="/SIGA/node_modules/bootstrap-icons/font/bootstrap-icons.css">
  <link rel="stylesheet" href="/SIGA/assets/css/general.css?v=<?= filemtime(__DIR__ . '/../assets/css/general.css') ?>">
  <link rel="stylesheet" href="/SIGA/assets/css/sidebar.css">
  <?php if (!empty($formularioPersonal)): ?>
    <link rel="stylesheet" href="/SIGA/assets/css/registro-personal.css?v=<?= filemtime(__DIR__ . '/../assets/css/registro-personal.css') ?>">
  <?php endif ?>
</head>
<body class="bg-body-tertiary">
