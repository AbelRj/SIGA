<?php
// Preparar las opciones del filtro, incluidas las fábricas sin trabajadores.
$fabricas = $conexion->query('SELECT id, nombre_empresa FROM empresas ORDER BY nombre_empresa')
                     ->fetchAll(PDO::FETCH_KEY_PAIR);
$estados = ['activo' => 'Activo', 'inactivo' => 'Inactivo'];

// Evita que el navegador interprete nombres o búsquedas como código HTML.
function textoLista($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// Aplicar únicamente los filtros que se eligieron en la pantalla.
$buscar = trim($_GET['buscar'] ?? '');
$filtros = [];
$valores = [];
if ($buscar !== '') {
    // El símbolo % permite buscar una parte del nombre o del DNI.
    // Cada signo ? recibe un valor en el mismo orden al ejecutar la consulta.
    $filtros[] = "(CONCAT_WS(' ', p.nombres, p.apellido_paterno, p.apellido_materno) LIKE ? OR p.dni LIKE ?)";
    $valores[] = "%$buscar%";
    $valores[] = "%$buscar%";
}
// Estos tres filtros buscan coincidencias exactas.
// La fábrica se obtiene a través de la sede del trabajador.
if (($_GET['empresa_id'] ?? '') !== '') {
    $filtros[] = 's.empresa_id = ?';
    $valores[] = $_GET['empresa_id'];
}
foreach (['cargo', 'estado'] as $campo) {
    if (isset($_GET[$campo]) && $_GET[$campo] !== '') {
        $filtros[] = "p.$campo = ?";
        $valores[] = $_GET[$campo];
    }
}
// Sin filtros mostramos a todos. Con varios, deben cumplirse todos a la vez.
$condiciones = '';
if ($filtros) {
    $condiciones = ' WHERE ' . implode(' AND ', $filtros);
}

// Contar los resultados antes de pedir solo los de la página actual.
$origen = ' FROM personal p LEFT JOIN sedes_empresa s ON s.id = p.sede_id';
$conteo = $conexion->prepare('SELECT COUNT(*)' . $origen . $condiciones);
$conteo->execute($valores);
$total = (int) $conteo->fetchColumn();
$porPagina = 6;
$paginas = max(1, (int) ceil($total / $porPagina));
// Si la página solicitada está fuera del rango, usar la primera o la última.
$pagina = (int) ($_GET['pagina'] ?? 1);
if ($pagina < 1) {
    $pagina = 1;
} elseif ($pagina > $paginas) {
    $pagina = $paginas;
}

// OFFSET indica cuántas filas saltar. En la página 2 saltamos las primeras 6.
$inicio = ($pagina - 1) * $porPagina;

// LEFT JOIN conserva a los trabajadores que aún no tienen fábrica asignada.
// Traemos el DNI completo como texto para conservar los ceros iniciales.
$sql = "SELECT p.id, p.nombres, p.apellido_paterno, p.apellido_materno,
               p.dni, p.cargo, p.estado, f.nombre_empresa, s.nombre AS sede
        $origen LEFT JOIN empresas f ON f.id = s.empresa_id
        $condiciones ORDER BY p.nombres, p.apellido_paterno, p.id
        LIMIT $porPagina OFFSET $inicio";
$consulta = $conexion->prepare($sql);
$consulta->execute($valores);
$trabajadores = $consulta->fetchAll(PDO::FETCH_ASSOC);

// Preparar el contador que aparece debajo de la tabla.
$primero = $total > 0 ? $inicio + 1 : 0;
$ultimo = $inicio + count($trabajadores);
