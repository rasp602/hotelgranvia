<?php     error_reporting(E_ERROR | E_PARSE); // Desactiva la notificación y warnings de error en php. ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
</head>

<body>
  
<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = $conn = $mysqli = hospedajeConexionHoteleria(); //incluir el archivo de conexion

	$action = (isset($_REQUEST['action'])&& $_REQUEST['action'] !=NULL)?$_REQUEST['action']:'';
	if($action == 'ajax'){
		include __DIR__ . '/pagination_hospedaje.php'; //incluir el archivo de paginación

		//las variables de paginación
		$page = max(1, (int)($_REQUEST['page'] ?? 1));
		$per_page = 205; //la cantidad de registros que desea mostrar
		$adjacents  = 4; //brecha entre páginas después de varios adyacentes
		$offset = ($page - 1) * $per_page;
		
$usuario = $_REQUEST['id_user'];
$where="WHERE 1=1";

$idHotel = $con->real_escape_string((string)($_REQUEST["idHotel"] ?? ""));


$estadoHabitacion = $con->real_escape_string((string)($_REQUEST['estadoHabitacion'] ?? ""));


$fecha1= Date('3000-01-01');

$fechaActual=date("Y-m-d");
/*
echo "idMaquina:". $idMaquina;
echo "tipoA". $tipoA;  


$fecha2= Date('3000-12-31');

echo "fecha 1:".$fecha1;
echo "fecha 2:".$fecha2;
*/  

if ($idHotel!="") {
    $where.=" AND hotel.idHotel ='".$idHotel."'";
  echo "Busca Hotel solo"; 

}

if ($estadoHabitacion!="") {
    $where.=" AND cama.estadoCama ='".$estadoHabitacion."'";
  echo "Busca disponible"; 

}


      	$count_query1 = mysqli_query($con,"SELECT COUNT(DISTINCT habitacion.idHabitacion) AS numrows1  FROM hotel  

        INNER JOIN habitacion ON hotel.idHotel=habitacion.idHotel
        INNER JOIN cama ON habitacion.idHabitacion=cama.idHabitacion 


         $where ");

    		if ($row= mysqli_fetch_array($count_query1)){$numrows1 = $row['numrows1'];}
    		$total_pages = ceil($numrows1/$per_page);
    		$reload = 'index.php';
	
		//consulta principal para recuperar los datos

$query = mysqli_query($con,"SELECT habitacion.idHabitacion, habitacion.nHabitacion, habitacion.capacidadHabitacion,
        habitacion.capacidadReal, hotel.nombreHotel,
        GROUP_CONCAT(DISTINCT CASE WHEN hospedaje.estado = 'A' THEN empresa.nombreEmpresa END ORDER BY empresa.nombreEmpresa SEPARATOR ', ') AS nombreEmpresa,
        COUNT(DISTINCT cama.idCama) AS Cuenta

        FROM habitacion 
        LEFT JOIN hotel ON habitacion.idHotel=hotel.idHotel
        inner JOIN cama ON cama.idHabitacion=habitacion.idHabitacion
        LEFT JOIN hospedaje ON habitacion.idHabitacion=hospedaje.idHabitacion
        left JOIN persona ON hospedaje.idPersona=persona.idPersona
        left JOIN empresa ON empresa.idEmpresa=persona.idEmpresa
        $where GROUP BY habitacion.idHabitacion, habitacion.nHabitacion, habitacion.capacidadHabitacion, habitacion.capacidadReal, hotel.idHotel, hotel.nombreHotel LIMIT $offset,$per_page");


	
		if (mysqli_num_rows($query) > 0){
			?>
		<div class="container-fluid">
            <div class="row">
                <div class="table-responsive">
		<table class="table table-condensed table-striped table-bordered table-hover table-primary" id="tabla">
							<thead>
                                <tr class="bg-primary">              
                          
                                 <th>Hotel</th>
                                 <th>Habitación</th>
                                 <th>Capacidad</th>
                                 <th>Ocupados</th>
                                 <th>Empresa</th>
                                 <th>Disponibles</th>
                          
                                </tr>
                            </thead>
			<tbody>
                <br>
			<?php
    			while($row = mysqli_fetch_array($query)){  
               
      $capacidad=$row['capacidadReal'];
      $disponibles=$row['capacidadHabitacion'];
      $ocupados=$capacidad-$disponibles;

            ?>
				<tr>
        
            <td class="contenidoTabla" align="center"><?php echo hospedajeEsc($row['nombreHotel']);?></td>
            <td class="contenidoTabla" align="center"><?php echo hospedajeEsc($row['nHabitacion']);?></td>
            <td class="contenidoTabla" align="center"><?php echo hospedajeEsc($row['capacidadReal']);?></td>
            <td class="contenidoTabla" align="center">

<?php 
$reajuste=2;
if ($ocupados > 2)
{
echo hospedajeEsc($reajuste);
} 
else{
    
echo hospedajeEsc($ocupados);
}
                    

?>
                </td>
            <td class="contenidoTabla" align="center"><?php echo hospedajeEsc($row['nombreEmpresa']);?></td>
            <td class="contenidoTabla" align="center"><?php echo hospedajeEsc($row['capacidadHabitacion']);?></td>        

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

		
			<?php
			
		} else {
			?>
			<div class="container-fluid"><br>
			<div class="alert alert-danger alert-dismissable">
              <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
              
              <h4>Aviso!!!</h4> No hay datos para mostrar..!!!!!
			</div>
            </div>
			<?php

		}
	}
    
?>
</body>
</html>