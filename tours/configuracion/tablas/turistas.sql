CREATE TABLE IF NOT EXISTS turistas (
    id INT(11) NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(80) DEFAULT NULL,
    apellido VARCHAR(80) DEFAULT NULL,
    correo VARCHAR(150) DEFAULT NULL,
    telefono VARCHAR(25) NOT NULL,
    fecha_registtro TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_turistas_correo (correo)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
