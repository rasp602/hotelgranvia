<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = hospedajeConexionHoteleria();
$id = (string)($_REQUEST['id'] ?? '');
$result = hospedajeConsulta($con, "SELECT nombresPersona FROM persona WHERE nombresPersona LIKE ?", 's', [$id]);
while ($row = $result->fetch_assoc()) echo $row['nombresPersona'];
