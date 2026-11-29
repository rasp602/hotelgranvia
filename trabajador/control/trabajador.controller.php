<?php
require_once __DIR__ . '/../modelo/trabajador.php';


class TrabajadorController{
    
    private $model;
    
    public function __CONSTRUCT(){
        $this->model = new Trabajador();
    }
    

        public function menuTotales(){
        require_once 'includes/header.php';
        require_once 'trabajador/vista/trabajador_total.php';
        require_once 'includes/footer.php';
    }
        public function menuTrabajador(){
        require_once 'includes/header.php';
        require_once 'trabajador/vista/trabajador_list.php';
        require_once 'includes/footer.php';
    }

        public function Descanso(){
        require_once 'includes/header.php';
        require_once 'trabajador/vista/trabajador_descanso.php';
        require_once 'includes/footer.php';
    }


    
    public function Crud(){
        $vte = new Trabajador();
        
        if(isset($_REQUEST['idTrabajador'])){
            $vte = $this->model->Obtener($_REQUEST['idTrabajador']);
        }
        
        require_once 'includes/header.php';
        require_once 'trabajador/vista/trabajador_edit.php';
        require_once 'includes/footer.php';
       
    }

    public function Crud1(){
        $vte = new Trabajador();
        
        if(isset($_REQUEST['idTrabajador'])){
            $vte = $this->model->Obtener($_REQUEST['idTrabajador']);
        }
        require_once 'includes/header.php';
        require_once 'trabajador/vista/trabajador_editar.php';
        require_once 'includes/footer.php';
    }

        public function Crud2(){
        $vte = new Trabajador();
        
        if(isset($_REQUEST['idTrabajador'])){
            $vte = $this->model->Obtener($_REQUEST['idTrabajador']);
        }
        
        require_once 'includes/header.php';
        require_once 'trabajador/vista/trabajador_ver.php';
        require_once 'includes/footer.php';
    }

        public function condicion(){
        $vte = new Trabajador();
        
        if(isset($_REQUEST['idTrabajador'])){
            $vte = $this->model->Obtener($_REQUEST['idTrabajador']);
        }
        
        require_once 'includes/header.php';
        require_once 'trabajador/vista/trabajador_condicion.php';
        require_once 'includes/footer.php';
    }

    public function CambiarCondicion(){
        $vte = new Trabajador();
                      
        $vte->idTrabajador = $_REQUEST['idTrabajador'];
        $vte->condicion = $_REQUEST['condicion'];
  
        if ($vte->idTrabajador !="") {
            $this->model->ValidarCondicion($vte);
             header('Location: ?c=ingreso&a=menuIngreso&update=1');
        }
 }

    public function CrudRepetido(){
        $vte = new Trabajador();
        
        if(isset($_REQUEST['idTrabajador'])){
            $vte = $this->model->Obtener($_REQUEST['idTrabajador']);
        }
        
        require_once 'includes/header.php';

        require_once 'trabajador/vista/trabajador_editRepetido.php';

        require_once 'includes/footer.php';
    }

    
        public function DescansoGuardar(){
        $vte = new Trabajador();
                      
        $vte->idTrabajador = $_REQUEST['idTrabajador'];
        $vte->evento = $_REQUEST['evento'];
        $f_inicio = $_REQUEST['fecha_inicio'];        
        $vte->fecha_inicio=date('Y-m-d', strtotime($f_inicio)); 


        $f_fin = $_REQUEST['fecha_fin']; 
        $vte->fecha_fin  = date('Y-m-d', strtotime($f_fin)-1);
        $vte->color_evento = "";
        $vte->tipo_evento = $_REQUEST['tipo_evento'];

        if ( $vte->tipo_evento == 'Descanso')
        {
            $vte->color_evento = '#FF6969' ; 
        }

        if ( $vte->tipo_evento == 'Licencia')         
        {
            $vte->color_evento = '#0000FF' ; 
        }

        if ( $vte->tipo_evento == 'Vacaciones')
        {
            $vte->color_evento = '#00a2ff' ; 
        }
         
        
        if ($vte->idTrabajador !="") {

             $consultaNombre = $this->model->ObtenerNombre($vte->idTrabajador);
             $vte->evento=$consultaNombre->nombreTrabajador.' '.$consultaNombre->apellidoTrabajador1;
             $this->model->RegistrarDescanso($vte);

             $idTrabajador=$vte->idTrabajador;
             header('Location: ?c=trabajador&a=Descanso&idTrabajador='.$idTrabajador);
        }
 }
    
