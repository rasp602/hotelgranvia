<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = $conn = $mysqli = hospedajeConexionHoteleria();
header('Content-Type: application/json; charset=utf-8');
$texto = '%'.($_POST['nombre'] ?? '').'%';
$resultado = hospedajeConsulta($con, "SELECT idPersona, CONCAT_WS(' ',nombresPersona,apellidoPersona1) AS nombreCompleto,rutPersona FROM persona WHERE nombresPersona LIKE ? OR CONCAT_WS(' ',nombresPersona,apellidoPersona1) LIKE ? OR rutPersona LIKE ? OR apellidoPersona1 LIKE ? ORDER BY idPersona DESC",'ssss',[$texto,$texto,$texto,$texto]);
echo json_encode($resultado->fetch_all(MYSQLI_ASSOC), JSON_UNESCAPED_UNICODE);
