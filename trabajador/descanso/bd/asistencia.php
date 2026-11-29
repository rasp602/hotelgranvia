<?php
// Conexión única del módulo. No contiene credenciales.
function trabajadorConexionAsistencia()
{
    static $conexion = null;
    if ($conexion === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require __DIR__ . '/../../bd/conexion.php';
        if (!isset($con) || !($con instanceof mysqli)) {
            throw new RuntimeException('No existe la conexión de asistencia.');
        }
        $con->set_charset('utf8mb4');
        $db = $con->query('SELECT DATABASE()')->fetch_row();
        if ($db[0] !== 'asistencia') {
            throw new RuntimeException('La conexión del módulo no apunta a asistencia.');
        }
        $conexion = $con;
    }
    return $conexion;
}

// Conserva la interfaz de consulta que utiliza el modelo original.
class TrabajadorConexion
{
    private $conexion;
    public function __construct(mysqli $conexion) { $this->conexion = $conexion; }
    public function prepare($sql) { return new TrabajadorConsulta($this->conexion->prepare($sql)); }
}
class TrabajadorConsulta
{
    private $stmt;
    private $result;
    public function __construct(mysqli_stmt $stmt) { $this->stmt = $stmt; }
    public function execute($params = [])
    {
        if (count($params)) {
            $types = str_repeat('s', count($params));
            $this->stmt->bind_param($types, ...$params);
        }
        $this->stmt->execute();
        $this->result = $this->stmt->field_count ? $this->stmt->get_result() : null;
        return true;
    }
    public function fetch($mode = PDO::FETCH_BOTH)
    {
        return ($mode === PDO::FETCH_OBJ ? $this->result->fetch_object() : $this->result->fetch_array(MYSQLI_BOTH)) ?: false;
    }
    public function fetchAll($mode = PDO::FETCH_OBJ)
    {
        $rows = [];
        while ($row = $this->fetch($mode)) $rows[] = $row;
        return $rows;
    }
    public function __destruct() { $this->stmt->close(); }
}
