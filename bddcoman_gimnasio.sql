-- ============================================================
-- IronLab GymApp — Base de Datos: bddcoman_gimnasio
-- Compatible con MariaDB / MySQL 5.5+
-- Generado: 2026-05-12
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- ============================================================
-- TABLA: configuracion
-- Almacena ajustes globales del sistema (incluyendo recordatorios)
-- ============================================================
CREATE TABLE IF NOT EXISTS `configuracion` (
  `clave` varchar(100) NOT NULL,
  `valor` text NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Valores por defecto
INSERT INTO `configuracion` (`clave`, `valor`, `descripcion`) VALUES
('gym_nombre',           'IronLab',          'Nombre del gimnasio'),
('gym_direccion',        '',                 'Direccion del gimnasio'),
('gym_telefono',         '',                 'Telefono de contacto'),
('recordatorio_activo',  '1',                '1 = activo, 0 = desactivado'),
('recordatorio_horas',   '24,2',             'Horas antes del entrenamiento para enviar recordatorio (separadas por coma)'),
('recordatorio_mensaje', '1',                '1 = incluir mensaje con instrucciones SI/NO'),
('plan_bronce_inicio',   '06:00',            'Hora inicio plan Bronce'),
('plan_bronce_fin',      '11:59',            'Hora fin plan Bronce'),
('plan_plata_inicio',    '12:00',            'Hora inicio plan Plata'),
('plan_plata_fin',       '17:59',            'Hora fin plan Plata'),
('plan_oro_inicio',      '06:00',            'Hora inicio plan Oro'),
('plan_oro_fin',         '22:00',            'Hora fin plan Oro');

-- ============================================================
-- TABLA: usuarios
-- Solo administradores del gimnasio (sin multiempresa)
-- ============================================================
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) DEFAULT '',
  `telefono` varchar(20) DEFAULT '',
  `nombre_usuario` varchar(100) NOT NULL,
  `clave` varchar(255) NOT NULL,
  `correo` varchar(150) DEFAULT NULL,
  `perfil` enum('administrador','superadmin') NOT NULL DEFAULT 'administrador',
  `estado` enum('activo','desactivado') NOT NULL DEFAULT 'activo',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nombre_usuario` (`nombre_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Usuario administrador inicial: admin / ironlab2026
