<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = hospedajeConexionHoteleria();
$id = (int)($_REQUEST['id'] ?? 0);
$result = hospedajeConsulta($con, "SELECT idCama, nCama FROM cama WHERE idHabitacion = ? ORDER BY nCama", 'i', [$id]);
echo '<option value="">Seleccione una cama</option>';
while ($row = $result->fetch_assoc()) {
    echo '<option value="'.hospedajeEsc($row['idCama']).'">'.hospedajeEsc($row['nCama']).'</option>';
}
