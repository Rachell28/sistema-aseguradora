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

-- 1. Datos para la tabla: usuarios
-- Nota: La contraseña para todos los usuarios es '123456' (encriptada con password_hash de PHP)
INSERT INTO `usuarios` (`id`, `usuario`, `nombre`, `apellido`, `email`, `password`, `rol`, `creado_en`) VALUES
(1, 'admin', 'Carlos', 'Mendoza', 'admin@sistema.com', '$2y$10$mCstSREg8PAn8.0I0/XNfexv7gN7Lid6b3bI6CjS8z7E8ZfF9GaeG', 'Administrador', '2026-07-04 05:46:45'),
(2, 'agente1', 'Juan', 'Pérez', 'juan.perez@sistema.com', '$2y$10$mCstSREg8PAn8.0I0/XNfexv7gN7Lid6b3bI6CjS8z7E8ZfF9GaeG', 'Agente', '2026-07-04 05:46:45'),
(3, 'agente2', 'Ana', 'Martínez', 'ana.mtz@sistema.com', '$2y$10$mCstSREg8PAn8.0I0/XNfexv7gN7Lid6b3bI6CjS8z7E8ZfF9GaeG', 'Agente', '2026-07-04 05:46:45'),
(4, 'liquida1', 'Roberto', 'Gómez', 'roberto.g@sistema.com', '$2y$10$mCstSREg8PAn8.0I0/XNfexv7gN7Lid6b3bI6CjS8z7E8ZfF9GaeG', 'Liquidador', '2026-07-04 05:46:45'),
(5, 'liquida2', 'Patricia', 'Mendoza', 'patricia.m@sistema.com', '$2y$10$mCstSREg8PAn8.0I0/XNfexv7gN7Lid6b3bI6CjS8z7E8ZfF9GaeG', 'Liquidador', '2026-07-04 05:46:45'),
(6, 'user_maria', 'María', 'González', 'maria@email.com', '$2y$10$mCstSREg8PAn8.0I0/XNfexv7gN7Lid6b3bI6CjS8z7E8ZfF9GaeG', 'Agente', '2026-07-04 05:46:45'),
(7, 'user_luis', 'Luis', 'Rodríguez', 'luis@email.com', '$2y$10$mCstSREg8PAn8.0I0/XNfexv7gN7Lid6b3bI6CjS8z7E8ZfF9GaeG', 'Agente', '2026-07-04 05:46:45'),
(8, 'user_carlos', 'Carlos', 'Perez', 'carlos@email.com', '$2y$10$mCstSREg8PAn8.0I0/XNfexv7gN7Lid6b3bI6CjS8z7E8ZfF9GaeG', 'Agente', '2026-07-04 05:46:45'),
(9, 'agente3', 'Elena', 'Espino', 'elena.e@sistema.com', '$2y$10$mCstSREg8PAn8.0I0/XNfexv7gN7Lid6b3bI6CjS8z7E8ZfF9GaeG', 'Agente', '2026-07-04 05:46:45'),
(10, 'agente4', 'Sofia', 'Castillo', 'sofia.c@sistema.com', '$2y$10$mCstSREg8PAn8.0I0/XNfexv7gN7Lid6b3bI6CjS8z7E8ZfF9GaeG', 'Agente', '2026-07-04 05:46:45');

