<?php
/**
 * IronLab GymApp — Plantillas de mensajes WhatsApp
 * Compatible con PHP 8.4
 *
 * Funciones:
 *   gym_wa_recordatorio($socio, $clase, $fecha, $gymNombre)
 *   gym_wa_confirmacion($socio, $clase, $fecha, $gymNombre)
 *   gym_wa_cancelacion($socio, $clase, $fecha, $gymNombre)
 */

/**
 * Devuelve "hoy" o "mañana" o la fecha formateada según corresponda.
 */
function gym_wa_label_fecha($fechaYmd) {
    $hoy   = date('Y-m-d');
    $man   = date('Y-m-d', strtotime('+1 day'));
    if ($fechaYmd === $hoy) {
        return 'hoy';
    }
    if ($fechaYmd === $man) {
        return 'mañana';
    }
    // Retorna "lunes 12 de mayo"
    $ts        = strtotime($fechaYmd);
    $diasEs    = array('domingo','lunes','martes','miércoles','jueves','viernes','sábado');
    $mesesEs   = array('','enero','febrero','marzo','abril','mayo','junio',
                       'julio','agosto','septiembre','octubre','noviembre','diciembre');
    $diaSemana = $diasEs[(int) date('w', $ts)];
    $diaMes    = (int) date('j', $ts);
    $mes       = $mesesEs[(int) date('n', $ts)];
    return $diaSemana . ' ' . $diaMes . ' de ' . $mes;
}

/**
 * Formatea hora de HH:MM:SS a HH:MM
 */
function gym_wa_hora($hora) {
    return substr(trim((string) $hora), 0, 5);
}

/**
 * Plantilla: Recordatorio de clase con solicitud de confirmación.
 * Se envía automáticamente X horas antes de la clase.
 */
function gym_wa_recordatorio($socio, $clase, $fechaYmd, $gymNombre) {
    $nombre    = isset($socio['nombre']) ? trim((string) $socio['nombre']) : 'Socio';
    $tipo      = isset($clase['nombre']) ? trim((string) $clase['nombre']) : 'Clase';
    $instructor = isset($clase['instructor']) ? trim((string) $clase['instructor']) : '';
    $hora      = gym_wa_hora(isset($clase['hora_inicio']) ? $clase['hora_inicio'] : '');
    $labelFecha = gym_wa_label_fecha($fechaYmd);
    $gym       = trim((string) $gymNombre);

    $lineas = array();
    $lineas[] = 'Hola *' . $nombre . '* 🏋️';
    $lineas[] = '';
    $lineas[] = 'Te recordamos tu clase de *' . $tipo . '*' .
                ($instructor !== '' ? ' con *' . $instructor . '*' : '') . '.';
    $lineas[] = '';
    $lineas[] = '📅 *' . ucfirst($labelFecha) . '* a las *' . $hora . ' hrs*';
    $lineas[] = '';
    $lineas[] = 'Para *confirmar tu asistencia*, responde:';
    $lineas[] = '✅  *SI*';
    $lineas[] = '';
    $lineas[] = 'Para *cancelar*, responde:';
    $lineas[] = '❌  *NO*';
    $lineas[] = '';
    $lineas[] = '_' . $gym . '_ 💪';

    return implode("\n", $lineas);
}

/**
 * Plantilla: Confirmación de asistencia.
 * Se envía cuando el socio responde SI.
 */
function gym_wa_confirmacion($socio, $clase, $fechaYmd, $gymNombre) {
    $nombre    = isset($socio['nombre']) ? trim((string) $socio['nombre']) : 'Socio';
    $tipo      = isset($clase['nombre']) ? trim((string) $clase['nombre']) : 'Clase';
    $instructor = isset($clase['instructor']) ? trim((string) $clase['instructor']) : '';
    $hora      = gym_wa_hora(isset($clase['hora_inicio']) ? $clase['hora_inicio'] : '');
    $labelFecha = gym_wa_label_fecha($fechaYmd);
    $gym       = trim((string) $gymNombre);

    $lineas = array();
    $lineas[] = '✅ *¡Asistencia confirmada!*';
    $lineas[] = '';
    $lineas[] = 'Hola *' . $nombre . '*, te esperamos en tu clase:';
    $lineas[] = '';
    $lineas[] = '🏃 *' . $tipo . '*' .
                ($instructor !== '' ? '  —  ' . $instructor : '');
    $lineas[] = '📅 ' . ucfirst($labelFecha) . ' a las *' . $hora . ' hrs*';
    $lineas[] = '';
    $lineas[] = '¡Nos vemos en *' . $gym . '*! 🔥';

    return implode("\n", $lineas);
}

/**
 * Plantilla: Cancelación de asistencia.
 * Se envía cuando el socio responde NO.
 */
function gym_wa_cancelacion($socio, $clase, $fechaYmd, $gymNombre) {
    $nombre    = isset($socio['nombre']) ? trim((string) $socio['nombre']) : 'Socio';
    $tipo      = isset($clase['nombre']) ? trim((string) $clase['nombre']) : 'Clase';
    $hora      = gym_wa_hora(isset($clase['hora_inicio']) ? $clase['hora_inicio'] : '');
    $labelFecha = gym_wa_label_fecha($fechaYmd);
    $gym       = trim((string) $gymNombre);

    $lineas = array();
    $lineas[] = '❌ *Asistencia cancelada*';
    $lineas[] = '';
    $lineas[] = 'Hola *' . $nombre . '*, hemos registrado la cancelación de tu clase:';
    $lineas[] = '';
    $lineas[] = '🏃 *' . $tipo . '*';
    $lineas[] = '📅 ' . ucfirst($labelFecha) . ' a las *' . $hora . ' hrs*';
    $lineas[] = '';
    $lineas[] = 'Tu cupo ha sido liberado.';
    $lineas[] = 'Si cambias de opinión, comunícate con nosotros.';
    $lineas[] = '';
    $lineas[] = '_' . $gym . '_';

    return implode("\n", $lineas);
}

/**
 * Plantilla: Mensaje de bienvenida / sin inscripción activa.
 */
function gym_wa_sin_inscripcion($socio, $gymNombre) {
    $nombre = isset($socio['nombre']) ? trim((string) $socio['nombre']) : 'Socio';
    $gym    = trim((string) $gymNombre);

    $lineas = array();
    $lineas[] = 'Hola *' . $nombre . '* 👋';
    $lineas[] = '';
    $lineas[] = 'No encontramos una inscripción pendiente de confirmar para ti en este momento.';
    $lineas[] = '';
    $lineas[] = 'Si necesitas ayuda, contacta directamente con *' . $gym . '*.';

    return implode("\n", $lineas);
}

/**
 * Plantilla: Número no registrado.
 */
function gym_wa_no_registrado($gymNombre) {
    $gym = trim((string) $gymNombre);
    return 'Hola 👋 Este número no está registrado como socio en *' . $gym . '*.' . "\n" .
           'Por favor comunícate con nosotros para más información.';
}
