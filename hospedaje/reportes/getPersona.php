<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = hospedajeConexionHoteleria();
$id = (int)($_REQUEST['id'] ?? 0);
$result = hospedajeConsulta($con, "SELECT nombresPersona FROM persona WHERE idPersona = ?", 'i', [$id]);
while ($row = $result->fetch_assoc()) echo $row['nombresPersona'];
