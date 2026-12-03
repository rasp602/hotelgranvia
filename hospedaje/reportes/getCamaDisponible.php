<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = hospedajeConexionHoteleria();
$id = (int)($_REQUEST['id'] ?? 0);
$result = hospedajeConsulta($con, "SELECT idCama, nCama FROM cama WHERE idHabitacion = ? AND estadoCama = 'A' ORDER BY nCama", 'i', [$id]);
while ($row = $result->fetch_assoc()) {
    echo '<option value="'.hospedajeEsc($row['idCama']).'">'.hospedajeEsc($row['nCama']).'</option>';
}
