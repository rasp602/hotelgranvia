<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../bd/hoteleria.php';
try {
    $conn = personaConexionHoteleria();
    [$where, $types, $params] = personaFiltros($_POST);
    $limit = (int) ($_POST['registros'] ?? 10);
    if (!in_array($limit, [10, 20, 25, 50, 100], true)) $limit = 10;
    $pagina = max(1, (int) ($_POST['pagina'] ?? 1));
    $from = ' FROM persona LEFT JOIN empresa ON persona.idEmpresa = empresa.idEmpresa';
    $totalRegistros = (int) $conn->query('SELECT COUNT(*) FROM persona')->fetch_row()[0];
    $totalFiltro = (int) personaConsulta($conn, 'SELECT COUNT(*)' . $from . $where, $types, $params)->fetch_row()[0];
    $pagina = min($pagina, max(1, (int) ceil($totalFiltro / $limit)));
    $inicio = ($pagina - 1) * $limit;
    $columns = ['persona.idPersona','persona.rutPersona','persona.nombresPersona','persona.fechaCreado','persona.horaCreado','persona.genero','empresa.nombreEmpresa','persona.qrPersona'];
    $order = $columns[(int) ($_POST['orderCol'] ?? 0)] ?? $columns[0];
    $direction = strtolower((string) ($_POST['orderType'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
    $params[] = $inicio;
    $params[] = $limit;
    $resultado = personaConsulta($conn, "SELECT persona.*, empresa.nombreEmpresa" . $from . $where . " ORDER BY $order $direction, persona.idPersona LIMIT ?, ?", $types . 'ii', $params);
    $num_rows = $resultado->num_rows;
} catch (Throwable $e) {
    error_log('Personas JSON: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['totalRegistros'=>0,'totalFiltro'=>0,'data'=>'<tr><td colspan="10">No se pudo consultar personas.</td></tr>','paginacion'=>'']);
    exit;
}
/* Mostrado resultados */
$output = [];
$output['totalRegistros'] = $totalRegistros;
$output['totalFiltro'] = $totalFiltro;
$output['data'] = '';
$output['paginacion'] = '';

if ($num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $output['data'] .= '<tr>';
        $output['data'] .= '<td>' . personaEsc($row['idPersona']) . '</td>';
        $output['data'] .= '<td>' . personaEsc($row['rutPersona']) . '</td>';
        $output['data'] .= '<td align="left">' . personaEsc($row['nombresPersona']) . ' '.personaEsc($row['apellidoPersona1']) . ' '.personaEsc($row['apellidoPersona2']) .'</td>';
        $output['data'] .= '<td>' . personaEsc($row['fechaCreado']) . '</td>';
        $output['data'] .= '<td>' . personaEsc($row['horaCreado']) . '</td>';
        $output['data'] .= '<td>' . personaEsc($row['genero']) . '</td>';
        $output['data'] .= '<td>' . personaEsc($row['nombreEmpresa']) . '</td>';
        $output['data'] .= '<td>' . personaEsc($row['qrPersona']) . '</td>';


        $output['data'] .= '<td><a class="glyphicon glyphicon-edit" href="?c=persona&a=Crud1&idPersona=' . personaEsc($row['idPersona']) . '"></a></td>';
        $output['data'] .= "<td><a class='glyphicon glyphicon-trash' href='?c=persona&a=Eliminar&idPersona=" . personaEsc($row['idPersona']) . "' onclick=\"return confirm('¿Seguro de eliminar este registro?');\"></a></td>";
        $output['data'] .= '</tr>';
    }
} else {
    $output['data'] .= '<tr>';
    $output['data'] .= '<td colspan="10">Sin resultados</td>';
    $output['data'] .= '</tr>';
}

if ($output['totalFiltro'] > 0) {
    $totalPaginas = ceil($output['totalFiltro'] / $limit);

    $output['paginacion'] .= '<nav>';
    $output['paginacion'] .= '<ul class="pagination">';

    $numeroInicio = 1;

    if(($pagina - 4) > 1){
        $numeroInicio = $pagina - 4;
    }

    $numeroFin = $numeroInicio + 9;

    if($numeroFin > $totalPaginas){
        $numeroFin = $totalPaginas;
    }

    for ($i = $numeroInicio; $i <= $numeroFin; $i++) {
        if ($pagina == $i) {
            $output['paginacion'] .= '<li class="page-item active"><a class="page-link" href="#">' . $i . '</a></li>';
        } else {
            $output['paginacion'] .= '<li class="page-item"><a class="page-link" href="#" onclick="nextPage(' . $i . ')">' . $i . '</a></li>';
        }
    }

    $output['paginacion'] .= '</ul>';
    $output['paginacion'] .= '</nav>';
}

echo json_encode($output, JSON_UNESCAPED_UNICODE);
