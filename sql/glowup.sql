-- GlowUp · Script de la base de datos (MariaDB 10.4+ / XAMPP)
-- Base: sistema_gestion · 16 tablas · 3FN · nombres en minúsculas
-- Ejecutar completo en phpMyAdmin (pestaña SQL) o en la consola:
--   mysql -u root < sql/glowup.sql
-- ¡OJO! Borra y vuelve a crear la base. Respalda antes si tienes datos.

DROP DATABASE IF EXISTS sistema_gestion;
CREATE DATABASE sistema_gestion CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE sistema_gestion;

-- 1. Catálogos (tablas sin llaves foráneas)
CREATE TABLE rol (
  id_rol INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(30) NOT NULL UNIQUE,
  descripcion VARCHAR(150)
) ENGINE=InnoDB;

CREATE TABLE categoria (
  id_categoria INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE estadopedido (
  id_estado INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE metodopago (
  id_metodo_pago INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 2. Usuarios
CREATE TABLE usuario (
  id_usuario INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(120) NOT NULL UNIQUE,
  contrasena_hash VARCHAR(255) NOT NULL,
  telefono VARCHAR(15),
  id_rol INT NOT NULL,
  CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) REFERENCES rol(id_rol)
) ENGINE=InnoDB;

-- 3. Catálogo de venta
CREATE TABLE producto (
  id_producto INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  imagen VARCHAR(255),
  descripcion TEXT,
  precio_venta DECIMAL(10,2) NOT NULL CHECK (precio_venta >= 0),
  id_categoria INT NOT NULL,
  CONSTRAINT fk_producto_categoria FOREIGN KEY (id_categoria) REFERENCES categoria(id_categoria),
  INDEX idx_producto_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE servicio (
  id_servicio INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  descripcion TEXT,
  precio DECIMAL(10,2) NOT NULL CHECK (precio >= 0),
  duracion INT NOT NULL CHECK (duracion > 0),
  id_categoria INT NOT NULL,
  CONSTRAINT fk_servicio_categoria FOREIGN KEY (id_categoria) REFERENCES categoria(id_categoria)
) ENGINE=InnoDB;

-- Cada fila es un LOTE de entrada. Stock real = SUM(stock) por producto.
CREATE TABLE inventario (
  id_inventario INT AUTO_INCREMENT PRIMARY KEY,
  id_producto INT NOT NULL,
  precio_compra DECIMAL(10,2) NOT NULL CHECK (precio_compra >= 0),
  stock INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
  fecha_ingreso DATE NOT NULL,
  CONSTRAINT fk_inventario_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto),
  INDEX idx_inv_producto_fecha (id_producto, fecha_ingreso)
) ENGINE=InnoDB;

-- 4. Interacción de la clienta
CREATE TABLE favorito (
  id_usuario INT NOT NULL,
  id_producto INT NOT NULL,
  PRIMARY KEY (id_usuario, id_producto),
  CONSTRAINT fk_fav_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE,
  CONSTRAINT fk_fav_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto) ON DELETE CASCADE
) ENGINE=InnoDB;

-- DECISIÓN DEL EQUIPO: la reseña es de PRODUCTO (así lo pide la HU6).
CREATE TABLE resena (
  id_resena INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  id_producto INT NOT NULL,
  calificacion TINYINT NOT NULL CHECK (calificacion BETWEEN 1 AND 5),
  comentario VARCHAR(500),
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_resena_usuario_producto (id_usuario, id_producto),
  CONSTRAINT fk_resena_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE,
  CONSTRAINT fk_resena_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Pedidos en línea
CREATE TABLE pedido (
  id_pedido INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  anticipo DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (anticipo >= 0),
  id_estado INT NOT NULL,
  CONSTRAINT fk_pedido_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
  CONSTRAINT fk_pedido_estado FOREIGN KEY (id_estado) REFERENCES estadopedido(id_estado),
  INDEX idx_pedido_fecha (fecha)
) ENGINE=InnoDB;

CREATE TABLE detallepedidoproducto (
  id_detalle INT AUTO_INCREMENT PRIMARY KEY,
  id_pedido INT NOT NULL,
  id_producto INT NOT NULL,
  cantidad INT NOT NULL CHECK (cantidad > 0),
  precio_unitario DECIMAL(10,2) NOT NULL CHECK (precio_unitario >= 0),
  CONSTRAINT fk_dpp_pedido FOREIGN KEY (id_pedido) REFERENCES pedido(id_pedido) ON DELETE CASCADE,
  CONSTRAINT fk_dpp_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto)
) ENGINE=InnoDB;

CREATE TABLE detallepedidoservicio (
  id_detalle INT AUTO_INCREMENT PRIMARY KEY,
  id_pedido INT NOT NULL,
  id_servicio INT NOT NULL,
  cantidad INT NOT NULL CHECK (cantidad > 0),
  precio_unitario DECIMAL(10,2) NOT NULL CHECK (precio_unitario >= 0),
  CONSTRAINT fk_dps_pedido FOREIGN KEY (id_pedido) REFERENCES pedido(id_pedido) ON DELETE CASCADE,
  CONSTRAINT fk_dps_servicio FOREIGN KEY (id_servicio) REFERENCES servicio(id_servicio)
) ENGINE=InnoDB;

-- 6. Ventas (lo que realmente se cobró)
CREATE TABLE venta (
  id_venta INT AUTO_INCREMENT PRIMARY KEY,
  id_pedido INT NULL UNIQUE,
  id_vendedor INT NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_metodo_pago INT NOT NULL,
  CONSTRAINT fk_venta_pedido FOREIGN KEY (id_pedido) REFERENCES pedido(id_pedido),
  CONSTRAINT fk_venta_vendedor FOREIGN KEY (id_vendedor) REFERENCES usuario(id_usuario),
  CONSTRAINT fk_venta_metodo FOREIGN KEY (id_metodo_pago) REFERENCES metodopago(id_metodo_pago),
  INDEX idx_venta_fecha (fecha)
) ENGINE=InnoDB;

CREATE TABLE detalleventaproducto (
  id_detalle_venta INT AUTO_INCREMENT PRIMARY KEY,
  id_venta INT NOT NULL,
  id_producto INT NOT NULL,
  cantidad INT NOT NULL CHECK (cantidad > 0),
  precio_unitario DECIMAL(10,2) NOT NULL CHECK (precio_unitario >= 0),
  CONSTRAINT fk_dvp_venta FOREIGN KEY (id_venta) REFERENCES venta(id_venta) ON DELETE CASCADE,
  CONSTRAINT fk_dvp_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto)
) ENGINE=InnoDB;

