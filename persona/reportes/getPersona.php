<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$id = (int) ($_REQUEST['id'] ?? 0);
$con = personaConexionHoteleria();
$row = personaConsulta($con, "SELECT nombresPersona FROM persona WHERE idPersona = ?", 'i', [$id])->fetch_assoc();
echo personaEsc($row['nombresPersona'] ?? '');
