-- =========================================================
-- ENLAZA Telecom | Portal PICE - Esquema de base de datos
-- Motor: MariaDB 10.5+ (Rocky Linux 9)
-- Uso: mysql -u root -p < db/schema.sql
-- =========================================================
CREATE DATABASE IF NOT EXISTS enlaza_pice
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE enlaza_pice;

-- Usuarios del portal (roles diferenciados)
CREATE TABLE IF NOT EXISTS usuarios (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  usuario       VARCHAR(40)  NOT NULL UNIQUE,
  nombre        VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  rol           ENUM('admin','tecnico','consulta') NOT NULL DEFAULT 'consulta',
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  ultimo_acceso DATETIME NULL,
  creado        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Registro de accesos (inicio / cierre de sesión)
CREATE TABLE IF NOT EXISTS accesos (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  usuario   VARCHAR(40) NOT NULL,
  evento    ENUM('login_ok','login_fallido','logout') NOT NULL,
  ip        VARCHAR(45) NOT NULL,
  fecha     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Sedes de la empresa / clientes
CREATE TABLE IF NOT EXISTS sedes (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nombre  VARCHAR(80)  NOT NULL UNIQUE,
  ciudad  VARCHAR(60)  NOT NULL,
  red     VARCHAR(20)  NOT NULL COMMENT 'Ej. 192.168.10.0/24'
) ENGINE=InnoDB;

-- ===== Aplicación propia: Inventario tecnológico =====
CREATE TABLE IF NOT EXISTS equipos (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  codigo            VARCHAR(20)  NOT NULL UNIQUE COMMENT 'Ej. ENZ-SRV-001',
  tipo              ENUM('Servidor','Router','Switch','Access Point','Central IP','Teléfono IP','PC','Impresora','Cámara IP','UPS','Otro') NOT NULL,
  marca             VARCHAR(50)  NOT NULL,
  modelo            VARCHAR(60)  NOT NULL,
  serie             VARCHAR(60)  NULL UNIQUE,
  ip                VARCHAR(15)  NULL UNIQUE,
  mac               VARCHAR(17)  NULL,
  puerto_check      SMALLINT UNSIGNED NULL COMMENT 'Puerto TCP para verificar disponibilidad',
  sede_id           INT NOT NULL,
  ubicacion         VARCHAR(80)  NOT NULL COMMENT 'Ej. Rack principal, Recepción',
  estado            ENUM('Operativo','Mantenimiento','Averiado','De baja') NOT NULL DEFAULT 'Operativo',
  responsable       VARCHAR(80)  NULL,
  fecha_adquisicion DATE NULL,
  observaciones     TEXT NULL,
  ultimo_check      DATETIME NULL,
  ultimo_resultado  ENUM('En línea','Sin respuesta') NULL,
  creado            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_equipo_sede FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

-- Historial de cambios de cada equipo (trazabilidad)
CREATE TABLE IF NOT EXISTS movimientos (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  equipo_id  INT NULL,
  codigo     VARCHAR(20) NOT NULL,
  accion     ENUM('Registro','Modificación','Eliminación','Verificación') NOT NULL,
  detalle    VARCHAR(255) NOT NULL,
  usuario    VARCHAR(40) NOT NULL,
  fecha      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (equipo_id),
  INDEX (fecha)
) ENGINE=InnoDB;

-- ===== Telefonía IP: directorio corporativo =====
CREATE TABLE IF NOT EXISTS extensiones (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  extension    VARCHAR(6)  NOT NULL UNIQUE,
  nombre       VARCHAR(80) NOT NULL,
  departamento VARCHAR(60) NOT NULL,
  sede_id      INT NOT NULL,
  central      ENUM('PBX1','PBX2') NOT NULL,
  correo       VARCHAR(100) NULL,
  CONSTRAINT fk_ext_sede FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

-- Usuario de aplicación con privilegios mínimos (cambiar la contraseña)
-- Se crea desde scripts/instalar_portal.sh para no publicar credenciales.
