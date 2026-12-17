(() => {
  'use strict';
  const root = document.getElementById('hg-recepcion');
  if (!root) return;
  const el = id => document.getElementById(id);
  const hotel = el('idHotel'), habitacion = el('idHabitacion'), cama = el('idCama');
  const nombre = el('nombre'), persona = el('idPersona'), lista = el('nombresListContainer');
  const desde = el('desde'), hasta = el('hasta'), guardar = el('Hospedar');
  const estado = el('hg-form-estado'), base = 'hospedaje/';
  const solicitudes = {};
  const formato = new Intl.NumberFormat('es-CL');
  let habitaciones = [], temporizador;
  const texto = (id, valor) => { el(id).textContent = valor; };
  const cancelar = clave => { if (solicitudes[clave]) solicitudes[clave].abort(); };
  async function consultar(clave, ruta, { parametros = {}, post = false, json = true } = {}) {
    cancelar(clave);
    const control = new AbortController();
    solicitudes[clave] = control;
    const datos = new URLSearchParams(parametros);
    const respuesta = await fetch(base + ruta + (post ? '' : '?' + datos), {
      method: post ? 'POST' : 'GET', body: post ? datos : undefined,
      signal: control.signal, cache: 'no-store', credentials: 'same-origin'
    });
    if (!respuesta.ok) throw new Error('Error de consulta');
    const valor = await (json ? respuesta.json() : respuesta.text());
    if (control.signal.aborted) throw new DOMException('Consulta cancelada', 'AbortError');
    return valor;
  }
  const esError = error => error.name !== 'AbortError';
  const sincronizar = () => {
    hasta.min = desde.value || desde.min;
    hasta.setCustomValidity(hasta.value && desde.value && hasta.value < desde.value
      ? 'Hasta debe ser igual o posterior a Desde.' : '');
    guardar.disabled = !(persona.value && hotel.value && habitacion.value && cama.value &&
      !habitacion.disabled && !cama.disabled && desde.validity.valid && hasta.validity.valid);
  };
  const vaciar = (select, mensaje) => {
    select.replaceChildren(new Option(mensaje, ''));
    select.disabled = true;
  };
  function opciones(select, html, mensaje) {
    const temporal = new DOMParser().parseFromString('<select>' + html + '</select>', 'text/html');
    const datos = [...temporal.querySelectorAll('option[value]')].filter(op => /^\d+$/.test(op.value) && Number(op.value) > 0);
    select.replaceChildren(new Option(datos.length ? mensaje : 'Sin opciones disponibles', ''));
    datos.forEach(op => select.add(new Option(op.text, op.value)));
    select.disabled = datos.length === 0;
    return datos.length;
  }
  async function cargarHabitaciones() {
    cancelar('camas');
    vaciar(cama, 'Selecciona la habitación');
    vaciar(habitacion, hotel.value ? 'Cargando habitaciones…' : 'Selecciona el hotel');
    estado.textContent = '';
    sincronizar();
    if (!hotel.value) { cancelar('habitaciones'); return; }
    try {
      const html = await consultar('habitaciones', 'reportes/getHabitacionDisponible.php', { parametros: {id:hotel.value}, json:false });
      if (!opciones(habitacion, html, 'Selecciona una habitación')) estado.textContent = 'El hotel no tiene habitaciones asignables.';
    } catch (error) {
      if (esError(error)) { vaciar(habitacion, 'Error al cargar'); estado.textContent = 'No se pudieron consultar las habitaciones.'; }
    }
    sincronizar();
  }
  async function cargarCamas() {
    vaciar(cama, habitacion.value ? 'Cargando camas…' : 'Selecciona la habitación');
    estado.textContent = '';
    sincronizar();
    if (!habitacion.value) { cancelar('camas'); return; }
    try {
      const html = await consultar('camas', 'reportes/getCamaDisponible.php', { parametros: {id:habitacion.value}, json:false });
      if (!opciones(cama, html, 'Selecciona una cama')) estado.textContent = 'La habitación no tiene camas disponibles.';
    } catch (error) {
      if (esError(error)) { vaciar(cama, 'Error al cargar'); estado.textContent = 'No se pudieron consultar las camas.'; }
    }
    sincronizar();
  }
  function celda(fila, valor) {
    const td = fila.insertCell();
    td.textContent = valor;
    return td;
  }
  function estadoHabitacion(r) {
    if (r.estado !== 'A') return ['inactiva', 'Inactiva'];
    return Number(r.disponibles) > 0 ? ['disponible', 'Disponible'] : ['completa', 'Sin disponibilidad'];
  }
  function mostrarHabitaciones() {
    const filtro = el('hg-filtro-texto').value.trim().toLowerCase();
    const estadoFiltro = el('hg-filtro-estado').value;
    const tabla = el('hg-habitaciones');
    tabla.replaceChildren();
    let visibles = 0;
    habitaciones.forEach(r => {
      const [clave, etiqueta] = estadoHabitacion(r);
      if (!String(r.nHabitacion).toLowerCase().includes(filtro) || (estadoFiltro && clave !== estadoFiltro)) return;
      visibles++;
      const fila = tabla.insertRow();
      [r.nHabitacion, r.camas, r.ocupadas, r.disponibles].forEach(v => celda(fila, v));
      const insignia = document.createElement('span');
      insignia.className = 'hg-badge hg-' + clave;
      insignia.textContent = etiqueta;
      celda(fila, '').append(insignia);
      const accion = celda(fila, '—');
      if (clave === 'disponible') {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'hg-secondary hg-mini';
        boton.textContent = 'Elegir';
        boton.setAttribute('aria-label', 'Elegir habitación ' + r.nHabitacion);
        boton.onclick = async () => {
          if (![...habitacion.options].some(op => op.value === String(r.idHabitacion))) {
            estado.textContent = 'La habitación ya no está en la lista de asignación. Cambia la selección del hotel para actualizarla.';
            estado.scrollIntoView({block: 'nearest'});
            return;
          }
          habitacion.value = String(r.idHabitacion);
          await cargarCamas();
          (cama.disabled ? habitacion : cama).focus();
        };
        accion.replaceChildren(boton);
      }
    });
    texto('hg-habitaciones-estado', visibles ? visibles + ' de ' + habitaciones.length + ' habitaciones' :
      habitaciones.length ? 'Ninguna habitación coincide con los filtros.' : 'Este hotel no tiene habitaciones registradas.');
  }
  async function censoHabitaciones() {
    cancelar('censoHabitaciones');
    habitaciones = [];
    el('hg-habitaciones').replaceChildren();
    const id = hotel.value;
    texto('hg-habitaciones-hotel', id ? hotel.selectedOptions[0].text : 'Selecciona un hotel en el formulario.');
    texto('hg-habitaciones-estado', id ? 'Cargando habitaciones…' : 'Selecciona un hotel para ver las habitaciones.');
    if (!id) return;
    try {
      habitaciones = await consultar('censoHabitaciones', 'reportes/censoRecepcion.php', {parametros:{seccion:'habitaciones', idHotel:id}});
      mostrarHabitaciones();
    } catch (error) {
      if (esError(error)) texto('hg-habitaciones-estado', 'No se pudo cargar el censo de habitaciones.');
    }
  }
  async function censoGeneral() {
    texto('hg-general-estado', 'Cargando censo general…');
    try {
      const hoteles = await consultar('general', 'reportes/censoRecepcion.php', {parametros:{seccion:'general'}});
      const tabla = el('hg-general');
      tabla.replaceChildren();
      let capacidadTotal = 0, ocupadasTotal = 0, cuposTotal = 0;
      hoteles.forEach(h => {
        const capacidad = Number(h.capacidad), ocupadas = Number(h.ocupadas);
        const cupos = Math.max(0, capacidad - ocupadas);
        capacidadTotal += capacidad;
        ocupadasTotal += ocupadas;
        cuposTotal += cupos;
        const fila = tabla.insertRow();
        const hotelCelda = celda(fila, h.nombreHotel);
        if ([...hotel.options].some(op => op.value === String(h.idHotel))) {
          const boton = document.createElement('button');
          boton.type = 'button';
          boton.className = 'hg-link';
          boton.textContent = h.nombreHotel;
          boton.onclick = () => { hotel.value = String(h.idHotel); cambiarHotel(); };
          hotelCelda.replaceChildren(boton);
        }
        [capacidad, ocupadas, cupos].forEach(v => celda(fila, formato.format(v)));
        const porcentaje = capacidad > 0 ? Math.round(ocupadas / capacidad * 100) : null;
        const indicador = celda(fila, porcentaje === null ? '—' : porcentaje + '%');
        if (porcentaje !== null) {
          const barra = document.createElement('progress');
          barra.max = 100;
          barra.value = Math.min(100, porcentaje);
          barra.setAttribute('aria-label', 'Ocupación de ' + h.nombreHotel);
          indicador.prepend(barra);
        }
      });
      texto('hg-capacidad', formato.format(capacidadTotal));
      texto('hg-ocupadas', formato.format(ocupadasTotal));
      texto('hg-cupos', formato.format(cuposTotal));
      texto('hg-porcentaje', capacidadTotal > 0 ? Math.round(ocupadasTotal / capacidadTotal * 100) + '%' : '—');
      texto('hg-general-estado', hoteles.length ? hoteles.length + ' hoteles · actualizado a las ' + new Date().toLocaleTimeString('es-CL', {timeZone:'America/Santiago'}) : 'No hay hoteles registrados.');
    } catch (error) {
      if (esError(error)) texto('hg-general-estado', 'No se pudo actualizar el censo general.');
    }
  }
  async function buscarPersona(termino) {
    try {
      const personas = await consultar('personas', 'vista/buscar_persona_ajax.php', {parametros:{nombre:termino}, post:true});
      lista.replaceChildren();
      personas.slice(0, 30).forEach(p => {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.textContent = [p.nombreCompleto, p.rutPersona].filter(Boolean).join(' · ');
        boton.onclick = () => {
          nombre.value = boton.textContent;
          persona.value = String(p.idPersona);
          lista.hidden = true;
          texto('hg-busqueda-estado', 'Huésped seleccionado.');
          sincronizar();
          hotel.focus();
        };
        lista.append(boton);
      });
      lista.hidden = lista.children.length === 0;
      texto('hg-busqueda-estado', personas.length ? 'Selecciona un resultado. Puedes usar Tab y Enter.' : 'No se encontraron huéspedes.');
    } catch (error) {
      if (esError(error)) texto('hg-busqueda-estado', 'No se pudo consultar la lista de huéspedes.');
    }
  }
  nombre.addEventListener('input', () => {
    cancelar('personas');
    clearTimeout(temporizador);
    persona.value = '';
    lista.hidden = true;
    lista.replaceChildren();
    sincronizar();
    const termino = nombre.value.trim();
    texto('hg-busqueda-estado', termino.length < 2 ? 'Escribe al menos dos caracteres.' : 'Buscando…');
    if (termino.length >= 2) temporizador = setTimeout(() => buscarPersona(termino), 250);
  });
  nombre.addEventListener('keydown', event => {
    if (event.key === 'ArrowDown' && !lista.hidden) {
      event.preventDefault();
      lista.querySelector('button')?.focus();
    }
  });
  root.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !lista.hidden) { lista.hidden = true; nombre.focus(); }
  });
  root.addEventListener('focusout', event => {
    if (!el('nombre').parentElement.contains(event.relatedTarget) && el('nombre').parentElement.contains(event.target)) lista.hidden = true;
  });
  function cambiarHotel() {
    el('hg-filtro-texto').value = '';
    el('hg-filtro-estado').value = '';
    cargarHabitaciones();
    censoHabitaciones();
  }
  hotel.addEventListener('change', cambiarHotel);
  habitacion.addEventListener('change', cargarCamas);
  [cama, desde, hasta].forEach(campo => campo.addEventListener('change', sincronizar));
  el('hg-filtro-texto').addEventListener('input', () => { if (habitaciones.length) mostrarHabitaciones(); });
  el('hg-filtro-estado').addEventListener('change', () => { if (habitaciones.length) mostrarHabitaciones(); });
  el('hg-actualizar').addEventListener('click', () => { censoGeneral(); censoHabitaciones(); });
  el('form1').addEventListener('submit', event => {
    sincronizar();
    if (guardar.disabled || !el('form1').reportValidity()) { event.preventDefault(); return; }
    guardar.disabled = true;
    guardar.textContent = 'Registrando…';
  });
  window.addEventListener('pageshow', () => { guardar.textContent = 'Registrar hospedaje'; sincronizar(); });
  sincronizar();
  censoGeneral();
  if (hotel.value) cambiarHotel();
})();
