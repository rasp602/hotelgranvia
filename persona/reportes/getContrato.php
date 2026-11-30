<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$id = (int) ($_REQUEST['id'] ?? 0);
$con = personaConexionHoteleria();
$result = personaConsulta($con, "SELECT idContrato, nombreContrato FROM contrato WHERE idEmpresa = ? ORDER BY idContrato", 'i', [$id]);
echo '<option value="">Seleccione contrato</option>';
while ($row = $result->fetch_assoc()) {
    echo '<option value="' . (int) $row['idContrato'] . '">' . personaEsc($row['nombreContrato']) . '</option>';
}
