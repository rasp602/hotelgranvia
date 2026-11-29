function filtrosTrabajador() {
    var datos = {};
    ['rutTrabajador','genero','estado','desde','hasta','nombreTrabajador','idHotel'].forEach(function(id) {
        datos[id] = $('#' + id).val() || '';
    });
    return datos;
}
function reportePDF1() {
    window.open('trabajador/reportes_pdf/HistorialTrabajador.php?' + $.param(filtrosTrabajador()));
}
function reportePDF2() {
    window.open('trabajador/reportes_pdf/credencial.php?' + $.param({idTrabajador: $('#idTrabajador').val()}));
}
function reporteExcel() {
    window.open('trabajador/excel/ReporteExcel.php?' + $.param(filtrosTrabajador()));
}
var solicitudTrabajador = null;
function load30(page) {
    if (!$('.outer_div').length || !$('#nombreTrabajador').length) return;
    var datos = filtrosTrabajador();
    datos.action = 'ajax';
    datos.page = page || 1;
    if (solicitudTrabajador) solicitudTrabajador.abort();
    solicitudTrabajador = $.ajax({
        url: 'trabajador/reportes/tipoA.php',
        data: datos,
        success: function(data) { $('.outer_div').html(data).show(); },
        error: function(xhr, estado) {
            if (estado !== 'abort') $('.outer_div').html('<div class="alert alert-danger">No se pudo consultar trabajadores (HTTP ' + xhr.status + '). Revise el registro de errores de PHP.</div>').show();
        }
    });
}
$(function() {
    var timer;
    $('#rutTrabajador, #nombreTrabajador').on('input', function() {
        clearTimeout(timer);
        timer = setTimeout(function() { load30(1); }, 250);
    });
    $('#genero, #estado, #desde, #hasta, #idHotel').on('change', function() { load30(1); });
    load30(1);
});
