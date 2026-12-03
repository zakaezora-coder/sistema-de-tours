CREATE TABLE IF NOT EXISTS visitas (
    id INT(11) NOT NULL AUTO_INCREMENT,
    turista_id INT(11) NOT NULL,
    nombre_lugar VARCHAR(120) NOT NULL,
    descripcion TEXT DEFAULT NULL,
    dirs VARCHAR(200) NOT NULL,
    fecha DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    guia_id INT(11) NOT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
    PRIMARY KEY (id),
    KEY idx_visitas_turista_id (turista_id),
    KEY idx_visitas_guia_id (guia_id),
    CONSTRAINT fk_visitas_turistas
        FOREIGN KEY (turista_id) REFERENCES turistas (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_visitas_guias
        FOREIGN KEY (guia_id) REFERENCES gia (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
