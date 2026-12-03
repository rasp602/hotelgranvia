<?php
require_once __DIR__ . '/../bd/hoteleria.php';
$con = $conn = $mysqli = hospedajeConexionHoteleria();
// Consulta para obtener personas desde la tabla 'persona' con filtro de búsqueda
$query = "SELECT idPersona, nombresPersona FROM persona WHERE nombresPersona LIKE ?";

// Preparar la declaración
$stmt = $conn->prepare($query);

// Vincular el parámetro de búsqueda
$searchTerm = '%' . ($_GET['q'] ?? '') . '%';
$stmt->bind_param('s', $searchTerm);

// Ejecutar la consulta
$stmt->execute();

// Obtener resultados
$result = $stmt->get_result();

// Construir las opciones del ComboBox
$options = [];
while ($row = $result->fetch_assoc()) {
    $options[] = [
        'id' => $row['idPersona'],
        'text' => $row['nombresPersona']
    ];
}

// Cerrar la conexión a la base de datos
$stmt->close();


// Devolver las opciones al script.js en formato JSON
echo json_encode($options);
?>