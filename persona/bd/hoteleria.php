<?php
// Usa los archivos centrales del sistema; no replica credenciales.
function personaConexionHoteleria()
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
            throw new RuntimeException('La conexión de personas no apunta a hoteleria.');
        }
    }
    return $db;
}

function personaConsulta($db, $sql, $types = '', $params = [])
{
    $stmt = $db->prepare($sql);
    if ($types !== '') $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result;
}

function personaFiltros(array $input)
{
    $conditions = [];
    $types = '';
    $params = [];
    $add = function ($condition, $type, $value) use (&$conditions, &$types, &$params) {
        $conditions[] = $condition;
        $types .= $type;
        $params[] = $value;
    };
    $rut = trim((string) ($input['rutPersona'] ?? ''));
    $nombre = trim((string) ($input['nombresPersona'] ?? ''));
    $campo = trim((string) ($input['campo'] ?? ''));
    $genero = trim((string) ($input['genero'] ?? ''));
    $empresa = trim((string) ($input['idEmpresa'] ?? ''));
    $desde = trim((string) ($input['desde'] ?? ''));
    $hasta = trim((string) ($input['hasta'] ?? ''));

    if ($rut !== '') $add('persona.rutPersona LIKE ?', 's', '%' . $rut . '%');
    $nombreSql = "CONCAT_WS(' ', persona.nombresPersona, persona.apellidoPersona1, persona.apellidoPersona2)";
    if ($nombre !== '') $add($nombreSql . ' LIKE ?', 's', '%' . $nombre . '%');
    if ($campo !== '') {
        $conditions[] = '(' . $nombreSql . ' LIKE ? OR persona.rutPersona LIKE ?)';
        $types .= 'ss';
        array_push($params, '%' . $campo . '%', '%' . $campo . '%');
    }
    if ($genero !== '') $add('persona.genero = ?', 's', $genero);
    if ($empresa !== '') {
        if (!ctype_digit($empresa)) throw new InvalidArgumentException('Empresa inválida.');
        $add('persona.idEmpresa = ?', 'i', (int) $empresa);
    }
    foreach ([$desde, $hasta] as $f) {
        if ($f === '') continue;
        $d = DateTime::createFromFormat('!Y-m-d', $f);
        if (!$d || $d->format('Y-m-d') !== $f) throw new InvalidArgumentException('Fecha inválida.');
    }
    if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
        throw new InvalidArgumentException('Rango de fechas inválido.');
    }
    if ($desde !== '') $add('persona.fechaCreado >= ?', 's', $desde);
    if ($hasta !== '') $add('persona.fechaCreado < DATE_ADD(?, INTERVAL 1 DAY)', 's', $hasta);
    return [$conditions ? ' WHERE ' . implode(' AND ', $conditions) : '', $types, $params];
}
function personaEsc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
