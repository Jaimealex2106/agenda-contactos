-- =========================================================
-- Agenda de Contactos - Script de base de datos (MySQL / MariaDB)
-- Ejecutar en phpMyAdmin o en la consola MySQL del hosting.
-- =========================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS usuarios (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    nombre_de_usuario VARCHAR(50)  NOT NULL UNIQUE,
    password          VARCHAR(255) NOT NULL,          -- hash generado con password_hash()
    foto              VARCHAR(255) NULL,
    token             VARCHAR(255) NULL,
    token_expiracion  DATETIME     NULL,
    fecha_registro    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contactos (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id     INT          NOT NULL,
    nombre         VARCHAR(100) NOT NULL,
    apellido       VARCHAR(100) NULL,
    telefono       VARCHAR(20)  NOT NULL,
    email          VARCHAR(120) NULL,
    direccion      VARCHAR(255) NULL,
    notas          TEXT         NULL,
    foto           VARCHAR(255) NOT NULL,
    fecha_creacion TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_contactos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Usuario de prueba: admin / 123456  (cámbialo o bórralo en producción)
INSERT IGNORE INTO usuarios (nombre_de_usuario, password)
VALUES ('admin', '$2y$10$BrAHzzxEjxuDiG8V7bFxLeDLK2XOg0ZXM/IknlQSPgg//Pp.N4K3O');
