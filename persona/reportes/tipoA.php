<?php
if (($_REQUEST['action'] ?? '') !== 'ajax') exit;
require_once __DIR__ . '/../bd/hoteleria.php';
require_once __DIR__ . '/pagination_persona.php';
try {
    $con = personaConexionHoteleria();
    [$where, $types, $params] = personaFiltros($_REQUEST);
    $page = max(1, (int) ($_REQUEST['page'] ?? 1));
    $per_page = (int) ($_REQUEST['registros'] ?? 20);
    if (!in_array($per_page, [10, 20, 25, 50, 100], true)) $per_page = 20;
    $adjacents = 4;
    $reload = 'index.php';
    $from = " FROM persona LEFT JOIN empresa ON persona.idEmpresa = empresa.idEmpresa
        LEFT JOIN contrato ON persona.idContrato = contrato.idContrato";
    // COUNT solo: compatible con ONLY_FULL_GROUP_BY.
    $numrows1 = (int) personaConsulta($con, 'SELECT COUNT(*) AS numrows1' . $from . $where, $types, $params)->fetch_assoc()['numrows1'];
    $total_pages = (int) ceil($numrows1 / $per_page);
    $page = min($page, max(1, $total_pages));
    $offset = ($page - 1) * $per_page;
    $params[] = $offset;
    $params[] = $per_page;
    $query = personaConsulta($con, "SELECT persona.*, empresa.nombreEmpresa, contrato.nombreContrato"
        . $from . $where . " ORDER BY persona.idPersona LIMIT ?, ?", $types . 'ii', $params);
} catch (Throwable $e) {
    error_log('Listado personas: ' . $e->getMessage());
    http_response_code(500);
    echo '<div class="alert alert-danger">No se pudo consultar el listado de personas. Revise los filtros y el registro de errores de PHP.</div>';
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
                                 
                                 <th>Rut</th>
                                 <th>Nombres</th>
                                 <th>Apellido P</th>
                                 <th>Apellido M</th> 
                                 <th>Fecha Creado</th>
                                 <th>Hora Creado</th>
                                 <th>Genero</th>
                                 <th>Empresa</th>
                                 <th>Contrato</th>
                                 <th>Qr</th>
                                                          
                                 <th>Acciones</th>                              
                                </tr>
                            </thead>
			<tbody>
                <br>
			<?php
    			while($row = mysqli_fetch_array($query)){    	 
                
                $newDate = !empty($row['fechaCreado']) && $row['fechaCreado'] !== '0000-00-00' ? date('d-m-Y', strtotime($row['fechaCreado'])) : '';          
                $newhora = !empty($row['horaCreado']) ? date("g:i a",strtotime($row['horaCreado'])) : "";

            ?>
				<tr>

     
            <td class="contenidoTabla"><?php echo personaEsc($row['rutPersona']);?></td>
            <td class="contenidoTabla"><?php echo personaEsc($row['nombresPersona']);?></td>
			<td class="contenidoTabla"><?php echo personaEsc($row['apellidoPersona1']);?></td>
            <td class="contenidoTabla"><?php echo personaEsc($row['apellidoPersona2']);?></td>
            <td class="contenidoTabla"><?php echo personaEsc($newDate);?></td>
            <td class="contenidoTabla"><?php echo personaEsc($newhora);?></td> 	                    
                    <td class="contenidoTabla">
                      <?php if ($row['genero']=="M"): ?>
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-male" viewBox="0 0 16 16">
                      <path fill-rule="evenodd" d="M9.5 2a.5.5 0 0 1 0-1h5a.5.5 0 0 1 .5.5v5a.5.5 0 0 1-1 0V2.707L9.871 6.836a5 5 0 1 1-.707-.707L13.293 2H9.5zM6 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8z"/>
                    </svg>
                      <?php endif ?>
                      <?php if ($row['genero']=="F"): ?>
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gender-female" viewBox="0 0 16 16">
                      <path fill-rule="evenodd" d="M8 1a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 5a5 5 0 1 1 5.5 4.975V12h2a.5.5 0 0 1 0 1h-2v2.5a.5.5 0 0 1-1 0V13h-2a.5.5 0 0 1 0-1h2V9.975A5 5 0 0 1 3 5z"/>
                    </svg>
                      <?php endif ?>
                    </td>            
            

              <td class="contenidoTabla"><?php echo personaEsc($row['nombreEmpresa']);?></td>
              <td class="contenidoTabla"><?php echo personaEsc($row['nombreContrato']);?></td>

              <td class="contenidoTabla"><?php echo personaEsc($row['qrPersona']);?></td>
              <td><a href="?c=persona&a=Crud1&idPersona=<?php echo (int) $row['idPersona']?>" class="glyphicon glyphicon-pencil"></a> 

                <a onclick="javascript:return confirm('¿Seguro de eliminar este registro?');" href="?c=persona&a=Eliminar&idPersona=<?php echo (int) $row['idPersona']?>" class="glyphicon glyphicon-remove"></a></td>
     			</tr>
			<?php
			 }
			?>
			</tbody>
		</table>
		</div>
		<?php echo "<div align='center'> <b>Total de Registros encontrados :</b>"; echo"&nbsp".$numrows1 ; echo "</div>"; ?>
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
              
              <h4>Aviso!!!</h4> No hay datos para mostrar..!!!!!
			</div>
            </div>
			<?php

		}
?>
