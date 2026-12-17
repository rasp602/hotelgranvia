<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$usuario = $_SESSION['usuarioInventario'] ?? null;
$cliente = (int)($usuario->id_user ?? 0);
$nivel = $usuario->nivel ?? '';
session_write_close();

$asignados = [44=>1, 45=>2, 46=>3, 47=>4, 48=>5];
$hotelAsignado = $asignados[$cliente] ?? null;
$seccion = $_GET['seccion'] ?? 'general';
$idHotel = filter_input(INPUT_GET, 'idHotel', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if (!$usuario || ($seccion === 'habitaciones' &&
    ($hotelAsignado !== null ? $idHotel !== $hotelAsignado : $nivel !== 'U'))) {
    http_response_code($usuario ? 403 : 401);
    echo json_encode(['mensaje'=>'Acceso al censo no autorizado.']);
    exit;
}
if (!in_array($seccion, ['general', 'habitaciones'], true) || ($seccion === 'habitaciones' && !$idHotel)) {
    http_response_code(400);
    echo json_encode(['mensaje'=>'Selecciona un hotel válido.']);
    exit;
}

try {
    require_once __DIR__.'/../bd/hoteleria.php';
    $db = hospedajeConexionHoteleria();
    if ($seccion === 'general') {
        $resultado = hospedajeConsulta($db, "
            SELECT h.idHotel, h.nombreHotel, h.capacidadHotel AS capacidad,
                   COUNT(c.idCama) AS ocupadas
            FROM hotel h
            LEFT JOIN habitacion r ON r.idHotel = h.idHotel
            LEFT JOIN cama c ON c.idHabitacion = r.idHabitacion AND c.estadoCama = 'I'
            GROUP BY h.idHotel, h.nombreHotel, h.capacidadHotel
            ORDER BY h.idHotel");
    } else {
        $resultado = hospedajeConsulta($db, "
            SELECT r.idHabitacion, r.nHabitacion, r.estado,
                   COUNT(c.idCama) AS camas,
                   COUNT(CASE WHEN c.estadoCama = 'I' THEN 1 END) AS ocupadas,
                   COUNT(CASE WHEN r.estado = 'A' AND c.estadoCama = 'A' THEN 1 END) AS disponibles
            FROM habitacion r
            LEFT JOIN cama c ON c.idHabitacion = r.idHabitacion
            WHERE r.idHotel = ?
            GROUP BY r.idHabitacion, r.nHabitacion, r.estado
            ORDER BY r.nHabitacion, r.idHabitacion", 'i', [$idHotel]);
    }
    echo json_encode($resultado->fetch_all(MYSQLI_ASSOC), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    error_log('[censoRecepcion] '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['mensaje'=>'No se pudo cargar el censo.']);
}
