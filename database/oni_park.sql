CREATE DATABASE IF NOT EXISTS oni_park
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE oni_park;

-- =====================================
-- TABLA DE ROLES
-- =====================================

CREATE TABLE IF NOT EXISTS roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO roles (nombre) VALUES
('Administrador'),
('Operador'),
('Cliente');

-- =====================================
-- TABLA DE USUARIOS
-- =====================================

CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    id_rol INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    estado ENUM('Activo', 'Inactivo')
        DEFAULT 'Activo',
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_rol) REFERENCES roles(id_rol)
) ENGINE=InnoDB;

-- =====================================
-- TABLA DE CLIENTES
-- =====================================

CREATE TABLE IF NOT EXISTS clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT UNIQUE NULL,
    tipo_cliente ENUM('Anonimo', 'Pensionado') NOT NULL,
    nombre VARCHAR(100) NULL,
    rfc VARCHAR(13) UNIQUE NULL,
    codigo_qr VARCHAR(100) NOT NULL UNIQUE,
    estado ENUM('Activo', 'Inactivo')
        DEFAULT 'Activo',
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

-- =====================================
-- TIPOS DE VEHICULOS
-- =====================================

CREATE TABLE IF NOT EXISTS tipos_vehiculo (
    id_tipo INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO tipos_vehiculo (nombre) VALUES
('Automovil'),
('Motocicleta'),
('Camioneta');

-- =====================================
-- TABLA DE VEHICULOS
-- =====================================

CREATE TABLE IF NOT EXISTS vehiculos (
    id_vehiculo INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    id_tipo INT NOT NULL,
    placa VARCHAR(15) NOT NULL UNIQUE,
    marca VARCHAR(50) NULL,
    modelo VARCHAR(50) NULL,
    color VARCHAR(30) NULL,

    FOREIGN KEY (id_cliente)
        REFERENCES clientes(id_cliente),

    FOREIGN KEY (id_tipo)
        REFERENCES tipos_vehiculo(id_tipo)
) ENGINE=InnoDB;
-- =====================================
-- TABLA DE ESPACIOS
-- =====================================

CREATE TABLE IF NOT EXISTS espacios (
    id_espacio INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(10) NOT NULL UNIQUE,
    estado ENUM(
        'Disponible',
        'Ocupado',
        'Mantenimiento'
    ) NOT NULL DEFAULT 'Disponible'
) ENGINE=InnoDB;

INSERT IGNORE INTO espacios (numero) VALUES
('A-01'),
('A-02'),
('A-03'),
('A-04'),
('A-05'),
('A-06'),
('A-07'),
('A-08'),
('A-09'),
('A-10');
-- =====================================
-- TABLA DE TARIFAS
-- =====================================

CREATE TABLE IF NOT EXISTS tarifas (
    id_tarifa INT AUTO_INCREMENT PRIMARY KEY,
    id_espacio INT NOT NULL,
    horas_minimas INT NOT NULL DEFAULT 1,
    precio_hora DECIMAL(10,2) NOT NULL,
    estado ENUM('Activa', 'Inactiva')
        NOT NULL DEFAULT 'Activa',
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_espacio)
        REFERENCES espacios(id_espacio)
) ENGINE=InnoDB;
INSERT INTO tarifas (
    id_espacio,
    horas_minimas,
    precio_hora
)
SELECT e.id_espacio, 1, 20.00
FROM espacios e
WHERE NOT EXISTS (
    SELECT 1 FROM tarifas t
    WHERE t.id_espacio = e.id_espacio
) ENGINE=InnoDB;

-- =====================================
-- TABLA DE DESCUENTOS
-- =====================================

CREATE TABLE IF NOT EXISTS descuentos (
    id_descuento INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    tipo_cliente ENUM('Anonimo', 'Pensionado')
        NOT NULL,
    horas_desde INT NOT NULL,
    horas_hasta INT NULL,
    porcentaje DECIMAL(5,2) NOT NULL,
    estado ENUM('Activo', 'Inactivo')
        NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB;

INSERT INTO descuentos (nombre, tipo_cliente, horas_desde, horas_hasta, porcentaje)
SELECT 'Pensionado basico', 'Pensionado', 1, 2, 5 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM descuentos WHERE nombre = 'Pensionado basico');

