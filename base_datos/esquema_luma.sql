-- ============================================================================
-- ESQUEMA DE BASE DE DATOS: ÓPTICA LUMA - VENTAS EN LÍNEA
-- Base de datos: u947744031_lumaventasweb
-- Idioma: Español (Regla PERFIL_MAESTRO.md)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `u947744031_lumaventasweb`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `u947744031_lumaventasweb`;

-- 1. Tabla de Configuración del Sistema (Editable desde Admin)
DROP TABLE IF EXISTS `configuracion_sistema`;
CREATE TABLE `configuracion_sistema` (
  `id_configuracion` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `clave_configuracion` VARCHAR(80) NOT NULL UNIQUE,
  `valor_configuracion` TEXT NOT NULL,
  `descripcion_configuracion` VARCHAR(255) NOT NULL,
  `grupo_configuracion` VARCHAR(50) NOT NULL DEFAULT 'general',
  `fecha_actualizacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla de Categorías de Lentes
DROP TABLE IF EXISTS `categorias`;
CREATE TABLE `categorias` (
  `id_categoria` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nombre_categoria` VARCHAR(100) NOT NULL,
  `identificador_url` VARCHAR(100) NOT NULL UNIQUE,
  `descripcion_categoria` VARCHAR(255) NOT NULL,
  `icono_bootstrap` VARCHAR(60) NOT NULL DEFAULT 'bi-eyeglasses',
  `permite_graduacion` TINYINT(1) NOT NULL DEFAULT 1,
  `orden_visualizacion` INT NOT NULL DEFAULT 1,
  `activo` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabla de Productos (Armazones y Lentes de Sol)
DROP TABLE IF EXISTS `productos`;
CREATE TABLE `productos` (
  `id_producto` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `id_categoria` INT UNSIGNED NOT NULL,
  `codigo_sku` VARCHAR(50) NOT NULL UNIQUE,
  `nombre_producto` VARCHAR(150) NOT NULL,
  `subtitulo_producto` VARCHAR(180) NOT NULL,
  `descripcion_producto` TEXT NOT NULL,
  `material_armazon` VARCHAR(80) NOT NULL,
  `color_armazon` VARCHAR(80) NOT NULL,
  `color_hex` VARCHAR(20) NOT NULL DEFAULT '#212529',
  `forma_rostro_recomendada` VARCHAR(120) NOT NULL,
  `medida_ancho_mica_mm` INT NOT NULL DEFAULT 52,
  `medida_puente_mm` INT NOT NULL DEFAULT 18,
  `medida_varilla_mm` INT NOT NULL DEFAULT 142,
  `medida_ancho_total_mm` INT NOT NULL DEFAULT 138,
  `precio_base_armazon` DECIMAL(10,2) NOT NULL,
  `precio_anterior_oferta` DECIMAL(10,2) DEFAULT NULL,
  `existencia_inventario` INT NOT NULL DEFAULT 15,
  `es_destacado` TINYINT(1) NOT NULL DEFAULT 0,
  `etiqueta_promocion` VARCHAR(60) DEFAULT NULL,
  `permite_solo_armazon` TINYINT(1) NOT NULL DEFAULT 1,
  `permite_graduacion` TINYINT(1) NOT NULL DEFAULT 1,
  `es_lente_sol` TINYINT(1) NOT NULL DEFAULT 0,
  `incluye_clip_solar` TINYINT(1) NOT NULL DEFAULT 0,
  `imagen_principal` VARCHAR(255) NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_productos_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias`(`id_categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabla de Materiales de Micas (CR-39, Policarbonato, SuperHi-Index, UltraHi-Index)
DROP TABLE IF EXISTS `micas_materiales`;
CREATE TABLE `micas_materiales` (
  `id_material_mica` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `codigo_material` VARCHAR(40) NOT NULL UNIQUE,
  `nombre_material` VARCHAR(100) NOT NULL,
  `indice_refraccion` VARCHAR(20) NOT NULL,
  `descripcion_corta` VARCHAR(255) NOT NULL,
  `beneficios_material` TEXT NOT NULL,
  `esfera_minima_recomendada` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `esfera_maxima_recomendada` DECIMAL(4,2) NOT NULL DEFAULT 2.00,
  `grosor_relativo_porcentaje` INT NOT NULL DEFAULT 100,
  `precio_adicional` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `etiqueta_sugerencia` VARCHAR(60) DEFAULT NULL,
  `orden_visualizacion` INT NOT NULL DEFAULT 1,
  `activo` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabla de Tratamientos de Micas (Antirreflejante, Antiblueray, Fotocromático, etc.)
DROP TABLE IF EXISTS `micas_tratamientos`;
CREATE TABLE `micas_tratamientos` (
  `id_tratamiento_mica` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `codigo_tratamiento` VARCHAR(50) NOT NULL UNIQUE,
  `nombre_tratamiento` VARCHAR(120) NOT NULL,
  `descripcion_tratamiento` VARCHAR(255) NOT NULL,
  `beneficios_tratamiento` TEXT NOT NULL,
  `efecto_simulador` VARCHAR(50) NOT NULL DEFAULT 'antirreflejante',
  `precio_adicional` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `es_favorito` TINYINT(1) NOT NULL DEFAULT 0,
  `etiqueta_destacada` VARCHAR(60) DEFAULT NULL,
  `orden_visualizacion` INT NOT NULL DEFAULT 1,
  `activo` TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabla de Pedidos (Encabezado de Orden)
DROP TABLE IF EXISTS `pedidos`;
CREATE TABLE `pedidos` (
  `id_pedido` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `folio_pedido` VARCHAR(30) NOT NULL UNIQUE,
  `nombre_cliente` VARCHAR(150) NOT NULL,
  `correo_cliente` VARCHAR(150) NOT NULL,
  `telefono_whatsapp` VARCHAR(30) NOT NULL,
  `calle_numero_envio` VARCHAR(200) NOT NULL,
  `colonia_envio` VARCHAR(120) NOT NULL,
  `codigo_postal_envio` VARCHAR(15) NOT NULL,
  `ciudad_municipio_envio` VARCHAR(120) NOT NULL,
  `estado_republica_envio` VARCHAR(100) NOT NULL,
  `referencias_envio` VARCHAR(255) DEFAULT NULL,
  `metodo_pago` ENUM('tarjeta', 'transferencia_spei') NOT NULL,
  `subtotal_pedido` DECIMAL(10,2) NOT NULL,
  `descuento_aplicado` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `costo_envio` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_pedido` DECIMAL(10,2) NOT NULL,
  `estado_pedido` ENUM('pendiente_pago', 'pagado_en_revision_optica', 'en_laboratorio', 'enviado', 'entregado', 'cancelado') NOT NULL DEFAULT 'pendiente_pago',
  `referencia_pago` VARCHAR(120) DEFAULT NULL,
  `ruta_comprobante_pago` VARCHAR(255) DEFAULT NULL,
  `notas_cliente` TEXT DEFAULT NULL,
  `fecha_pedido` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabla de Detalle de Pedidos (Cada lente configurado en el pedido)
DROP TABLE IF EXISTS `pedidos_detalle`;
CREATE TABLE `pedidos_detalle` (
  `id_detalle_pedido` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `id_pedido` INT UNSIGNED NOT NULL,
  `id_producto` INT UNSIGNED NOT NULL,
  `modalidad_compra` ENUM('solo_armazon', 'sin_graduacion_proteccion', 'graduado_receta', 'lente_sol') NOT NULL,
  `id_material_mica` INT UNSIGNED DEFAULT NULL,
  `id_tratamiento_mica` INT UNSIGNED DEFAULT NULL,
  `cantidad` INT NOT NULL DEFAULT 1,
  `precio_unitario_armazon` DECIMAL(10,2) NOT NULL,
  `precio_unitario_mica` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `precio_unitario_tratamiento` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `subtotal_partida` DECIMAL(10,2) NOT NULL,
  CONSTRAINT `fk_detalle_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos`(`id_pedido`) ON DELETE CASCADE,
  CONSTRAINT `fk_detalle_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos`(`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabla de Graduaciones de Clientes (Vinculada a cada partida graduada)
DROP TABLE IF EXISTS `graduaciones_clientes`;
CREATE TABLE `graduaciones_clientes` (
  `id_graduacion` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `id_detalle_pedido` INT UNSIGNED NOT NULL,
  `metodo_captura` ENUM('interactiva_asistida', 'archivo_receta', 'enviar_por_whatsapp') NOT NULL DEFAULT 'interactiva_asistida',
  -- Ojo Derecho (OD)
  `od_esfera` DECIMAL(5,2) DEFAULT 0.00,
  `od_tiene_astigmatismo` TINYINT(1) DEFAULT 0,
  `od_cilindro` DECIMAL(5,2) DEFAULT 0.00,
  `od_eje` INT DEFAULT NULL,
  `od_adicion` DECIMAL(4,2) DEFAULT 0.00,
  -- Ojo Izquierdo (OI)
  `oi_esfera` DECIMAL(5,2) DEFAULT 0.00,
  `oi_tiene_astigmatismo` TINYINT(1) DEFAULT 0,
  `oi_cilindro` DECIMAL(5,2) DEFAULT 0.00,
  `oi_eje` INT DEFAULT NULL,
  `oi_adicion` DECIMAL(4,2) DEFAULT 0.00,
  -- Distancia Interpupilar (DIP / PD)
  `tipo_dip` ENUM('simple', 'dual', 'estandar_asistido') NOT NULL DEFAULT 'simple',
  `dip_total_mm` DECIMAL(4,1) DEFAULT 62.0,
  `dip_od_mm` DECIMAL(4,1) DEFAULT NULL,
  `dip_oi_mm` DECIMAL(4,1) DEFAULT NULL,
  -- Archivo o comentarios adicionales
  `ruta_archivo_receta` VARCHAR(255) DEFAULT NULL,
  `comentarios_receta` TEXT DEFAULT NULL,
  `requiere_validacion_especial` TINYINT(1) NOT NULL DEFAULT 0,
  `validado_por_optometrista` TINYINT(1) NOT NULL DEFAULT 0,
  `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_graduacion_detalle` FOREIGN KEY (`id_detalle_pedido`) REFERENCES `pedidos_detalle`(`id_detalle_pedido`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabla de Bitácora / Logs de Debug del Sistema
DROP TABLE IF EXISTS `logs_sistema`;
CREATE TABLE `logs_sistema` (
  `id_log` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `nivel_log` VARCHAR(20) NOT NULL DEFAULT 'DEBUG',
  `modulo_origen` VARCHAR(80) NOT NULL,
  `mensaje_log` TEXT NOT NULL,
  `datos_contexto_json` TEXT DEFAULT NULL,
  `ip_usuario` VARCHAR(45) DEFAULT NULL,
  `fecha_evento` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- INSERCIÓN DE DATOS INICIALES (SEMILLA)
-- ============================================================================

-- 1. Configuración general, SPEI, Envío Gratis y Reglas Ópticas
INSERT INTO `configuracion_sistema` (`clave_configuracion`, `valor_configuracion`, `descripcion_configuracion`, `grupo_configuracion`) VALUES
('nombre_optica', 'Óptica Luma', 'Nombre comercial de la óptica', 'general'),
('eslogan_optica', 'Claridad, diseño independiente y precisión visual directo a tus manos', 'Eslogan principal en portada', 'general'),
('telefono_whatsapp', '5215512345678', 'Número de WhatsApp para atención y envío de recetas (con código de país)', 'contacto'),
('correo_contacto', 'hola@opticaluma.mx', 'Correo electrónico de atención al cliente', 'contacto'),
('envio_gratis_mexico', '1', 'Envío gratis a toda la República Mexicana activo (1=Sí, 0=No)', 'logistica'),
('texto_envio_promocion', 'ENVÍO GRATIS A TODO MÉXICO | Garantía de Adaptación de 30 Días | 5% Descuento adicional pagando con Transferencia SPEI', 'Texto del cintillo superior promocional', 'marketing'),
('porcentaje_descuento_spei', '5', 'Porcentaje de descuento al pagar por transferencia SPEI', 'pagos'),
('spei_banco', 'BBVA México / STP', 'Nombre del banco para transferencias SPEI', 'pagos'),
('spei_titular', 'Óptica Luma S.A. de C.V.', 'Nombre del beneficiario de la cuenta', 'pagos'),
('spei_clabe', '012180001234567899', 'CLABE interbancaria de 18 dígitos para pagos SPEI', 'pagos'),
('spei_numero_cuenta', '0123456789', 'Número de cuenta bancaria', 'pagos'),
('modo_debug_activo', '1', 'Mostrar consola de depuración técnica en pantalla y consola JS (1=Activo)', 'sistema'),
('password_admin', 'luma2026', 'Contraseña de acceso rápido al panel de administración para editar parámetros', 'sistema');

-- 2. Categorías principales
INSERT INTO `categorias` (`id_categoria`, `nombre_categoria`, `identificador_url`, `descripcion_categoria`, `icono_bootstrap`, `permite_graduacion`, `orden_visualizacion`) VALUES
(1, 'Armazones Oftálmicos', 'oftalmicos', 'Armazones de diseño independiente listos para graduar o usar solo como accesorio.', 'bi-eyeglasses', 1, 1),
(2, 'Oftálmicos + Clip Solar', 'clip-on', 'El favorito 2 en 1: tus lentes graduados con sobrepuesto magnético polarizado para el sol.', 'bi-layers-half', 1, 2),
(3, 'Lentes de Sol', 'lentes-de-sol', 'Protección UV400 polarizada. Disponibles sin graduación o graduados a tu medida.', 'bi-sunglasses', 1, 3),
(4, 'Descanso / Filtro Azul', 'descanso-antiblueray', 'Ideales para pantallas, programación y oficina sin necesidad de receta.', 'bi-laptop', 1, 4);

-- 3. Materiales de Micas (Precios acordados)
INSERT INTO `micas_materiales` (`id_material_mica`, `codigo_material`, `nombre_material`, `indice_refraccion`, `descripcion_corta`, `beneficios_material`, `esfera_minima_recomendada`, `esfera_maxima_recomendada`, `grosor_relativo_porcentaje`, `precio_adicional`, `etiqueta_sugerencia`, `orden_visualizacion`) VALUES
(1, 'CR39', 'Mica CR-39 Estándar', 'Índice 1.50', 'Excelente nitidez óptica para graduaciones bajas o descanso visual.', 'Alta claridad visual, ideal para graduaciones de 0.00 a ±2.00 dioptrías en armazones de aro completo.', 0.00, 2.00, 100, 350.00, 'Básica Ideal', 1),
(2, 'POLICARBONATO', 'Policarbonato Ultrarresistente', 'Índice 1.59', 'Hasta 10 veces más resistente a impactos, ligera y 25% más delgada.', 'Protección UV 100% nativa, ultra ligera e irrompible. Recomendada de ±2.00 a ±4.00, uso rudo o armazones ranurados.', 2.00, 4.00, 75, 650.00, 'Más Popular', 2),
(3, 'SUPER_HI_INDEX', 'Super Hi-Index 1.67', 'Índice 1.67', 'Mica súper delgada y estética para graduaciones moderadas a altas.', 'Hasta 40% más delgada que el CR-39. Evita que tus ojos se vean grandes o pequeños y reduce el peso en la nariz. Ideal de ±4.00 a ±6.00.', 4.00, 6.00, 60, 1200.00, 'Súper Delgada', 3),
(4, 'ULTRA_HI_INDEX', 'Ultra Hi-Index 1.74 Asférica', 'Índice 1.74', 'La tecnología más delgada y plana del mundo para graduaciones altas.', 'Hasta 55% más delgada con diseño asférico que elimina el efecto "fondo de botella". Máxima estética para más de ±6.00 dioptrías.', 6.00, 20.00, 45, 1900.00, 'Máxima Estética', 4);

-- 4. Tratamientos de Micas (Precios acordados)
INSERT INTO `micas_tratamientos` (`id_tratamiento_mica`, `codigo_tratamiento`, `nombre_tratamiento`, `descripcion_tratamiento`, `beneficios_tratamiento`, `efecto_simulador`, `precio_adicional`, `es_favorito`, `etiqueta_destacada`, `orden_visualizacion`) VALUES
(1, 'ANTIRREFLEJANTE', 'Antirreflejante (AR)', 'Elimina reflejos molestos de luces artificiales y faros al manejar de noche.', 'Mayor transparencia estética (se ven tus ojos, no el reflejo de la lámpara), capa antirrayas e hidrofóbica incluida.', 'antirreflejante', 250.00, 0, 'Esencial', 1),
(2, 'ANTIBLUERAY', 'Antiblueray (Filtro Luz Azul)', 'Bloquea la luz azul-violeta nociva de monitores, celulares y luces LED.', 'Previene fatiga ocular, ojos secos, dolor de cabeza e insomnio por uso prolongado de pantallas. Incluye Antirreflejante.', 'antiblueray', 450.00, 0, 'Ideal Pantallas', 2),
(3, 'FOTOCROMATICO', 'Fotocromático Inteligente', 'Transparentes en interiores y se oscurecen automáticamente con el sol (UV).', 'Dos lentes en uno: comodidad total bajo techo y protección solar UV400 al salir a la calle. Incluye Antirreflejante.', 'fotocromatico', 750.00, 0, 'Interior / Exterior', 3),
(4, 'FOTOCROMATICO_ANTIBLUERAY', 'Fotocromático + Antiblueray', 'El blindaje total: filtro de luz azul frente a pantallas + oscurecimiento solar en exteriores.', 'La combinación más vendida. Protege tus ojos de la computadora en la oficina y se convierte en lente de sol al salir. Incluye Antirreflejante.', 'fotocromatico_blueray', 1050.00, 1, 'Combo Favorito ★', 4);

-- 5. Catálogo Inicial de Productos (Inspirados en los más vendidos de ópticas independientes)
INSERT INTO `productos` (
  `id_categoria`, `codigo_sku`, `nombre_producto`, `subtitulo_producto`, `descripcion_producto`,
  `material_armazon`, `color_armazon`, `color_hex`, `forma_rostro_recomendada`,
  `medida_ancho_mica_mm`, `medida_puente_mm`, `medida_varilla_mm`, `medida_ancho_total_mm`,
  `precio_base_armazon`, `precio_anterior_oferta`, `existencia_inventario`, `es_destacado`,
  `etiqueta_promocion`, `permite_solo_armazon`, `permite_graduacion`, `es_lente_sol`, `incluye_clip_solar`, `imagen_principal`
) VALUES
(1, 'LUMA-OFT-001', 'Luma Ámbar Crystal', 'Acetato Italiano Transparente Unisex', 'El bestseller absoluto en ópticas independientes. Su tono cristal champán ilumina el rostro sin recargar las facciones. Bisagras reforzadas de 5 barriles.', 'Acetato Mazzucchelli', 'Cristal Champán', '#e6d5b8', 'Rostro Ovalado, Cuadrado, Corazón', 51, 19, 145, 138, 1190.00, 1490.00, 25, 1, 'Más Vendido', 1, 1, 0, 0, 'armazon_crystal.svg'),
(2, 'LUMA-CLIP-002', 'Luma Coyoacán 2-en-1 Clip-On', 'Armazón Carey + Clip Magnético Polarizado', 'Olvídate de cargar dos estuches. Armazón oftálmico ultraligero en TR90 y acetato con sobrepuesto solar magnético invisible que se coloca en un segundo.', 'Acetato + TR90 Memoria', 'Carey Habana + Clip Negro', '#5c3a21', 'Rostro Redondo, Ovalado, Diamante', 53, 18, 142, 140, 1450.00, 1790.00, 18, 1, 'Incluye Clip Solar', 1, 1, 0, 1, 'armazon_clipon.svg'),
(1, 'LUMA-OFT-003', 'Luma Kepler Titanio', 'Geometría Hexagonal en Titanio Ultraligero', 'Solo 11 gramos de peso. Diseño arquitectónico minimalista para quienes usan lentes más de 10 horas al día y buscan máxima ligereza.', 'Titanio Quirúrgico', 'Negro Mate / Dorado', '#2b2d42', 'Rostro Redondo, Ovalado', 50, 20, 145, 136, 1390.00, NULL, 14, 1, 'Ultra Ligero 11g', 1, 1, 0, 0, 'armazon_titanio.svg'),
(3, 'LUMA-SOL-004', 'Luma Valle Bravo Solar', 'Lente de Sol Polarizado UV400 (Graduable)', 'Estilo retro-moderno de puente keyhole. Puedes pedirlo listo para el sol con micas polarizadas o personalizarlo con tu graduación exacta.', 'Acetato Celulosa', 'Verde Botella / Gris Humo', '#1b4332', 'Todo tipo de rostro', 52, 21, 145, 141, 1290.00, 1550.00, 20, 1, 'UV400 Polarizado', 1, 1, 1, 0, 'armazon_sol_verde.svg'),
(4, 'LUMA-BLU-005', 'Luma Turing Dev Edition', 'Especial para Programadores y Oficina', 'Armazón rectangular de amplio campo visual pensado para largas jornadas frente a múltiples monitores. Cómodo incluso usando audífonos de diadema.', 'Ultem Aeroespacial Flexible', 'Gris Grafito Mate', '#495057', 'Rostro Redondo, Corazón, Ovalado', 54, 17, 144, 142, 1090.00, 1290.00, 30, 1, 'Favorito Oficina', 1, 1, 0, 0, 'armazon_turing.svg'),
(1, 'LUMA-OFT-006', 'Luma Frida Cat-Eye', 'Toque Sofisticado en Acetato Bicolor', 'Silueta Cat-Eye sutil que estiliza los pómulos y levanta la mirada. Plaquetas anatómicas integradas para mayor confort.', 'Acetato Premium', 'Burdeos / Rosa Cristal', '#7209b7', 'Rostro Cuadrado, Diamante, Ovalado', 52, 17, 140, 137, 1250.00, NULL, 16, 0, 'Nuevo Diseño', 1, 1, 0, 0, 'armazon_cateye.svg'),
(2, 'LUMA-CLIP-007', 'Luma Reforma Aviador Clip', 'Doble Puente Clásico + Clip Solar Espejado', 'Un clásico reinventado con sobrepuesto solar magnético. Ideal para conducir en carretera y trabajar en interiores.', 'Acero Inoxidable + Acetato', 'Gunmetal / Negro', '#343a40', 'Rostro Ovalado, Cuadrado, Corazón', 55, 18, 145, 143, 1550.00, 1890.00, 12, 0, 'Clip Carretera', 1, 1, 0, 1, 'armazon_aviador_clip.svg'),
(3, 'LUMA-SOL-008', 'Luma Tulum Carey Solar', 'Lente Solar Urbano con Micas Degradadas', 'Protección solar total con estética atemporal. Armazón robusto con alma metálica grabada en las varillas.', 'Acetato Artesanal', 'Carey Miel / Ámbar', '#b07d62', 'Rostro Ovalado, Alargado, Cuadrado', 51, 20, 145, 139, 1320.00, NULL, 22, 0, 'Solar Graduable', 1, 1, 1, 0, 'armazon_sol_carey.svg');
