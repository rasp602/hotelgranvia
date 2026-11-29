<?php
require_once __DIR__ . '/../bd/asistencia.php';
$con = trabajadorConexionAsistencia();
$row = $con->query("SELECT COUNT(*) AS total FROM trabajador")->fetch_assoc();
echo (int) $row['total'];
