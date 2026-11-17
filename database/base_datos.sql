DROP DATABASE IF EXISTS control_prestamos;

CREATE DATABASE control_prestamos
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE control_prestamos;

CREATE TABLE categorias (
    categoria_id INT UNSIGNED AUTO_INCREMENT,
    nombre VARCHAR(80) NOT NULL,
    descripcion VARCHAR(255),
    activo TINYINT(1) NOT NULL DEFAULT 1,

    CONSTRAINT pk_categorias PRIMARY KEY (categoria_id),
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre),
    CONSTRAINT chk_categorias_activo CHECK (activo IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE equipos (
    equipo_id INT UNSIGNED AUTO_INCREMENT,
    numero_inventario VARCHAR(40) NOT NULL,
    descripcion VARCHAR(150) NOT NULL,
    marca VARCHAR(80),
    modelo VARCHAR(80),
    categoria_id INT UNSIGNED NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'DISPONIBLE',
    condicion VARCHAR(20) NOT NULL DEFAULT 'BUENA',
    fecha_registro DATE NOT NULL,
    observaciones VARCHAR(255),

    CONSTRAINT pk_equipos PRIMARY KEY (equipo_id),
    CONSTRAINT uq_equipos_numero_inventario
        UNIQUE (numero_inventario),

    CONSTRAINT fk_equipos_categorias
        FOREIGN KEY (categoria_id)
        REFERENCES categorias (categoria_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_equipos_estado
        CHECK (estado IN (
            'DISPONIBLE',
            'PRESTADO',
            'MANTENIMIENTO',
            'BAJA'
        )),

    CONSTRAINT chk_equipos_condicion
        CHECK (condicion IN (
            'BUENA',
            'REGULAR',
            'DANADA'
        ))
) ENGINE=InnoDB;

CREATE INDEX idx_equipos_estado
    ON equipos (estado);

CREATE INDEX idx_equipos_categoria
    ON equipos (categoria_id);

CREATE TABLE solicitantes (
    solicitante_id INT UNSIGNED AUTO_INCREMENT,
    numero_institucional VARCHAR(30) NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    departamento VARCHAR(100) NOT NULL,
    telefono VARCHAR(25),
    correo VARCHAR(120),
    activo TINYINT(1) NOT NULL DEFAULT 1,

    CONSTRAINT pk_solicitantes PRIMARY KEY (solicitante_id),
    CONSTRAINT uq_solicitantes_numero
        UNIQUE (numero_institucional),
    CONSTRAINT chk_solicitantes_activo
        CHECK (activo IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE usuarios_sistema (
    usuario_id INT UNSIGNED AUTO_INCREMENT,
    nombre_completo VARCHAR(150) NOT NULL,
    nombre_usuario VARCHAR(50) NOT NULL,
    rol_aplicacion VARCHAR(20) NOT NULL DEFAULT 'CONSULTA',
    activo TINYINT(1) NOT NULL DEFAULT 1,

    CONSTRAINT pk_usuarios_sistema PRIMARY KEY (usuario_id),
    CONSTRAINT uq_usuarios_nombre_usuario
        UNIQUE (nombre_usuario),

    CONSTRAINT chk_usuarios_rol
        CHECK (rol_aplicacion IN (
            'ADMINISTRADOR',
            'CONSULTA'
        )),

    CONSTRAINT chk_usuarios_activo
        CHECK (activo IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE prestamos (
    prestamo_id INT UNSIGNED AUTO_INCREMENT,
    equipo_id INT UNSIGNED NOT NULL,
    solicitante_id INT UNSIGNED NOT NULL,
    usuario_prestamo_id INT UNSIGNED NOT NULL,
    fecha_prestamo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_devolucion_prevista DATE NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    observaciones VARCHAR(255),

    CONSTRAINT pk_prestamos PRIMARY KEY (prestamo_id),

    CONSTRAINT fk_prestamos_equipos
        FOREIGN KEY (equipo_id)
        REFERENCES equipos (equipo_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_prestamos_solicitantes
        FOREIGN KEY (solicitante_id)
        REFERENCES solicitantes (solicitante_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_prestamos_usuarios
        FOREIGN KEY (usuario_prestamo_id)
        REFERENCES usuarios_sistema (usuario_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_prestamos_estado
        CHECK (estado IN (
            'ACTIVO',
            'DEVUELTO',
            'CANCELADO'
        ))
) ENGINE=InnoDB;

CREATE INDEX idx_prestamos_equipo
    ON prestamos (equipo_id);

CREATE INDEX idx_prestamos_solicitante
    ON prestamos (solicitante_id);

CREATE INDEX idx_prestamos_estado
    ON prestamos (estado);

CREATE INDEX idx_prestamos_fecha_prevista
    ON prestamos (fecha_devolucion_prevista);

CREATE TABLE devoluciones (
    devolucion_id INT UNSIGNED AUTO_INCREMENT,
    prestamo_id INT UNSIGNED NOT NULL,
    usuario_devolucion_id INT UNSIGNED NOT NULL,
    fecha_devolucion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    condicion_regreso VARCHAR(20) NOT NULL,
    observaciones VARCHAR(255),

    CONSTRAINT pk_devoluciones PRIMARY KEY (devolucion_id),

    CONSTRAINT uq_devoluciones_prestamo
        UNIQUE (prestamo_id),

    CONSTRAINT fk_devoluciones_prestamos
        FOREIGN KEY (prestamo_id)
        REFERENCES prestamos (prestamo_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_devoluciones_usuarios
        FOREIGN KEY (usuario_devolucion_id)
        REFERENCES usuarios_sistema (usuario_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_devoluciones_condicion
        CHECK (condicion_regreso IN (
            'BUENA',
            'REGULAR',
            'DANADA'
        ))
) ENGINE=InnoDB;

CREATE INDEX idx_devoluciones_fecha
    ON devoluciones (fecha_devolucion);

INSERT INTO categorias
    (nombre, descripcion)
VALUES
    (
        'Computadoras portátiles',
        'Laptops y computadoras portátiles para actividades institucionales'
    ),
    (
        'Proyectores',
        'Equipos de proyección para clases y eventos'
    ),
    (
        'Equipos de red',
        'Switches, routers y otros dispositivos de red'
    ),
    (
        'Kits de electrónica',
        'Kits utilizados en prácticas académicas'
    ),
    (
        'Herramientas y diagnóstico',
        'Herramientas para revisión y diagnóstico técnico'
    ),
    (
        'Adaptadores y accesorios',
        'Adaptadores, cables y accesorios tecnológicos'
    );

INSERT INTO usuarios_sistema
    (nombre_completo, nombre_usuario, rol_aplicacion)
VALUES
    (
        'Administrador de soporte',
        'admin_soporte',
        'ADMINISTRADOR'
    ),
    (
        'Consulta de soporte',
        'consulta_soporte',
        'CONSULTA'
    );

INSERT INTO solicitantes
    (
        numero_institucional,
        nombre_completo,
        departamento,
        telefono,
        correo
    )
VALUES
    (
        'EMP-001',
        'María López Hernández',
        'Departamento Académico',
        '555-0101',
        'maria.lopez@institucion.edu'
    ),
    (
        'EMP-002',
        'Carlos Martínez Ruiz',
        'Servicios Administrativos',
        '555-0102',
        'carlos.martinez@institucion.edu'
    ),
    (
        'EMP-003',
        'Sofía Ramírez Torres',
        'Ingeniería y Laboratorios',
        '555-0103',
        'sofia.ramirez@institucion.edu'
    );

INSERT INTO equipos
    (
        numero_inventario,
        descripcion,
        marca,
        modelo,
        categoria_id,
        estado,
        condicion,
        fecha_registro
    )
VALUES
    (
        'EQ-LAP-001',
        'Computadora portátil para préstamo académico',
        'Lenovo',
        'ThinkPad E14',
        1,
        'DISPONIBLE',
        'BUENA',
        '2026-11-01'
    ),
    (
        'EQ-LAP-002',
        'Computadora portátil para préstamo académico',
        'Dell',
        'Latitude 5420',
        1,
        'DISPONIBLE',
        'BUENA',
        '2026-11-01'
    ),
    (
        'EQ-PRO-001',
        'Proyector para aulas y eventos',
        'Epson',
        'PowerLite X49',
        2,
        'DISPONIBLE',
        'BUENA',
        '2026-11-01'
    ),
    (
        'EQ-RED-001',
        'Switch administrable de red',
        'Cisco',
        'SG350-10',
        3,
        'DISPONIBLE',
        'REGULAR',
        '2026-11-01'
    ),
    (
        'EQ-ELE-001',
        'Kit de electrónica para prácticas',
        'Arduino',
        'Starter Kit',
        4,
        'MANTENIMIENTO',
        'DANADA',
        '2026-11-01'
    );

SHOW TABLES;

SELECT * FROM categorias;

SELECT * FROM equipos;

SELECT * FROM solicitantes;

SELECT * FROM usuarios_sistema;
