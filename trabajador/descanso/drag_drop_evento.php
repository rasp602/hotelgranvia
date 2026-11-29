<?php
date_default_timezone_set("America/Bogota");
setlocale(LC_ALL,"es_ES");

require_once __DIR__ . '/config.php';
                        
$idEvento         = $_POST['idEvento'];
$start            = $_REQUEST['start'];
$fecha_inicio     = date('Y-m-d', strtotime($start)); 
$end              = $_REQUEST['end']; 
$fecha_fin        = date("Y-m-d", strtotime($end));  


$idEvento = (int) $idEvento;
$stmt = $con->prepare("UPDATE eventoscalendar SET fecha_inicio = ?, fecha_fin = ? WHERE id = ?");
$stmt->bind_param('ssi', $fecha_inicio, $fecha_fin, $idEvento);
$stmt->execute();
