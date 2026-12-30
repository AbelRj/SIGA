<?php
// Opciones del menú lateral. Sus estilos y eventos están en sidebar.css y sidebar.js.
$sections = [
    'Inicio' => ['Overview', 'Updates', 'Reports'],
    'Comercial' => [
        'Clientes' => ['Nuevo cliente', 'Lista de clientes'],
        'Cotizaciones' => ['Nueva cotización', 'Lista de cotizaciones', 'Seguimiento'],
    ],
    'Personal' => [
    'Trabajadores' => ['Nuevo trabajador', 'Lista de trabajadores'],
    ],
    'Configuración' => [
        'Empresas' => ['Nueva empresa', 'Lista de empresas'],
        'Sedes' => ['Nueva sede', 'Lista de sedes'],
        'Plantillas' => ['Cotización'],
    ],
];
?>
  <!-- Inicio del menú lateral -->
  <nav class="sidebar bg-body p-3 shadow-sm" aria-label="Menú principal">
    <!-- El logo vuelve al inicio. El fondo blanco mantiene el texto visible en modo oscuro. -->
    <a href="/SIGA/" class="d-block pb-3 mb-3 border-bottom" aria-label="Inicio de SIGA">
      <img src="/SIGA/img/logo-elenmoll.png" class="img-fluid w-100 bg-white rounded" alt="EL’ENMOLL Servicios y Mantenimiento">
    </a>
    <?php foreach ($sections as $title => $items):
        $id = strtolower($title) . '-collapse';
        // Abrir el módulo que corresponde a la página actual.
        $enPersonal = !empty($formularioPersonal) || !empty($listaPersonal);
        // Mantener Comercial abierto al preparar o consultar una cotización.
        $enRegistro = $enPersonal || !empty($formularioCliente) || !empty($enCotizaciones);
        $modulo = $enPersonal ? 'Personal' : 'Inicio';
        // Cada pantalla de configuración indica su grupo y la opción seleccionada.
        if (isset($grupoConfig)) {
            $modulo = 'Configuración';
            $enRegistro = true;
        }
        if (!empty($formularioCliente) || !empty($enCotizaciones)) {
            $modulo = 'Comercial';
        }
        $open = $title === $modulo;
    ?>
      <?php if ($title === 'Configuración'): ?>
        <hr class="border-secondary">
      <?php endif ?>
      <button type="button" class="btn btn-toggle d-flex align-items-center w-100 mb-1 <?= $open ? ($enRegistro ? '' : 'active') : 'collapsed' ?>"
              data-bs-toggle="collapse" data-bs-target="#<?= $id ?>"
              aria-controls="<?= $id ?>" aria-expanded="<?= $open ? 'true' : 'false' ?>">
        <?= $title ?>
      </button>
      <div class="collapse <?= $open ? 'show' : '' ?>" id="<?= $id ?>">
        <ul class="list-unstyled small mb-1">
          <?php foreach ($items as $label => $item): ?>
            <?php if (is_array($item)): ?>
              <?php $subId = $id . '-' . strtolower($label);
                    $grupo = $enPersonal ? 'Trabajadores' : 'Clientes';
                    if (!empty($enCotizaciones)) $grupo = 'Cotizaciones';
                    if (isset($grupoConfig)) $grupo = $grupoConfig;
                    $expanded = $enRegistro && $open && $label === $grupo; ?>
              <li class="ms-3">
                <button type="button" class="btn btn-sm btn-toggle <?= $expanded ? '' : 'collapsed' ?> d-flex align-items-center w-100"
                        data-bs-toggle="collapse" data-bs-target="#<?= $subId ?>"
                        aria-controls="<?= $subId ?>" aria-expanded="<?= $expanded ? 'true' : 'false' ?>">
                  <?= $label ?>
                </button>
                <ul class="collapse list-unstyled <?= $expanded ? 'show' : '' ?>" id="<?= $subId ?>">
                  <?php foreach ($item as $option): ?>
                    <?php
                      $rutas = [
                          'Nueva empresa' => '/SIGA/modulos/configuracion/empresa.php',
                          'Lista de empresas' => '/SIGA/modulos/configuracion/empresas.php',
                          'Nueva sede' => '/SIGA/modulos/configuracion/sede.php',
                          'Lista de sedes' => '/SIGA/modulos/configuracion/sedes.php',
                          'Cotización' => '/SIGA/modulos/configuracion/plantilla.php',
                          'Nueva cotización' => '/SIGA/modulos/comercial/cotizacion/cotizacion.php',
                          'Lista de cotizaciones' => '/SIGA/modulos/comercial/cotizacion/lista.php',
                          'Seguimiento' => '/SIGA/modulos/comercial/cotizacion/seguimiento.php',
                          'Nuevo cliente' => '/SIGA/modulos/comercial/cliente/cliente.php',
                          'Lista de clientes' => '/SIGA/modulos/comercial/cliente/lista.php',
                          'Nuevo trabajador' => '/SIGA/modulos/personal/personal.php',
                          'Lista de trabajadores' => '/SIGA/modulos/personal/lista.php',
                      ];
                      $paginaActual = !empty($listaPersonal) ? 'Lista de trabajadores' : 'Nuevo trabajador';
                      if (!empty($formularioCliente)) {
                          $paginaActual = !empty($listaClientes) ? 'Lista de clientes' : 'Nuevo cliente';
                      }
                      if (!empty($enCotizaciones)) {
                          $paginaActual = !empty($listaCotizaciones) ? 'Lista de cotizaciones' : 'Nueva cotización';
                          if (!empty($enSeguimiento)) $paginaActual = 'Seguimiento';
                      }
                      if (isset($paginaConfig)) $paginaActual = $paginaConfig;
                      $actual = $expanded && $option === $paginaActual;
                    ?>
                    <li><a href="<?= $rutas[$option] ?? '#' ?>"
                           class="d-block rounded text-decoration-none <?= $actual ? 'active' : '' ?>"
                           <?= $actual ? 'aria-current="page"' : '' ?>><?= $option ?></a></li>
                  <?php endforeach ?>
                </ul>
              </li>
            <?php else: ?>
              <li><a href="#" class="d-block rounded text-decoration-none"><?= $item ?></a></li>
            <?php endif ?>
          <?php endforeach ?>
        </ul>
      </div>
    <?php endforeach ?>
  </nav>
  <!-- Fin del menú lateral -->
