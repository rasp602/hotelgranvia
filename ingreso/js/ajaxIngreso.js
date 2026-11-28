  function reportePDF1(){
        var nombreTrabajador = $("#nombreTrabajador").val();        
        var desde = $("#desde").val();
        var hasta = $("#hasta").val();
        var idHotel = $("#idHotel").val();
    window.open('ingreso/reportes_pdf/list_ingreso.php?nombreTrabajador='+nombreTrabajador+'&idHotel='+idHotel+'&desde='+desde+'&hasta='+hasta);
}

  function reportePDFmes(){
             
        var mes = $("#mes").val();
        var idTrabajador = $('#idTrabajador').val();

    window.open('ingreso/reportes_pdf/pdfNuevo3.php?mes='+mes+'&idTrabajador='+idTrabajador);
}

function reporteExcel()
{
var mes = $('#mes').val();
var idTrabajador = $('#idTrabajador').val();

    
window.open('ingreso/reportes_pdf/excelNuevo.php?mes='+mes+'&idTrabajador='+idTrabajador);
}

// Una sola petición conserva todos los filtros al buscar o paginar.
var solicitudIngreso = null;
function load11(page) {
    var parametros = {
        action: 'ajax',
        page: page || 1,
        nombreTrabajador: $('#nombreTrabajador').val() || '',
        idHotel: $('#idHotel').val() || '',
        desde: $('#desde').val() || '',
        hasta: $('#hasta').val() || ''
    };
    if (solicitudIngreso) solicitudIngreso.abort();
    solicitudIngreso = $.ajax({
        url: 'ingreso/reportes/list_ingreso.php',
        data: parametros,
        dataType: 'html',
        success: function(data) {
            $('.outer_div').html(data).show();
        },
        error: function(xhr, estado) {
            if (estado === 'abort') return;
            $('.outer_div').html('<div class="alert alert-danger">No se pudo cargar el listado de asistencia (HTTP ' + xhr.status + '). Revise los filtros o el registro de errores del servidor.</div>').show();
        }
    });
}
$(document).ready(function() {
    var espera;
    $('#nombreTrabajador').on('input', function() {
        clearTimeout(espera);
        espera = setTimeout(function() { load11(1); }, 250);
    });
    $('#idHotel, #desde, #hasta').on('change', function() { load11(1); });
    load11(1);
});
