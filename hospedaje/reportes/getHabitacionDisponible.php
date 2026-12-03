<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = hospedajeConexionHoteleria();
$id = (int)($_REQUEST['id'] ?? 0);
$result = hospedajeConsulta($con, "SELECT idHabitacion, nHabitacion FROM habitacion WHERE idHotel = ? AND estado = 'A' ORDER BY nHabitacion", 'i', [$id]);
echo '<option value="">Seleccione una habitación</option>';
while ($row = $result->fetch_assoc()) {
    echo '<option value="'.hospedajeEsc($row['idHabitacion']).'">'.hospedajeEsc($row['nHabitacion']).'</option>';
}
