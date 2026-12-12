CREATE DATABASE IF NOT EXISTS sigecodi_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sigecodi_db;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(120) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('recepcion', 'odontologo', 'administrador', 'caja') NOT NULL,
    consultorio VARCHAR(40) DEFAULT 'Consultorio 1',
    activo TINYINT(1) DEFAULT 1,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pacientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    curp VARCHAR(18) NOT NULL UNIQUE,
    nombre_completo VARCHAR(150) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    edad INT NOT NULL,
    alergias VARCHAR(255) DEFAULT 'Ninguna reportada',
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_paciente_nombre (nombre_completo),
    INDEX idx_paciente_curp (curp)
) ENGINE=InnoDB;

CREATE TABLE tabulador_servicios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(20) NOT NULL UNIQUE,
    nombre_servicio VARCHAR(100) NOT NULL,
    categoria ENUM('limpieza', 'exodoncia', 'obturacion', 'diagnostico', 'otro') NOT NULL,
    cuota_recuperacion DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    es_gratuito TINYINT(1) GENERATED ALWAYS AS (IF(cuota_recuperacion <= 0, 1, 0)) STORED,
    activo TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE bloqueos_agenda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    motivo_tipo ENUM('junta', 'capacitacion', 'feriado') NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    creado_por INT NOT NULL,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (creado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE turnos_cola (
    id INT AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(25) NOT NULL UNIQUE,
    paciente_id INT NOT NULL,
    tipo_prioridad ENUM('seguimiento', 'urgencia', 'primera_vez') NOT NULL,
    es_campana TINYINT(1) DEFAULT 0,
    nombre_campana VARCHAR(120) DEFAULT NULL,
    consultorio VARCHAR(40) NOT NULL DEFAULT 'Consultorio 1',
    motivo_llegada VARCHAR(255) NOT NULL,
    estado ENUM('en_espera', 'en_atencion', 'atendido', 'ausente') NOT NULL DEFAULT 'en_espera',
    hora_llegada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    hora_inicio_atencion DATETIME DEFAULT NULL,
    hora_fin_atencion DATETIME DEFAULT NULL,
    odontologo_id INT DEFAULT NULL,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
    FOREIGN KEY (odontologo_id) REFERENCES usuarios(id),
    INDEX idx_cola_estado (estado, hora_llegada)
) ENGINE=InnoDB;

CREATE TABLE expedientes_atenciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    turno_id INT DEFAULT NULL,
    odontologo_id INT NOT NULL,
    servicio_id INT NOT NULL,
    pieza_dental VARCHAR(30) DEFAULT 'General',
    diagnostico TEXT NOT NULL,
    procedimiento_realizado VARCHAR(150) NOT NULL,
    observaciones TEXT,
    estado_tratamiento ENUM('completo', 'pendiente_sesion') NOT NULL DEFAULT 'completo',
    fecha_seguimiento DATE DEFAULT NULL,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
    FOREIGN KEY (turno_id) REFERENCES turnos_cola(id),
    FOREIGN KEY (odontologo_id) REFERENCES usuarios(id),
    FOREIGN KEY (servicio_id) REFERENCES tabulador_servicios(id)
) ENGINE=InnoDB;

CREATE TABLE comprobantes_cobro (
    id INT AUTO_INCREMENT PRIMARY KEY,
    folio_comprobante VARCHAR(30) NOT NULL UNIQUE,
    paciente_id INT NOT NULL,
    atencion_id INT NOT NULL,
    servicio_id INT NOT NULL,
    monto_cuota DECIMAL(10,2) NOT NULL,
    estado_caja ENUM('pendiente_caja', 'validado_caja') NOT NULL DEFAULT 'pendiente_caja',
    emitido_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    validado_en DATETIME DEFAULT NULL,
    validado_por INT DEFAULT NULL,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id),
    FOREIGN KEY (atencion_id) REFERENCES expedientes_atenciones(id),
    FOREIGN KEY (servicio_id) REFERENCES tabulador_servicios(id),
    FOREIGN KEY (validado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE metas_mensuales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    anio INT NOT NULL,
    mes INT NOT NULL,
    meta_atenciones INT NOT NULL DEFAULT 300,
    UNIQUE KEY uq_anio_mes (anio, mes)
) ENGINE=InnoDB;

-- Contraseña inicial para todos los usuarios de prueba: Sigecodi2026!
-- Hash generado con password_hash('Sigecodi2026!', PASSWORD_DEFAULT)
INSERT INTO usuarios (nombre_completo, usuario, password_hash, rol, consultorio) VALUES
('Recepción DIF Central', 'recepcion', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'recepcion', 'Recepción'),
('Dra. Laura Méndez Ruiz', 'odonto1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'odontologo', 'Consultorio Dental 1'),
('Lic. Carlos Herrera Soto', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrador', 'Oficinas Centrales'),
('Caja General DIF', 'caja', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'caja', 'Caja General');

INSERT INTO tabulador_servicios (clave, nombre_servicio, categoria, cuota_recuperacion) VALUES
('SRV-01', 'Limpieza dental (profilaxis)', 'limpieza', 60.00),
('SRV-02', 'Exodoncia simple', 'exodoncia', 85.00),
('SRV-03', 'Obturación con resina', 'obturacion', 95.00),
('SRV-04', 'Diagnóstico y revisión clínica', 'diagnostico', 0.00),
('SRV-05', 'Aplicación de flúor preventiva', 'otro', 0.00);

INSERT INTO pacientes (curp, nombre_completo, telefono, edad, alergias) VALUES
('CURP900101HMCR01', 'Sofía Elena Ramírez Cruz', '7151002030', 36, 'Penicilina'),
('CURP150512HVZR02', 'Mateo Gael Hernández López', '7151002044', 11, 'Ninguna reportada'),
('CURP821120HMCR03', 'Armando José Castillo Silva', '7151002059', 44, 'Ninguna reportada');

INSERT INTO turnos_cola (folio, paciente_id, tipo_prioridad, consultorio, motivo_llegada, estado) VALUES
('FOL-2026-0001', 1, 'primera_vez', 'Consultorio Dental 1', 'Dolor leve al masticar', 'en_espera'),
('FOL-2026-0002', 2, 'seguimiento', 'Consultorio Dental 1', 'Revisión de obturación previa', 'en_espera'),
('FOL-2026-0003', 3, 'urgencia', 'Consultorio Dental 1', 'Inflamación aguda y dolor intenso', 'en_espera');

INSERT INTO metas_mensuales (anio, mes, meta_atenciones) VALUES (2026, 12, 280);