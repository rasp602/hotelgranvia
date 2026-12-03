<?php
// Usa los archivos centrales del sistema; no replica credenciales.
function hospedajeConexionHoteleria()
{
    static $db = null;
    if ($db === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require __DIR__ . '/../../bd/conexionLocal.php';
        $db = $con ?? $mysqli ?? $conn ?? null;
        if (!($db instanceof mysqli)) {
            throw new RuntimeException('No existe una conexión mysqli a hoteleria.');
        }
        $db->set_charset('utf8mb4');
        $actual = $db->query('SELECT DATABASE()')->fetch_row();
        if ($actual[0] !== 'hoteleria') {
            $db = null;
            throw new RuntimeException('La conexión de hospedaje no apunta a hoteleria.');
        }
    }
    return $db;
}

function hospedajeConsulta($db, $sql, $types = '', $params = [])
{
    $stmt = $db->prepare($sql);
    if ($types !== '') $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result;
}


function hospedajeEsc($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function hospedajeFiltros(array $input, $defaultEstado = '') {
    $conditions = ['1=1'];
    $types = '';
    $params = [];
    $add = function ($sql, $type, $value) use (&$conditions, &$types, &$params) {
        $conditions[] = $sql;
        $types .= $type;
        $params[] = $value;
    };
    foreach (['idHotel'=>'hotel.idHotel','idHabitacion'=>'habitacion.idHabitacion',
              'idCama'=>'cama.idCama','idEmpresa'=>'persona.idEmpresa'] as $name=>$column) {
        $v = trim((string)($input[$name] ?? ''));
        if ($v !== '') {
            if (!ctype_digit($v)) throw new InvalidArgumentException('Identificador inválido.');
            $add($column.' = ?', 'i', (int)$v);
        }
    }
    $estado = trim((string)($input['estado'] ?? ''));
    if ($estado === '') $estado = $defaultEstado;
    if ($estado !== '') $add('hospedaje.estado = ?', 's', $estado);
    $texto = trim((string)($input['descripcion'] ?? $input['campo'] ?? ''));
    if ($texto !== '') {
        $conditions[] = "(CONCAT_WS(' ',persona.nombresPersona,persona.apellidoPersona1,persona.apellidoPersona2) LIKE ? OR persona.rutPersona LIKE ?)";
        $types .= 'ss';
        array_push($params, '%'.$texto.'%', '%'.$texto.'%');
    }
    foreach (['desde'=>'>=', 'hasta'=>'<='] as $name=>$op) {
        $v = trim((string)($input[$name] ?? ''));
        if ($v !== '') {
            $d = DateTime::createFromFormat('!Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v) throw new InvalidArgumentException('Fecha inválida.');
            $add('hospedaje.desde '.$op.' ?', 's', $v);
        }
    }
    return [' WHERE '.implode(' AND ', $conditions), $types, $params];
}
