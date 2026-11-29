<?php
require('../../fpdf/fpdf.php');
require_once __DIR__ . '/../bd/asistencia.php';
$con = trabajadorConexionAsistencia();
$mysqli = $con;

class PDF extends FPDF
{
var $widths;
var $aligns;

function SetWidths($w)
{
    //Set the array of column widths
    $this->widths=$w;
}

function SetAligns($a)
{
    //Set the array of column alignments
    $this->aligns=$a;
}

function Row($data)
{
    //Calculate the height of the row
    $nb=0;
    for($i=0;$i<count($data);$i++)
        $nb=max($nb,$this->NbLines($this->widths[$i],$data[$i]));
    $h=5*$nb;
    //Issue a page break first if needed
    $this->CheckPageBreak($h);
    //Draw the cells of the row
    for($i=0;$i<count($data);$i++)
    {
        $w=$this->widths[$i];
        $a=isset($this->aligns[$i]) ? $this->aligns[$i] : 'L';
        //Save the current position
        $x=$this->GetX();
        $y=$this->GetY();
        //Draw the border
        
        $this->Rect($x,$y,$w,$h);

        $this->MultiCell($w,5,$data[$i],0,$a,'true');
        //Put the position to the right of the cell
        $this->SetXY($x+$w,$y);
    }
    //Go to the next line
    $this->Ln($h);
}

function CheckPageBreak($h)
{
    //If the height h would cause an overflow, add a new page immediately
    if($this->GetY()+$h>$this->PageBreakTrigger)
        $this->AddPage($this->CurOrientation);
}

function NbLines($w,$txt)
{
    //Computes the number of lines a MultiCell of width w will take
    $cw=&$this->CurrentFont['cw'];
    if($w==0)
        $w=$this->w-$this->rMargin-$this->x;
    $wmax=($w-2*$this->cMargin)*1000/$this->FontSize;
    $s=str_replace("\r",'',$txt);
    $nb=strlen($s);
    if($nb>0 and $s[$nb-1]=="\n")
        $nb--;
    $sep=-1;
    $i=0;
    $j=0;
    $l=0;
    $nl=1;
    while($i<$nb)
    {
        $c=$s[$i];
        if($c=="\n")
        {
            $i++;
            $sep=-1;
            $j=$i;
            $l=0;
            $nl++;
            continue;
        }
        if($c==' ')
            $sep=$i;
        $l+=$cw[$c];
        if($l>$wmax)
        {
            if($sep==-1)
            {
                if($i==$j)
                    $i++;
            }
            else
                $i=$sep+1;
            $sep=-1;
            $j=$i;
            $l=0;
            $nl++;
        }
        else
            $i++;
    }
    return $nl;
}

function Header()
{

  $this->SetFont('Arial', '', 10);
  $this->Image('../../img/granvia.png' , 30 ,8, 40 , 30,'PNG');
  $this->Cell(25, 50, '', 0);


  $this->SetFont('Arial', '', 9);
  $this->Cell(130, 8, '', 0);
  $this->Cell(50, 2, 'Hoy: '.date('d-m-Y').'', 0);
  $this->Ln(10);
  $this->Cell(150, 10, '', 0);
  $this->Ln(7);
  $this->Cell(150, 10, ' ', 0);
  $this->Ln(2);

  $this->SetFont('Arial', 'B', 12);
  $this->Cell(150, 8, '', 0);
  $this->Cell(180, 8, 'REGISTRO DE TRABAJADORES', 0);
  $this->Ln(5);
  $this->Cell(150, 10, ' ', 0);
  $this->Ln(5);
  $this->SetFont('Arial', 'B', 8);
  $this->SetMargins(10,20,20);
  
  $this->Ln(5);
    
  $this->SetWidths(array(12,40,50,50, 20, 60,25 ,30, 40));
  $this->SetFont('Arial','B',10);
  $this->SetFillColor(51, 122, 183);
  $this->SetTextColor(255,255,255);
  $this->SetAligns(['C', 'C', 'C','C','C','C','C','C','C']);

        for($i=0;$i<1;$i++)
            {
                $this->Row(array('#','RUT','NOMBRE','APELLIDO', 'GENERO','LABOR','INGRESO','HOTEL','FIRMA'
                   ));
            }
}

function Footer()
{
    $this->SetY(-15);
    $this->SetFont('Arial','B',8);
    $this->Cell(130, 10, ' ', 0);
    $this->Cell(150,10,'Historial de trabajadores',0,0,'L');

}

}
    $pdf=new PDF('L','mm','Legal');
    $pdf->Open();
    $pdf->AddPage();
    $pdf->SetMargins(10,20,20);

