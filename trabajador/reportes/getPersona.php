<?php
include_once __DIR__ . '/../../bd/conexionLocal.php';
$id=(int) ($_REQUEST['id'] ?? 0);


$sql="SELECT * FROM persona WHERE idPersona='$id'";
$result = mysqli_query($con,$sql);

if (mysqli_num_rows($result) > 0) {
	
	while($row = mysqli_fetch_array($result)) {
		  $nombre = $row ['nombresPersona'];
		
		
    echo  $nombre;
}

} else {
	echo $nombre;
}
mysqli_close($con);
?>
