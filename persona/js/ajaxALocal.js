function filtrosPersona() {
    var datos = {};
    ['rutPersona','nombresPersona','campo','genero','idEmpresa','desde','hasta','id_user'].forEach(function(id) {
        datos[id] = $('#' + id).val() || '';
    });
    return datos;
}
function reportePDF1() {
    window.open('persona/reportes_pdf/HistorialPersona.php?' + $.param(filtrosPersona()));
}
function reporteExcel() {
    window.open('persona/excel/ReporteExcel.php?' + $.param(filtrosPersona()));
}
var solicitudPersona = null;
function load30(page) {
    if (!$('.outer_div').length) return;
    var datos = filtrosPersona();
    datos.action = 'ajax';
    datos.page = page || 1;
    datos.registros = $('#num_registros').val() || 20;
    if (solicitudPersona) solicitudPersona.abort();
    solicitudPersona = $.ajax({
        url: 'persona/reportes/tipoA.php',
        data: datos,
        success: function(data) { $('.outer_div').html(data).show(); },
        error: function(xhr, estado) {
            if (estado !== 'abort') $('.outer_div').html('<div class="alert alert-danger">No se pudo consultar personas (HTTP ' + xhr.status + '). Revise el registro de errores de PHP.</div>').show();
        }
    });
}
$(function() {
    if (!$('.outer_div').length) return;
    var timer;
    $('#rutPersona, #nombresPersona').on('input', function() {
        clearTimeout(timer);
        timer = setTimeout(function() { load30(1); }, 250);
    });
    $('#genero, #idEmpresa, #desde, #hasta, #num_registros').on('change', function() { load30(1); });
    load30(1);
});
