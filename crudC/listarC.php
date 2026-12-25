<?php
// Mostrar los datos como texto, incluso si incluyen comillas o símbolos HTML.
function textoCliente($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// Preparar los desplegables con valores que ya existen en la base de datos.
$opciones = [
    'empresa' => $conexion->query('SELECT DISTINCT e.nombre_empresa FROM empresas e JOIN sedes_empresa s ON s.empresa_id = e.id JOIN clientes c ON c.sede_id = s.id ORDER BY e.nombre_empresa')->fetchAll(PDO::FETCH_COLUMN),
    'sede' => $conexion->query('SELECT DISTINCT nombre FROM sedes_empresa ORDER BY nombre')->fetchAll(PDO::FETCH_COLUMN),
    'area' => $conexion->query("SELECT DISTINCT area FROM clientes WHERE area <> '' ORDER BY area")->fetchAll(PDO::FETCH_COLUMN)
];

$origen = ' FROM clientes c JOIN sedes_empresa s ON s.id = c.sede_id JOIN empresas e ON e.id = s.empresa_id';
$nombreCompleto = "CONCAT_WS(' ', c.nombre, NULLIF(c.apellido_paterno, ''), NULLIF(c.apellido_materno, ''))";
$buscar = trim($_GET['buscar'] ?? '');
$filtros = [];
$valores = [];
if ($buscar !== '') {
    $filtros[] = "($nombreCompleto LIKE ? OR c.id_cliente LIKE ? OR c.email LIKE ? OR e.ruc LIKE ?)";
    $valores = array_fill(0, 4, "%$buscar%");
}

// Cada filtro corresponde a una columna fija de clientes o empresas.
$columnas = ['empresa' => 'e.nombre_empresa', 'sede' => 's.nombre', 'area' => 'c.area'];
foreach ($columnas as $campo => $columna) {
    if (isset($_GET[$campo]) && $_GET[$campo] !== '') {
        $filtros[] = "$columna = ?";
        $valores[] = $_GET[$campo];
    }
}
if ($filtros) {
    $origen .= ' WHERE ' . implode(' AND ', $filtros);
}

// Contar los resultados y mostrar seis clientes por página.
$conteo = $conexion->prepare('SELECT COUNT(*)' . $origen);
$conteo->execute($valores);
$total = (int) $conteo->fetchColumn();
$porPagina = 6;
$paginas = max(1, (int) ceil($total / $porPagina));
$pagina = max(1, min($paginas, (int) ($_GET['pagina'] ?? 1)));
$inicio = ($pagina - 1) * $porPagina;

$sql = "SELECT c.*, $nombreCompleto AS nombre_completo,
               e.nombre_empresa, e.razon_social, e.ruc, s.nombre AS sede
        $origen ORDER BY c.nombre, c.apellido_paterno, c.id_cliente
        LIMIT $porPagina OFFSET $inicio";
$consulta = $conexion->prepare($sql);
$consulta->execute($valores);
$clientes = $consulta->fetchAll(PDO::FETCH_ASSOC);
