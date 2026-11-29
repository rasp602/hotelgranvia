<?php
require_once __DIR__ . '/config.php';
$id = (int) ($_REQUEST['nombre'] ?? 0);
$stmt = $con->prepare("SELECT nombreTrabajador FROM trabajador WHERE idTrabajador = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if ($row) {
    $nombre = htmlspecialchars($row['nombreTrabajador'], ENT_QUOTES, 'UTF-8');
    echo '<option value="' . $nombre . '">' . $nombre . '</option>';
}
