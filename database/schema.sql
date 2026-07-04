CREATE DATABASE IF NOT EXISTS sistema_aseguradora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_aseguradora;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS liquidaciones;
DROP TABLE IF EXISTS siniestros;
DROP TABLE IF EXISTS polizas;
DROP TABLE IF EXISTS tipos_seguro;
DROP TABLE IF EXISTS asegurados;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(50) NOT NULL UNIQUE,
  nombre VARCHAR(100) NOT NULL,
  apellido VARCHAR(100) NOT NULL DEFAULT '',
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  rol ENUM('Administrador', 'Agente', 'Liquidador') NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE asegurados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cedula VARCHAR(30) NOT NULL UNIQUE,
  nombre VARCHAR(80) NOT NULL,
  apellido VARCHAR(80) NOT NULL,
  fecha_nacimiento DATE NOT NULL DEFAULT '2000-01-01',
  email VARCHAR(120) NOT NULL,
  telefono VARCHAR(30),
  direccion VARCHAR(255),
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE tipos_seguro (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE,
  descripcion TEXT,
  coberturas TEXT NOT NULL,
  prima_mensual_base DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE polizas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero_poliza VARCHAR(30) NOT NULL UNIQUE,
  asegurado_id INT NOT NULL,
  tipo_seguro_id INT NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_vencimiento DATE NOT NULL,
  suma_asegurada DECIMAL(12,2) NOT NULL,
  prima_mensual DECIMAL(10,2) NOT NULL,
  estado ENUM('activa', 'vencida', 'cancelada') NOT NULL DEFAULT 'activa',
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (asegurado_id) REFERENCES asegurados(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (tipo_seguro_id) REFERENCES tipos_seguro(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE siniestros (
  id INT AUTO_INCREMENT PRIMARY KEY,
  poliza_id INT NOT NULL,
  fecha_siniestro DATE NOT NULL,
  descripcion TEXT NOT NULL,
  monto_reclamado DECIMAL(12,2) NOT NULL,
  estado ENUM('Reportado', 'En revision', 'Aprobado', 'Rechazado', 'Liquidado') NOT NULL DEFAULT 'Reportado',
  documento VARCHAR(255),
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (poliza_id) REFERENCES polizas(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE liquidaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero_liquidacion VARCHAR(30) NOT NULL UNIQUE,
  siniestro_id INT NOT NULL UNIQUE,
  monto_aprobado DECIMAL(12,2) NOT NULL,
  fecha_liquidacion DATE NOT NULL,
  estado_pago ENUM('pendiente', 'pagado') NOT NULL DEFAULT 'pendiente',
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (siniestro_id) REFERENCES siniestros(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO usuarios (usuario, nombre, apellido, email, password, rol) VALUES
('admin', 'Admin', 'Principal', 'admin@aseguradora.com', '$2y$10$3FQqwDxhZ59IXK7z4VKwx.YNHUAo5wUZKe1BStS/YaZ65csblvP.W', 'Administrador'),
('agente', 'Agente', 'Comercial', 'agente@aseguradora.com', '$2y$10$3FQqwDxhZ59IXK7z4VKwx.YNHUAo5wUZKe1BStS/YaZ65csblvP.W', 'Agente'),
('liquidador', 'Liquidador', 'General', 'liquidador@aseguradora.com', '$2y$10$3FQqwDxhZ59IXK7z4VKwx.YNHUAo5wUZKe1BStS/YaZ65csblvP.W', 'Liquidador');

INSERT INTO asegurados (cedula, nombre, apellido, fecha_nacimiento, email, telefono, direccion) VALUES
('8-100-1001', 'Carlos', 'Perez', '1985-03-12', 'carlos@email.com', '6000-1001', 'Santiago'),
('8-100-1002', 'Maria', 'Gonzalez', '1990-07-24', 'maria@email.com', '6000-1002', 'Atalaya'),
('8-100-1003', 'Luis', 'Rodriguez', '1978-11-05', 'luis@email.com', '6000-1003', 'La Mesa');

INSERT INTO tipos_seguro (nombre, descripcion, coberturas, prima_mensual_base, activo) VALUES
('Vehicular', 'Seguro para autos.', 'Colision, robo, danos a terceros', 45.00, 1),
('Vida', 'Seguro de vida individual.', 'Muerte natural, accidental e invalidez', 30.00, 1),
('Salud', 'Seguro medico.', 'Consultas, hospitalizacion y medicamentos', 60.00, 1);

INSERT INTO polizas (numero_poliza, asegurado_id, tipo_seguro_id, fecha_inicio, fecha_vencimiento, suma_asegurada, prima_mensual, estado) VALUES
('POL-20260703-001', 1, 1, '2026-01-10', '2027-01-10', 18000.00, 55.00, 'activa'),
('POL-20260703-002', 2, 2, '2026-02-01', '2027-02-01', 50000.00, 32.00, 'activa');

INSERT INTO siniestros (poliza_id, fecha_siniestro, descripcion, monto_reclamado, estado, documento) VALUES
(1, '2026-03-10', 'Colision menor.', 1800.00, 'Aprobado', NULL),
(2, '2026-04-15', 'Reclamo cubierto.', 5000.00, 'Reportado', NULL);

INSERT INTO liquidaciones (numero_liquidacion, siniestro_id, monto_aprobado, fecha_liquidacion, estado_pago) VALUES
('LIQ-20260703-001', 1, 1500.00, '2026-03-18', 'pendiente');