$conditions = [];
foreach (['rutTrabajador','nombreTrabajador','genero','estado','desde','hasta','idHotel'] as $key) {
    $$key = $con->real_escape_string(trim((string) ($_REQUEST[$key] ?? '')));
}
if ($rutTrabajador !== '') $conditions[] = "trabajador.rutTrabajador LIKE '%$rutTrabajador%'";
if ($nombreTrabajador !== '') $conditions[] = "(trabajador.nombreTrabajador LIKE '%$nombreTrabajador%' OR trabajador.apellidoTrabajador1 LIKE '%$nombreTrabajador%' OR trabajador.apellidoTrabajador2 LIKE '%$nombreTrabajador%' OR trabajador.rutTrabajador LIKE '%$nombreTrabajador%')";
if ($genero !== '') $conditions[] = "trabajador.genero = '$genero'";
if ($estado !== '') $conditions[] = "trabajador.estado = '$estado'";
if ($desde !== '') $conditions[] = "trabajador.fechaIngreso >= '$desde'";
if ($hasta !== '') $conditions[] = "trabajador.fechaIngreso <= '$hasta'";
if ($idHotel !== '' && $idHotel !== '0') $conditions[] = "trabajador.idHotel = '$idHotel'";
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$query3 = mysqli_query($con,"SELECT 

        trabajador.idTrabajador,
        trabajador.rutTrabajador,
        trabajador.nombreTrabajador,
        trabajador.apellidoTrabajador1,
        trabajador.apellidoTrabajador2,
        trabajador.genero,
        trabajador.fechaCreado,
        trabajador.horaCreado,
        trabajador.fotoTrabajador,
        trabajador.qrTrabajador,
        trabajador.idhotel,
        trabajador.estado,
        trabajador.fechaIngreso,
        trabajador.jornada,
        trabajador.labor,
        trabajador.diasTrabajo,
        trabajador.sueldo,


        hotel.idhotel,
        hotel.nombreHotel


 FROM trabajador 
 INNER JOIN hotel ON trabajador.idHotel=hotel.idHotel
 $where ORDER by hotel.idHotel,trabajador.labor ASC");


$numfilas = mysqli_num_rows($query3);

for ($i=1; $i<=$numfilas; $i++)
        {             
            
            $fila = mysqli_fetch_array($query3);
            $pdf->SetFont('Arial','',10);

            $fechaIngreso = $fila['fechaIngreso'];
            $newDate1 = date("d-m-Y", strtotime($fechaIngreso));   
            $horaCreado = date("g:i a",strtotime($fila['horaCreado']));
             $espacio = "";
            $genero = $fila['genero'];



                $pdf->SetAligns(['C', 'L', 'L','L','C','L','C','C','C']);
                $pdf->SetFillColor(255, 255, 255);
                $pdf->SetTextColor(0);
                $pdf->Row(array($i,iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $fila['rutTrabajador']),iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $fila['nombreTrabajador']),iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $fila['apellidoTrabajador1'])." ".iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $fila['apellidoTrabajador2']) ,$genero,iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $fila['labor']),$newDate1,iconv('UTF-8', 'Windows-1252//TRANSLIT', (string) $fila['nombreHotel']),$espacio));
 
         }

      
$pdf->Output();?>
