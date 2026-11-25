-- ============================================================================
-- Esta versión conserva la estructura original de seis tablas.
-- Se corrigieron las reglas de integridad señaladas en la revisión que me hizo el docente.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS control_prestamos
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE control_prestamos;

-- ============================================================================
-- TABLA: categorias
-- ============================================================================

CREATE TABLE IF NOT EXISTS categorias (
    categoria_id INT UNSIGNED AUTO_INCREMENT,
    nombre VARCHAR(80) NOT NULL,
    descripcion VARCHAR(255),
    activo TINYINT(1) NOT NULL DEFAULT 1,

    CONSTRAINT pk_categorias PRIMARY KEY (categoria_id),
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre),
    CONSTRAINT chk_categorias_activo
        CHECK (activo IN (0, 1))
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: equipos
-- ============================================================================

CREATE TABLE IF NOT EXISTS equipos (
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
        CHECK (
            estado IN (
                'DISPONIBLE',
                'PRESTADO',
                'MANTENIMIENTO',
                'BAJA'
            )
        ),

    CONSTRAINT chk_equipos_condicion
        CHECK (
            condicion IN (
                'BUENA',
                'REGULAR',
                'DANADA'
            )
        )
) ENGINE=InnoDB;

CREATE INDEX idx_equipos_estado
    ON equipos (estado);

CREATE INDEX idx_equipos_categoria
    ON equipos (categoria_id);

-- ============================================================================
-- TABLA: solicitantes
-- ============================================================================

CREATE TABLE IF NOT EXISTS solicitantes (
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

-- ============================================================================
-- TABLA: usuarios_sistema
-- ============================================================================

CREATE TABLE IF NOT EXISTS usuarios_sistema (
    usuario_id INT UNSIGNED AUTO_INCREMENT,
    nombre_completo VARCHAR(150) NOT NULL,
    nombre_usuario VARCHAR(50) NOT NULL,
    rol_aplicacion VARCHAR(20) NOT NULL DEFAULT 'CONSULTA',
    activo TINYINT(1) NOT NULL DEFAULT 1,

    CONSTRAINT pk_usuarios_sistema PRIMARY KEY (usuario_id),

    CONSTRAINT uq_usuarios_nombre_usuario
        UNIQUE (nombre_usuario),

    CONSTRAINT chk_usuarios_rol
        CHECK (
            rol_aplicacion IN (
                'ADMINISTRADOR',
                'CONSULTA'
            )
        ),

    CONSTRAINT chk_usuarios_activo
        CHECK (activo IN (0, 1))
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: prestamos
--
-- equipo_activo_unico solamente contiene equipo_id cuando el préstamo está
-- ACTIVO. Para préstamos DEVUELTOS o CANCELADOS su valor es NULL.
--
-- La restricción UNIQUE permite conservar muchos préstamos históricos,
-- pero solo uno ACTIVO para cada equipo.
-- ============================================================================

CREATE TABLE IF NOT EXISTS prestamos (
    prestamo_id INT UNSIGNED AUTO_INCREMENT,
    equipo_id INT UNSIGNED NOT NULL,
    solicitante_id INT UNSIGNED NOT NULL,
    usuario_prestamo_id INT UNSIGNED NOT NULL,
    fecha_prestamo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_devolucion_prevista DATE NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
    observaciones VARCHAR(255),

    equipo_activo_unico INT UNSIGNED
        GENERATED ALWAYS AS (
            CASE
                WHEN estado = 'ACTIVO' THEN equipo_id
                ELSE NULL
            END
        ) STORED,

    CONSTRAINT pk_prestamos PRIMARY KEY (prestamo_id),

    CONSTRAINT uq_prestamos_equipo_activo
        UNIQUE (equipo_activo_unico),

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
        CHECK (
            estado IN (
                'ACTIVO',
                'DEVUELTO',
                'CANCELADO'
            )
        ),

    CONSTRAINT chk_prestamos_fecha_prevista
        CHECK (
            fecha_devolucion_prevista >= DATE(fecha_prestamo)
        )
) ENGINE=InnoDB;

CREATE INDEX idx_prestamos_equipo
    ON prestamos (equipo_id);

CREATE INDEX idx_prestamos_solicitante
    ON prestamos (solicitante_id);

CREATE INDEX idx_prestamos_estado
    ON prestamos (estado);

CREATE INDEX idx_prestamos_fecha_prevista
    ON prestamos (fecha_devolucion_prevista);

-- ============================================================================
-- TABLA: devoluciones
-- ============================================================================

CREATE TABLE IF NOT EXISTS devoluciones (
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
        CHECK (
            condicion_regreso IN (
                'BUENA',
                'REGULAR',
                'DANADA'
            )
        )
) ENGINE=InnoDB;

CREATE INDEX idx_devoluciones_fecha
    ON devoluciones (fecha_devolucion);

-- ============================================================================
-- DATOS INICIALES
-- ============================================================================
-- ON DUPLICATE KEY UPDATE evita duplicar los registros si el script se ejecuta
-- nuevamente. No se utiliza DROP DATABASE porque no se debe perder información.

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
    )
ON DUPLICATE KEY UPDATE
    descripcion = VALUES(descripcion),
    activo = 1;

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
    )
