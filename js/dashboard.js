// IronLab GymApp — Dashboard JS
var BASE = '';
var sociosCache = [];
var reporteDatosCache = [];
var reporteSocioCache = null;
var reporteOrdenDesc = true;

// ── Navegación ────────────────────────────────────────────
function navTo(view) {
  document.querySelectorAll('.gym-view').forEach(function(el){ el.classList.remove('active'); });
  document.querySelectorAll('.nav-item').forEach(function(el){ el.classList.remove('active'); });
  var v = document.getElementById('view-' + view);
  if (v) v.classList.add('active');
  var n = document.getElementById('nav-' + view);
  if (n) n.classList.add('active');
  var titles = {home:'Inicio',socios:'Socios',clases:'Clases',inscripciones:'Inscripciones',reportes:'Reportes',configuracion:'Configuración'};
  document.getElementById('topbar-title').textContent = titles[view] || '';
  if (view==='home') cargarHome();
  if (view==='socios') cargarSocios();
  if (view==='clases') cargarClases();
  if (view==='inscripciones') cargarInscripciones();
  if (view==='reportes') {
    // Asegurar que tenemos datos frescos para los buscadores de reportes
    api('php/gym/socios.php?action=listar', null, function(r){ if(r.success) sociosCache = r.socios||[]; });
    api('php/gym/clases.php?action=listar', null, function(r){ if(r.success) clasesCacheParaInscripcion = r.clases||[]; });
    iniciarReportes();
  }
  if (view==='configuracion') cargarConfiguracion();
}

document.querySelectorAll('.nav-item[data-view]').forEach(function(btn){
  btn.addEventListener('click', function(){ navTo(this.dataset.view); });
});

function toggleSidebar(){ document.getElementById('sidebar').classList.toggle('open'); }
function cerrarSesion(){ window.location.href='php/auth/logout.php'; }

// ── Toast ──────────────────────────────────────────────────
function toast(msg, type) {
  type = type || 'info';
  var t = document.createElement('div');
  t.className = 'toast ' + type;
  t.textContent = msg;
  document.getElementById('toast-container').appendChild(t);
  setTimeout(function(){ if (t.parentNode) t.parentNode.removeChild(t); }, 3500);
}