CREATE TABLE detalleventaservicio (
  id_detalle_venta INT AUTO_INCREMENT PRIMARY KEY,
  id_venta INT NOT NULL,
  id_servicio INT NOT NULL,
  cantidad INT NOT NULL CHECK (cantidad > 0),
  precio_unitario DECIMAL(10,2) NOT NULL CHECK (precio_unitario >= 0),
  CONSTRAINT fk_dvs_venta FOREIGN KEY (id_venta) REFERENCES venta(id_venta) ON DELETE CASCADE,
  CONSTRAINT fk_dvs_servicio FOREIGN KEY (id_servicio) REFERENCES servicio(id_servicio)
) ENGINE=InnoDB;

-- 7. Vistas (datos calculados, sin romper la 3FN)
CREATE VIEW v_stock_producto AS
SELECT p.id_producto, p.nombre, COALESCE(SUM(i.stock), 0) AS stock
FROM producto p
LEFT JOIN inventario i ON i.id_producto = p.id_producto
GROUP BY p.id_producto, p.nombre;

CREATE VIEW v_total_pedido AS
SELECT pe.id_pedido,
  COALESCE((SELECT SUM(d.cantidad * d.precio_unitario) FROM detallepedidoproducto d WHERE d.id_pedido = pe.id_pedido), 0)
  + COALESCE((SELECT SUM(d.cantidad * d.precio_unitario) FROM detallepedidoservicio d WHERE d.id_pedido = pe.id_pedido), 0) AS total,
  pe.anticipo
FROM pedido pe;

CREATE VIEW v_total_venta AS
SELECT v.id_venta,
  COALESCE((SELECT SUM(d.cantidad * d.precio_unitario) FROM detalleventaproducto d WHERE d.id_venta = v.id_venta), 0)
  + COALESCE((SELECT SUM(d.cantidad * d.precio_unitario) FROM detalleventaservicio d WHERE d.id_venta = v.id_venta), 0) AS total
