<?php
date_default_timezone_set("America/Bogota");
setlocale(LC_ALL,"es_ES");

require_once __DIR__ . '/config.php';
                        
$idEvento         = $_POST['idEvento'];

$evento            = ucwords($_REQUEST['evento']);
$f_inicio          = $_REQUEST['fecha_inicio'];
$fecha_inicio      = date('Y-m-d', strtotime($f_inicio)); 

$f_fin             = $_REQUEST['fecha_fin']; 
$seteando_f_final  = date('Y-m-d', strtotime($f_fin));  
$fecha_fin1        = strtotime($seteando_f_final."+ 1 days");
$fecha_fin         = date('Y-m-d', ($fecha_fin1));  
$color_evento      = $_REQUEST['color_evento'];

$idEvento = (int) $idEvento;
$stmt = $con->prepare("UPDATE eventoscalendar SET evento = ?, fecha_inicio = ?, fecha_fin = ?, color_evento = ? WHERE id = ?");
$stmt->bind_param('ssssi', $evento, $fecha_inicio, $fecha_fin, $color_evento, $idEvento);
$stmt->execute();