ON DUPLICATE KEY UPDATE
    nombre_completo = VALUES(nombre_completo),
    rol_aplicacion = VALUES(rol_aplicacion),
    activo = 1;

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
    )
ON DUPLICATE KEY UPDATE
    nombre_completo = VALUES(nombre_completo),
    departamento = VALUES(departamento),
    telefono = VALUES(telefono),
    correo = VALUES(correo),
    activo = 1;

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
    )
ON DUPLICATE KEY UPDATE
    descripcion = VALUES(descripcion),
    marca = VALUES(marca),
    modelo = VALUES(modelo),
    categoria_id = VALUES(categoria_id),
    fecha_registro = VALUES(fecha_registro);

-- ============================================================================
-- TRIGGERS DE INTEGRIDAD
-- ============================================================================

DELIMITER //

-- Impide cambiar manualmente el estado de un equipo de forma incompatible
-- con la existencia de préstamos activos.

DROP TRIGGER IF EXISTS trg_equipos_validar_estado //

CREATE TRIGGER trg_equipos_validar_estado
BEFORE UPDATE ON equipos
FOR EACH ROW
BEGIN
    DECLARE v_prestamos_activos INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_prestamos_activos
    FROM prestamos
    WHERE equipo_id = NEW.equipo_id
      AND estado = 'ACTIVO';

    IF v_prestamos_activos > 0
       AND NEW.estado <> 'PRESTADO' THEN

        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'Un equipo con prestamo ACTIVO debe permanecer PRESTADO';
    END IF;

    IF NEW.estado = 'PRESTADO'
       AND v_prestamos_activos = 0 THEN

        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'Un equipo PRESTADO debe tener un prestamo ACTIVO';
    END IF;
END //

-- Valida que el equipo esté disponible antes de registrar un préstamo.

DROP TRIGGER IF EXISTS trg_prestamos_validar_insert //

CREATE TRIGGER trg_prestamos_validar_insert
BEFORE INSERT ON prestamos
FOR EACH ROW
BEGIN
    DECLARE v_estado_equipo VARCHAR(20);
    DECLARE v_solicitante_activo TINYINT;
    DECLARE v_usuario_activo TINYINT;

    SELECT estado
    INTO v_estado_equipo
    FROM equipos
    WHERE equipo_id = NEW.equipo_id;

    IF NEW.estado = 'ACTIVO'
       AND v_estado_equipo <> 'DISPONIBLE' THEN

        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'No se puede prestar un equipo que no esta DISPONIBLE';
    END IF;

    SELECT activo
    INTO v_solicitante_activo
    FROM solicitantes
    WHERE solicitante_id = NEW.solicitante_id;

    IF v_solicitante_activo <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'El solicitante debe estar activo';
    END IF;

    SELECT activo
    INTO v_usuario_activo
    FROM usuarios_sistema
    WHERE usuario_id = NEW.usuario_prestamo_id;

    IF v_usuario_activo <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'El usuario que registra debe estar activo';
    END IF;
END //

-- Al crear un préstamo activo, el equipo pasa a PRESTADO.

DROP TRIGGER IF EXISTS trg_prestamos_sincronizar_insert //

CREATE TRIGGER trg_prestamos_sincronizar_insert
AFTER INSERT ON prestamos
FOR EACH ROW
BEGIN
    IF NEW.estado = 'ACTIVO' THEN
        UPDATE equipos
        SET estado = 'PRESTADO'
        WHERE equipo_id = NEW.equipo_id;
    END IF;
END //

-- Impide marcar un préstamo como DEVUELTO sin una devolución registrada.

DROP TRIGGER IF EXISTS trg_prestamos_validar_update //

