<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = hospedajeConexionHoteleria();
echo $con->query("SELECT COUNT(*) FROM cama WHERE estadoCama = 'A'")->fetch_row()[0];