INSERT INTO descuentos (nombre, tipo_cliente, horas_desde, horas_hasta, porcentaje)
SELECT 'Pensionado intermedio', 'Pensionado', 3, 4, 10 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM descuentos WHERE nombre = 'Pensionado intermedio');

INSERT INTO descuentos (nombre, tipo_cliente, horas_desde, horas_hasta, porcentaje)
SELECT 'Pensionado extendido', 'Pensionado', 5, 8, 15 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM descuentos WHERE nombre = 'Pensionado extendido');

INSERT INTO descuentos (nombre, tipo_cliente, horas_desde, horas_hasta, porcentaje)
SELECT 'Pensionado prolongado', 'Pensionado', 9, 12, 20 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM descuentos WHERE nombre = 'Pensionado prolongado');

INSERT INTO descuentos (nombre, tipo_cliente, horas_desde, horas_hasta, porcentaje)
SELECT 'Pensionado especial', 'Pensionado', 13, NULL, 25 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM descuentos WHERE nombre = 'Pensionado especial');

INSERT INTO descuentos (nombre, tipo_cliente, horas_desde, horas_hasta, porcentaje)
SELECT 'Anonimo extendido', 'Anonimo', 5, 8, 5 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM descuentos WHERE nombre = 'Anonimo extendido');

INSERT INTO descuentos (nombre, tipo_cliente, horas_desde, horas_hasta, porcentaje)
SELECT 'Anonimo prolongado', 'Anonimo', 9, 12, 10 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM descuentos WHERE nombre = 'Anonimo prolongado');

INSERT INTO descuentos (nombre, tipo_cliente, horas_desde, horas_hasta, porcentaje)
SELECT 'Anonimo especial', 'Anonimo', 13, NULL, 15 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM descuentos WHERE nombre = 'Anonimo especial');

-- =====================================
-- TABLA DE OPERADORES
-- =====================================