CREATE TRIGGER trg_prestamos_validar_update
BEFORE UPDATE ON prestamos
FOR EACH ROW
BEGIN
    DECLARE v_devoluciones INT DEFAULT 0;
    DECLARE v_estado_equipo VARCHAR(20);

    IF NEW.estado = 'DEVUELTO'
       AND OLD.estado <> 'DEVUELTO' THEN

        SELECT COUNT(*)
        INTO v_devoluciones
        FROM devoluciones
        WHERE prestamo_id = OLD.prestamo_id;

        IF v_devoluciones = 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT =
                    'Un prestamo no puede marcarse DEVUELTO sin una devolucion';
        END IF;
    END IF;

    IF NEW.estado = 'ACTIVO'
       AND OLD.estado <> 'ACTIVO' THEN

        SELECT estado
        INTO v_estado_equipo
        FROM equipos
        WHERE equipo_id = NEW.equipo_id;

        IF v_estado_equipo <> 'DISPONIBLE' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT =
                    'Solo se puede activar un prestamo para un equipo DISPONIBLE';
        END IF;
    END IF;

    IF OLD.estado = 'ACTIVO'
       AND NEW.estado = 'ACTIVO'
       AND OLD.equipo_id <> NEW.equipo_id THEN

        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'No se puede cambiar el equipo de un prestamo activo';
    END IF;
END //

-- Sincroniza el estado del equipo cuando cambia el préstamo.

DROP TRIGGER IF EXISTS trg_prestamos_sincronizar_update //

CREATE TRIGGER trg_prestamos_sincronizar_update
AFTER UPDATE ON prestamos
FOR EACH ROW
BEGIN
    IF NEW.estado = 'ACTIVO'
       AND OLD.estado <> 'ACTIVO' THEN

        UPDATE equipos
        SET estado = 'PRESTADO'
        WHERE equipo_id = NEW.equipo_id;

    ELSEIF NEW.estado = 'CANCELADO'
       AND OLD.estado = 'ACTIVO' THEN

        UPDATE equipos
        SET estado = 'DISPONIBLE'
        WHERE equipo_id = OLD.equipo_id;

    ELSEIF NEW.estado = 'DEVUELTO'
       AND OLD.estado <> 'DEVUELTO' THEN

        UPDATE equipos e
        INNER JOIN devoluciones d
            ON d.prestamo_id = NEW.prestamo_id
        SET e.estado =
            CASE
                WHEN d.condicion_regreso = 'DANADA'
                    THEN 'MANTENIMIENTO'
                ELSE 'DISPONIBLE'
            END
        WHERE e.equipo_id = NEW.equipo_id;
    END IF;
END //

-- Solo se permite devolver un préstamo ACTIVO.

DROP TRIGGER IF EXISTS trg_devoluciones_validar_insert //

CREATE TRIGGER trg_devoluciones_validar_insert
BEFORE INSERT ON devoluciones
FOR EACH ROW
BEGIN
    DECLARE v_estado_prestamo VARCHAR(20);
    DECLARE v_usuario_activo TINYINT;

    SELECT estado
    INTO v_estado_prestamo
    FROM prestamos
    WHERE prestamo_id = NEW.prestamo_id;

    IF v_estado_prestamo <> 'ACTIVO' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'Solo se puede registrar la devolucion de un prestamo ACTIVO';
    END IF;

    SELECT activo
    INTO v_usuario_activo
    FROM usuarios_sistema
    WHERE usuario_id = NEW.usuario_devolucion_id;

    IF v_usuario_activo <> 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'El usuario que recibe debe estar activo';
    END IF;
END //

-- Al registrar una devolución, el préstamo pasa a DEVUELTO.

DROP TRIGGER IF EXISTS trg_devoluciones_sincronizar_insert //

CREATE TRIGGER trg_devoluciones_sincronizar_insert
AFTER INSERT ON devoluciones
FOR EACH ROW
BEGIN
    UPDATE prestamos
    SET estado = 'DEVUELTO'
    WHERE prestamo_id = NEW.prestamo_id;
END //

-- Protege el historial de devoluciones.

DROP TRIGGER IF EXISTS trg_devoluciones_proteger_update //

CREATE TRIGGER trg_devoluciones_proteger_update
BEFORE UPDATE ON devoluciones
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Las devoluciones forman parte del historial y no se editan';
END //

DROP TRIGGER IF EXISTS trg_devoluciones_proteger_delete //

CREATE TRIGGER trg_devoluciones_proteger_delete
BEFORE DELETE ON devoluciones
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Las devoluciones forman parte del historial y no se eliminan';
END //

DELIMITER ;
