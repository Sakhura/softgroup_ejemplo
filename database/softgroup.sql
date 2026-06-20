-- =============================================================
-- SoftGroup Ltda. — Módulo de Gestión de Solicitudes Internas
-- Archivo: /database/softgroup.sql
-- Propósito: Crear toda la base de datos desde cero.
-- Ejecutar en phpMyAdmin → pestaña SQL, de una sola vez.
-- =============================================================

-- Eliminar y recrear la base de datos para empezar limpio
DROP DATABASE IF EXISTS softgroup_db;
CREATE DATABASE softgroup_db
    CHARACTER SET utf8mb4        -- utf8mb4 soporta tildes, ñ y emojis (utf8 solo 3 bytes)
    COLLATE utf8mb4_unicode_ci;  -- ci = case insensitive (no distingue mayúsculas en búsquedas)

USE softgroup_db;

-- =============================================================
-- TABLA: roles
-- Por qué tabla separada y no ENUM en usuarios:
--   Si usáramos ENUM('Empleado','Tecnico','Jefe') en la tabla usuarios,
--   agregar un nuevo rol requeriría un ALTER TABLE que toca la tabla principal.
--   Con tabla separada, solo hacemos INSERT en roles sin tocar usuarios.
-- =============================================================
CREATE TABLE roles (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE  -- UNIQUE evita duplicar 'Jefe' por error
) ENGINE=InnoDB CHARSET=utf8mb4;

-- Datos semilla: los tres roles del sistema
INSERT INTO roles (nombre) VALUES ('Empleado'), ('Tecnico'), ('Jefe');


-- =============================================================
-- TABLA: estados
-- Por qué incluir 'color' y 'orden' aquí:
--   color: el front puede mostrar badges de color sin hardcodear HEX en CSS.
--           Si el jefe quiere cambiar 'En Proceso' de azul a violeta, solo
--           hace UPDATE en esta tabla, sin tocar ningún archivo PHP/CSS.
--   orden: permite mostrar los estados en un orden lógico (no alfabético).
-- =============================================================
CREATE TABLE estados (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50)  NOT NULL UNIQUE,
    color  CHAR(7)      NOT NULL DEFAULT '#6B7280',  -- HEX con # incluido, ej: '#3B82F6'
    orden  TINYINT      NOT NULL DEFAULT 0            -- Para ordenar el SELECT en formularios
) ENGINE=InnoDB CHARSET=utf8mb4;

INSERT INTO estados (nombre, color, orden) VALUES
    ('Pendiente',   '#F59E0B', 1),  -- Amarillo
    ('En Proceso',  '#3B82F6', 2),  -- Azul
    ('Resuelto',    '#10B981', 3),  -- Verde
    ('Cerrado',     '#6B7280', 4),  -- Gris
    ('Cancelado',   '#EF4444', 5);  -- Rojo


-- =============================================================
-- TABLA: tipos_solicitud
-- Por qué 'activo' en vez de DELETE:
--   Si elimináramos un tipo, las solicitudes antiguas con ese tipo_id
--   quedarían con una FK rota (o serían eliminadas por CASCADE).
--   Con activo=0 el tipo desaparece del formulario pero las solicitudes
--   históricas siguen apuntando al tipo correcto. Esto es "borrado lógico".
-- =============================================================
CREATE TABLE tipos_solicitud (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    activo TINYINT(1)   NOT NULL DEFAULT 1  -- 1=visible en formularios, 0=oculto
) ENGINE=InnoDB CHARSET=utf8mb4;

INSERT INTO tipos_solicitud (nombre) VALUES
    ('Mantención'),
    ('Recursos'),
    ('Soporte Técnico'),
    ('Otro');