-- 2. Datos para la tabla: asegurados
INSERT INTO `asegurados` (`id`, `cedula`, `nombre`, `apellido`, `fecha_nacimiento`, `email`, `telefono`, `direccion`, `creado_en`) VALUES
(1, '8-100-1001', 'Carlos', 'Perez', '1985-03-12', 'carlos@email.com', '6000-1001', 'Santiago', '2026-07-04 05:46:45'),
(2, '8-100-1002', 'Maria', 'Gonzalez', '1990-07-24', 'maria@email.com', '6000-1002', 'Atalaya', '2026-07-04 05:46:45'),
(3, '8-100-1003', 'Luis', 'Rodriguez', '1978-11-05', 'luis@email.com', '6000-1003', 'La Mesa', '2026-07-04 05:46:45'),
(4, '4-777-1234', 'Ana', 'Martínez', '1993-11-30', 'ana.mtz@email.com', '6455-8899', 'David, Chiriquí', '2026-07-04 05:46:45'),
(5, '8-555-9876', 'Luis', 'Delgado', '1982-07-04', 'luis.delgado@email.com', '6322-1144', 'Betania, Panamá', '2026-07-04 05:46:45'),
(6, '7-666-4321', 'Elena', 'Espino', '1988-04-18', 'elena.e@email.com', '6211-7788', 'Las Tablas', '2026-07-04 05:46:45'),
(7, '6-777-5555', 'Roberto', 'Gómez', '1975-12-05', 'roberto.g@email.com', '6900-5544', 'Chitré, Herrera', '2026-07-04 05:46:45'),
(8, '3-888-1111', 'Sofia', 'Castillo', '1995-08-25', 'sofia.c@email.com', '6611-2233', 'Colón Centro', '2026-07-04 05:46:45'),
(9, '8-999-0000', 'Ricardo', 'Alvarado', '1969-01-10', 'ricardo.a@email.com', '6512-9876', 'San Miguelito', '2026-07-04 05:46:45'),
(10, '2-100-5555', 'Patricia', 'Mendoza', '1992-03-14', 'patricia.m@email.com', '6877-3344', 'Penonomé, Coclé', '2026-07-04 05:46:45');

-- 3. Datos para la tabla: tipos_seguro
INSERT INTO `tipos_seguro` (`id`, `nombre`, `descripcion`, `coberturas`, `prima_mensual_base`, `activo`, `creado_en`) VALUES
(1, 'Vehicular', 'Seguro para autos contra todo riesgo.', 'Colision, robo, danos a terceros, asistencia vial', 45.00, 1, '2026-07-04 05:46:45'),
(2, 'Vida', 'Seguro de vida individual familiar.', 'Muerte natural, accidental e invalidez total', 30.00, 1, '2026-07-04 05:46:45'),
(3, 'Salud', 'Seguro medico completo nacional.', 'Consultas, hospitalizacion, cirugías y medicamentos', 60.00, 1, '2026-07-04 05:46:45'),
(4, 'Hogar', 'Protección completa estructural y residencial.', 'Incendio, inundación, terremoto y robo residencial', 40.00, 1, '2026-07-04 05:46:45'),
(5, 'Educativo', 'Fondo de ahorro y seguro para estudios superiores.', 'Cobertura universitaria garantizada por invalidez o fallecimiento', 50.00, 1, '2026-07-04 05:46:45'),
(6, 'Empresarial', 'Protección para PYMES y comercios.', 'Daños materiales, responsabilidad civil, robo de inventario', 120.00, 1, '2026-07-04 05:46:45'),
(7, 'Accidentes Personales', 'Cobertura rápida ante imprevistos cotidianos.', 'Gastos médicos por accidente, renta hospitalaria diaria', 15.00, 1, '2026-07-04 05:46:45'),
(8, 'Viajes', 'Seguro de asistencia internacional al viajero.', 'Pérdida de equipaje, emergencias médicas internacionales', 25.00, 1, '2026-07-04 05:46:45'),
(9, 'Responsabilidad Civil', 'Cobertura legal contra daños a terceros.', 'Defensa jurídica, indemnizaciones civiles reguladas', 20.00, 1, '2026-07-04 05:46:45'),
(10, 'Desempleo', 'Protección de ingresos temporales.', 'Pago de cuotas de créditos activos por cesantía', 35.00, 1, '2026-07-04 05:46:45');

