<?php
$usuario = $_SESSION['usuarioInventario'] ?? null;
$nivel = $usuario->nivel ?? '';
$cliente = (int)($usuario->id_user ?? 0);
if ($nivel === 'U') include_once 'menu_principal/vista/Menu_Usuarios.php';
if ($nivel === 'F') include_once 'menu_principal/vista/Menu_Fiscalizador.php';
$asignados = [44=>1, 45=>2, 46=>3, 47=>4, 48=>5];
$hotelAsignado = $asignados[$cliente] ?? null;
$esc = static function ($valor) { return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Santiago')))->format('Y-m-d');
$cancelar = $nivel === 'F' ? 'menu_fiscalizador' : 'menu_usuarios';
?>
<link rel="stylesheet" href="hospedaje/css/recepcion.css">
<div class="hg-recepcion" id="hg-recepcion">
  <header class="hg-header">
    <div><small>RECEPCIÓN · HOTEL GRAN VÍA</small><h1>Registro de hospedaje</h1></div>
    <button type="button" class="hg-secondary" id="hg-actualizar">Actualizar censos</button>
  </header>
  <div class="hg-kpis" aria-label="Resumen general">
    <div><span>Capacidad declarada</span><strong id="hg-capacidad">—</strong></div>
    <div><span>Camas ocupadas</span><strong id="hg-ocupadas">—</strong></div>
    <div><span>Cupos según capacidad</span><strong id="hg-cupos">—</strong></div>
    <div><span>Ocupación general</span><strong id="hg-porcentaje">—</strong></div>
  </div>
  <?php if (isset($_GET['repetido'])): ?>
    <p class="hg-alert" role="alert">La persona ya tiene un hospedaje activo.</p>
  <?php endif; ?>
  <div class="hg-grid">
    <section class="hg-card" aria-labelledby="hg-form-title">
      <div class="hg-card-head"><h2 id="hg-form-title">Nuevo hospedaje</h2><p>Selecciona una persona y asigna su cama.</p></div>
      <form id="form1" method="post" action="?c=hospedaje&amp;a=GuardarNombre" autocomplete="off">
        <input type="hidden" name="idHospedaje" id="idHospedaje" value="<?= $esc($vte->idHospedaje ?? '') ?>">
        <input type="hidden" name="estado" id="estado" value="A">
        <input type="hidden" name="idPersona" id="idPersona">
        <div class="hg-field hg-persona">
          <label for="nombre">Huésped</label>
          <input id="nombre" name="nombre" required placeholder="RUT, nombre o apellido" aria-describedby="hg-busqueda-estado">
          <small id="hg-busqueda-estado" aria-live="polite">Escribe al menos dos caracteres.</small>
          <div id="nombresListContainer" class="hg-results" hidden></div>
        </div>
        <div class="hg-field"><label for="idHotel">Hotel</label>
          <select id="idHotel" name="idHotel" required>
            <option value="">Selecciona un hotel</option>
            <?php if ($hotelAsignado !== null): ?>
              <option selected value="<?= $hotelAsignado ?>">H<?= $hotelAsignado ?></option>
            <?php elseif ($nivel === 'U'): foreach ($this->model->ListarHotel() as $hotel): ?>
              <option value="<?= $esc($hotel->idHotel) ?>"><?= $esc($hotel->nombreHotel) ?></option>
            <?php endforeach; endif; ?>
          </select>
        </div>
        <div class="hg-pair">
          <div class="hg-field"><label for="idHabitacion">Habitación</label><select id="idHabitacion" name="idHabitacion" required disabled><option value="">Selecciona el hotel</option></select></div>
          <div class="hg-field"><label for="idCama">Cama</label><select id="idCama" name="idCama" required disabled><option value="">Selecciona la habitación</option></select></div>
        </div>
        <div class="hg-field"><label for="tipoHabitacion">Tipo de habitación</label><select id="tipoHabitacion" name="tipoHabitacion"><option value="D">Doble</option><option value="S">Simple</option></select></div>
        <div class="hg-pair">
          <div class="hg-field"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="<?= $hoy ?>" min="<?= $hoy ?>" required></div>
          <div class="hg-field"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="<?= $hoy ?>" min="<?= $hoy ?>" required></div>
        </div>
        <p class="hg-message" id="hg-form-estado" aria-live="polite"></p>
        <div class="hg-actions"><a class="hg-secondary" href="?c=menu_principal&amp;a=<?= $cancelar ?>">Cancelar</a><button class="hg-primary" id="Hospedar" type="submit" disabled>Registrar hospedaje</button></div>
      </form>
    </section>
    <div class="hg-censos">
      <section class="hg-card" aria-labelledby="hg-general-title">
        <div class="hg-card-head"><h2 id="hg-general-title">Censo general</h2><p>Capacidad declarada y ocupación por hotel.</p></div>
        <div class="hg-table-box"><table aria-label="Censo general"><thead><tr><th>Hotel</th><th>Capacidad</th><th>Ocupadas</th><th>Cupos</th><th>Ocupación</th></tr></thead><tbody id="hg-general"></tbody></table></div>
        <p class="hg-message" id="hg-general-estado" role="status">Cargando censo general…</p>
      </section>
      <section class="hg-card" aria-labelledby="hg-hab-title">
        <div class="hg-card-head"><h2 id="hg-hab-title">Censo de habitaciones</h2><p id="hg-habitaciones-hotel">Selecciona un hotel en el formulario.</p></div>
        <div class="hg-filtros">
          <label>Buscar habitación<input type="search" id="hg-filtro-texto" placeholder="Número de habitación"></label>
          <label>Estado<select id="hg-filtro-estado"><option value="">Todas</option><option value="disponible">Con camas disponibles</option><option value="completa">Sin camas disponibles</option><option value="inactiva">Inactivas</option></select></label>
        </div>
        <div class="hg-table-box"><table aria-label="Censo de habitaciones"><thead><tr><th>Habitación</th><th>Camas</th><th>Ocupadas</th><th>Disponibles</th><th>Estado</th><th>Asignar</th></tr></thead><tbody id="hg-habitaciones"></tbody></table></div>
        <p class="hg-message" id="hg-habitaciones-estado" role="status">Selecciona un hotel para ver las habitaciones.</p>
      </section>
    </div>
  </div>
</div>
<script src="hospedaje/js/recepcion.js" defer></script>