-- =============================================================
-- TABLA: usuarios
-- Decisiones de diseño:
--   password VARCHAR(255): bcrypt genera hashes de ~60 chars, pero puede
--     crecer con algoritmos futuros. 255 da margen sin desperdiciar espacio.
--   activo TINYINT(1): borrado lógico. Un usuario deshabilitado no puede
--     hacer login, pero sus solicitudes e historial se conservan íntegros.
--   role_id FK: vincula a la tabla roles. ON DELETE RESTRICT impide borrar
--     un rol que tenga usuarios asignados.
-- =============================================================
CREATE TABLE usuarios (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL,
    apellido   VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,  -- UNIQUE: no puede haber dos con el mismo email
    password   VARCHAR(255) NOT NULL,          -- Siempre almacenado como hash bcrypt
    rol_id     INT UNSIGNED NOT NULL,
    activo     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- MySQL lo llena solo

    CONSTRAINT fk_usuarios_rol
        FOREIGN KEY (rol_id) REFERENCES roles(id)
        ON DELETE RESTRICT   -- No se puede borrar un rol si tiene usuarios
        ON UPDATE CASCADE    -- Si cambia el id del rol, se actualiza aquí también
) ENGINE=InnoDB CHARSET=utf8mb4;


-- =============================================================
-- TABLA: solicitudes
-- Tabla central del sistema.
-- Decisiones de diseño:
--   prioridad ENUM: los valores son fijos y conocidos. A diferencia de roles
--     y tipos, la prioridad nunca necesitará FK ni campos extra.
--   asignado_a NULL: una solicitud nueva no tiene técnico asignado todavía.
--     ON DELETE SET NULL: si el técnico es eliminado, la solicitud NO se borra,
--     solo queda sin asignar.
--   estado_id DEFAULT: apunta al estado 'Pendiente' (id=1 según nuestro seed).
-- =============================================================
CREATE TABLE solicitudes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo       VARCHAR(200) NOT NULL,
    descripcion  TEXT         NOT NULL,
    prioridad    ENUM('Alta','Media','Baja') NOT NULL DEFAULT 'Media',
    estado_id    INT UNSIGNED NOT NULL DEFAULT 1,
    tipo_id      INT UNSIGNED NOT NULL,
    usuario_id   INT UNSIGNED NOT NULL,   -- Quién creó la solicitud
    asignado_a   INT UNSIGNED NULL,       -- Técnico asignado (puede ser NULL)
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
                              ON UPDATE CURRENT_TIMESTAMP,  -- MySQL actualiza solo

    CONSTRAINT fk_solicitudes_estado
        FOREIGN KEY (estado_id) REFERENCES estados(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_solicitudes_tipo
        FOREIGN KEY (tipo_id) REFERENCES tipos_solicitud(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_solicitudes_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_solicitudes_tecnico
        FOREIGN KEY (asignado_a) REFERENCES usuarios(id)
        ON DELETE SET NULL   -- Si se borra el técnico, la solicitud queda sin asignar
        ON UPDATE CASCADE
) ENGINE=InnoDB CHARSET=utf8mb4;


-- =============================================================
-- TABLA: historial_cambios
-- Log de auditoría INMUTABLE.
-- Regla de negocio: NUNCA se hace UPDATE ni DELETE en esta tabla.
--   Cada cambio de estado genera un INSERT nuevo.
--   Esto garantiza trazabilidad completa: quién cambió, cuándo y desde dónde.
-- estado_anterior NULL: la primera entrada (creación) no tiene estado previo.
-- ON DELETE CASCADE en solicitud_id: si se borra una solicitud (cosa que
--   nunca deberíamos hacer), su historial se borra también para no dejar
--   registros huérfanos.
-- =============================================================
CREATE TABLE historial_cambios (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitud_id      INT UNSIGNED NOT NULL,
    usuario_id        INT UNSIGNED NOT NULL,  -- Quién realizó el cambio
    estado_anterior   INT UNSIGNED NULL,       -- NULL en la primera entrada (creación)
    estado_nuevo      INT UNSIGNED NOT NULL,
    comentario        TEXT         NULL,        -- Nota opcional del técnico
    fecha_cambio      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_historial_solicitud
        FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id)
        ON DELETE CASCADE,   -- Si la solicitud se borra, su historial también

    CONSTRAINT fk_historial_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_historial_estado_anterior
        FOREIGN KEY (estado_anterior) REFERENCES estados(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT fk_historial_estado_nuevo
        FOREIGN KEY (estado_nuevo) REFERENCES estados(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB CHARSET=utf8mb4;