FROM venta v;

-- 8. Datos iniciales y de prueba
INSERT INTO rol (id_rol, nombre, descripcion) VALUES
(1, 'Administrador', 'Control total: productos, inventario, pedidos, ventas, usuarios y reportes'),
(2, 'Vendedor', 'Registra ventas en el local, cobra pedidos y consulta stock'),
(3, 'Cliente', 'Compra en el catálogo, guarda favoritos y deja reseñas');

INSERT INTO estadopedido (id_estado, nombre) VALUES
(1, 'Pendiente'), (2, 'Enviado'), (3, 'Entregado'), (4, 'Cancelado');

INSERT INTO metodopago (id_metodo_pago, nombre) VALUES
(1, 'Efectivo'), (2, 'Transferencia');

-- Contraseñas de prueba: Admin123! / Vendedor123! / Cliente123!
INSERT INTO usuario (nombre, correo, contrasena_hash, telefono, id_rol) VALUES
('Administradora Blush', 'admin@glowup.com', '$2y$10$i/Sc47uJHkJWtEGMt3iRQuwBBAlXDVMXDymLBoekAGRzvj8Uhsuvm', '7710000001', 1),
('Vendedora Blush', 'vendedor@glowup.com', '$2y$10$0Av5dXSNfPJ0aR0KR5C9fu0ccXNWGS7aknrP1cQ8phHRmL00tZ8E0', '7710000002', 2),
('Clienta Prueba', 'cliente@glowup.com', '$2y$10$4AR3.qdu39FI4jtQrPpWw.xHroNgaiY9FCkL7IoYJWUxnbfg26qqu', '7710000003', 3);

INSERT INTO categoria (id_categoria, nombre) VALUES
(1, 'Labiales'), (2, 'Rostro'), (3, 'Ojos'), (4, 'Skincare'),
(5, 'Bisutería'), (6, 'Accesorios para el cabello'), (7, 'Bolsos y carteras'), (8, 'Servicios');

INSERT INTO producto (id_producto, nombre, descripcion, imagen, precio_venta, id_categoria) VALUES
(1, 'Labial mate rosa', 'Labial de larga duración, acabado mate.', NULL, 129.00, 1),
(2, 'Gloss brillo nude', 'Brillo labial hidratante.', NULL, 89.00, 1),
(3, 'Base líquida tono medio', 'Cobertura media, 30 ml.', NULL, 249.00, 2),
(4, 'Rubor en polvo coral', 'Rubor compacto con espejo.', NULL, 119.00, 2),
(5, 'Máscara de pestañas', 'Efecto volumen, a prueba de agua.', NULL, 159.00, 3),
(6, 'Paleta de sombras 12', 'Tonos neutros y brillos.', NULL, 299.00, 3),
(7, 'Sérum vitamina C', 'Ilumina y unifica el tono, 30 ml.', NULL, 279.00, 4),
(8, 'Aretes dorados', 'Aretes tipo arracada.', NULL, 99.00, 5),
(9, 'Pinzas para cabello x6', 'Set de pinzas decorativas.', NULL, 59.00, 6),
(10, 'Bolso mini beige', 'Bolso de mano con correa.', NULL, 399.00, 7);

-- Lotes de inventario (el producto 6 queda con stock bajo y el 9 agotado)
INSERT INTO inventario (id_producto, precio_compra, stock, fecha_ingreso) VALUES
(1, 70.00, 20, '2026-11-01'), (1, 72.00, 10, '2026-11-20'),
(2, 45.00, 15, '2026-11-01'),
(3, 150.00, 8, '2026-11-05'),
(4, 60.00, 12, '2026-11-05'),
(5, 85.00, 18, '2026-11-10'),
(6, 180.00, 3, '2026-11-10'),
(7, 160.00, 9, '2026-11-12'),
(8, 40.00, 25, '2026-11-12'),
(9, 25.00, 0, '2026-11-12'),
(10, 220.00, 4, '2026-11-15');

-- Servicios: PENDIENTE confirmar con la dueña. Si no se usan, no se muestran.
INSERT INTO servicio (nombre, descripcion, precio, duracion, id_categoria) VALUES
('Maquillaje social', 'Maquillaje para evento.', 450.00, 60, 8),
('Aplicación de pestañas', 'Pestañas postizas por grupo.', 200.00, 30, 8);