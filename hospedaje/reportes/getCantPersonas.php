<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = hospedajeConexionHoteleria();
$id = (int)($_REQUEST['id'] ?? 0);
echo hospedajeConsulta($con, 'SELECT COUNT(*) FROM persona WHERE idPersona <> ?', 'i', [$id])->fetch_row()[0];