// ── Modal ──────────────────────────────────────────────────
function abrirModal(id){ document.getElementById(id).classList.add('open'); }
function cerrarModal(id){ document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(function(overlay){
  overlay.addEventListener('click', function(e){ if (e.target===this) cerrarModal(this.id); });
});

// ── API helper ─────────────────────────────────────────────
function api(url, data, cb) {
  var opts = { method: data ? 'POST' : 'GET', headers: { 'X-Requested-With': 'XMLHttpRequest' } };
  if (data) {
    var fd = new FormData();
    Object.keys(data).forEach(function(k){ fd.append(k, data[k]); });
    opts.body = fd;
  }
  fetch(url, opts).then(function(r){ return r.json(); }).then(cb).catch(function(e){ toast('Error de red: ' + e, 'error'); });
}

// ── HOME ───────────────────────────────────────────────────
function cargarHome(retryCount) {
  retryCount = retryCount || 0;
  var hoy = new Date(); var dias = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
  var meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
  var fechaEl = document.getElementById('fecha-hoy');
  if (fechaEl) fechaEl.textContent = dias[hoy.getDay()] + ', ' + hoy.getDate() + ' de ' + meses[hoy.getMonth()] + ' de ' + hoy.getFullYear();

  api('php/gym/reportes.php?action=resumen_general', null, function(r) {
    if (r.success) {
      if (document.getElementById('m-socios')) document.getElementById('m-socios').textContent = r.socios_activos;
      if (document.getElementById('m-inscritos')) document.getElementById('m-inscritos').textContent = r.inscritos_hoy;
      if (document.getElementById('m-confirmados')) document.getElementById('m-confirmados').textContent = r.confirmados_hoy;
      if (document.getElementById('m-cancelados')) document.getElementById('m-cancelados').textContent = r.cancelados_hoy;
      if (document.getElementById('m-espera')) document.getElementById('m-espera').textContent = r.espera_hoy;
      if (document.getElementById('m-vencidos')) document.getElementById('m-vencidos').textContent = r.membresias_vencidas;
      if (document.getElementById('m-nuevos')) document.getElementById('m-nuevos').textContent = r.nuevos_mes;
    } else {
      if (retryCount < 3) setTimeout(function(){ cargarHome(retryCount + 1); }, 1000);
    }
  });

  api('php/gym/reportes.php?action=por_vencer', null, function(r) {
    var tb = document.getElementById('tabla-vencer');
    if (!tb) return;
    if (!r.success || !r.socios || !r.socios.length) { tb.innerHTML = '<tr class="empty-row"><td colspan="4">Sin vencimientos próximos</td></tr>'; return; }
    tb.innerHTML = r.socios.map(function(s){ return '<tr><td><strong>' + s.nombre + ' ' + s.apellido + '</strong></td><td><span class="badge badge-' + s.plan + '">' + s.plan + '</span></td><td>' + s.telefono + '</td><td style="color:var(--accent2)">' + s.fecha_vencimiento + '</td></tr>'; }).join('');
  });
}

// ── SOCIOS ─────────────────────────────────────────────────
function cargarSocios() {
  var q = document.getElementById('buscar-socio').value;
  var plan = document.getElementById('filtro-plan').value;
  var estado = document.getElementById('filtro-estado-socio').value;
  api('php/gym/socios.php?action=listar&q=' + encodeURIComponent(q) + '&plan=' + plan + '&estado=' + estado, null, function(r) {
    sociosCache = r.socios || [];
    var tb = document.getElementById('tabla-socios');
    if (!r.success || !sociosCache.length) { tb.innerHTML = '<tr class="empty-row"><td colspan="7">No se encontraron socios</td></tr>'; return; }
    tb.innerHTML = sociosCache.map(function(s){
      return '<tr><td><strong>' + s.nombre + ' ' + s.apellido + '</strong><br><small style="color:var(--text-muted)">' + (s.correo||'') + '</small></td><td>' + (s.cedula||'—') + '</td><td>' + s.telefono + '</td><td><span class="badge badge-' + s.plan + '">' + s.plan.charAt(0).toUpperCase() + s.plan.slice(1) + '</span></td><td>' + s.fecha_vencimiento + '</td><td><span class="badge badge-' + s.estado + '">' + s.estado + '</span></td>'
        + '<td><button class="btn btn-secondary btn-sm" onclick="editarSocio(' + s.id + ')" title="Editar">✏️</button> '
        + '<button class="btn btn-primary btn-sm" onclick="abrirModalInscripcion(null, ' + s.id + ', \'' + (s.nombre + ' ' + s.apellido).replace(/'/g, "\\'") + '\')" title="Inscribir en clase">📅</button> '
        + '<button class="btn btn-sm ' + (s.estado==='activo' ? 'btn-danger' : 'btn-success') + '" onclick="toggleSocio(' + s.id + ',\'' + s.estado + '\')" title="' + (s.estado==='activo' ? 'Desactivar' : 'Activar') + '">' + (s.estado==='activo' ? '🚫' : '✅') + '</button></td></tr>';
    }).join('');
  });
}

['buscar-socio','filtro-plan','filtro-estado-socio'].forEach(function(id){
  var el = document.getElementById(id);
  if(el) {
    el.addEventListener('input', cargarSocios);
    el.addEventListener('change', cargarSocios);
  }
});

function abrirModalSocio() {
  document.getElementById('modal-socio-titulo').textContent = 'Nuevo Socio';
  document.getElementById('socio-id').value = '';
  document.getElementById('socio-nombre').value = '';
  document.getElementById('socio-apellido').value = '';
  document.getElementById('socio-telefono').value = '';
  document.getElementById('socio-cedula').value = '';
  document.getElementById('socio-correo').value = '';
  document.getElementById('socio-plan').value = 'bronce';
  var hoy = new Date().toISOString().slice(0,10);
  var venc = new Date(Date.now() + 30*86400000).toISOString().slice(0,10);
  document.getElementById('socio-fecha-inicio').value = hoy;
  document.getElementById('socio-fecha-vencimiento').value = venc;
  document.getElementById('socio-fecha-pago').value = hoy;
  document.getElementById('socio-notas').value = '';
  document.getElementById('socio-estado-group').style.display = 'none';
  abrirModal('modal-socio');
}

function editarSocio(id) {
  api('php/gym/socios.php?action=obtener&id=' + id, null, function(r) {
    if (!r.success) { toast(r.message, 'error'); return; }
    var s = r.socio;
    document.getElementById('modal-socio-titulo').textContent = 'Editar Socio';
    document.getElementById('socio-id').value = s.id;
    document.getElementById('socio-nombre').value = s.nombre;
    document.getElementById('socio-apellido').value = s.apellido;
    document.getElementById('socio-telefono').value = s.telefono;
    document.getElementById('socio-cedula').value = s.cedula||'';
    document.getElementById('socio-correo').value = s.correo||'';
    document.getElementById('socio-plan').value = s.plan;
    document.getElementById('socio-fecha-inicio').value = s.fecha_inicio;
    document.getElementById('socio-fecha-vencimiento').value = s.fecha_vencimiento;
    document.getElementById('socio-fecha-pago').value = s.fecha_pago||'';
    document.getElementById('socio-notas').value = s.notas||'';
    document.getElementById('socio-estado').value = s.estado;
    document.getElementById('socio-estado-group').style.display = 'block';
    abrirModal('modal-socio');
  });
}

function guardarSocio() {
  var id = document.getElementById('socio-id').value;
  var data = {
    action: id ? 'editar' : 'crear', id: id,
    nombre: document.getElementById('socio-nombre').value,
    apellido: document.getElementById('socio-apellido').value,
    telefono: document.getElementById('socio-telefono').value,
    cedula: document.getElementById('socio-cedula').value,
    correo: document.getElementById('socio-correo').value,
    plan: document.getElementById('socio-plan').value,
    fecha_inicio: document.getElementById('socio-fecha-inicio').value,
    fecha_vencimiento: document.getElementById('socio-fecha-vencimiento').value,
    fecha_pago: document.getElementById('socio-fecha-pago').value,
    estado: document.getElementById('socio-estado').value || 'activo',
    notas: document.getElementById('socio-notas').value
  };
  api('php/gym/socios.php', data, function(r) {
    toast(r.message, r.success ? 'success' : 'error');
    if (r.success) { cerrarModal('modal-socio'); cargarSocios(); }
  });
}

function toggleSocio(id, estadoActual) {
  var nuevo = estadoActual === 'activo' ? 'inactivo' : 'activo';
  if (!confirm('¿Confirma ' + (nuevo==='activo'?'activar':'desactivar') + ' este socio?')) return;
  api('php/gym/socios.php', { action:'cambiar_estado', id:id, estado:nuevo }, function(r) {
    toast(r.message, r.success ? 'success' : 'error');
    if (r.success) cargarSocios();
  });
}

// ── CLASES ─────────────────────────────────────────────────
function cargarClases() {
  api('php/gym/clases.php?action=listar', null, function(r) {
    var tb = document.getElementById('tabla-clases');
    if (!r.success || !r.clases.length) { tb.innerHTML = '<tr class="empty-row"><td colspan="8">No hay clases registradas</td></tr>'; return; }
    tb.innerHTML = r.clases.map(function(c){
      var dias = c.dias_semana.split(',').map(function(d){ return d.slice(0,2); }).join(' ');
      return '<tr><td><strong>' + c.nombre + '</strong></td><td>' + (c.tipo||'—') + '</td><td>' + (c.instructor||'—') + '</td>'
        + '<td>' + c.hora_inicio.slice(0,5) + '–' + c.hora_fin.slice(0,5) + '</td><td style="font-size:12px">' + dias + '</td><td>' + c.cupo_maximo + '</td>'
        + '<td><span class="badge ' + (c.activa=='1'?'badge-activo':'badge-inactivo') + '">' + (c.activa=='1'?'Activa':'Inactiva') + '</span></td>'
        + '<td><button class="btn btn-secondary btn-sm" onclick="editarClase(' + c.id + ')">✏️</button> '
        + '<button class="btn btn-sm ' + (c.activa=='1'?'btn-danger':'btn-success') + '" onclick="toggleClase(' + c.id + ',' + c.activa + ')">' + (c.activa=='1'?'🚫':'✅') + '</button></td></tr>';
    }).join('');
  });
}

function abrirModalClase() {
  document.getElementById('modal-clase-titulo').textContent = 'Nueva Clase';
  document.getElementById('clase-id').value = '';
  ['clase-nombre','clase-tipo','clase-instructor','clase-descripcion'].forEach(function(id){ document.getElementById(id).value = ''; });
  document.getElementById('clase-cupo').value = 20;
  document.getElementById('clase-hora-inicio').value = '';
  document.getElementById('clase-hora-fin').value = '';
  document.querySelectorAll('.day-check').forEach(function(cb){ cb.checked = false; });
  abrirModal('modal-clase');
}

function editarClase(id) {
  api('php/gym/clases.php?action=obtener&id=' + id, null, function(r) {
    if (!r.success) { toast(r.message, 'error'); return; }
    var c = r.clase;
    document.getElementById('modal-clase-titulo').textContent = 'Editar Clase';
    document.getElementById('clase-id').value = c.id;
    document.getElementById('clase-nombre').value = c.nombre;
    document.getElementById('clase-tipo').value = c.tipo||'';
    document.getElementById('clase-instructor').value = c.instructor||'';
    document.getElementById('clase-cupo').value = c.cupo_maximo;
    document.getElementById('clase-hora-inicio').value = c.hora_inicio.slice(0,5);
    document.getElementById('clase-hora-fin').value = c.hora_fin.slice(0,5);
    document.getElementById('clase-descripcion').value = c.descripcion||'';
    var activos = c.dias_semana.split(',');
    document.querySelectorAll('.day-check').forEach(function(cb){ cb.checked = activos.indexOf(cb.value) >= 0; });
    abrirModal('modal-clase');
  });
}

function guardarClase() {
  var id = document.getElementById('clase-id').value;
  var dias = [];
  document.querySelectorAll('.day-check:checked').forEach(function(cb){ dias.push(cb.value); });
  if (!dias.length) { toast('Selecciona al menos un día', 'error'); return; }
  var data = {
    action: id ? 'editar' : 'crear', id: id,
    nombre: document.getElementById('clase-nombre').value,
    tipo: document.getElementById('clase-tipo').value,
    instructor: document.getElementById('clase-instructor').value,
    cupo_maximo: document.getElementById('clase-cupo').value,
    hora_inicio: document.getElementById('clase-hora-inicio').value,
    hora_fin: document.getElementById('clase-hora-fin').value,
    dias_semana: dias.join(','),
    descripcion: document.getElementById('clase-descripcion').value
  };
  api('php/gym/clases.php', data, function(r) {
    toast(r.message, r.success ? 'success' : 'error');
    if (r.success) { cerrarModal('modal-clase'); cargarClases(); }
  });
}

function toggleClase(id, activa) {
  api('php/gym/clases.php', { action:'cambiar_estado', id:id, activa: activa=='1'?0:1 }, function(r) {
    toast(r.message, r.success ? 'success' : 'error');
    if (r.success) cargarClases();
  });
}

// ── INSCRIPCIONES ──────────────────────────────────────────
var claseSeleccionada = null;
var inscSociosSeleccionados = [];
var modoSocioFijo = false;
var clasesCacheParaInscripcion = [];

function cargarInscripciones() {
  var fecha = document.getElementById('fecha-inscripciones').value;
  if (!fecha) return;
  api('php/gym/inscripciones.php?action=resumen_dia&fecha=' + fecha, null, function(r) {
    var cont = document.getElementById('clase-cards-dia');
    if (!r.success || !r.resumen.length) { cont.innerHTML = '<p style="color:var(--text-muted)">No hay clases activas.</p>'; return; }
    cont.innerHTML = r.resumen.map(function(c) {
      var libre = c.cupo_maximo - c.inscritos;
      var pct = Math.min(100, Math.round(c.inscritos/c.cupo_maximo*100));
      var fillCls = pct>=100?'full':pct>=75?'med':'';
      return '<div class="clase-card" onclick="verDetalleClase(' + c.clase_id + ',\'' + fecha + '\',\'' + c.clase_nombre + '\')">'
        + '<div class="clase-card-header"><span class="clase-card-hora">' + c.hora_inicio.slice(0,5) + '</span>'
        + '<span class="badge badge-' + (libre>0?'activo':'cancelado') + '">' + libre + ' libres</span></div>'
        + '<div class="clase-card-name">' + c.clase_nombre + '</div>'
        + '<div class="clase-card-inst">' + (c.instructor||'') + '</div>'
        + '<div class="cupo-bar" style="margin-top:12px"><div class="cupo-track"><div class="cupo-fill ' + fillCls + '" style="width:' + pct + '%"></div></div>'
        + '<span class="cupo-txt">' + c.inscritos + '/' + c.cupo_maximo + '</span></div></div>';
    }).join('');
  });
}

function verDetalleClase(claseId, fecha, nombre) {
  claseSeleccionada = { id: claseId, fecha: fecha, nombre: nombre };
  document.getElementById('detalle-clase-titulo').textContent = '🏃 ' + nombre + ' — ' + fecha;
  abrirModal('modal-detalle-clase');
  api('php/gym/inscripciones.php?action=detalle_clase&clase_id=' + claseId + '&fecha=' + fecha, null, function(r) {
    var tb = document.getElementById('tabla-detalle-clase');
    if (!r.success || !r.socios.length) { tb.innerHTML = '<tr class="empty-row"><td colspan="6">Sin inscritos</td></tr>'; return; }
    tb.innerHTML = r.socios.map(function(s){
      var waStatus = s.wa_enviados > 0 ? '<span title="WhatsApp Enviado">📩</span>' : '<span title="Pendiente de WhatsApp">⏳</span>';
      var resp = s.respuesta_wa ? '<strong>' + s.respuesta_wa + '</strong>' : '—';
      return '<tr><td><strong>' + s.nombre + ' ' + s.apellido + '</strong></td><td><span class="badge badge-' + s.plan + '">' + s.plan + '</span></td><td>' + s.telefono + '</td><td><span class="badge badge-' + s.estado + '">' + s.estado + '</span></td><td>' + waStatus + ' ' + resp + '</td><td>' + (s.estado !== 'cancelado' ? '<button class="btn btn-warning btn-sm" onclick="cancelarInscripcion(' + s.id + ')" title="Marcar como cancelado">🚫</button> ' : '') + '<button class="btn btn-danger btn-sm" onclick="quitarInscripcion(' + s.id + ')" title="Quitar de la clase permanentemente">🗑️</button></td></tr>';
    }).join('');
  });
}

function cancelarInscripcion(id) {
  if (!confirm('¿Marcar esta inscripción como CANCELADA?')) return;
  api('php/gym/inscripciones.php', { action:'cancelar', id:id }, function(r) {
    toast(r.message, r.success?'success':'error');
    if (r.success && claseSeleccionada) { verDetalleClase(claseSeleccionada.id, claseSeleccionada.fecha, claseSeleccionada.nombre); cargarInscripciones(); }
  });
}

function quitarInscripcion(id) {
  if (!confirm('¿ELIMINAR a este socio permanentemente?')) return;
  api('php/gym/inscripciones.php', { action:'eliminar', id:id }, function(r) {
    toast(r.message, r.success?'success':'error');
    if (r.success && claseSeleccionada) { verDetalleClase(claseSeleccionada.id, claseSeleccionada.fecha, claseSeleccionada.nombre); cargarInscripciones(); }
  });
}

function inscribirDesdeDetalle() {
  if (!claseSeleccionada) return;
  cerrarModal('modal-detalle-clase');
  abrirModalInscripcion(claseSeleccionada.id);
}

function abrirModalInscripcion(claseIdPre, socioIdPre, socioNombrePre) {
  inscSociosSeleccionados = [];
  modoSocioFijo = !!socioIdPre;
  document.getElementById('insc-socio-search').value = '';
  document.getElementById('insc-socio-results').innerHTML = '';
  document.getElementById('insc-fecha').value = document.getElementById('fecha-inscripciones').value;
  document.getElementById('insc-fecha-fin').value = '';
  if (modoSocioFijo) {
    document.getElementById('insc-search-container').style.display = 'none';
    document.getElementById('modal-inscripcion-titulo').textContent = 'Inscribir a: ' + socioNombrePre;
    agregarSocioALista(socioIdPre, socioNombrePre);
  } else {
    document.getElementById('insc-search-container').style.display = 'block';
    document.getElementById('modal-inscripcion-titulo').textContent = 'Inscribir Socios en Clase';
  }
  actualizarListaSeleccionados();
  api('php/gym/clases.php?action=listar&activas=1', null, function(r) {
    if (r.success) { clasesCacheParaInscripcion = r.clases; renderizarListaClasesInscripcion(claseIdPre); }
  });
  abrirModal('modal-inscripcion');
}

function renderizarListaClasesInscripcion(claseIdPre) {
  var cont = document.getElementById('insc-clases-container');
  if (!clasesCacheParaInscripcion.length) { cont.innerHTML = '<div style="padding:20px;text-align:center;color:var(--text-dim);">No hay clases activas</div>'; return; }
  var html = '';
  clasesCacheParaInscripcion.forEach(function(c) {
    var diasPermitidosNombres = c.dias_semana.split(',').map(function(s){ return s.trim().toLowerCase(); });
    var checked = (claseIdPre && c.id == claseIdPre) ? 'checked' : '';
    var mapaTraduccion = {'lunes':'lu','martes':'ma','miercoles':'mi','jueves':'ju','viernes':'vi','sabado':'sa','domingo':'do'};
    var diasSelectorHtml = '<div style="display:flex; gap:4px; margin-top:5px;">';
    diasPermitidosNombres.forEach(function(n) {
      diasSelectorHtml += '<span class="day-chip active" data-day="' + n + '" onclick="toggleDayChip(this, event)" style="font-size:10px; padding:2px 6px; border-radius:3px; background:var(--accent); color:#000; cursor:pointer; font-weight:700;">' + (mapaTraduccion[n]||n).toUpperCase() + '</span>';
    });
    diasSelectorHtml += '</div>';
    html += '<label class="clase-item-row" style="display:flex; flex-direction:column; padding:12px; border-bottom:1px solid var(--border); cursor:pointer; background:transparent;">'
      + '<div style="display:flex; align-items:center; gap:12px; width:100%">'
      + '<input type="checkbox" class="insc-clase-check" value="' + c.id + '" data-nombre="' + c.nombre + '" ' + checked + ' style="width:20px; height:20px; accent-color:var(--accent); cursor:pointer;">'
      + '<div style="flex:1"><div style="font-weight:600; font-size:14px; color:#fff">' + c.hora_inicio.slice(0,5) + ' – ' + c.nombre + '</div>' + diasSelectorHtml + '</div></div></label>';
  });
  cont.innerHTML = html;
}

function toggleDayChip(el, ev) {
  ev.preventDefault(); ev.stopPropagation();
  if (el.classList.contains('active')) {
    el.classList.remove('active'); el.style.background = 'var(--bg-card)'; el.style.color = 'var(--text-muted)';
  } else {
    el.classList.add('active'); el.style.background = 'var(--accent)'; el.style.color = '#000';
  }
}

function agregarSocioALista(id, nombre) {
  if (inscSociosSeleccionados.find(function(s){ return s.id == id; })) return;
  var socioFull = sociosCache.find(function(x){ return x.id == id; });
  var venc = socioFull ? socioFull.fecha_vencimiento : '';
  inscSociosSeleccionados.push({id: id, nombre: nombre, vencimiento: venc});
  actualizarListaSeleccionados();
  actualizarFechaFinAutomatica();
  document.getElementById('insc-socio-search').value = '';
  document.getElementById('insc-socio-results').innerHTML = '';
}

function quitarSocioDeLista(id) {
  if (modoSocioFijo) return;
  inscSociosSeleccionados = inscSociosSeleccionados.filter(function(s){ return s.id != id; });
  actualizarListaSeleccionados();
  actualizarFechaFinAutomatica();
}

function actualizarFechaFinAutomatica() {
  if (inscSociosSeleccionados.length === 0) return;
  var vctos = inscSociosSeleccionados.map(function(s){ return s.vencimiento; }).filter(function(v){ return !!v; });
  if (vctos.length > 0) { vctos.sort(); document.getElementById('insc-fecha-fin').value = vctos[0]; }
}

function actualizarListaSeleccionados() {
  var cont = document.getElementById('insc-lista-seleccionados');
  if (inscSociosSeleccionados.length === 0) { cont.innerHTML = '<p style="font-size:12px; color:var(--text-dim);">Ningún socio seleccionado...</p>'; return; }
  cont.innerHTML = inscSociosSeleccionados.map(function(s){
    var btnQuitar = modoSocioFijo ? '' : ' <span style="cursor:pointer; font-weight:bold" onclick="quitarSocioDeLista(' + s.id + ')">✕</span>';
    return '<div class="badge badge-activo" style="padding:6px 12px; display:flex; align-items:center; gap:8px;">' + s.nombre + btnQuitar + '</div>';
  }).join('');
}

// Búsqueda de socios en modal inscripción
var searchInput = document.getElementById('insc-socio-search');
if (searchInput) {
  searchInput.addEventListener('input', function() {
    var q = this.value.trim();
    if (q.length < 2) { document.getElementById('insc-socio-results').innerHTML=''; return; }
    var matches = sociosCache.filter(function(s){ return (s.nombre+' '+s.apellido+s.cedula+s.telefono).toLowerCase().indexOf(q.toLowerCase())>=0; });
    if (!matches.length) { document.getElementById('insc-socio-results').innerHTML='<p style="font-size:13px;color:var(--text-muted);padding:4px">Sin resultados</p>'; return; }
    document.getElementById('insc-socio-results').innerHTML = matches.slice(0,5).map(function(s){
      return '<div style="padding:8px 12px;border:1px solid var(--border);border-radius:6px;margin-top:4px;cursor:pointer;font-size:13px" onclick="seleccionarSocio(' + s.id + ',\'' + (s.nombre+' '+s.apellido).replace(/'/g,"\\'") + '\')">'
        + '<strong>' + s.nombre + ' ' + s.apellido + '</strong> &nbsp;<span class="badge badge-' + s.plan + '">' + s.plan + '</span></div>';
    }).join('');
  });
}

function seleccionarSocio(id, nombre) { agregarSocioALista(id, nombre); }

function guardarInscripcion() {
  var fechaIni = document.getElementById('insc-fecha').value;
  var fechaFin = document.getElementById('insc-fecha-fin').value;
  var checks = document.querySelectorAll('.insc-clase-check:checked');
  if (inscSociosSeleccionados.length === 0 || checks.length === 0 || !fechaIni) { toast('Selecciona socio(s), clase(s) y fecha de inicio', 'error'); return; }
  var inscripcionesAPulso = [];
  inscSociosSeleccionados.forEach(function(socio) {
    checks.forEach(function(chk) {
      var claseId = chk.value;
      var claseNombre = chk.getAttribute('data-nombre');
      if (!fechaFin) {
        inscripcionesAPulso.push({socio: socio, claseId: claseId, claseNombre: claseNombre, fecha: fechaIni});
      } else {
        var inicio = new Date(fechaIni + 'T00:00:00');
        var finEscogido = new Date(fechaFin + 'T00:00:00');
        var finSocio = socio.vencimiento ? new Date(socio.vencimiento + 'T00:00:00') : finEscogido;
        var finReal = finEscogido < finSocio ? finEscogido : finSocio;
        var chipsActivos = chk.closest('.clase-item-row').querySelectorAll('.day-chip.active');
        var diasElegidosNombres = Array.from(chipsActivos).map(function(c){ return c.getAttribute('data-day'); });
        var mapaNombreANum = {'domingo':0,'lunes':1,'martes':2,'miercoles':3,'jueves':4,'viernes':5,'sabado':6};
        var diasElegidosNums = diasElegidosNombres.map(function(n){ return mapaNombreANum[n]; });
        var temp = new Date(inicio);
        while (temp <= finReal) {
          if (diasElegidosNums.includes(temp.getDay())) {
            inscripcionesAPulso.push({socio: socio, claseId: claseId, claseNombre: claseNombre, fecha: temp.toISOString().split('T')[0]});
          }
          temp.setDate(temp.getDate() + 1);
        }
      }
    });
  });
  if (inscripcionesAPulso.length === 0) { toast('No se encontraron fechas válidas', 'warning'); return; }
  var total = inscripcionesAPulso.length; var procesados = 0; var resultados = [];
  inscripcionesAPulso.forEach(function(item) {
    api('php/gym/inscripciones.php', { action:'crear', socio_id: item.socio.id, clase_id: item.claseId, fecha: item.fecha }, function(r) {
      procesados++;
      resultados.push({
        socio: item.socio.nombre,
        clase: item.claseNombre + ' (' + item.fecha + ')',
        success: r.success,
        message: r.message,
        fecha: item.fecha
      });
      if (procesados === total) {
        // Ordenar de la fecha más reciente (nueva) a la más antigua (última)
        resultados.sort(function(a, b) {
          return b.fecha.localeCompare(a.fecha);
        });
        mostrarResultadosOperacion(resultados);
        cerrarModal('modal-inscripcion');
        cargarInscripciones();
      }
    });
  });
}

function mostrarResultadosOperacion(res) {
  var cont = document.getElementById('lista-resultados-operacion');
  cont.innerHTML = res.map(function(item) {
    var icon = item.success ? '✅' : '❌'; var color = item.success ? 'var(--green)' : 'var(--red)';
    return '<div style="padding:10px; border-radius:8px; background:rgba(255,255,255,0.03); border-left:4px solid ' + color + '"><div style="font-weight:700; font-size:13px;">' + icon + ' ' + item.socio + '</div><div style="font-size:12px; color:var(--text-muted);">' + item.clase + '</div>' + (item.success ? '' : '<div style="font-size:11px; color:' + color + '; margin-top:3px;">' + item.message + '</div>') + '</div>';
  }).join('');
  var totalExito = res.filter(function(x){ return x.success; }).length;
  document.getElementById('modal-resultados-titulo').textContent = 'Resultado: ' + totalExito + '/' + res.length + ' Éxitos';
  abrirModal('modal-resultados');
}

// ── REPORTES ───────────────────────────────────────────────
var sociosCacheParaReporte = [];

function iniciarReportes() {
  // Limpiar contenedor de resultados
  document.getElementById('rep-resultados-container').innerHTML = '<div class="card" style="text-align:center; padding:40px; color:var(--text-dim)"><div style="font-size:40px; margin-bottom:15px;">📊</div><p>Selecciona los filtros y pulsa "Generar" para ver los datos.</p></div>';
  
  // Inicializar todo el panel de filtros
  cambiarTipoReporte('clase');
}

function cambiarTipoReporte(nuevoTipo) {
  var tipo = nuevoTipo || (document.getElementById('rep-tipo') ? document.getElementById('rep-tipo').value : 'clase');
  var cont = document.getElementById('rep-filtros-cabecera');
  if (!cont) return;

  var hoy = new Date();
  var fDesde = hoy.getFullYear() + '-' + String(hoy.getMonth()+1).padStart(2,'0') + '-01';
  var fHasta = hoy.toISOString().slice(0,10);

  var tipoLabel = tipo === 'clase' ? '📊 Por Clase (Resumen estadístico)' : '👤 Por Socio (Historial detallado)';
  
  cont.innerHTML = 
      '<div class="form-group" style="margin-bottom:0; width:280px; position:relative">'
    + '  <label class="form-label">Tipo de Reporte</label>'
    + '  <div id="rep-tipo-custom" class="form-control" style="cursor:pointer; display:flex; justify-content:space-between; align-items:center" onclick="toggleDropdownReporte()">'
    + '    <span>' + tipoLabel + '</span><span style="font-size:10px">▼</span>'
    + '  </div>'
    + '  <div id="rep-tipo-list" style="position:absolute; background:#1a1a1a; border:1px solid var(--border); width:100%; z-index:200; border-radius:8px; display:none; margin-top:5px; box-shadow:0 10px 30px rgba(0,0,0,0.8);">'
    + '    <div class="rep-option" onclick="seleccionarTipoReporte(\'clase\')">📊 Por Clase (Resumen estadístico)</div>'
    + '    <div class="rep-option" onclick="seleccionarTipoReporte(\'socio\')">👤 Por Socio (Historial detallado)</div>'
    + '  </div>'
    + '</div>'
    + '<div class="form-group" style="margin-bottom:0; flex:1; min-width:250px; position:relative">'
    + '  <label class="form-label">Buscar</label>'
    + '  <input type="text" id="rep-item-search" class="form-control" placeholder="' + (tipo === 'clase' ? 'Escribe nombre de la clase...' : 'Escribe nombre o cédula...') + '" onfocus="mostrarListaCompletaReporte()">'
    + '  <div id="rep-item-results" style="position:absolute; background:#1a1a1a; border:1px solid var(--border); width:100%; z-index:200; border-radius:8px; display:none; margin-top:5px; box-shadow:0 10px 30px rgba(0,0,0,0.8); max-height:250px; overflow-y:auto"></div>'
    + '</div>'
    + '<div class="form-group" style="margin-bottom:0; width:150px;">'
    + '  <label class="form-label">Desde</label><input type="date" id="rep-desde" class="form-control" value="'+fDesde+'">'
    + '</div>'
    + '<div class="form-group" style="margin-bottom:0; width:150px;">'
    + '  <label class="form-label">Hasta</label><input type="date" id="rep-hasta" class="form-control" value="'+fHasta+'">'
    + '</div>'
    + '<input type="hidden" id="rep-tipo" value="' + tipo + '">'
    + '<input type="hidden" id="rep-item-id" value="' + (tipo === 'clase' ? 'todas' : '') + '">';
  
  // Inicializar Flatpickr en las fechas nuevas
  if (typeof flatpickr !== 'undefined') {
    flatpickr("#rep-desde", { locale: "es", dateFormat: "Y-m-d", theme: "dark", disableMobile: true });
    flatpickr("#rep-hasta", { locale: "es", dateFormat: "Y-m-d", theme: "dark", disableMobile: true });
  }

  // Lógica de búsqueda
  document.getElementById('rep-item-search').addEventListener('input', function(){ filtrarListaReporte(this.value.trim()); });
  
  // Inyectar CSS de hover naranja si no existe
  if (!document.getElementById('rep-hover-style')) {
    var style = document.createElement('style');
    style.id = 'rep-hover-style';
    style.innerHTML = '.rep-option, .rep-result { padding:12px 15px; cursor:pointer; border-bottom:1px solid rgba(255,255,255,0.06); color:#fff; transition:background 0.15s; } .rep-option:hover, .rep-result:hover { background:var(--accent) !important; color:#000 !important; }';
    document.head.appendChild(style);
  }
  
  // Cerrar dropdowns al hacer clic fuera
  document.addEventListener('click', function cerrarDropdowns(e) {
    var tipoList = document.getElementById('rep-tipo-list');
    var resList = document.getElementById('rep-item-results');
    if (tipoList && !e.target.closest('#rep-tipo-custom') && !e.target.closest('#rep-tipo-list')) tipoList.style.display = 'none';
    if (resList && !e.target.closest('#rep-item-search') && !e.target.closest('#rep-item-results')) resList.style.display = 'none';
  });
}

function seleccionarTipoReporte(val) {
  cambiarTipoReporte(val);
}

function mostrarListaCompletaReporte() {
  var tipo = document.getElementById('rep-tipo').value;
  filtrarListaReporte('');
}

function filtrarListaReporte(q) {
  var tipo = document.getElementById('rep-tipo').value;
  var resCont = document.getElementById('rep-item-results');
  var matches = [];
  
  if (tipo === 'clase') {
    // Para clases, incluimos la opción "Todas"
    if (q === '') matches.push({id: 'todas', nombre: '-- Todas las clases --', sub: ''});
    var filtradas = clasesCacheParaInscripcion.filter(function(c){ return c.nombre.toLowerCase().indexOf(q.toLowerCase()) >= 0; });
    filtradas.forEach(function(c){ matches.push({id: c.id, nombre: c.nombre, sub: c.instructor}); });
  } else {
    matches = sociosCache.filter(function(s){ return (s.nombre+' '+s.apellido+s.cedula).toLowerCase().indexOf(q.toLowerCase())>=0; })
      .map(function(s){ return {id: s.id, nombre: s.nombre + ' ' + s.apellido, sub: s.plan}; });
  }

  if (!matches.length) { resCont.innerHTML = '<p style="padding:10px; font-size:12px;">Sin resultados</p>'; resCont.style.display='block'; return; }
  
  resCont.innerHTML = matches.slice(0, 20).map(function(m){
    var subTxt = m.sub ? ' <span class="badge badge-' + (m.sub.toLowerCase()) + '" style="font-size:9px">' + m.sub + '</span>' : '';
    return '<div class="rep-result" onclick="seleccionarItemReporte(\''+m.id+'\',\''+m.nombre.replace(/'/g,"\\'")+'\')">'
      + '<div style="display:flex; justify-content:space-between; align-items:center">'
        + '<strong>'+m.nombre+'</strong>' + subTxt 
      + '</div>'
    + '</div>';
  }).join('');
  
  resCont.style.display = 'block';
}

function toggleDropdownReporte() {
  var list = document.getElementById('rep-tipo-list');
  list.style.display = list.style.display === 'none' ? 'block' : 'none';
}

function seleccionarTipoReporte(val) {
  // Simular el cambio de valor y refrescar
  var hidden = document.getElementById('rep-tipo');
  hidden.value = val;
  cambiarTipoReporte();
}

function seleccionarItemReporte(id, nombre) {
  document.getElementById('rep-item-id').value = id;
  document.getElementById('rep-item-search').value = nombre;
  document.getElementById('rep-item-results').style.display = 'none';
}

function generarReporte() {
  var tipo = document.getElementById('rep-tipo').value;
  var desde = document.getElementById('rep-desde').value;
  var hasta = document.getElementById('rep-hasta').value;
  var itemId = document.getElementById('rep-item-id').value;
  var cont = document.getElementById('rep-resultados-container');

  if (!desde || !hasta) { toast('Selecciona el rango de fechas', 'error'); return; }

  cont.innerHTML = '<div class="card" style="text-align:center; padding:40px;"><div class="spinner" style="margin:0 auto 15px"></div><p>Generando reporte...</p></div>';

  if (tipo === 'clase') {
    api('php/gym/reportes.php?action=asistencia_clases&desde='+desde+'&hasta='+hasta+'&clase_id='+itemId, null, function(r){
      if (!r.success || !r.datos.length) {
        cont.innerHTML = '<div class="card" style="text-align:center; padding:40px; color:var(--text-dim)">No hay datos para este período.</div>';
        return;
      }
      var html = '<div class="card"><h3 style="margin-bottom:20px">Resumen de Clases</h3><table class="gym-table report-table"><thead><tr><th>Clase</th><th>Inscritos</th><th>Confirmados</th><th>Cancelados</th></tr></thead><tbody>';
      html += r.datos.map(function(d){
        return '<tr><td><strong>'+d.clase+'</strong><br><small>'+d.instructor+'</small></td><td>'+d.total_inscritos+'</td><td style="color:var(--green)">'+d.confirmados+'</td><td style="color:var(--red)">'+d.cancelados+'</td></tr>';
      }).join('');
      html += '</tbody></table></div>';
      cont.innerHTML = html;
    });
  } else {
    if (!itemId || itemId === 'todas') { toast('Selecciona un socio para el reporte', 'error'); cont.innerHTML=''; return; }
    
    api('php/gym/reportes.php?action=historial_socio&socio_id='+itemId+'&desde='+desde+'&hasta='+hasta, null, function(r){
      if (!r.success || !r.datos.length) {
        cont.innerHTML = '<div class="card" style="text-align:center; padding:40px; color:var(--text-dim)">El socio no tiene inscripciones en este período.</div>';
        return;
      }
      reporteSocioCache = r.socio;
      reporteDatosCache = r.datos;
      reporteOrdenDesc = true;
      
      // Ordenar por defecto: fecha más reciente primero
      reporteDatosCache.sort(function(a, b) {
        return b.fecha.localeCompare(a.fecha);
      });
      
      renderHistorialSocioTable();
    });
  }
}

function toggleReportSort() {
  reporteOrdenDesc = !reporteOrdenDesc;
  reporteDatosCache.sort(function(a, b) {
    if (reporteOrdenDesc) {
      return b.fecha.localeCompare(a.fecha);
    } else {
      return a.fecha.localeCompare(b.fecha);
    }
  });
  renderHistorialSocioTable();
}

function renderHistorialSocioTable() {
  var cont = document.getElementById('rep-resultados-container');
  if (!cont) return;
  
  var s = reporteSocioCache;
  if (!s) return;
  
  var html = '<div class="card" style="margin-bottom:20px; padding:20px; border-left:4px solid var(--accent); background:linear-gradient(90deg, rgba(255,102,0,0.05) 0%, transparent 100%)">'
    + '<div style="display:flex; align-items:center; gap:20px">'
      + '<div style="width:50px; height:50px; border-radius:12px; background:var(--accent); color:#000; display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:bold">' + (s.nombre ? s.nombre.charAt(0) : '?') + '</div>'
      + '<div>'
        + '<h2 style="margin:0; font-size:22px; color:#fff">' + s.nombre + ' ' + s.apellido + '</h2>'
        + '<div style="display:flex; gap:15px; margin-top:8px; align-items:center">'
          + '<span class="badge badge-'+(s.plan||'bronce')+'" style="padding:4px 10px; font-size:11px; text-transform:uppercase; letter-spacing:0.5px">Plan ' + s.plan + '</span>'
          + '<span style="color:var(--text-muted); font-size:13px; display:flex; align-items:center; gap:5px">📅 Vence: <strong style="color:var(--text)">' + s.fecha_vencimiento + '</strong></span>'
        + '</div>'
      + '</div>'
    + '</div>'
  + '</div>';
  
  var flechita = reporteOrdenDesc ? ' 🔽' : ' 🔼';
  var sortLabel = reporteOrdenDesc ? 'más recientes primero' : 'más antiguas primero';
  
  html += '<div class="card" style="overflow-x:auto">'
    + '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; flex-wrap:wrap; gap:10px;">'
      + '<h3 style="margin:0;">Historial de Asistencias</h3>'
      + '<button class="btn" onclick="toggleReportSort()" style="background:rgba(255,102,0,0.1); border:1px solid var(--accent); color:var(--accent); padding:6px 12px; border-radius:6px; font-size:12px; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:0.2s; outline:none; border-width:1px;">'
        + 'Orden: ' + sortLabel + flechita
      + '</button>'
    + '</div>'
    + '<table class="gym-table report-table" style="width:auto;">'
    + '<thead><tr>'
      + '<th style="width:120px; cursor:pointer; user-select:none;" onclick="toggleReportSort()" title="Haz clic para cambiar el orden de las fechas">'
        + 'Fecha' + flechita
      + '</th>'
      + '<th>Clase</th>'
      + '<th style="width:100px">Hora</th>'
      + '<th style="width:180px">Estado</th>'
    + '</tr></thead><tbody>';
  
  html += reporteDatosCache.map(function(d){
    var icon = d.estado === 'confirmado' || d.estado === 'asistio' ? '✅' : (d.estado === 'cancelado' ? '❌' : '⏳');
    var color = d.estado === 'confirmado' || d.estado === 'asistio' ? 'var(--green)' : (d.estado === 'cancelado' ? 'var(--red)' : 'var(--text-muted)');
    var bg = d.estado === 'confirmado' || d.estado === 'asistio' ? 'rgba(63,185,80,0.1)' : (d.estado === 'cancelado' ? 'rgba(248,81,73,0.1)' : 'rgba(255,255,255,0.03)');
    
    return '<tr>'
      + '<td style="color:var(--text-muted)">' + d.fecha + '</td>'
      + '<td><strong style="color:#fff">' + d.clase_nombre + '</strong></td>'
      + '<td>' + d.hora_inicio.slice(0,5) + '</td>'
      + '<td><span style="display:inline-flex; align-items:center; gap:6px; padding:4px 12px; border-radius:20px; background:' + bg + '; color:' + color + '; font-weight:700; font-size:11px; border:1px solid ' + color + '44">' + icon + ' ' + d.estado.toUpperCase() + '</span></td>'
    + '</tr>';
  }).join('');
  
  html += '</tbody></table></div>';
  cont.innerHTML = html;
}

// ── CONFIGURACIÓN ──────────────────────────────────────────
function cargarConfiguracion() {
  api('php/gym/configuracion.php?action=obtener', null, function(r) {
    if (!r.success) return;
    var c = r.config;
    document.getElementById('cfg-nombre').value    = c.gym_nombre||'';
    document.getElementById('cfg-telefono').value  = c.gym_telefono||'';
    document.getElementById('cfg-direccion').value = c.gym_direccion||'';
    document.querySelectorAll('input[name="rec-activo"]').forEach(function(rb){ rb.checked = rb.value === (c.recordatorio_activo||'1'); });
    var horas = (c.recordatorio_horas||'24').split(',');
    document.querySelectorAll('.hora-chip').forEach(function(cb){ cb.checked = horas.indexOf(cb.value)>=0; });
  });
}

function guardarConfiguracion() {
  var horasSel = [];
  document.querySelectorAll('.hora-chip:checked').forEach(function(cb){ horasSel.push(cb.value); });
  if (!horasSel.length) { toast('Selecciona al menos 1 hora de recordatorio','error'); return; }
  var recActivo = document.querySelector('input[name="rec-activo"]:checked');
  var data = {
    action:'guardar',
    gym_nombre: document.getElementById('cfg-nombre').value,
    gym_telefono: document.getElementById('cfg-telefono').value,
    gym_direccion: document.getElementById('cfg-direccion').value,
    recordatorio_activo: recActivo ? recActivo.value : '1',
    recordatorio_horas: horasSel.join(',')
  };
  api('php/gym/configuracion.php', data, function(r){ toast(r.message, r.success?'success':'error'); });
}

// ── INIT ───────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
  // Configurar fecha por defecto
  var fechaEl = document.getElementById('fecha-inscripciones');
  if (fechaEl) fechaEl.value = new Date().toISOString().slice(0,10);
  
  // Inicializar Calendarios Premium (Flatpickr)
  if (typeof flatpickr !== 'undefined') {
    flatpickr("input[type=date]", {
      locale: "es",
      dateFormat: "Y-m-d",
      theme: "dark",
      disableMobile: true
    });
  }

  // Ocultar resultados de búsqueda al hacer clic fuera
  document.addEventListener('click', function(e) {
    var resCont = document.getElementById('rep-item-results');
    var searchInp = document.getElementById('rep-item-search');
    if (resCont && searchInp && !resCont.contains(e.target) && e.target !== searchInp) {
      resCont.style.display = 'none';
    }
  });

  // Cargar datos del Home INMEDIATAMENTE
  cargarHome();

  // Cargar cachés en segundo plano
  api('php/gym/socios.php?action=listar', null, function(r){ 
    if(r.success) sociosCache = r.socios||[]; 
  });
  
  api('php/gym/clases.php?action=listar', null, function(r){ 
    if(r.success) clasesCacheParaInscripcion = r.clases||[]; 
  });
});
