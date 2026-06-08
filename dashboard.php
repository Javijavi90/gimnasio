<?php
/**
 * IronLab GymApp — Dashboard principal
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/php/config.php';
requireLogin();

$gymNombre = GYM_NAME;
$db = getDBConnection();
if ($db) {
    $gymNombre = getConfig($db, 'gym_nombre', GYM_NAME);
}
$usuario = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Admin';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($gymNombre); ?> — Panel de Administración</title>
<link rel="stylesheet" href="css/dashboard.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/dark.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
</head>
<body>
<div class="gym-wrapper">

<!-- ===== SIDEBAR ===== -->
<aside class="gym-sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">🏋️</div>
    <div>
      <div class="logo-text"><?php echo htmlspecialchars($gymNombre); ?></div>
      <div class="logo-sub">Panel de Administración</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section">Principal</div>
    <button class="nav-item active" data-view="home" id="nav-home">
      <span class="nav-icon">📊</span> Inicio
    </button>

    <div class="nav-section">Gestión</div>
    <button class="nav-item" data-view="socios" id="nav-socios">
      <span class="nav-icon">👥</span> Socios
    </button>
    <button class="nav-item" data-view="clases" id="nav-clases">
      <span class="nav-icon">🏃</span> Clases
    </button>
    <button class="nav-item" data-view="inscripciones" id="nav-inscripciones">
      <span class="nav-icon">📅</span> Inscripciones
    </button>

    <div class="nav-section">Análisis</div>
    <button class="nav-item" data-view="reportes" id="nav-reportes">
      <span class="nav-icon">📈</span> Reportes
    </button>

    <div class="nav-section">Sistema</div>
    <button class="nav-item" data-view="configuracion" id="nav-configuracion">
      <span class="nav-icon">⚙️</span> Configuración
    </button>
  </nav>

  <div class="sidebar-footer">
    <button class="nav-item" onclick="cerrarSesion()">
      <span class="nav-icon">🚪</span> Cerrar sesión
    </button>
  </div>
</aside>

<!-- ===== MAIN ===== -->
<div class="gym-main">
  <header class="gym-topbar">
    <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
    <div class="topbar-title" id="topbar-title">Inicio</div>
    <div class="topbar-user">
      <div class="user-avatar"><?php echo strtoupper(substr($usuario,0,1)); ?></div>
      <span style="font-size:14px;color:var(--text-muted)"><?php echo htmlspecialchars($usuario); ?></span>
    </div>
  </header>

  <main class="gym-content">

    <!-- ===================================================
         VIEW: HOME
    ==================================================== -->
    <div class="gym-view active" id="view-home">
      <div class="page-header">
        <div>
          <h1>Dashboard IronLab 🔥</h1>
          <p id="fecha-hoy"></p>
        </div>
      </div>

      <div class="metrics-grid" id="metrics-container">
        <div class="metric-card green">
          <div class="metric-icon">👥</div>
          <div class="metric-val" id="m-socios">—</div>
          <div class="metric-label">Socios activos</div>
        </div>
        <div class="metric-card blue">
          <div class="metric-icon">📅</div>
          <div class="metric-val" id="m-inscritos">—</div>
          <div class="metric-label">Inscritos hoy</div>
        </div>
        <div class="metric-card">
          <div class="metric-icon">✅</div>
          <div class="metric-val" id="m-confirmados">—</div>
          <div class="metric-label">Confirmados hoy</div>
        </div>
        <div class="metric-card yellow">
          <div class="metric-icon">❌</div>
          <div class="metric-val" id="m-cancelados">—</div>
          <div class="metric-label">Cancelados hoy</div>
        </div>
        <div class="metric-card orange">
          <div class="metric-icon">⏳</div>
          <div class="metric-val" id="m-espera">—</div>
          <div class="metric-label">En espera de confirmación</div>
        </div>
        <div class="metric-card red">
          <div class="metric-icon">⚠️</div>
          <div class="metric-val" id="m-vencidos">—</div>
          <div class="metric-label">Membresías vencidas</div>
        </div>
        <div class="metric-card">
          <div class="metric-icon">🆕</div>
          <div class="metric-val" id="m-nuevos">—</div>
          <div class="metric-label">Nuevos este mes</div>
        </div>
      </div>

      <!-- Membresías por vencer -->
      <div class="table-wrapper">
        <div class="table-header">
          <h3>⚠️ Membresías próximas a vencer (7 días)</h3>
        </div>
        <table>
          <thead><tr><th>Socio</th><th>Plan</th><th>Teléfono</th><th>Vence</th></tr></thead>
          <tbody id="tabla-vencer"><tr class="empty-row"><td colspan="4">Cargando...</td></tr></tbody>
        </table>
      </div>
    </div>

    <!-- ===================================================
         VIEW: SOCIOS
    ==================================================== -->
    <div class="gym-view" id="view-socios">
      <div class="page-header">
        <div><h1>👥 Socios</h1><p>Gestión de miembros del gimnasio</p></div>
        <button class="btn btn-primary" onclick="abrirModalSocio()">+ Nuevo socio</button>
      </div>

      <div class="table-wrapper">
        <div class="table-header">
          <div class="filter-bar">
            <div class="search-wrap">
              <span class="search-icon">🔍</span>
              <input type="text" id="buscar-socio" class="form-control" placeholder="Buscar por nombre, cédula, teléfono...">
            </div>
            <select id="filtro-plan" class="filter-select">
              <option value="">Todos los planes</option>
              <option value="bronce">🥉 Bronce</option>
              <option value="plata">🥈 Plata</option>
              <option value="oro">🥇 Oro</option>
            </select>
            <select id="filtro-estado-socio" class="filter-select">
              <option value="">Todos los estados</option>
              <option value="activo">Activo</option>
              <option value="inactivo">Inactivo</option>
            </select>
          </div>
        </div>
        <div style="overflow-x:auto">
        <table>
          <thead><tr><th>Nombre</th><th>Cédula</th><th>Teléfono</th><th>Plan</th><th>Vencimiento</th><th>Estado</th><th>Acciones</th></tr></thead>
          <tbody id="tabla-socios"><tr class="empty-row"><td colspan="7">Cargando socios...</td></tr></tbody>
        </table>
        </div>
      </div>
    </div>

    <!-- ===================================================
         VIEW: CLASES
    ==================================================== -->
    <div class="gym-view" id="view-clases">
      <div class="page-header">
        <div><h1>🏃 Clases</h1><p>Catálogo de clases del gimnasio</p></div>
        <button class="btn btn-primary" onclick="abrirModalClase()">+ Nueva clase</button>
      </div>
      <div class="table-wrapper">
        <div style="overflow-x:auto">
        <table>
          <thead><tr><th>Nombre</th><th>Tipo</th><th>Instructor</th><th>Horario</th><th>Días</th><th>Cupo</th><th>Estado</th><th>Acciones</th></tr></thead>
          <tbody id="tabla-clases"><tr class="empty-row"><td colspan="8">Cargando clases...</td></tr></tbody>
        </table>
        </div>
      </div>
    </div>

    <!-- ===================================================
         VIEW: INSCRIPCIONES
    ==================================================== -->
    <div class="gym-view" id="view-inscripciones">
      <div class="page-header">
        <div><h1>📅 Inscripciones</h1><p>Gestión diaria de asistencias</p></div>
        <button class="btn btn-primary" onclick="abrirModalInscripcion()">+ Inscribir socio</button>
      </div>

      <div class="filter-bar" style="margin-bottom:20px">
        <input type="date" id="fecha-inscripciones" class="form-control" style="max-width:180px">
        <button class="btn btn-secondary" onclick="cargarInscripciones()">Actualizar</button>
      </div>

      <!-- Cards de clases del día -->
      <div class="clase-cards" id="clase-cards-dia"></div>

      <!-- Cards de clases del día -->
      <div class="clase-cards" id="clase-cards-dia"></div>
    </div>

    <!-- ===================================================
         VIEW: REPORTES
    ==================================================== -->
  <div id="view-reportes" class="gym-view">
    <div class="card" style="margin-bottom:20px; padding:20px;">
      <div id="rep-filtros-cabecera" style="display:flex; flex-wrap:wrap; gap:20px; align-items:flex-end;">
        <!-- Aquí se inyectarán los selectores y buscadores desde JS -->
      </div>
      <div style="margin-top:15px;">
        <button class="btn btn-primary" onclick="generarReporte()" style="height:42px;">🔍 Generar</button>
      </div>
    </div>

    <!-- Resultados -->
    <div id="rep-resultados-container">
      <div class="card" style="text-align:center; padding:40px; color:var(--text-dim)">
        <div style="font-size:40px; margin-bottom:15px;">📊</div>
        <p>Selecciona los filtros y pulsa "Generar" para ver los datos.</p>
      </div>
    </div>
  </div>

    <!-- ===================================================
         VIEW: CONFIGURACIÓN
    ==================================================== -->
    <div class="gym-view" id="view-configuracion">
      <div class="page-header">
        <div><h1>⚙️ Configuración</h1><p>Ajustes globales del sistema</p></div>
      </div>

      <div class="config-section">
        <h3>🏢 Datos del gimnasio</h3>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Nombre del gimnasio</label>
            <input type="text" id="cfg-nombre" class="form-control" placeholder="IronLab">
          </div>
          <div class="form-group">
            <label class="form-label">Teléfono de contacto</label>
            <input type="text" id="cfg-telefono" class="form-control" placeholder="+56 9 XXXX XXXX">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Dirección</label>
          <input type="text" id="cfg-direccion" class="form-control" placeholder="Av. Ejemplo 123, Ciudad">
        </div>
      </div>

      <div class="config-section">
        <h3>📲 Recordatorios WhatsApp</h3>
        <div class="form-group">
          <label class="form-label">Estado de recordatorios automáticos</label>
          <div style="display:flex;align-items:center;gap:12px;margin-top:4px">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
              <input type="radio" name="rec-activo" id="rec-activo-si" value="1"> Activados
            </label>
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
              <input type="radio" name="rec-activo" id="rec-activo-no" value="0"> Desactivados
            </label>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Enviar recordatorio X horas antes de la clase</label>
          <p class="form-hint">Selecciona una o varias opciones. Se enviará un mensaje por cada opción seleccionada.</p>
          <div class="horas-grid" style="margin-top:10px">
            <?php
            $opcionesHoras = array(1=>1,2=>2,4=>4,6=>6,12=>12,24=>24);
            foreach ($opcionesHoras as $h) {
                echo '<input type="checkbox" class="hora-chip" id="horas-'.$h.'" name="horas_antes[]" value="'.$h.'">';
                echo '<label class="hora-chip-label" for="horas-'.$h.'">'.$h.'h</label>';
            }
            ?>
          </div>
        </div>

        <div style="background:var(--bg-base);border:1px solid var(--border);border-radius:var(--radius-sm);padding:14px;margin-bottom:16px">
          <p style="font-size:13px;color:var(--text-muted)">
            💡 <strong style="color:var(--text)">Cómo funciona:</strong> Cuando inscribes a un socio, el sistema programa automáticamente los recordatorios. El cron ejecuta cada 5 minutos y envía el mensaje a tiempo.
            <br>Ejemplo: Si seleccionas <strong>24h</strong> y <strong>2h</strong>, el socio recibirá 2 mensajes: uno el día anterior y otro 2 horas antes.
          </p>
        </div>
      </div>

      <div style="display:flex;justify-content:flex-end">
        <button class="btn btn-primary" onclick="guardarConfiguracion()">💾 Guardar configuración</button>
      </div>
    </div>

  </main>
</div><!-- .gym-main -->
</div><!-- .gym-wrapper -->

<!-- ===================================================
     MODAL: SOCIO
==================================================== -->
<div class="modal-overlay" id="modal-socio">
  <div class="modal">
    <div class="modal-header">
      <h2 id="modal-socio-titulo">Nuevo Socio</h2>
      <button class="modal-close" onclick="cerrarModal('modal-socio')">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="socio-id">
      <div class="form-row">
        <div class="form-group"><label class="form-label">Nombre *</label><input type="text" id="socio-nombre" class="form-control" placeholder="Juan"></div>
        <div class="form-group"><label class="form-label">Apellido *</label><input type="text" id="socio-apellido" class="form-control" placeholder="Pérez"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Teléfono * <span style="color:var(--text-muted);font-size:11px">(con código de país)</span></label><input type="text" id="socio-telefono" class="form-control" placeholder="56912345678"></div>
        <div class="form-group"><label class="form-label">Cédula / RUT</label><input type="text" id="socio-cedula" class="form-control" placeholder="12.345.678-9"></div>
      </div>
      <div class="form-group"><label class="form-label">Correo electrónico</label><input type="email" id="socio-correo" class="form-control" placeholder="socio@correo.com"></div>
      <div class="form-group">
        <label class="form-label">Plan *</label>
        <select id="socio-plan" class="form-control">
          <option value="bronce">🥉 Bronce — Mañana (06:00–11:59)</option>
          <option value="plata">🥈 Plata — Tarde (12:00–17:59)</option>
          <option value="oro">🥇 Oro — Todo el día (06:00–22:00)</option>
        </select>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Fecha de inicio</label><input type="date" id="socio-fecha-inicio" class="form-control"></div>
        <div class="form-group"><label class="form-label">Fecha de vencimiento</label><input type="date" id="socio-fecha-vencimiento" class="form-control"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Fecha de pago</label><input type="date" id="socio-fecha-pago" class="form-control"></div>
        <div class="form-group" id="socio-estado-group" style="display:none">
          <label class="form-label">Estado</label>
          <select id="socio-estado" class="form-control"><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Notas (opcional)</label><textarea id="socio-notas" class="form-control" rows="2" placeholder="Observaciones del socio..."></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="cerrarModal('modal-socio')">Cancelar</button>
      <button class="btn btn-primary" onclick="guardarSocio()">💾 Guardar</button>
    </div>
  </div>
</div>

<!-- ===================================================
     MODAL: CLASE
==================================================== -->
<div class="modal-overlay" id="modal-clase">
  <div class="modal">
    <div class="modal-header">
      <h2 id="modal-clase-titulo">Nueva Clase</h2>
      <button class="modal-close" onclick="cerrarModal('modal-clase')">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="clase-id">
      <div class="form-row">
        <div class="form-group"><label class="form-label">Nombre de la clase *</label><input type="text" id="clase-nombre" class="form-control" placeholder="Spinning Mañana"></div>
        <div class="form-group"><label class="form-label">Tipo</label><input type="text" id="clase-tipo" class="form-control" placeholder="spinning, yoga, crossfit..."></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Instructor</label><input type="text" id="clase-instructor" class="form-control" placeholder="Nombre del instructor"></div>
        <div class="form-group"><label class="form-label">Cupo máximo *</label><input type="number" id="clase-cupo" class="form-control" value="20" min="1"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Hora inicio *</label><input type="time" id="clase-hora-inicio" class="form-control"></div>
        <div class="form-group"><label class="form-label">Hora fin *</label><input type="time" id="clase-hora-fin" class="form-control"></div>
      </div>
      <div class="form-group">
        <label class="form-label">Días de la semana *</label>
        <div class="days-group">
          <?php
          $dias = array('lunes'=>'Lu','martes'=>'Ma','miercoles'=>'Mi','jueves'=>'Ju','viernes'=>'Vi','sabado'=>'Sa','domingo'=>'Do');
          foreach ($dias as $val => $lbl) {
              echo '<input type="checkbox" class="day-check" id="dia-'.$val.'" name="dias[]" value="'.$val.'">';
              echo '<label class="day-label" for="dia-'.$val.'">'.$lbl.'</label>';
          }
          ?>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Descripción</label><textarea id="clase-descripcion" class="form-control" rows="2" placeholder="Breve descripción de la clase..."></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="cerrarModal('modal-clase')">Cancelar</button>
      <button class="btn btn-primary" onclick="guardarClase()">💾 Guardar</button>
    </div>
  </div>
</div>

<!-- ===================================================
     MODAL: INSCRIPCIÓN
==================================================== -->
<div class="modal-overlay" id="modal-inscripcion">
  <div class="modal">
    <div class="modal-header">
      <h2 id="modal-inscripcion-titulo">Inscribir Socio a Clase</h2>
      <button class="modal-close" onclick="cerrarModal('modal-inscripcion')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">Socios a inscribir *</label>
        <div class="search-wrap" id="insc-search-container">
          <span class="search-icon">🔍</span>
          <input type="text" id="insc-socio-search" class="form-control" placeholder="Buscar y añadir socios...">
        </div>
        <div id="insc-socio-results" style="margin-top:6px"></div>
        
        <!-- Lista de socios seleccionados -->
        <div id="insc-lista-seleccionados" style="display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; min-height:30px; padding:10px; border:1px dashed var(--border); border-radius:var(--radius-sm)">
          <p style="font-size:12px; color:var(--text-dim); width:100%">Ningún socio seleccionado...</p>
        </div>
      </div>
      <input type="hidden" id="insc-socio-id"> <!-- Se mantendrá por compatibilidad pero usaremos una lista -->
      <div class="form-group">
        <label class="form-label">Selecciona las Clases *</label>
        <div id="insc-clases-container" style="max-height: 250px; overflow-y: auto; background: var(--bg-base); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 5px;">
          <!-- Las clases se cargarán aquí como tarjetas con checkbox -->
          <div style="padding: 20px; text-align: center; color: var(--text-dim);">Cargando clases disponibles...</div>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Desde *</label>
          <input type="date" id="insc-fecha" class="form-control">
        </div>
        <div class="form-group" id="group-fecha-fin">
          <label class="form-label">Hasta el (Vencimiento) *</label>
          <input type="date" id="insc-fecha-fin" class="form-control">
        </div>
      </div>
      <div id="insc-cupo-info" style="font-size:13px;color:var(--text-muted);margin-top:6px"></div>
      <div id="insc-plan-warn" style="font-size:13px;color:var(--accent2);margin-top:6px;display:none"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="cerrarModal('modal-inscripcion')">Cancelar</button>
      <button class="btn btn-primary" onclick="guardarInscripcion()">✅ Inscribir</button>
    </div>
  </div>
</div>

<!-- ===================================================
     MODAL: DETALLE DE CLASE
==================================================== -->
<div class="modal-overlay" id="modal-detalle-clase">
  <div class="modal" style="max-width: 800px;">
    <div class="modal-header">
      <h2 id="detalle-clase-titulo">Detalle de la Clase</h2>
      <div style="display:flex;gap:10px;align-items:center">
        <button class="btn btn-primary btn-sm" onclick="inscribirDesdeDetalle()">+ Inscribir</button>
        <button class="modal-close" onclick="cerrarModal('modal-detalle-clase')">✕</button>
      </div>
    </div>
    <div class="modal-body" style="padding: 0;">
      <div style="overflow-x:auto">
        <table style="width: 100%;">
          <thead>
            <tr>
              <th>Socio</th>
              <th>Plan</th>
              <th>Teléfono</th>
              <th>Estado</th>
              <th>WhatsApp</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody id="tabla-detalle-clase"></tbody>
        </table>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-secondary" onclick="cerrarModal('modal-detalle-clase')">Cerrar</button>
    </div>
  </div>
</div>

<!-- Toast container -->
<div id="toast-container"></div>

<!-- ===================================================
     MODAL: RESULTADOS DE INSCRIPCIÓN
==================================================== -->
<div class="modal-overlay" id="modal-resultados">
  <div class="modal" style="max-width: 450px;">
    <div class="modal-header">
      <h2 id="modal-resultados-titulo">Resultados del Proceso</h2>
      <button class="modal-close" onclick="cerrarModal('modal-resultados')">✕</button>
    </div>
    <div class="modal-body">
      <div id="lista-resultados-operacion" style="display: flex; flex-direction: column; gap: 10px;">
        <!-- Resultados aquí -->
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-primary" onclick="cerrarModal('modal-resultados')">Entendido</button>
    </div>
  </div>
</div>

<script src="js/dashboard.js?v=<?php echo time(); ?>"></script>
</body>
</html>