-- password_hash('ironlab2026', PASSWORD_BCRYPT)
INSERT INTO `usuarios` (`nombre`, `apellido`, `nombre_usuario`, `clave`, `correo`, `perfil`, `estado`) VALUES
('Administrador', 'IronLab', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uMe77Dc', 'admin@ironlab.com', 'administrador', 'activo');

-- ============================================================
-- TABLA: socios
-- Miembros del gimnasio
-- ============================================================
CREATE TABLE IF NOT EXISTS `socios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `telefono` varchar(30) NOT NULL,
  `correo` varchar(150) DEFAULT NULL,
  `cedula` varchar(30) DEFAULT NULL,
  `plan` enum('bronce','plata','oro') NOT NULL DEFAULT 'bronce',
  `fecha_inicio` date NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `fecha_pago` date DEFAULT NULL,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `notas` text DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_estado` (`estado`),
  KEY `idx_plan` (`plan`),
  KEY `idx_telefono` (`telefono`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- TABLA: clases
-- Catálogo de clases del gimnasio
-- ============================================================
CREATE TABLE IF NOT EXISTS `clases` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `tipo` varchar(100) DEFAULT NULL COMMENT 'yoga, spinning, funcional, boxeo, etc.',
  `instructor` varchar(150) DEFAULT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `dias_semana` varchar(100) NOT NULL COMMENT 'lunes,martes,miercoles,jueves,viernes,sabado,domingo',
  `cupo_maximo` int(11) NOT NULL DEFAULT 20,
  `descripcion` text DEFAULT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activa` (`activa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Clases de ejemplo para IronLab
INSERT INTO `clases` (`nombre`, `tipo`, `instructor`, `hora_inicio`, `hora_fin`, `dias_semana`, `cupo_maximo`, `descripcion`, `activa`) VALUES
('Funcional Mañana',  'funcional', 'Carlos Torres',  '07:00:00', '08:00:00', 'lunes,martes,miercoles,jueves,viernes', 15, 'Entrenamiento funcional de alta intensidad', 1),
('Spinning Mañana',   'spinning',  'Ana Rodríguez',  '09:00:00', '10:00:00', 'lunes,miercoles,viernes',              20, 'Ciclismo indoor con música motivacional',  1),
('Yoga Mañana',       'yoga',      'María López',    '10:00:00', '11:00:00', 'martes,jueves,sabado',                 12, 'Yoga para todos los niveles',             1),
('Boxeo Tarde',       'boxeo',     'Pedro Martínez', '15:00:00', '16:00:00', 'lunes,miercoles,viernes',              10, 'Fundamentos de boxeo y cardio',           1),
('Funcional Tarde',   'funcional', 'Carlos Torres',  '17:00:00', '18:00:00', 'lunes,martes,miercoles,jueves,viernes', 15, 'Entrenamiento funcional vespertino',     1),
('Crossfit',          'crossfit',  'Jorge Vidal',    '06:00:00', '07:00:00', 'lunes,martes,miercoles,jueves,viernes', 12, 'CrossFit para todos los niveles',        1),
('Pilates Tarde',     'pilates',   'Sofía Herrera',  '16:00:00', '17:00:00', 'lunes,miercoles,viernes',              10, 'Pilates mat y core',                     1),
('Zumba',             'zumba',     'Laura Díaz',     '19:00:00', '20:00:00', 'martes,jueves',                        25, 'Baile fitness para todas las edades',    1);

-- ============================================================
-- TABLA: inscripciones
-- Socio inscrito a una clase en una fecha específica
-- ============================================================
CREATE TABLE IF NOT EXISTS `inscripciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `socio_id` int(11) NOT NULL,
  `clase_id` int(11) NOT NULL,
  `fecha` date NOT NULL COMMENT 'Fecha especifica de la clase',
  `estado` enum('pendiente','confirmado','cancelado','asistio','no_asistio') NOT NULL DEFAULT 'pendiente',
  `respuesta_wa` varchar(10) DEFAULT NULL COMMENT 'SI o NO',
  `respuesta_en` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_socio_clase_fecha` (`socio_id`, `clase_id`, `fecha`),
  KEY `idx_fecha` (`fecha`),
  KEY `idx_estado` (`estado`),
  KEY `idx_socio` (`socio_id`),
  KEY `idx_clase` (`clase_id`),
  FOREIGN KEY (`socio_id`) REFERENCES `socios`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`clase_id`) REFERENCES `clases`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- TABLA: notificaciones_gym
-- Recordatorios a enviar por WhatsApp (creados por el cron o al inscribir)
-- ============================================================
CREATE TABLE IF NOT EXISTS `notificaciones_gym` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `inscripcion_id` int(11) NOT NULL,
  `horas_antes` int(11) NOT NULL DEFAULT 24 COMMENT 'Horas antes de la clase para enviar',
  `fecha_envio` datetime NOT NULL COMMENT 'Momento exacto en que se debe enviar',
  `estado` enum('pendiente','enviada','fallida') NOT NULL DEFAULT 'pendiente',
  `enviada_en` datetime DEFAULT NULL,
  `ultimo_error` text DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fecha_envio` (`fecha_envio`),
  KEY `idx_estado` (`estado`),
  KEY `idx_inscripcion` (`inscripcion_id`),
  FOREIGN KEY (`inscripcion_id`) REFERENCES `inscripciones`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- TABLA: mensajes_envio_log
-- Registro de mensajes WhatsApp enviados
-- ============================================================
CREATE TABLE IF NOT EXISTS `mensajes_envio_log` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `canal` enum('whatsapp','correo') NOT NULL DEFAULT 'whatsapp',
  `origen` varchar(64) NOT NULL DEFAULT '' COMMENT 'recordatorio, confirmacion, cancelacion',
  `socio_id` int(11) DEFAULT NULL,
  `inscripcion_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_socio` (`socio_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLA: whatsapp_sesiones
-- Sesiones temporales para el webhook (por si se necesita flujo)
-- ============================================================
CREATE TABLE IF NOT EXISTS `whatsapp_sesiones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `telefono` varchar(32) NOT NULL,
  `socio_id` int(11) DEFAULT NULL,
  `estado` varchar(50) NOT NULL,
  `payload_json` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_telefono` (`telefono`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- FIN DEL SCHEMA
-- ============================================================
COMMIT;