CREATE TABLE IF NOT EXISTS operadores (
    id_operador INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL UNIQUE,
    numero_empleado VARCHAR(20) NOT NULL UNIQUE,
    telefono VARCHAR(15) NULL,
    correo VARCHAR(100) NULL,
    codigo_qr VARCHAR(100) NOT NULL UNIQUE,
    fecha_contratacion DATE NOT NULL,
    estado ENUM('Activo', 'Inactivo')
        NOT NULL DEFAULT 'Activo',

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;

-- =====================================
-- TABLA DE TURNOS
-- =====================================

CREATE TABLE IF NOT EXISTS turnos (
    id_turno INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    hora_entrada TIME NOT NULL,
    hora_salida TIME NOT NULL,
    tolerancia_minutos INT NOT NULL DEFAULT 10,
    limite_falta_minutos INT NOT NULL DEFAULT 60,
    estado ENUM('Activo', 'Inactivo')
        NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB;

INSERT IGNORE INTO turnos (
    nombre,
    hora_entrada,
    hora_salida
) VALUES
('Matutino', '06:00:00', '14:00:00'),
('Vespertino', '14:00:00', '22:00:00'),
('Nocturno', '22:00:00', '06:00:00');

-- =====================================
-- ASIGNACIONES DE TURNOS
-- =====================================

CREATE TABLE IF NOT EXISTS asignaciones_turno (
    id_asignacion INT AUTO_INCREMENT PRIMARY KEY,
    id_operador INT NOT NULL,
    id_turno INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NULL,
    estado ENUM('Activa', 'Finalizada')
        NOT NULL DEFAULT 'Activa',

    FOREIGN KEY (id_operador)
        REFERENCES operadores(id_operador),

    FOREIGN KEY (id_turno)
        REFERENCES turnos(id_turno)
) ENGINE=InnoDB;

-- =====================================
-- TABLA DE ASISTENCIAS
-- =====================================

CREATE TABLE IF NOT EXISTS asistencias (
    id_asistencia INT AUTO_INCREMENT PRIMARY KEY,
    id_asignacion INT NOT NULL,
    fecha DATE NOT NULL,
    entrada_programada DATETIME NOT NULL,
    salida_programada DATETIME NOT NULL,
    entrada_real DATETIME NULL,
    salida_real DATETIME NULL,
    minutos_retardo INT NOT NULL DEFAULT 0,

    estado ENUM(
        'Pendiente',
        'Asistencia',
        'Retardo',
        'Falta'
    ) NOT NULL DEFAULT 'Pendiente',

    estado_turno ENUM(
        'Pendiente',
        'En curso',
        'Finalizado'
    ) NOT NULL DEFAULT 'Pendiente',

    observaciones VARCHAR(255) NULL,

    FOREIGN KEY (id_asignacion)
        REFERENCES asignaciones_turno(id_asignacion),

    UNIQUE (id_asignacion, fecha)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS registros (
    id_registro INT AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(30) NOT NULL UNIQUE,
    id_vehiculo INT NOT NULL,
    id_espacio INT NOT NULL,
    id_tarifa INT NOT NULL,
    id_descuento INT NULL,
    id_asistencia INT NULL,
    id_usuario_entrada INT NOT NULL,
    id_usuario_salida INT NULL,

    entrada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    salida DATETIME NULL,

    horas_contratadas INT NOT NULL DEFAULT 1,
    horas_cobradas INT NOT NULL DEFAULT 0,
    horas_minimas INT NOT NULL DEFAULT 1,

    precio_hora DECIMAL(10,2) NOT NULL,
    porcentaje_descuento DECIMAL(5,2) DEFAULT 0.00,
    subtotal DECIMAL(10,2) DEFAULT 0.00,
    descuento DECIMAL(10,2) DEFAULT 0.00,
    excedente DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) DEFAULT 0.00,

    estado_pago ENUM(
        'Pendiente',
        'Pagado',
        'Cancelado'
    ) NOT NULL DEFAULT 'Pendiente',

    estado_registro ENUM(
        'Activo',
        'Finalizado',
        'Cancelado'
    ) NOT NULL DEFAULT 'Activo',

    FOREIGN KEY (id_vehiculo)
        REFERENCES vehiculos(id_vehiculo),

    FOREIGN KEY (id_espacio)
        REFERENCES espacios(id_espacio),

    FOREIGN KEY (id_tarifa)
        REFERENCES tarifas(id_tarifa),

    FOREIGN KEY (id_descuento)
        REFERENCES descuentos(id_descuento),

    FOREIGN KEY (id_asistencia)
        REFERENCES asistencias(id_asistencia),

    FOREIGN KEY (id_usuario_entrada)
        REFERENCES usuarios(id_usuario),

    FOREIGN KEY (id_usuario_salida)
        REFERENCES usuarios(id_usuario),

    INDEX idx_entrada (entrada),
    INDEX idx_salida (salida),
    INDEX idx_estado (estado_registro)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY,
    id_registro INT NOT NULL,
    id_usuario INT NOT NULL,

    concepto ENUM(
        'Estacionamiento',
        'Excedente'
    ) NOT NULL,

    monto DECIMAL(10,2) NOT NULL,

    fecha_pago DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    estado ENUM(
        'Pagado',
        'Cancelado'
    ) NOT NULL DEFAULT 'Pagado',

    FOREIGN KEY (id_registro)
        REFERENCES registros(id_registro),

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS tickets (
    id_ticket INT AUTO_INCREMENT PRIMARY KEY,
    id_registro INT NOT NULL UNIQUE,

    codigo_validacion VARCHAR(100) NOT NULL UNIQUE,
    codigo_qr VARCHAR(255) NOT NULL UNIQUE,

    cadena_xml LONGTEXT NOT NULL,
    ruta_xml VARCHAR(255) NULL,
    ruta_qr VARCHAR(255) NULL,

    fecha_generacion DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    estado ENUM(
        'Valido',
        'Utilizado',
        'Cancelado'
    ) NOT NULL DEFAULT 'Valido',

    FOREIGN KEY (id_registro)
        REFERENCES registros(id_registro)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS bitacora (
    id_bitacora INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,

    accion VARCHAR(100) NOT NULL,
    modulo VARCHAR(50) NOT NULL,
    descripcion TEXT NULL,

    fecha DATETIME NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario),

    INDEX idx_fecha (fecha)
) ENGINE=InnoDB;
