<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../bd/hoteleria.php';
$con = $conn = $mysqli = hospedajeConexionHoteleria();
$columns = ['hospedaje.idHospedaje','hospedaje.idPersona', 'hospedaje.idHotel', 'hospedaje.idHabitacion', 'hospedaje.idCama', 'hospedaje.desde', 'hospedaje.hasta','hospedaje.estado','hospedaje.fechaDespedida','hospedaje.horaDespedida','hospedaje.tipohabitacion','hotel.idHotel', 'hotel.nombreHotel', 'hotel.capacidadHotel', 'hotel.direccion', 'habitacion.idHabitacion', 'habitacion.idHotel', 'habitacion.nHabitacion', 'habitacion.capacidadHabitacion', 'cama.idCama', 'cama.idHabitacion', 'cama.nCama', 'cama.estadoCama', 'persona.idPersona', 'persona.nombresPersona', 'persona.apellidoPersona1', 'persona.rutPersona', 'empresa.idEmpresa', 'empresa.nombreEmpresa', 'persona.idEmpresa'];
[$where, $types, $params] = hospedajeFiltros($_POST, 'A');
$limit = min(200, max(1, (int)($_POST['registros'] ?? 10)));
$pagina = max(1, (int)($_POST['pagina'] ?? 1));
$inicio = ($pagina - 1) * $limit;
$from = " FROM hospedaje
INNER JOIN hotel ON hospedaje.idHotel=hotel.idHotel
INNER JOIN habitacion ON hospedaje.idHabitacion=habitacion.idHabitacion
INNER JOIN cama ON hospedaje.idCama=cama.idCama
INNER JOIN persona ON hospedaje.idPersona=persona.idPersona
INNER JOIN empresa ON persona.idEmpresa=empresa.idEmpresa";
$resultado = hospedajeConsulta($conn, "SELECT ".implode(", ", $columns).$from.$where.
    " ORDER BY hospedaje.idHabitacion, hospedaje.idHospedaje LIMIT $inicio, $limit", $types, $params);
$num_rows = $resultado->num_rows;
$totalFiltro = hospedajeConsulta($conn, "SELECT COUNT(*)".$from.$where, $types, $params)->fetch_row()[0];
$totalRegistros = $conn->query("SELECT COUNT(*) FROM hospedaje")->fetch_row()[0];
/* Mostrado resultados */
$output = [];
$output['totalRegistros'] = $totalRegistros;
$output['totalFiltro'] = $totalFiltro;
$output['data'] = '';
$output['paginacion'] = '';

if ($num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $output['data'] .= '<tr>';
        $output['data'] .= '<td>' . hospedajeEsc($row['nombreHotel']) . '</td>';
        $output['data'] .= '<td>' . hospedajeEsc($row['nHabitacion']) . '</td>';
        $output['data'] .= '<td>' . hospedajeEsc($row['nCama']) . '</td>';
        $output['data'] .= '<td>' . hospedajeEsc($row['nombresPersona']) . ' ' . hospedajeEsc($row['apellidoPersona1']) . '</td>';
        $output['data'] .= '<td>' . hospedajeEsc($row['rutPersona']) . '</td>';
        $output['data'] .= '<td>' . hospedajeEsc($row['nombreEmpresa']) . '</td>';
        $output['data'] .= '<td>' . hospedajeEsc($row['desde']) . '</td>';
        $output['data'] .= '<td>' . hospedajeEsc($row['hasta']) . '</td>';

        if ($row['tipohabitacion']=='D') {
            $output['data'] .= '<td>' . "Doble" . '</td>';
        }
        else
        {
            $output['data'] .= '<td>' . "Simple" . '</td>';
        }
        


        $output['data'] .= '<td>' . hospedajeEsc($row['fechaDespedida']) . '</td>';
        $output['data'] .= '<td>' . hospedajeEsc($row['horaDespedida']) . '</td>';
        $output['data'] .= '<td>' . hospedajeEsc($row['estado']) . '</td>';

        if ($row['estado']=='A') {
            $output['data'] .= 

                   "<td>
        <a class='glyphicon glyphicon-log-out' href='?c=hospedaje&a=Crud1&idHospedaje=" . hospedajeEsc($row['idHospedaje']) . "'></a></td>";
        }
        else
        {
          $output['data'] .= 

                   "<td></td>";
        }



        $output['data'] .= '</tr>';
    }
} else {
    $output['data'] .= '<tr>';
    $output['data'] .= '<td colspan="7">Sin resultados</td>';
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