    // Rutas físicas en el servidor; las referencias de BD siguen siendo relativas.
    private function carpetaTrabajador($subcarpeta)
    {
        $ruta = dirname(__DIR__) . DIRECTORY_SEPARATOR . $subcarpeta;
        if (!is_dir($ruta) && !mkdir($ruta, 0755, true) && !is_dir($ruta)) {
            throw new RuntimeException('No se pudo crear la carpeta ' . $subcarpeta);
        }
        if (!is_writable($ruta)) {
            throw new RuntimeException('PHP no tiene permiso de escritura en ' . $subcarpeta);
        }
        return $ruta;
    }

    private function generarImagenQR($codigo)
    {
        $codigo = (string) $codigo;
        if (!preg_match('/^[0-9A-Za-z_-]+$/D', $codigo)) {
            throw new InvalidArgumentException('Código QR inválido.');
        }
        require_once dirname(__DIR__, 2) . '/library/phpqrcode/qrlib.php';
        if (!function_exists('imagepng')) {
            throw new RuntimeException('La extensión GD de PHP no está disponible.');
        }

        $carpeta = $this->carpetaTrabajador('codigosQR');
        $ruta = $carpeta . DIRECTORY_SEPARATOR . 'qr_' . $codigo . '.png';
        if (is_file($ruta) && filesize($ruta) > 0 && @getimagesize($ruta) !== false) {
            return;
        }

        $temporal = tempnam($carpeta, 'qr_tmp_');
        if ($temporal === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal QR.');
        }
        try {
            QRcode::png($codigo, $temporal, 'L', 10, 5);
            clearstatcache(true, $temporal);
            $imagen = @getimagesize($temporal);
            if (!$imagen || $imagen[2] !== IMAGETYPE_PNG || filesize($temporal) === 0) {
                throw new RuntimeException('No se pudo generar una imagen QR válida.');
            }
            if (!chmod($temporal, 0644) || !rename($temporal, $ruta)) {
                throw new RuntimeException('No se pudo guardar la imagen QR en el servidor.');
            }
        } finally {
            if (is_file($temporal)) {
                unlink($temporal);
            }
        }
    }

    private function nuevoCodigoQR()
    {
        // Conserva el formato de fecha/hora de 14 dígitos usado por el sistema.
        $codigo = date('YmdHis');
        $carpeta = $this->carpetaTrabajador('codigosQR');
        if (file_exists($carpeta . '/qr_' . $codigo . '.png')) {
            throw new RuntimeException('Ya se generó un QR en este segundo. Intente nuevamente.');
        }
        return $codigo;
    }

    public function Guardar(){
        $vte = new Trabajador();
                      
        $vte->idTrabajador = $_REQUEST['idTrabajador'];
        $vte->rutTrabajador = $_REQUEST['rutTrabajador'];
        $vte->nombreTrabajador = $_REQUEST['nombreTrabajador'];
        $vte->apellidoTrabajador1 = $_REQUEST['apellidoTrabajador1'];
        $vte->apellidoTrabajador2 = $_REQUEST['apellidoTrabajador2'];
        $vte->genero = $_REQUEST['genero'];
        $vte->fechaCreado = $_REQUEST['fechaCreado'];
        $vte->horaCreado = $_REQUEST['horaCreado'];
        $vte->fotoTrabajador = $_REQUEST['imagen'];
        $vte->qrTrabajador = $_REQUEST['qrTrabajador'];
        $vte->idHotel = $_REQUEST['idHotel'];
        $vte->estado = $_REQUEST['estado'];
        $vte->fechaIngreso = $_REQUEST['fechaIngreso'];
        $vte->labor = $_REQUEST['labor'];
        $vte->jornada = $_REQUEST['jornada']; 
        $vte->diasTrabajo = $_REQUEST['diasTrabajo'];  
        $vte->sueldo = $_REQUEST['sueldo'];
        $vte->condicion = $_REQUEST['condicion'];   

        try {
            if ($vte->idTrabajador != "") {
                // Si el QR ya existe en BD pero falta el PNG, recuperarlo sin cambiar el código.
                $actual = $this->model->Obtener($vte->idTrabajador);
                if (!$actual) {
                    throw new RuntimeException('Trabajador no encontrado.');
                }
                $vte->qrTrabajador = !empty($actual->qrTrabajador)
                    ? $actual->qrTrabajador : $this->nuevoCodigoQR();
                $this->generarImagenQR($vte->qrTrabajador);
                $this->model->ActualizarT($vte);
                header('Location: ?c=trabajador&a=menuTrabajador&update=1');
                exit;
            }

            if ($this->model->ObtenerRut($vte->rutTrabajador)) {
                header('Location: ?c=trabajador&a=Crud&repetido=1');
                exit;
            }

            // Primero comprobar que efectivamente se creó el PNG, luego guardar el código.
            $vte->qrTrabajador = $this->nuevoCodigoQR();
            $this->generarImagenQR($vte->qrTrabajador);
            $this->model->RegistrarTrabajador($vte);
            header('Location: ?c=trabajador&a=menuTrabajador&success=1');
            exit;
        } catch (Throwable $e) {
            error_log('Trabajador / QR: ' . $e->getMessage());
            http_response_code(500);
            echo 'No se pudo guardar el trabajador o generar su imagen QR. Revise el registro de errores de PHP y los permisos de la carpeta codigosQR.';
        }
    }

