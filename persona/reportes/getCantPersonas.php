<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = personaConexionHoteleria();
$row = $con->query("SELECT COUNT(*) AS cantidad FROM persona")->fetch_assoc();
echo (int) $row['cantidad'];
