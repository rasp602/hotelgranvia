<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = $conn = $mysqli = hospedajeConexionHoteleria();

mysqli_report(MYSQLI_REPORT_OFF);

$sql = "SELECT COUNT(*) AS total FROM hospedaje";
$resultado = mysqli_query($con, $sql);

if (!$resultado) {
    echo 0;
    exit;
}

$row = mysqli_fetch_assoc($resultado);
echo $row['total'];
?>