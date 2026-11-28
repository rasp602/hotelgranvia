<?php
class Ingreso
{
	private $pdo;
    private $asistencia;

    // Reutiliza la configuración existente, sin duplicar credenciales.
    private function conexionAsistencia()
    {
        if ($this->asistencia === null) {
            require __DIR__ . '/../../bd/conexion.php';
            if (!isset($con) || !($con instanceof mysqli)) {
                throw new RuntimeException('No se encontró la conexión de asistencia.');
            }
            $con->set_charset('utf8mb4');
            $db = $con->query("SELECT DATABASE()")->fetch_row();
            if ($db[0] !== 'asistencia') {
                throw new RuntimeException('La conexión no apunta a asistencia.');
            }
            $this->asistencia = $con;
        }
        return $this->asistencia;
    }

    private function consultarAsistencia($sql, $types = '', $params = [])
    {
        $stmt = $this->conexionAsistencia()->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Error al preparar consulta de asistencia.');
        }
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Error al ejecutar consulta de asistencia.');
        }
        $result = $stmt->field_count > 0 ? $stmt->get_result() : true;
        $stmt->close();
        return $result;
    }


    
    public $idEntradaT;
    public $idTrabajador;
    public $horaEntradaT;
    public $fechaEntradaT;
     public $validacion;


  	public function __CONSTRUCT()
    {
        // La conexión general se abre solo si un método antiguo la necesita.
    }

    private function conexionGeneral()
    {
        if ($this->pdo === null) {
            $this->pdo = Database::Conectar();
        }
        return $this->pdo;
    }

	public function ListarEntradaT()
	{
        $result = $this->consultarAsistencia("SELECT * FROM entradat ORDER BY idEntradaT");
        $rows = [];
        while ($row = $result->fetch_object()) $rows[] = $row;
        return $rows;
    }



		public function ListarHotel()
	{
        $result = $this->consultarAsistencia("SELECT * FROM hotel ORDER BY idHotel");
        $rows = [];
        while ($row = $result->fetch_object()) $rows[] = $row;
        return $rows;
    }



	public function ObtenerQr($qrTrabajador)
	{
        return $this->consultarAsistencia("SELECT * FROM trabajador WHERE qrTrabajador = ?", 's', [$qrTrabajador])->fetch_object();
    }
	public function Obtener($idPersona,$fechaComida,$tipoComida)
	{
		try 
		{
	$stm = $this->conexionGeneral()->prepare("SELECT 

			comida.idComida,
			comida.idPersona,
			comida.tipoComida,
			comida.fechaComida,
			comida.horaComida,
			persona.idPersona,
			persona.qrPersona

	 FROM comida 
		INNER JOIN persona ON comida.idPersona=persona.idPersona

	 WHERE persona.idPersona = '$idPersona' AND comida.fechaComida = '$fechaComida' and comida.tipoComida = '$tipoComida'");
			          
			$stm->execute(array($idPersona,$fechaComida,$tipoComida));
			return $stm->fetch(PDO::FETCH_OBJ);

		} catch (Exception $e) 
		{
			die($e->getMessage());
		}
	}

		public function ObtenerID($idEntradaT)
	{
        return $this->consultarAsistencia("SELECT * FROM entradat WHERE idEntradaT = ?", 'i', [(int) $idEntradaT])->fetch_object();
    }


	public function ConsultarQR($qrPersona)
	{
		try 
		{
	$stm = $this->conexionGeneral()->prepare("SELECT * FROM persona WHERE qrPersona = '$qrPersona'");
			          
			$stm->execute(array($qrPersona));
			return $stm->fetch(PDO::FETCH_OBJ);

		} catch (Exception $e) 
		{
			die($e->getMessage());
		}
	}


	public function ValidarEtra($data)
	{
        $this->consultarAsistencia("UPDATE entradat SET validacion = ? WHERE idEntradaT = ?", 'ii', [(int) $data->validacion, (int) $data->idEntradaT]);
    }




    public function ConsultaTrabajadores()
	{
		try
		{
			$result = array();

			$stm = $this->conexionGeneral()->prepare("SELECT * FROM trabajador WHERE estado='A'");
			$stm->execute();

			return $stm->fetchAll(PDO::FETCH_OBJ);
		}
		catch(Exception $e)
		{
			die($e->getMessage());
		}
	}

	    public function ConsultaTrabajadoresInativos()
	{
		try
		{
			$result = array();

			$stm = $this->conexionGeneral()->prepare("SELECT * FROM trabajador WHERE estado='I'");
			$stm->execute();

			return $stm->fetchAll(PDO::FETCH_OBJ);
		}
		catch(Exception $e)
		{
			die($e->getMessage());
		}
	}

	public function RegistrarIngresoDiario($data)
	{
		try 
		{

		$sql = "INSERT INTO entradat (idEntradaT, Fecha, idTrabajador, fechaEntradaT, horaEntrada,fechaSalida,horaSalida,horasTrabajadas,horasExtras,validacion) 
		        VALUES (?, ?, ?, ?, ?,?, ?, ?, ?, ?)";
	 	

		$this->conexionGeneral()->prepare($sql)
		     ->execute(
				array(
				   $data->idEntradaT = NULL,	
				   $data->Fecha,
				   $data->idTrabajador, 
				   $data->fechaEntradaT="0000-00-00",
				   $data->horaEntrada="00:00:00",
				   $data->fechaSalida="0000-00-00",
				   $data->horaSalida="00:00:00",
				   $data->horasTrabajadas="0",
				   $data->horasExtras="0",
				   $data->validacion="0"

                )
			);
			

		} catch (Exception $e) 
		{
			die($e->getMessage());
		}
		
	}

		public function RegistrarIngresoDiarioPrueba($data)
	{
		try 
		{

		$sql = "INSERT INTO entradat (idEntradaT, Fecha, idTrabajador, fechaEntradaT, horaEntrada,fechaSalida,horaSalida,horasTrabajadas,horasExtras,validacion) 
		        VALUES (?, ?, ?, ?, ?,?, ?, ?, ?, ?)";
	 	

		$this->conexionGeneral()->prepare($sql)
		     ->execute(
				array(
				   $data->idEntradaT = NULL,	
				   $data->Fecha,
				   $data->idTrabajador, 
				   $data->fechaEntradaT="0000-00-00",
				   $data->horaEntrada="00:00:00",
				   $data->fechaSalida="0000-00-00",
				   $data->horaSalida="00:00:00",
				   $data->horasTrabajadas="0",
				   $data->horasExtras="0",
				   $data->validacion="0"

                )
			);
			

		} catch (Exception $e) 
		{
			die($e->getMessage());
		}
		
	}
public function Actualizar($data)
	{
		try 
		{
			$sql = "UPDATE comida SET 

				   tipoComida = ?,
				   idPersona = ?,
				   horaComida = ?
				   

			       WHERE idComida = ?";


			$this->conexionGeneral()->prepare($sql)
			     ->execute(
				    array(
                   $data->tipoComida,
                   $data->idPersona,
                   $data->horaComida

				                                              
					)
				);
		} catch (Exception $e) 
		{
			die($e->getMessage());
		}
	}

	public function Eliminar($idEntradaT)
	{
		try 
		{
			$stm = $this->conexionGeneral()->prepare("DELETE FROM entrada WHERE idEntradaT = ?");			          

			$stm->execute(array($idEntradaT));
		} catch (Exception $e) 
		{
			die($e->getMessage());
		}
	}


	public function ObtenerFechaComida(Comida $data)
	{
		try 
		{
	$stm = $this->conexionGeneral()->prepare("SELECT * FROM comida WHERE idPersona =  ? ;");
			          
		
			return $stm->fetch(PDO::FETCH_OBJ);

		} catch (Exception $e) 
		{
			die($e->getMessage());
		}
	}


	public function validarNivel ($Email)

	{
		try 
		{
			$stm = $this->conexionGeneral()
			            ->prepare("SELECT  nivel FROM usuario WHERE id_user = '$Email'");			          

				$stm->execute(array($Email));
			return $stm->fetch(PDO::FETCH_OBJ);

		} catch (Exception $e) 
		{
			die($e->getMessage());
		}
	}



}


?>