-- 4. Datos para la tabla: polizas
INSERT INTO `polizas` (`id`, `numero_poliza`, `asegurado_id`, `tipo_seguro_id`, `fecha_inicio`, `fecha_vencimiento`, `suma_asegurada`, `prima_mensual`, `estado`, `creado_en`) VALUES
(1, 'POL-2026-001', 1, 1, '2026-01-01', '2027-01-01', 15000.00, 45.00, 'activa', '2026-07-04 05:46:45'),
(2, 'POL-2026-002', 2, 3, '2026-01-15', '2027-01-15', 50000.00, 60.00, 'activa', '2026-07-04 05:46:45'),
(3, 'POL-2025-003', 3, 4, '2025-05-10', '2026-05-10', 120000.00, 40.00, '', '2026-07-04 05:46:45'),
(4, 'POL-2026-004', 4, 2, '2026-02-01', '2027-02-01', 100000.00, 30.00, 'activa', '2026-07-04 05:46:45'),
(5, 'POL-2026-005', 5, 1, '2026-03-01', '2027-03-01', 22000.00, 55.00, 'activa', '2026-07-04 05:46:45'),
(6, 'POL-2026-006', 6, 3, '2026-03-10', '2027-03-10', 30000.00, 60.00, 'activa', '2026-07-04 05:46:45'),
(7, 'POL-2025-007', 7, 1, '2025-06-15', '2026-06-15', 120000.00, 45.00, '', '2026-07-04 05:46:45'),
(8, 'POL-2026-008', 8, 4, '2026-04-01', '2027-04-01', 85000.00, 40.00, 'activa', '2026-07-04 05:46:45'),
(9, 'POL-2026-009', 9, 2, '2026-04-15', '2027-04-15', 200000.00, 30.00, 'activa', '2026-07-04 05:46:45'),
(10, 'POL-2026-010', 10, 1, '2026-05-01', '2027-05-01', 18000.00, 50.00, 'activa', '2026-07-04 05:46:45');


-- 5. Datos para la tabla: siniestros
INSERT INTO `siniestros` (`id`, `poliza_id`, `fecha_siniestro`, `descripcion`, `monto_reclamado`, `estado`, `documento`, `creado_en`) VALUES
(1, 1, '2026-06-01', 'Daño del vehículo con objeto estático', 200.50, 'Reportado', 'uploads/siniestros/siniestro_20260704080922_aa4a5e08.jpg', '2026-07-04 06:09:22'),
(2, 5, '2026-04-06', 'Accidente vehicular choque con otro vehículo', 260.00, 'Liquidado', 'uploads/siniestros/siniestro_20260704081243_8f537ca8.webp', '2026-07-04 06:12:43'),
(3, 9, '2026-04-24', 'Invalides psiquiátrica en la toma de decisiones', 150.60, 'Aprobado', 'uploads/siniestros/siniestro_20260704081711_c3258156.webp', '2026-07-04 06:17:11'),
(4, 10, '2026-02-27', 'Robo de rin izquierdo parte delantera del vehículo', 80.50, 'Aprobado', '', '2026-07-04 06:20:44'),
(6, 8, '2026-06-24', 'Perdida completa de vivienda', 50000.00, 'Liquidado', 'uploads/siniestros/siniestro_20260704082622_6ee13960.jpg', '2026-07-04 06:26:22'),
(7, 4, '2026-07-02', 'Muerte natural', 40000.00, 'Reportado', 'uploads/siniestros/siniestro_20260704083138_3c54be3a.webp', '2026-07-04 06:31:38'),
(8, 2, '2026-07-04', 'Exámenes generales por sospecha de fractura luego de una caída', 178.99, 'Liquidado', 'uploads/siniestros/siniestro_20260704083438_db4c213e.pdf', '2026-07-04 06:34:38');

-- 6. Datos para la tabla: liquidaciones
INSERT INTO `liquidaciones` (`id`, `numero_liquidacion`, `siniestro_id`, `monto_aprobado`, `fecha_liquidacion`, `estado_pago`, `creado_en`) VALUES
(1, 'LIQ-20260704-001', 3, 150.00, '2026-07-04', 'pendiente', '2026-07-04 06:17:37'),
(2, 'LIQ-20260704-002', 2, 200.00, '2026-07-04', 'pagado', '2026-07-04 06:18:52'),
(3, 'LIQ-20260704-003', 4, 70.00, '2026-07-04', 'pendiente', '2026-07-04 06:21:23'),
(4, 'LIQ-20260704-004', 6, 50000.00, '2026-07-04', 'pagado', '2026-07-04 06:26:35'),
(5, 'LIQ-20260704-005', 8, 178.06, '2026-07-04', 'pagado', '2026-07-04 06:36:16');
