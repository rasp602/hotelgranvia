<?php
// Consulta de asistencia: utiliza exclusivamente la conexión existente a asistencia.
if (($_REQUEST['action'] ?? '') !== 'ajax') {
    exit;
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require __DIR__ . '/../../bd/conexion.php';
    require_once __DIR__ . '/pagination_camara.php';
    $con->set_charset('utf8mb4');
    $db = $con->query("SELECT DATABASE()")->fetch_row();
    if ($db[0] !== 'asistencia') {
        throw new RuntimeException('La conexión del listado no apunta a asistencia.');
    }
    $page = max(1, (int) ($_REQUEST['page'] ?? 1));
    $per_page = 30;
    $adjacents = 4;
    $offset = ($page - 1) * $per_page;
    $fecha = date('Y-m-d');
    $nombre = trim((string) ($_REQUEST['nombreTrabajador'] ?? ''));
    $hotel = trim((string) ($_REQUEST['idHotel'] ?? ''));
    $desde = trim((string) ($_REQUEST['desde'] ?? ''));
    $hasta = trim((string) ($_REQUEST['hasta'] ?? ''));
    if ($desde === '' && $hasta === '') {
        $desde = $hasta = $fecha;
    } elseif ($desde === '') {
        $desde = $hasta;
    } elseif ($hasta === '') {
        $hasta = '3000-01-01';
    }
    foreach ([$desde, $hasta] as $f) {
        $d = DateTime::createFromFormat('!Y-m-d', $f);
        if (!$d || $d->format('Y-m-d') !== $f) {
            throw new InvalidArgumentException('Fecha inválida.');
        }
    }
    if ($desde > $hasta) {
        throw new InvalidArgumentException('La fecha desde debe ser anterior o igual a hasta.');
    }
    $where = " WHERE trabajador.estado = 'A' AND entradat.Fecha BETWEEN ? AND ?";
    $params = [$desde, $hasta];
    $types = 'ss';
    if ($nombre !== '') {
        $where .= " AND (trabajador.nombreTrabajador LIKE ? OR trabajador.apellidoTrabajador1 LIKE ? OR trabajador.apellidoTrabajador2 LIKE ? OR CONCAT_WS(' ', trabajador.nombreTrabajador, trabajador.apellidoTrabajador1, trabajador.apellidoTrabajador2) LIKE ?)";
        $patron = '%' . $nombre . '%';
        array_push($params, $patron, $patron, $patron, $patron);
        $types .= 'ssss';
    }
    if ($hotel !== '') {
        if (!ctype_digit($hotel)) {
            throw new InvalidArgumentException('Hotel inválido.');
        }
        $where .= " AND trabajador.idHotel = ?";
        $params[] = (int) $hotel;
        $types .= 'i';
    }
    $from = " FROM entradat
        INNER JOIN trabajador ON entradat.idTrabajador = trabajador.idTrabajador
        INNER JOIN hotel ON trabajador.idHotel = hotel.idHotel";
    // Solo columnas agregadas: compatible con ONLY_FULL_GROUP_BY.
    $stmt = $con->prepare("SELECT COUNT(*) AS numrows1,
        COALESCE(SUM(entradat.horasTrabajadas), 0) AS horasTrabajadas,
        COALESCE(SUM(CASE WHEN entradat.validacion = 0 THEN entradat.horasExtras ELSE 0 END), 0) AS Extras"
        . $from . $where);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $totales = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $numrows1 = (int) $totales['numrows1'];
    $horasTrabajadas = $totales['horasTrabajadas'];
    $Extras = $totales['Extras'];
    $total_pages = (int) ceil($numrows1 / $per_page);
    $page = min($page, max(1, $total_pages));
    $offset = ($page - 1) * $per_page;
    $reload = 'index.php';
    $stmt = $con->prepare("SELECT entradat.idEntradaT, entradat.Fecha,
        entradat.idTrabajador, entradat.fechaEntradaT, entradat.horaEntrada,
        entradat.horaSalida, entradat.horasTrabajadas, entradat.horasExtras,
        entradat.validacion, trabajador.nombreTrabajador, trabajador.apellidoTrabajador1,
        trabajador.jornada, trabajador.labor, trabajador.condicion, hotel.nombreHotel"
        . $from . $where .
        " ORDER BY CASE WHEN entradat.horaEntrada IS NULL OR entradat.horaEntrada = '00:00:00' THEN 1 ELSE 0 END, hotel.idHotel, trabajador.labor, entradat.Fecha, entradat.horaEntrada, entradat.idEntradaT LIMIT ?, ?");
    $params[] = $offset;
    $params[] = $per_page;
    $types .= 'ii';
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $query = $stmt->get_result();
    $stmt->close();
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo '<div class="alert alert-warning">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>';
    exit;
} catch (Throwable $e) {
    error_log('Ingreso de trabajadores: ' . $e->getMessage());
    http_response_code(500);
    echo '<div class="alert alert-danger">No se pudo consultar asistencia. Revise el registro de errores de PHP.</div>';
    exit;
}
        if (mysqli_num_rows($query) > 0){
            ?>
        <div class="container-fluid">
            <div class="row">
                <div class="table-responsive">
        <table class="table table-condensed table-striped table-bordered table-hover" id="tabla">

                            <thead>
                                 <tr class="bg-primary"> 
                                 <th class="contenidoTabla">Trabajador</th>
                                 <th class="contenidoTabla">Hotel</th>
                                 <th class="contenidoTabla">Labor</th>
                                 <th class="contenidoTabla">Jornada</th>              
                                 <th class="contenidoTabla">Fecha</th>
                                 <th class="contenidoTabla">Hora Entrada</th>
                                 <th class="contenidoTabla">Hora Salida</th>
                                 <th class="contenidoTabla">Condición</th>
                                 <th class="contenidoTabla">H.Trabajadas</th> 
                                 <th class="contenidoTabla">H.Extras</th>
                                 <th class="contenidoTabla">Validación</th>                                                                                                                 
                                </tr>
                            </thead>
            <tbody>
                <br>
            <?php
                while($row = mysqli_fetch_array($query)){        
                      ?>
                <tr>      
                       <td class="contenidoResultado"><?php echo htmlspecialchars((string) ($row['nombreTrabajador']." ".$row['apellidoTrabajador1']), ENT_QUOTES, 'UTF-8');?></td>
                       <td class="contenidoTabla"><?php echo htmlspecialchars((string) ($row['nombreHotel']), ENT_QUOTES, 'UTF-8');?></td>
                         <td class="contenidoResultado"><?php echo htmlspecialchars((string) ($row['labor']), ENT_QUOTES, 'UTF-8');?></td>
                    <td class="contenidoTabla">
                      <?php if ($row['jornada']=="1"):echo "8:00-16:00" ?>
                      <?php endif ?>
                      <?php if ($row['jornada']=="2"):echo "8:00-17:00"?>
                      <?php endif ?>
                      <?php if ($row['jornada']=="3"):echo "14:00-22:00" ?>
                      <?php endif ?>
                      <?php if ($row['jornada']=="4"):echo "00:00-8:00" ?>
                      <?php endif ?>  
                      <?php if ($row['jornada']=="5"): echo "15:00-23:00" ?>
                      <?php endif ?>       
                      <?php if ($row['jornada']=="6"): echo "8:00-18:00" ?>
                      <?php endif ?>        
                      <?php if ($row['jornada']=="7"): echo "8:00-22:00"?>
                      <?php endif ?>         
                      <?php if ($row['jornada']=="8"): echo "22:00-08:00"?>
                      <?php endif ?>   
                      <?php if ($row['jornada']=="9"): echo "06:00-18:00" ?>
                      <?php endif ?>    
                      <?php if ($row['jornada']=="10"):echo "7x7"?>
                      <?php endif ?> 
                      <?php if ($row['jornada']=="11"):echo "2:00-10:00"?>
                      <?php endif ?> 
                      <?php if ($row['jornada']=="12"):echo "08:00-20:00"?>
                      <?php endif ?>
                      <?php if ($row['jornada']=="13"):echo "10:00-22:00"?>
                      <?php endif ?>   
                      <?php if ($row['jornada']=="14"):echo "16:00-1:00"?>
                      <?php endif ?>  
                      <?php if ($row['jornada']=="15"):echo "17:00-2:00"?>
                      <?php endif ?>                                
                    </td>  
                       <td class="contenidoTabla"><?php echo htmlspecialchars((string) ($row['Fecha']), ENT_QUOTES, 'UTF-8');?></td>
                       <td class="contenidoTabla">
                            
                            <?php if (empty($row['horaEntrada']) || $row['horaEntrada']=="00:00:00"): ?>
                            <?php echo '<p class="alert-success">Pendiente</p>' ?>      
                            <?php endif ?>
                            <?php if (!empty($row['horaEntrada']) && $row['horaEntrada']!="00:00:00"): ?>
                            <?php echo htmlspecialchars((string) ($row['horaEntrada']), ENT_QUOTES, 'UTF-8');?>
                            <?php endif ?>

                       </td>
                       



                       <td class="contenidoTabla">
                            <?php if (empty($row['horaSalida']) || $row['horaSalida']=="00:00:00"): ?>
                            <?php echo '<p class="alert-danger">Pendiente</p>' ?>      
                            <?php endif ?>
                            <?php if (!empty($row['horaSalida']) && $row['horaSalida']!="00:00:00"): ?>
                            <?php echo htmlspecialchars((string) ($row['horaSalida']), ENT_QUOTES, 'UTF-8');?>
                            <?php endif ?>

                       </td> 


                        <td class="contenidoTabla">

                        <?php if ($row['condicion']=="1"): ?>

                        <a href="?c=trabajador&a=condicion&idTrabajador=<?php echo $row['idTrabajador']?>">
                          Operativo</a>
                        </svg>
                      <?php endif ?>
                            <?php if ($row['condicion']=="2"): ?>

                        <a href="?c=trabajador&a=condicion&idTrabajador=<?php echo $row['idTrabajador']?>">
                          Vacaciones</a>
                        </svg>
                      <?php endif ?>
                        <?php if ($row['condicion']=="3"): ?>

                        <a href="?c=trabajador&a=condicion&idTrabajador=<?php echo $row['idTrabajador']?>">
                          Descanso</a>
                        </svg>
                      <?php endif ?>
                      <?php if ($row['condicion']=="4"): ?>
                        <a href="?c=trabajador&a=condicion&idTrabajador=<?php echo $row['idTrabajador']?>">
                          Licencia</a>
                        </svg>
                      <?php endif ?>




                        </td>


                       <td class="contenidoTabla"><?php echo htmlspecialchars((string) ($row['horasTrabajadas']), ENT_QUOTES, 'UTF-8');?></td>
                       <td class="contenidoTabla"><?php echo htmlspecialchars((string) ($row['horasExtras']), ENT_QUOTES, 'UTF-8');?></td>

                                           <td class="contenidoTabla">
                      <?php if ($row['validacion']=="0"): ?>

                        <a href="?c=ingreso&a=Crud2&idEntradaT=<?php echo $row['idEntradaT']?>">
                          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-check-circle" viewBox="0 0 16 16">
                          <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/>
                          <path d="M10.97 4.97a.235.235 0 0 0-.02.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-1.071-1.05z"/></a>
                        </svg>
                      <?php endif ?>


                      <?php if ($row['validacion']=="1"): ?>
                        <a href="?c=ingreso&a=Crud2&idEntradaT=<?php echo $row['idEntradaT']?>">
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-x-circle-fill" viewBox="0 0 16 16">
                      <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM5.354 4.646a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293 5.354 4.646z"/>
                    </svg></a>
                      <?php endif ?>
                    </td> 


                    
                </tr>
            <?php
             }
            ?>
            </tbody>
        </table>
        </div>
        <?php echo "<div align='center'> <b>Total de Registros encontrados :</b>"; echo"&nbsp".$numrows1 ; echo "</div>"; ?>

            </div>


                <br>
                 <div class="row">
                <div class="table-responsive">
                    <table class="table table-condensed table-striped table-bordered table-hover" id="tabla1">
                            <thead>
                                <tr class="bg-primary"> 
                                <th class="contenidoTabla">Horas Trabajadas</th>
                                <th class="contenidoTabla">Horas Extras</th>       
                                </tr>
                            </thead>
                    <tbody>
     
                       <td class="contenidoTabla"><?php echo htmlspecialchars((string) ($horasTrabajadas), ENT_QUOTES, 'UTF-8');?></td>
                       <td class="contenidoTabla"><?php echo htmlspecialchars((string) ($Extras), ENT_QUOTES, 'UTF-8');?></td>

 
                    </tbody>
                </table>
            </div>
        </div>
    



        </div>
            <div class="table-pagination pull" align="center">
                <?php echo paginate($reload, $page, $total_pages, $adjacents);?><br><br>
            </div>
        
            <?php
            
        } else {
            ?>
            <div class="container"><br>
            <div class="alert alert-danger alert-dismissable">
              <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>    
              <h4>Aviso!!!</h4> No hay datos para mostrar..!
            </div>
            </div>
            <?php

        }

    
?>