    public function GuardarQR(){
        try {
            $id = (int) ($_REQUEST['idTrabajador'] ?? 0);
            $vte = $this->model->Obtener($id);
            if (!$vte) {
                throw new RuntimeException('Trabajador no encontrado.');
            }
            $codigo = trim((string) ($_REQUEST['qrTrabajador'] ?? ''));
            if ($codigo === '') {
                $codigo = !empty($vte->qrTrabajador) ? $vte->qrTrabajador : $this->nuevoCodigoQR();
            }
            $this->generarImagenQR($codigo);
            $vte->qrTrabajador = $codigo;
            $this->model->ActualizarQr($vte);
            header('Location: ?c=trabajador&a=menuTrabajador&update=1');
            exit;
        } catch (Throwable $e) {
            error_log('Trabajador / GuardarQR: ' . $e->getMessage());
            http_response_code(500);
            echo 'No se pudo guardar el código QR. Revise los registros de PHP.';
        }
    }

    public function Eliminar(){
        $this->model->EliminarEntradas($_REQUEST['idTrabajador']);
        $this->model->Eliminar($_REQUEST['idTrabajador']);
        header('Location: ?c=trabajador&a=menuTrabajador&delete=1');
    }


/************************ */
    public function Documentos()
{
    $vte = new Trabajador();
    $documentos = null;

    if (isset($_REQUEST['idTrabajador'])) {
        $vte = $this->model->Obtener($_REQUEST['idTrabajador']);
        $documentos = $this->model->ObtenerDocumentos($_REQUEST['idTrabajador']);
    }

    require_once 'includes/header.php';
    require_once 'trabajador/vista/trabajador_documentos.php';
    require_once 'includes/footer.php';
}

private function subirDocumento($campo, $idTrabajador)
{
    if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] != 0) {
        return null;
    }

    $permitidos = array('pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx');
    $nombreOriginal = $_FILES[$campo]['name'];
    $tmp = $_FILES[$campo]['tmp_name'];
    $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

    if (!in_array($extension, $permitidos)) {
        die("Formato no permitido para el archivo: " . $nombreOriginal);
    }

    if ($_FILES[$campo]['size'] > 10485760) {
        die("El archivo supera los 10MB: " . $nombreOriginal);
    }

    $carpeta = $this->carpetaTrabajador('documentos');
    $nombreArchivo = (int) $idTrabajador . "_" . $campo . "_" . date("YmdHis") . "." . $extension;
    $rutaFinal = $carpeta . DIRECTORY_SEPARATOR . $nombreArchivo;

    if (move_uploaded_file($tmp, $rutaFinal)) {
        return "trabajador/documentos/" . $nombreArchivo;
    }

    throw new RuntimeException('No se pudo guardar el documento en el servidor.');
}

public function GuardarDocumentos()
{
    $vte = new Trabajador();

    $idTrabajador = $_REQUEST['idTrabajador'];
    $documentosActuales = $this->model->ObtenerDocumentos($idTrabajador);

    $vte->idTrabajador = $idTrabajador;

    $vte->fichaPersonal = $this->subirDocumento("fichaPersonal", $idTrabajador);
    $vte->curriculum = $this->subirDocumento("curriculum", $idTrabajador);
    $vte->carnet = $this->subirDocumento("carnet", $idTrabajador);
    $vte->certificadoAfp = $this->subirDocumento("certificadoAfp", $idTrabajador);
    $vte->fonasa = $this->subirDocumento("fonasa", $idTrabajador);
    $vte->ultimoFiniquito = $this->subirDocumento("ultimoFiniquito", $idTrabajador);

    if ($documentosActuales) {
        if ($vte->fichaPersonal == null) $vte->fichaPersonal = $documentosActuales->fichaPersonal;
        if ($vte->curriculum == null) $vte->curriculum = $documentosActuales->curriculum;
        if ($vte->carnet == null) $vte->carnet = $documentosActuales->carnet;
        if ($vte->certificadoAfp == null) $vte->certificadoAfp = $documentosActuales->certificadoAfp;
        if ($vte->fonasa == null) $vte->fonasa = $documentosActuales->fonasa;
        if ($vte->ultimoFiniquito == null) $vte->ultimoFiniquito = $documentosActuales->ultimoFiniquito;
    }

    $this->model->GuardarDocumentos($vte);

    header("Location: ?c=trabajador&a=Documentos&idTrabajador=".$idTrabajador."&success=1");
}



}
?>