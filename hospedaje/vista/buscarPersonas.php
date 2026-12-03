<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = $conn = $mysqli = hospedajeConexionHoteleria();
$texto = '%'.($_GET['q'] ?? '').'%';
$resultado = hospedajeConsulta($con, "SELECT idPersona,nombresPersona,apellidoPersona1,rutPersona FROM persona WHERE nombresPersona LIKE ? OR apellidoPersona1 LIKE ? ORDER BY idPersona DESC",'ss',[$texto,$texto]);
while ($r = $resultado->fetch_assoc()) {
    echo '<option value="'.hospedajeEsc($r['idPersona']).'" data-subtext="">'.hospedajeEsc($r['nombresPersona'].' '.$r['apellidoPersona1'].'-'.$r['rutPersona']).'</option>';
}
