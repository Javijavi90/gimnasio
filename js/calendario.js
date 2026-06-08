/**
 * Calendario semanal público — IronLab GymApp
 */
(function () {
  var API_CAL = 'php/public/calendario.php?action=semana';
  var API_AUTH = 'php/public/socio_auth.php';
  var API_INS = 'php/public/inscribir.php';

  var state = {
    semana: null,
    eventos: [],
    socio: null,
    pendingEvent: null,
    /** true solo si el login viene de haber hecho clic en una clase del calendario */
    openInscripcionAfterLogin: false,
  };

  function clearPendingInscripcion() {
    state.pendingEvent = null;
    state.openInscripcionAfterLogin = false;
  }

  function $(id) { return document.getElementById(id); }

  function getScrollY() {
    return window.scrollY || document.documentElement.scrollTop || 0;
  }

  function restoreScroll(y) {
    window.scrollTo(0, y);
  }

  /** Evita que al cerrar el modal el foco salte a enlaces de secciones inferiores. */
  function focusCalendarioSinScroll() {
    var sec = $('calendario');
    if (!sec || !sec.focus) return;
    sec.setAttribute('tabindex', '-1');
    try {
      sec.focus({ preventScroll: true });
    } catch (e) {
      sec.focus();
      restoreScroll(getScrollY());
    }
    sec.removeAttribute('tabindex');
  }

  function api(url, data, cb) {
    var opts = { method: data ? 'POST' : 'GET', headers: { 'X-Requested-With': 'XMLHttpRequest' } };
    if (data) {
      var fd = new FormData();
      Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
      opts.body = fd;
    }
    fetch(url, opts)
      .then(function (r) { return r.json(); })
      .then(cb)
      .catch(function () { toast('Error de conexión.', 'err'); });
  }

  function toast(msg, type) {
    var scrollY = getScrollY();
    var container = $('cal-toast-container');
    var t = document.createElement('div');
    t.className = 'cal-toast ' + (type || 'info');
    t.textContent = msg;
    (container || document.body).appendChild(t);
    restoreScroll(scrollY);
    setTimeout(function () {
      if (t.parentNode) t.parentNode.removeChild(t);
      restoreScroll(scrollY);
    }, 4000);
  }

  function formatRango(inicio, fin) {
    var p = function (s) {
      var d = s.split('-');
      return d[2] + '/' + d[1];
    };
    return p(inicio) + ' — ' + p(fin);
  }

  function nombrePlan(p) {
    var n = { bronce: 'Bronce', plata: 'Plata', oro: 'Oro' };
    return n[p] || p;
  }

  function eventosEnSlot(fecha, horaSlot) {
    return state.eventos.filter(function (e) {
      return e.fecha === fecha && e.hora_slot === horaSlot;
    });
  }

  function renderToolbar() {
    var bar = $('cal-socio-bar');
    var btnLogin = $('btn-cal-login');
    var btnLogout = $('btn-cal-logout');
    if (!bar) return;

    if (state.socio) {
      bar.style.display = 'flex';
      $('cal-socio-nombre').textContent = state.socio.nombre + (state.socio.apellido ? ' ' + state.socio.apellido : '');
      $('cal-socio-plan').textContent = 'Plan ' + nombrePlan(state.socio.plan);
      if (btnLogin) btnLogin.style.display = 'none';
      if (btnLogout) btnLogout.style.display = 'inline-block';
    } else {
      bar.style.display = 'none';
      if (btnLogin) btnLogin.style.display = 'inline-block';
      if (btnLogout) btnLogout.style.display = 'none';
    }
  }

  function renderGrid() {
    var grid = $('cal-grid');
    if (!grid || !state.semana) return;

    var s = state.semana;
    $('cal-rango-texto').textContent = formatRango(s.inicio, s.fin);

    var html = '<div class="cal-head-cell cal-corner"></div>';
    s.dias.forEach(function (d) {
      html += '<div class="cal-head-cell' + (d.es_hoy ? ' hoy' : '') + '">';
      html += '<span>' + d.label_corto + '</span>';
      html += '<span class="dia-num">' + d.label_dia + '</span>';
      html += '<span>' + d.label_mes + '</span>';
      if (d.es_hoy) html += '<span style="font-size:10px;color:var(--accent)">Hoy</span>';
      html += '</div>';
    });

    s.horas.forEach(function (hora) {
      html += '<div class="cal-hour-label">' + hora.label + '</div>';
      s.dias.forEach(function (d) {
        var evs = eventosEnSlot(d.fecha, hora.valor);
        html += '<div class="cal-slot' + (d.es_hoy ? ' hoy' : '') + '">';
        evs.forEach(function (ev) {
          var cls = 'cal-event';
          if (ev.lleno && !ev.ya_inscrito) cls += ' lleno';
          if (ev.ya_inscrito) cls += ' inscrito';
          var disabled = ev.lleno && !ev.ya_inscrito;
          html += '<button type="button" class="' + cls + '" data-ev="' + encodeURIComponent(JSON.stringify(ev)) + '"';
          if (disabled) html += ' disabled';
          html += '>';
          html += '<span class="ev-name">' + escapeHtml(ev.nombre) + '</span>';
          html += '<span class="ev-meta">' + ev.hora_inicio + '–' + ev.hora_fin;
          if (ev.instructor) html += ' · ' + escapeHtml(ev.instructor);
          html += '</span>';
          html += '<span class="ev-cupo">' + ev.libres + '/' + ev.cupo_maximo + ' cupos</span>';
          if (ev.ya_inscrito) {
            html += '<span class="ev-badge">' + estadoLabel(ev.estado_inscripcion) + '</span>';
          } else if (ev.lleno) {
            html += '<span class="ev-badge">Sin cupo</span>';
          }
          html += '</button>';
        });
        html += '</div>';
      });
    });

    grid.innerHTML = html;
    grid.querySelectorAll('.cal-event:not(:disabled)').forEach(function (btn) {
      btn.addEventListener('click', onEventClick);
    });
  }

  function estadoLabel(st) {
    var m = { pendiente: 'Inscrito · confirma por WA', confirmado: 'Confirmado', asistio: 'Asistió', no_asistio: 'No asistió' };
    return m[st] || 'Inscrito';
  }

  function escapeHtml(s) {
    var d = document.createElement('div');
    d.textContent = s || '';
    return d.innerHTML;
  }

  function onEventClick(e) {
    var raw = e.currentTarget.getAttribute('data-ev');
    if (!raw) return;
    var ev = JSON.parse(decodeURIComponent(raw));
    state.pendingEvent = ev;
    if (!state.socio) {
      state.openInscripcionAfterLogin = true;
      openModal('modal-auth');
      return;
    }
    openInscripcionModal(ev);
  }

  function openInscripcionModal(ev) {
    var det = $('modal-inscripcion-detalle');
    var tit = $('modal-inscripcion-titulo');
    var btn = $('btn-confirmar-inscripcion');
    if (!det) return;

    var fechaFmt = ev.fecha.split('-').reverse().join('/');
    tit.textContent = ev.ya_inscrito ? 'Tu inscripción' : 'Inscribirse en clase';
    det.innerHTML =
      '<strong>' + escapeHtml(ev.nombre) + '</strong><br>' +
      '📅 ' + fechaFmt + ' · ' + ev.hora_inicio + '–' + ev.hora_fin + '<br>' +
      (ev.instructor ? '👤 ' + escapeHtml(ev.instructor) + '<br>' : '') +
      'Cupos: ' + ev.libres + ' disponibles';

    if (ev.ya_inscrito) {
      btn.textContent = 'Cancelar inscripción';
      btn.className = 'btn-cal';
      btn.style.background = '#dc2626';
    } else {
      btn.textContent = 'Confirmar inscripción';
      btn.className = 'btn-cal';
      btn.style.background = '';
    }
    openModal('modal-inscripcion');
  }

  function openModal(id) {
    var el = $(id);
    if (el) el.classList.add('open');
  }

  function closeModal(id) {
    var scrollY = getScrollY();
    var el = $(id);
    if (el) el.classList.remove('open');
    if (id === 'modal-inscripcion') {
      state.pendingEvent = null;
    }
    if (document.activeElement && document.activeElement.blur) {
      document.activeElement.blur();
    }
    focusCalendarioSinScroll();
    restoreScroll(scrollY);
  }

  function cargarCalendario(done) {
    var grid = $('cal-grid');
    if (grid) grid.innerHTML = '<div class="cal-loading" style="grid-column:1/-1">Cargando calendario…</div>';
    var scrollY = getScrollY();
    api(API_CAL, null, function (r) {
      if (!r.success) {
        toast(r.message || 'Error al cargar', 'err');
        if (typeof done === 'function') done();
        return;
      }
      state.semana = r.semana;
      state.eventos = r.eventos || [];
      state.socio = r.socio || null;
      renderToolbar();
      if (!state.eventos.length) {
        if (grid) grid.innerHTML = '<div class="cal-empty" style="grid-column:1/-1">No hay clases programadas esta semana.</div>';
      } else {
        renderGrid();
      }
      restoreScroll(scrollY);
      focusCalendarioSinScroll();
      restoreScroll(scrollY);
      if (typeof done === 'function') done();
    });
  }

  function checkSesion() {
    api(API_AUTH + '?action=estado', null, function (r) {
      if (r.success && r.socio) {
        state.socio = r.socio;
        renderToolbar();
      }
    });
  }

  function doLogin() {
    var rut = ($('input-rut') && $('input-rut').value) || '';
    var pin = ($('input-pin') && $('input-pin').value) || '';
    api(API_AUTH + '?action=login', { rut: rut, pin: pin }, function (r) {
      if (!r.success) {
        toast(r.message, 'err');
        return;
      }
      state.socio = r.socio;
      toast(r.message, 'ok');
      var evPendiente = state.openInscripcionAfterLogin ? state.pendingEvent : null;
      closeModal('modal-auth');
      renderToolbar();
      state.openInscripcionAfterLogin = false;
      cargarCalendario(function () {
        if (evPendiente) {
          state.pendingEvent = evPendiente;
          openInscripcionModal(evPendiente);
        }
      });
    });
  }

  function doLogout() {
    api(API_AUTH + '?action=logout', null, function (r) {
      state.socio = null;
      clearPendingInscripcion();
      toast(r.message || 'Sesión cerrada', 'info');
      renderToolbar();
      cargarCalendario();
    });
  }

  function confirmarInscripcion() {
    var ev = state.pendingEvent;
    if (!ev || !state.socio) return;

    if (ev.ya_inscrito) {
      var scrollY = getScrollY();
      api(API_INS + '?action=cancelar', { clase_id: ev.clase_id, fecha: ev.fecha }, function (r) {
        toast(r.message, r.success ? 'ok' : 'err');
        if (r.success) {
          closeModal('modal-inscripcion');
          cargarCalendario(function () { restoreScroll(scrollY); });
        } else {
          restoreScroll(scrollY);
        }
      });
      return;
    }

    var scrollYIns = getScrollY();
    api(API_INS + '?action=inscribir', { clase_id: ev.clase_id, fecha: ev.fecha }, function (r) {
      toast(r.message, r.success ? 'ok' : 'err');
      if (r.success) {
        closeModal('modal-inscripcion');
        cargarCalendario(function () { restoreScroll(scrollYIns); });
      } else {
        restoreScroll(scrollYIns);
      }
    });
  }

  function init() {
    document.querySelectorAll('.cal-modal-overlay').forEach(function (ov) {
      ov.addEventListener('click', function (e) {
        if (e.target === ov) {
          if (ov.id === 'modal-auth') clearPendingInscripcion();
          closeModal(ov.id);
        }
      });
    });

    var btnLogin = $('btn-cal-login');
    var btnLogout = $('btn-cal-logout');
    var btnAuth = $('btn-auth-submit');
    var btnIns = $('btn-confirmar-inscripcion');

    if (btnLogin) btnLogin.addEventListener('click', function () {
      clearPendingInscripcion();
      openModal('modal-auth');
    });
    if (btnLogout) btnLogout.addEventListener('click', doLogout);
    if (btnAuth) btnAuth.addEventListener('click', doLogin);
    if (btnIns) btnIns.addEventListener('click', confirmarInscripcion);

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var modalId = btn.getAttribute('data-close-modal');
        if (modalId === 'modal-auth') clearPendingInscripcion();
        closeModal(modalId);
      });
    });

    checkSesion();
    cargarCalendario();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
