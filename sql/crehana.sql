-- Sistema de gestion de incidencias de TI - Crehana (trabajo academico, datos supuestos)
-- Generado por scripts/importar_excel.py desde: INSTRUMENTO DE GESTION DE INCIDENCIAS.xlsx
-- Fecha de generacion: 2026-12-07 10:13
-- Importar desde phpMyAdmin con la base ya seleccionada (no crea la base ni usa USE).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `incidencias`;
DROP TABLE IF EXISTS `matriz_niveles`;
DROP TABLE IF EXISTS `escalas`;
DROP TABLE IF EXISTS `niveles`;
DROP TABLE IF EXISTS `riesgos`;
DROP TABLE IF EXISTS `usuarios`;

CREATE TABLE `usuarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario` VARCHAR(50) NOT NULL,
  `nombre` VARCHAR(100) NOT NULL,
  `rol` VARCHAR(20) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `niveles` (
  `nivel` VARCHAR(20) NOT NULL,
  `orden` TINYINT UNSIGNED NOT NULL,
  `color_fondo` CHAR(7) NOT NULL,
  `color_texto` CHAR(7) NOT NULL,
  `descripcion` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`nivel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `escalas` (
  `tipo` VARCHAR(10) NOT NULL,
  `valor` TINYINT UNSIGNED NOT NULL,
  `etiqueta` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`tipo`, `valor`),
  UNIQUE KEY `uq_escalas_etiqueta` (`tipo`, `etiqueta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `matriz_niveles` (
  `urgencia_valor` TINYINT UNSIGNED NOT NULL,
  `impacto_valor` TINYINT UNSIGNED NOT NULL,
  `nivel` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`urgencia_valor`, `impacto_valor`),
  KEY `idx_matriz_nivel` (`nivel`),
  CONSTRAINT `fk_matriz_nivel` FOREIGN KEY (`nivel`) REFERENCES `niveles` (`nivel`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `riesgos` (
  `codigo` VARCHAR(10) NOT NULL,
  `nombre` VARCHAR(150) NOT NULL,
  `area` VARCHAR(150) NOT NULL,
  `responsable` VARCHAR(100) NOT NULL,
  `impacto` TINYINT UNSIGNED NOT NULL,
  `urgencia` TINYINT UNSIGNED NOT NULL,
  `perdida_bruta` DECIMAL(12,2) NULL DEFAULT NULL,
  `perdida_neta` DECIMAL(12,2) NULL DEFAULT NULL,
  `frecuencia` DECIMAL(6,2) NULL DEFAULT NULL,
  `mitigacion` DECIMAL(12,2) NULL DEFAULT NULL,
  `medida` TEXT NULL,
  PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `incidencias` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(15) NOT NULL,
  `riesgo_codigo` VARCHAR(10) NOT NULL,
  `usuario_reporta` VARCHAR(100) NOT NULL,
  `area` VARCHAR(150) NOT NULL,
  `fecha_incidencia` DATETIME NOT NULL,
  `sintomas` TEXT NOT NULL,
  `incidencia` VARCHAR(200) NOT NULL,
  `impacto` TINYINT UNSIGNED NOT NULL,
  `urgencia` TINYINT UNSIGNED NOT NULL,
  `categoria` VARCHAR(100) NOT NULL,
  `responsable` VARCHAR(100) NOT NULL,
  `fecha_resolucion` DATETIME NULL DEFAULT NULL,
  `actividad_resolucion` TEXT NULL,
  `fecha_cierre` DATETIME NULL DEFAULT NULL,
  `duracion` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Minutos entre la incidencia y el cierre',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_incidencias_codigo` (`codigo`),
  KEY `idx_incidencias_fecha` (`fecha_incidencia`),
  KEY `idx_incidencias_riesgo` (`riesgo_codigo`),
  CONSTRAINT `fk_incidencias_riesgo` FOREIGN KEY (`riesgo_codigo`) REFERENCES `riesgos` (`codigo`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `usuarios` (`usuario`, `nombre`, `rol`, `password_hash`, `activo`) VALUES
  ('admin', 'Administrador', 'admin', '$2y$12$q4F/nusbNb9UgQ1K1UMHw.A6pCa.lYZLIZCUv0LCAg8B3nmSfjFH6', 1),
  ('auditor', 'Auditor de TI', 'auditor', '$2y$12$CDLnauJpRGTlNdThKfPGXeGATkHLnnCmHJaSlobjrpPgbZjuuNHkm', 1);

INSERT INTO `niveles` (`nivel`, `orden`, `color_fondo`, `color_texto`, `descripcion`) VALUES
  ('Crítico', 1, '#EE0000', '#FFFFFF', 'Riesgo muy grave. Requiere medidas preventivas urgentes y control permanente.'),
  ('Importante', 2, '#FFFF00', '#111111', 'Medidas preventivas obligatorias. Se controlan fuertemente las variables de riesgo.'),
  ('Apreciable', 3, '#B3E5A1', '#111111', 'Estudiar si es viable introducir medidas preventivas para reducir el nivel.'),
  ('Marginal', 4, '#4EA72E', '#FFFFFF', 'Se vigila, aunque no requiere medidas preventivas de partida.');

INSERT INTO `escalas` (`tipo`, `valor`, `etiqueta`) VALUES
  ('impacto', 1, 'Muy bajo'),
  ('impacto', 2, 'Bajo'),
  ('impacto', 3, 'Medio'),
  ('impacto', 4, 'Alto'),
  ('impacto', 5, 'Muy alto'),
  ('urgencia', 1, 'Muy baja'),
  ('urgencia', 2, 'Baja'),
  ('urgencia', 3, 'Media'),
  ('urgencia', 4, 'Alta'),
  ('urgencia', 5, 'Muy alta');

INSERT INTO `matriz_niveles` (`urgencia_valor`, `impacto_valor`, `nivel`) VALUES
  (1, 1, 'Marginal'),
  (1, 2, 'Marginal'),
  (1, 3, 'Apreciable'),
  (1, 4, 'Apreciable'),
  (1, 5, 'Importante'),
  (2, 1, 'Marginal'),
  (2, 2, 'Apreciable'),
  (2, 3, 'Apreciable'),
  (2, 4, 'Importante'),
  (2, 5, 'Importante'),
  (3, 1, 'Apreciable'),
  (3, 2, 'Apreciable'),
  (3, 3, 'Importante'),
  (3, 4, 'Importante'),
  (3, 5, 'Crítico'),
  (4, 1, 'Apreciable'),
  (4, 2, 'Apreciable'),
  (4, 3, 'Importante'),
  (4, 4, 'Crítico'),
  (4, 5, 'Crítico'),
  (5, 1, 'Apreciable'),
  (5, 2, 'Importante'),
  (5, 3, 'Crítico'),
  (5, 4, 'Crítico'),
  (5, 5, 'Crítico');

INSERT INTO `riesgos` (`codigo`, `nombre`, `area`, `responsable`, `impacto`, `urgencia`) VALUES
  ('RE00-1', 'Disponibilidad del servicio', 'Todas las áreas', 'Jefe de tecnología', 5, 3),
  ('RE00-2', 'Seguridad de la información', 'Tecnología, administración y finanzas', 'Equipo de seguridad', 5, 4),
  ('RE00-3', 'Confidencialidad de datos', 'Tecnología y área legal', 'Área legal', 5, 2),
  ('RE00-4', 'Disponibilidad de pagos', 'Comercial y finanzas', 'Área de finanzas', 4, 3),
  ('RE00-5', 'Integridad de los datos', 'Tecnología (infraestructura)', 'Equipo de infraestructura', 4, 2),
  ('RE00-6', 'Control de accesos', 'Tecnología, recursos humanos y contenido', 'Jefe de TI', 3, 3);

INSERT INTO `incidencias` (`codigo`, `riesgo_codigo`, `usuario_reporta`, `area`, `fecha_incidencia`, `sintomas`, `incidencia`, `impacto`, `urgencia`, `categoria`, `responsable`, `fecha_resolucion`, `actividad_resolucion`, `fecha_cierre`, `duracion`) VALUES
  ('RE00-1-01', 'RE00-1', 'Lucía Ramos Vega', 'Todas las áreas', '2024-01-20 09:40:00', 'La plataforma no responde en ninguna región. Los alumnos no acceden a sus cursos ni completan pagos.', 'Falla del proveedor de nube', 5, 3, 'Disponibilidad del servicio', 'Jefe de tecnología', '2024-01-21 09:40:00', 'Se escaló el caso al proveedor de nube y se publicó un aviso de estado hasta el restablecimiento del servicio.', '2024-01-21 13:40:00', 1680),
  ('RE00-4-01', 'RE00-4', 'Jorge Delgado Ríos', 'Comercial y finanzas', '2024-02-05 12:15:00', 'La pasarela no responde y todos los intentos de pago quedan en espera o fallan.', 'Caída del proveedor de pagos', 4, 3, 'Disponibilidad de pagos', 'Área de finanzas', '2024-02-05 18:15:00', 'Se habilitó el cobro manual por transferencia y se reprocesaron los pagos al restablecerse el servicio.', '2024-02-05 22:15:00', 600),
  ('RE00-2-01', 'RE00-2', 'Andrés Quispe Ticona', 'Tecnología, administración y finanzas', '2024-02-08 08:30:00', 'Varios usuarios reportan correos falsos de acceso y se detectan inicios de sesión no reconocidos.', 'Campaña de phishing con robo de credenciales', 5, 4, 'Seguridad de la información', 'Equipo de seguridad', '2024-02-09 08:30:00', 'Se bloquearon las cuentas comprometidas, se forzó el cambio de contraseñas y se filtró el remitente.', '2024-02-11 08:30:00', 4320),
  ('RE00-3-01', 'RE00-3', 'Patricia Salazar Núñez', 'Tecnología y área legal', '2024-03-12 15:30:00', 'La bitácora muestra la descarga completa de la tabla de alumnos fuera del proceso habitual.', 'Exportación no autorizada de la base de alumnos', 5, 2, 'Confidencialidad de datos', 'Área legal', '2024-03-13 03:30:00', 'Se revocó el acceso del usuario, se evaluó el alcance y se notificó a los titulares afectados.', '2024-03-15 03:30:00', 3600),
  ('RE00-6-01', 'RE00-6', 'Rosa Huamán Castillo', 'Tecnología, recursos humanos y contenido', '2024-03-26 16:20:00', 'La bitácora registra consultas a datos de alumnos desde un puesto que no lo requiere.', 'Consulta de datos de alumnos fuera del perfil asignado', 3, 3, 'Control de accesos', 'Jefe de TI', '2024-03-26 20:20:00', 'Se retiró el permiso, se notificó al jefe del área y se dejó constancia en el registro de accesos.', '2024-03-27 20:20:00', 1680),
  ('RE00-2-02', 'RE00-2', 'Víctor Alarcón Pizarro', 'Tecnología, administración y finanzas', '2024-04-19 07:45:00', 'Los archivos de los equipos administrativos aparecen cifrados con una nota de rescate.', 'Cifrado de equipos del área administrativa', 5, 4, 'Seguridad de la información', 'Equipo de seguridad', '2024-04-22 07:45:00', 'Se aislaron los equipos de la red, se restauró desde copias limpias y se reinstalaron los sistemas.', '2024-04-24 07:45:00', 7200),
  ('RE00-1-02', 'RE00-1', 'Carlos Mendoza Ríos', 'Todas las áreas', '2024-05-14 11:15:00', 'Tras una actualización, la plataforma devuelve errores y el catálogo de cursos no carga.', 'Despliegue defectuoso en producción', 5, 3, 'Disponibilidad del servicio', 'Jefe de tecnología', '2024-05-14 17:15:00', 'Se revirtió el último despliegue y se validó el acceso desde dos redes externas.', '2024-05-14 21:15:00', 600),
  ('RE00-5-01', 'RE00-5', 'Miguel Torres Cueva', 'Tecnología (infraestructura)', '2024-06-18 10:00:00', 'La restauración se interrumpe y el archivo de respaldo se reporta como dañado.', 'Copia corrupta detectada al intentar la restauración', 4, 2, 'Integridad de los datos', 'Equipo de infraestructura', '2024-06-20 10:00:00', 'Se recuperó una copia anterior válida y se activó la verificación automática de integridad.', '2024-06-21 10:00:00', 4320),
  ('RE00-4-02', 'RE00-4', 'Carlos Mendoza Ríos', 'Comercial y finanzas', '2024-06-22 10:00:00', 'Los pagos se procesan en la pasarela pero la plataforma no recibe la confirmación del cobro.', 'Error de integración tras actualización de la API', 4, 3, 'Disponibilidad de pagos', 'Área de finanzas', '2024-06-23 10:00:00', 'Se corrigió la integración con la nueva versión de la API y se conciliaron los cobros pendientes.', '2024-06-23 14:00:00', 1680),
  ('RE00-2-03', 'RE00-2', 'Elena Chávez Bravo', 'Tecnología, administración y finanzas', '2024-07-02 10:10:00', 'Correos que simulan ser de gerencia solicitan transferencias y claves de acceso.', 'Correo fraudulento con suplantación de gerencia', 5, 4, 'Seguridad de la información', 'Equipo de seguridad', '2024-07-03 10:10:00', 'Se alertó a todo el personal, se bloqueó el dominio suplantador y se verificó que no hubo transferencias.', '2024-07-05 10:10:00', 4320),
  ('RE00-3-02', 'RE00-3', 'Sandra Peña Loayza', 'Tecnología y área legal', '2024-08-25 09:50:00', 'Un correo masivo expone las direcciones electrónicas de todos los alumnos destinatarios.', 'Envío masivo de correos con destinatarios visibles', 5, 2, 'Confidencialidad de datos', 'Área legal', '2024-08-26 09:50:00', 'Se solicitó el retiro del correo, se informó a los titulares y se corrigió el procedimiento de envío.', '2024-08-28 09:50:00', 4320),
  ('RE00-6-02', 'RE00-6', 'Elena Chávez Bravo', 'Tecnología, recursos humanos y contenido', '2024-09-13 11:05:00', 'Varios cursos aparecen con precios distintos a los aprobados por el área comercial.', 'Modificación de precios por usuario sin permiso', 3, 3, 'Control de accesos', 'Jefe de TI', '2024-09-14 11:05:00', 'Se restauraron los precios autorizados y se limitó el permiso de edición al área comercial.', '2024-09-15 11:05:00', 2880),
  ('RE00-1-03', 'RE00-1', 'Miguel Torres Cueva', 'Todas las áreas', '2024-10-03 08:05:00', 'El sitio deja de responder por completo y el panel del proveedor reporta la región fuera de servicio.', 'Caída de la región principal', 5, 3, 'Disponibilidad del servicio', 'Jefe de tecnología', '2024-10-04 08:05:00', 'Se trasladó el tráfico a la región alterna y se coordinó el retorno con el proveedor.', '2024-10-04 12:05:00', 1680),
  ('RE00-4-03', 'RE00-4', 'Elena Chávez Bravo', 'Comercial y finanzas', '2024-10-14 16:30:00', 'Tarjetas válidas son rechazadas de forma sistemática al momento de la inscripción.', 'Rechazo masivo de tarjetas por regla de validación', 4, 3, 'Disponibilidad de pagos', 'Área de finanzas', '2024-10-14 20:30:00', 'Se ajustó la regla de validación con el proveedor y se contactó a los alumnos afectados.', '2024-10-15 00:30:00', 480),
  ('RE00-2-04', 'RE00-2', 'Andrés Quispe Ticona', 'Tecnología, administración y finanzas', '2024-11-15 22:05:00', 'Se registra actividad en una consola administrativa desde una ubicación desconocida.', 'Acceso no autorizado por credencial sin MFA', 5, 4, 'Seguridad de la información', 'Equipo de seguridad', '2024-11-17 22:05:00', 'Se revocó la sesión activa, se habilitó MFA en la cuenta y se auditaron los cambios realizados.', '2024-11-19 22:05:00', 5760),
  ('RE00-4-04', 'RE00-4', 'Jorge Delgado Ríos', 'Comercial y finanzas', '2025-01-28 09:20:00', 'La pasarela deja de responder y ninguna inscripción puede completarse.', 'Caída del proveedor de pagos', 4, 3, 'Disponibilidad de pagos', 'Área de finanzas', '2025-01-29 09:20:00', 'Se enrutaron los cobros a la pasarela alterna y se verificó la conciliación del día.', '2025-01-29 13:20:00', 1680),
  ('RE00-6-03', 'RE00-6', 'Rosa Huamán Castillo', 'Tecnología, recursos humanos y contenido', '2025-02-07 21:50:00', 'Se registra un ingreso a la consola administrativa en horario nocturno sin solicitud previa.', 'Acceso a la consola administrativa fuera de horario', 3, 3, 'Control de accesos', 'Jefe de TI', '2025-02-08 01:50:00', 'Se suspendió la sesión, se solicitó descargo al usuario y se restringió el acceso por horario.', '2025-02-09 01:50:00', 1680),
  ('RE00-1-04', 'RE00-1', 'Diana Flores Paredes', 'Todas las áreas', '2025-02-27 19:30:00', 'La plataforma responde con lentitud extrema y rechaza nuevas sesiones en horario pico.', 'Saturación de instancias por alta demanda', 5, 3, 'Disponibilidad del servicio', 'Jefe de tecnología', '2025-02-27 23:30:00', 'Se ampliaron las instancias de aplicación y se habilitó el escalado automático.', '2025-02-28 03:30:00', 480),
  ('RE00-2-05', 'RE00-2', 'Elena Chávez Bravo', 'Tecnología, administración y finanzas', '2025-03-06 09:25:00', 'Ejecutivos de venta reciben enlaces falsos del CRM que solicitan sus credenciales.', 'Campaña de phishing dirigida al área comercial', 5, 4, 'Seguridad de la información', 'Equipo de seguridad', '2025-03-07 09:25:00', 'Se retiraron los correos de los buzones, se restablecieron credenciales y se reforzó el filtro antispam.', '2025-03-09 09:25:00', 4320),
  ('RE00-5-02', 'RE00-5', 'Miguel Torres Cueva', 'Tecnología (infraestructura)', '2025-04-27 09:35:00', 'El trabajo de respaldo termina con error y no existe copia del contenido del periodo.', 'Respaldo de video no ejecutado por falta de espacio', 4, 2, 'Integridad de los datos', 'Equipo de infraestructura', '2025-04-29 09:35:00', 'Se amplió el almacenamiento, se reejecutó el respaldo y se configuró una alerta de capacidad.', '2025-04-30 09:35:00', 4320),
  ('RE00-3-03', 'RE00-3', 'Patricia Salazar Núñez', 'Tecnología y área legal', '2025-05-17 11:40:00', 'Un usuario de otra área consulta registros con datos de tarjetas y documentos de identidad.', 'Acceso de un usuario sin perfil a datos de pago', 5, 2, 'Confidencialidad de datos', 'Área legal', '2025-05-17 23:40:00', 'Se retiró el permiso indebido, se revisó la bitácora completa y se documentó el incidente.', '2025-05-19 23:40:00', 3600),
  ('RE00-6-04', 'RE00-6', 'Sandra Peña Loayza', 'Tecnología, recursos humanos y contenido', '2025-06-20 12:30:00', 'Se descargan videos del catálogo desde una cuenta sin permisos de producción.', 'Descarga de contenido por personal sin autorización', 3, 3, 'Control de accesos', 'Jefe de TI', '2025-06-21 12:30:00', 'Se revocó el permiso de descarga y se aplicó el principio de mínimo privilegio en el área.', '2025-06-22 12:30:00', 2880),
  ('RE00-2-06', 'RE00-2', 'Víctor Alarcón Pizarro', 'Tecnología, administración y finanzas', '2025-06-21 06:50:00', 'Los archivos compartidos dejan de abrirse y muestran una extensión desconocida.', 'Cifrado parcial de servidores de archivos', 5, 4, 'Seguridad de la información', 'Equipo de seguridad', '2025-06-24 06:50:00', 'Se desconectó el servidor afectado, se restauró desde copias inmutables y se analizó el vector de entrada.', '2025-06-26 06:50:00', 7200),
  ('RE00-1-05', 'RE00-1', 'Lucía Ramos Vega', 'Todas las áreas', '2025-07-18 07:50:00', 'La plataforma no responde y el proveedor confirma una interrupción generalizada del servicio.', 'Falla del proveedor de nube', 5, 3, 'Disponibilidad del servicio', 'Jefe de tecnología', '2025-07-19 07:50:00', 'Se activó la región de contingencia y se informó el estado a los alumnos por correo y redes.', '2025-07-19 11:50:00', 1680),
  ('RE00-4-05', 'RE00-4', 'Diana Flores Paredes', 'Comercial y finanzas', '2025-08-09 13:10:00', 'Alumnos con cobro confirmado reportan que el curso continúa bloqueado.', 'Pagos aprobados que no habilitaron el acceso al curso', 4, 3, 'Disponibilidad de pagos', 'Área de finanzas', '2025-08-09 18:10:00', 'Se ejecutó la habilitación manual de los accesos y se corrigió el disparador de activación.', '2025-08-09 22:10:00', 540),
  ('RE00-2-07', 'RE00-2', 'Andrés Quispe Ticona', 'Tecnología, administración y finanzas', '2025-09-30 23:40:00', 'Se detectan cambios de configuración hechos por una cuenta que su titular no reconoce.', 'Robo de credenciales de consola administrativa', 5, 4, 'Seguridad de la información', 'Equipo de seguridad', '2025-10-01 23:40:00', 'Se suspendió la cuenta, se revirtieron los cambios y se activó MFA obligatorio en todas las consolas.', '2025-10-03 23:40:00', 4320),
  ('RE00-1-06', 'RE00-1', 'Carlos Mendoza Ríos', 'Todas las áreas', '2025-11-09 10:20:00', 'El tráfico no se distribuye y una parte de los alumnos recibe error de conexión.', 'Error de configuración en el balanceador', 5, 3, 'Disponibilidad del servicio', 'Jefe de tecnología', '2025-11-09 18:20:00', 'Se corrigió la regla del balanceador y se repartió el tráfico entre ambas regiones.', '2025-11-09 22:20:00', 720),
  ('RE00-6-05', 'RE00-6', 'Rosa Huamán Castillo', 'Tecnología, recursos humanos y contenido', '2026-01-15 08:15:00', 'Una cuenta de un trabajador que ya no labora en la empresa registra accesos recientes.', 'Cuenta de personal cesado que permaneció activa', 3, 3, 'Control de accesos', 'Jefe de TI', '2026-01-15 12:15:00', 'Se desactivó la cuenta y se incorporó la baja de accesos al procedimiento de cese de personal.', '2026-01-16 12:15:00', 1680),
  ('RE00-2-08', 'RE00-2', 'Sandra Peña Loayza', 'Tecnología, administración y finanzas', '2026-02-11 14:20:00', 'Equipos del área de contenido presentan archivos cifrados tras abrir un adjunto de correo.', 'Cifrado de equipos por adjunto malicioso', 5, 4, 'Seguridad de la información', 'Equipo de seguridad', '2026-02-13 14:20:00', 'Se aislaron los equipos, se restauró el contenido desde respaldo y se desplegó EDR en el área.', '2026-02-15 14:20:00', 5760),
  ('RE00-4-06', 'RE00-4', 'Jorge Delgado Ríos', 'Comercial y finanzas', '2026-03-03 08:45:00', 'La conciliación diaria no cuadra y varios cobros no aparecen registrados en la plataforma.', 'Error de conciliación por cambio de credenciales', 4, 3, 'Disponibilidad de pagos', 'Área de finanzas', '2026-03-04 08:45:00', 'Se actualizaron las credenciales del servicio y se reprocesó la conciliación de los días afectados.', '2026-03-04 12:45:00', 1680),
  ('RE00-3-04', 'RE00-3', 'Patricia Salazar Núñez', 'Tecnología y área legal', '2026-03-09 11:20:00', 'Una cuenta de pruebas realiza miles de consultas a la tabla de alumnos en pocos minutos.', 'Consulta masiva de registros desde una cuenta de prueba', 5, 2, 'Confidencialidad de datos', 'Área legal', '2026-03-10 11:20:00', 'Se revocaron los accesos, se notificó a los titulares y a la Autoridad Nacional de Protección de Datos Personales.', '2026-03-12 11:20:00', 4320),
  ('RE00-1-07', 'RE00-1', 'Miguel Torres Cueva', 'Todas las áreas', '2026-04-12 13:45:00', 'La plataforma carga pero no muestra cursos ni avances; las consultas a la base de datos fallan.', 'Caída de la base de datos principal', 5, 3, 'Disponibilidad del servicio', 'Jefe de tecnología', '2026-04-13 13:45:00', 'Se promovió la réplica en alta disponibilidad y se verificó la integridad de los registros.', '2026-04-13 17:45:00', 1680),
  ('RE00-5-03', 'RE00-5', 'Miguel Torres Cueva', 'Tecnología (infraestructura)', '2026-05-14 10:30:00', 'Las copias de los últimos meses ya no figuran en el almacenamiento en nube.', 'Eliminación de copias por política de retención mal configurada', 4, 2, 'Integridad de los datos', 'Equipo de infraestructura', '2026-05-16 10:30:00', 'Se recuperó la copia alterna fuera del proveedor principal y se corrigió la política de retención.', '2026-05-17 10:30:00', 4320),
  ('RE00-2-09', 'RE00-2', 'Andrés Quispe Ticona', 'Tecnología, administración y finanzas', '2026-07-04 08:40:00', 'Alumnos y personal reciben enlaces que imitan la pasarela de pagos de Crehana.', 'Campaña de phishing con enlaces falsos de pago', 5, 4, 'Seguridad de la información', 'Equipo de seguridad', '2026-07-05 08:40:00', 'Se denunció el dominio falso, se avisó a los alumnos y se bloqueó el enlace en el correo corporativo.', '2026-07-07 08:40:00', 4320),
  ('RE00-4-07', 'RE00-4', 'Jorge Delgado Ríos', 'Comercial y finanzas', '2026-07-19 14:05:00', 'Rechazo masivo de pagos con tarjeta y cobros aprobados que no habilitan el acceso al curso.', 'Caída del proveedor de pagos', 4, 3, 'Disponibilidad de pagos', 'Área de finanzas', '2026-07-19 20:05:00', 'Se enrutaron los cobros a la segunda pasarela y se conciliaron las transacciones pendientes.', '2026-07-20 00:05:00', 600),
  ('RE00-1-08', 'RE00-1', 'Lucía Ramos Vega', 'Todas las áreas', '2026-08-25 09:15:00', 'La plataforma no responde. Los alumnos no acceden a sus cursos ni completan el pago de inscripciones.', 'Despliegue defectuoso en producción', 5, 3, 'Disponibilidad del servicio', 'Jefe de tecnología', '2026-08-25 14:15:00', 'Se revirtió el despliegue defectuoso y se trasladó el tráfico a la región de contingencia.', '2026-08-25 18:15:00', 540),
  ('RE00-6-06', 'RE00-6', 'Rosa Huamán Castillo', 'Tecnología, recursos humanos y contenido', '2026-08-28 19:45:00', 'Accesos a módulos de pago fuera de horario y cambios de precios sin registro de aprobación.', 'Acceso a módulos de pago fuera de horario laboral', 3, 3, 'Control de accesos', 'Jefe de TI', '2026-08-29 19:45:00', 'Se suspendió la cuenta involucrada, se revirtieron los cambios y se revisaron los roles del área.', '2026-08-30 19:45:00', 2880);

SET FOREIGN_KEY_CHECKS = 1;
