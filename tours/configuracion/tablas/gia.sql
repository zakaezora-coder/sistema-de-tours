CREATE TABLE IF NOT EXISTS gia (
    id INT(11) NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(80) DEFAULT NULL,
    apellido VARCHAR(80) DEFAULT NULL,
    correo VARCHAR(150) DEFAULT NULL,
    telefono VARCHAR(25) DEFAULT NULL,
    idiomas VARCHAR(150) DEFAULT NULL,
    disponible INT(2) DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_gia_correo (correo)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
