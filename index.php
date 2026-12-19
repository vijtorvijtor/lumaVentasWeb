<?php
/**
 * PORTAL DE VENTAS EN LÍNEA - ÓPTICA LUMA
 * Reglas aplicadas:
 * - Todo en ESPAÑOL (variables, funciones, BD, comentarios).
 * - Bootstrap 5 para responsividad completa.
 * - Spinners en acciones asíncronas.
 * - Consola de debug visible y en consola JS (Regla PERFIL_MAESTRO.md).
 */

declare(strict_types=1);

require_once __DIR__ . '/configuracion/conexion_bd.php';

$conexion_bd = obtener_conexion_bd();
$configuracion = obtener_configuracion_sistema($conexion_bd);

$categorias_catalogo = $conexion_bd->query("
    SELECT * FROM categorias WHERE activo = 1 ORDER BY orden_visualizacion ASC
")->fetchAll();

$materiales_resumen = $conexion_bd->query("
    SELECT * FROM micas_materiales WHERE activo = 1 ORDER BY orden_visualizacion ASC
")->fetchAll();

$tratamientos_resumen = $conexion_bd->query("
    SELECT * FROM micas_tratamientos WHERE activo = 1 ORDER BY orden_visualizacion ASC
")->fetchAll();

registrar_debug_luma('PORTADA_WEB', 'Renderizando interfaz principal de Óptica Luma.', [
    'categorias_activas' => count($categorias_catalogo),
    'envio_gratis_mexico' => $configuracion['envio_gratis_mexico'] ?? '1'
]);

$estados_mexico = [
    'Aguascalientes', 'Baja California', 'Baja California Sur', 'Campeche', 'Chiapas', 'Chihuahua',
    'Ciudad de México', 'Coahuila', 'Colima', 'Durango', 'Estado de México', 'Guanajuato',
    'Guerrero', 'Hidalgo', 'Jalisco', 'Michoacán', 'Morelos', 'Nayarit', 'Nuevo León',
    'Oaxaca', 'Puebla', 'Querétaro', 'Quintana Roo', 'San Luis Potosí', 'Sinaloa',
    'Sonora', 'Tabasco', 'Tamaulipas', 'Tlaxcala', 'Veracruz', 'Yucatán', 'Zacatecas'
];
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($configuracion['nombre_optica'] ?? 'Óptica Luma') ?> | Lentes Graduados, Sol y Armazones con Envío Gratis en México</title>
    <!-- Bootstrap 5.3 CSS + Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Estilos Propios Luma -->
    <link href="recursos/css/estilos_luma.css" rel="stylesheet">
</head>
<body>

<!-- SPINNER GLOBAL PARA ACCIONES ASÍNCRONAS -->
<div id="capa_spinner_global" class="capa-spinner-asincrono d-none">
    <div class="bg-white p-4 rounded-4 shadow-lg text-center" style="max-width: 340px;">
        <div class="spinner-border text-dark mb-3" style="width: 3rem; height: 3rem;" role="status">
            <span class="visually-hidden">Cargando...</span>
        </div>
        <h6 id="texto_spinner_global" class="fw-bold mb-0 text-dark">Cargando Óptica Luma...</h6>
    </div>
</div>

<!-- CINTILLO SUPERIOR DE ENVÍO GRATIS Y OFERTAS -->
<div class="cintillo-promocion py-2 px-3 text-center">
    <div class="container d-flex flex-wrap justify-content-center align-items-center gap-2">
        <span class="badge bg-warning text-dark fw-bold"><i class="bi bi-truck me-1"></i>MÉXICO</span>
        <span><?= htmlspecialchars($configuracion['texto_envio_promocion'] ?? 'ENVÍO GRATIS A TODO MÉXICO') ?></span>
    </div>
</div>

<!-- BARRA DE NAVEGACIÓN PRINCIPAL -->
<nav class="navbar navbar-expand-lg navbar-luma sticky-top py-3">
    <div class="container">
        <a class="navbar-brand marca-luma d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-eyeglasses fs-2 text-dark"></i>
            <div>ÓPTICA <span>LUMA</span></div>
        </a>

        <div class="d-flex align-items-center gap-2 order-lg-3">
            <button class="btn btn-outline-dark btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modal_rastreo_pedido">
                <i class="bi bi-box-seam me-1"></i>Rastrear Pedido
            </button>
            <a href="admin/panel_admin.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Panel de Administración y Parámetros">
                <i class="bi bi-sliders2-vertical me-1"></i>Admin
            </a>
            <button class="btn btn-dark rounded-pill px-3 position-relative" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvas_carrito_luma">
                <i class="bi bi-bag-check me-1"></i>Carrito
                <span class="badge rounded-pill bg-warning text-dark ms-1 contador-carrito-badge">0</span>
            </button>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menu_navegacion_luma">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse order-lg-2" id="menu_navegacion_luma">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 fw-semibold gap-lg-3">
                <li class="nav-item"><a class="nav-link" href="#seccion_catalogo">Catálogo de Armazones</a></li>
                <li class="nav-item"><a class="nav-link" href="#seccion_guia_micas">Micas y Tratamientos</a></li>
                <li class="nav-item"><a class="nav-link" href="#seccion_beneficios">Garantía y Condiciones</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- HERO PRINCIPAL INSPIRADO EN ÓPTICAS INDEPENDIENTES -->
<header class="hero-luma py-5">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="d-inline-flex align-items-center gap-2 bg-white border rounded-pill px-3 py-1 mb-3 shadow-sm">
                    <span class="badge bg-success rounded-pill">Nuevo</span>
                    <small class="fw-semibold text-secondary">Configurador Inteligente Luma Easy-Rx en 4 pasos</small>
                </div>
                <h1 class="display-5 fw-bold text-dark mb-3">
                    Tus lentes graduados, de sol o solo armazón <span class="text-decoration-underline" style="text-decoration-color:#0d9488 !important;">sin salir de casa</span>.
                </h1>
                <p class="lead text-secondary mb-4">
                    <?= htmlspecialchars($configuracion['eslogan_optica'] ?? '') ?>. Captura tu graduación en segundos, elige micas desde <strong>CR-39</strong> hasta <strong>Ultra Hi-Index 1.74</strong> con tratamientos <strong>Antirreflejante, Antiblueray y Fotocromático</strong>.
                </p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="#seccion_catalogo" class="btn btn-dark btn-lg rounded-pill px-4 fw-bold shadow-sm">
                        <i class="bi bi-eyeglasses me-2"></i>Ver Catálogo y Graduar
                    </a>
                    <button type="button" class="btn btn-outline-dark btn-lg rounded-pill px-4 fw-semibold bg-white" data-bs-toggle="modal" data-bs-target="#modal_guia_graduacion">
                        <i class="bi bi-question-circle me-2"></i>¿Cómo leer mi receta?
                    </button>
                </div>

                <div class="row g-2">
                    <div class="col-6 col-md-4">
                        <div class="insignia-confianza h-100">
                            <i class="bi bi-truck text-success fs-4"></i>
                            <div class="fw-bold small mt-1">Envío Gratis Nacional</div>
                            <small class="text-muted">A los 32 estados de México</small>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="insignia-confianza h-100">
                            <i class="bi bi-patch-check text-primary fs-4"></i>
                            <div class="fw-bold small mt-1">Validación Optométrica</div>
                            <small class="text-muted">Revisamos cada receta antes de tallar</small>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="insignia-confianza h-100">
                            <i class="bi bi-credit-card-2-front text-warning fs-4"></i>
                            <div class="fw-bold small mt-1">Tarjeta o SPEI (-5%)</div>
                            <small class="text-muted">Pago seguro y rápido</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="card-body p-4 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-dark rounded-pill px-3 py-2">Combo Favorito en México ★</span>
                            <span class="text-success fw-bold small"><i class="bi bi-check-circle-fill me-1"></i>Disponible Hoy</span>
                        </div>
                        <h4 class="fw-bold mb-1">Armazón + Policarbonato + Fotocromático Antiblueray</h4>
                        <p class="text-muted small mb-3">La combinación que eligen 7 de cada 10 clientes: resistentes a impactos, protegen de las pantallas en la oficina y se oscurecen automáticamente al salir al sol.</p>

                        <div class="bg-light rounded-4 p-3 mb-3 border text-center">
                            <svg viewBox="0 0 320 110" width="100%" height="110" xmlns="http://www.w3.org/2000/svg">
                                <path d="M 138 42 Q 160 30 182 42" fill="none" stroke="#1e293b" stroke-width="6" />
                                <!-- Lado Interior Antiblueray -->
                                <rect x="30" y="20" width="108" height="70" rx="16" fill="rgba(191, 219, 254, 0.38)" stroke="#1e293b" stroke-width="7" />
                                <!-- Lado Exterior Sol Fotocromático -->
                                <rect x="182" y="20" width="108" height="70" rx="16" fill="rgba(15, 23, 42, 0.82)" stroke="#1e293b" stroke-width="7" />
                                <text x="84" y="105" text-anchor="middle" font-size="11" fill="#334155" font-weight="bold">Interior (Filtro Azul)</text>
                                <text x="236" y="105" text-anchor="middle" font-size="11" fill="#0f172a" font-weight="bold">Exterior (Se Oscurece UV)</text>
                            </svg>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted d-block">Configura cualquier armazón en</small>
                                <strong class="text-dark">Menos de 90 segundos</strong>
                            </div>
                            <button class="btn btn-dark rounded-pill px-4 fw-semibold" onclick="abrirConfiguradorProducto(2)">
                                Probar Configurador <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- SECCIÓN DE CATÁLOGO INTERACTIVO CON FILTROS -->
<section id="seccion_catalogo" class="py-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
            <div>
                <span class="text-uppercase fw-bold small" style="color: var(--luma-acento);">Colección Óptica Luma</span>
                <h2 class="fw-bold mb-1">Elige tu Armazón o Lente Solar</h2>
                <p class="text-muted mb-0">Todos nuestros modelos pueden pedirse <strong>solo armazón</strong>, <strong>con filtro de descanso</strong> o <strong>graduados con tu receta</strong>.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div id="spinner_carga_catalogo" class="spinner-border spinner-border-sm text-dark d-none" role="status"></div>
                <span id="contador_productos_mostrados" class="badge bg-dark rounded-pill px-3 py-2">Cargando...</span>
            </div>
        </div>

        <!-- Botones de Categoría y Barra de Filtros -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-3">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn-filtro-categoria activo" data-categoria="todas">
                        <i class="bi bi-grid-fill me-1"></i>Todos los Modelos
                    </button>
                    <?php foreach ($categorias_catalogo as $cat): ?>
                        <button type="button" class="btn-filtro-categoria" data-categoria="<?= htmlspecialchars($cat['identificador_url']) ?>">
                            <i class="bi <?= htmlspecialchars($cat['icono_bootstrap']) ?> me-1"></i><?= htmlspecialchars($cat['nombre_categoria']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="input_busqueda_catalogo" class="form-control border-start-0" placeholder="Buscar por nombre, material (Titanio, Acetato, Clip)...">
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <select id="select_filtro_rostro" class="form-select">
                            <option value="todos">Forma de rostro: Todas</option>
                            <option value="Redondo">Para Rostro Redondo</option>
                            <option value="Ovalado">Para Rostro Ovalado</option>
                            <option value="Cuadrado">Para Rostro Cuadrado</option>
                            <option value="Corazón">Para Rostro Corazón / Diamante</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <select id="select_orden_catalogo" class="form-select">
                            <option value="destacados">Ordenar: Más Vendidos</option>
                            <option value="precio_asc">Precio: Menor a Mayor</option>
                            <option value="precio_desc">Precio: Mayor a Menor</option>
                            <option value="nombre_asc">Nombre: A - Z</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grid Dinámico de Productos -->
        <div id="contenedor_catalogo_productos" class="row g-4">
            <!-- Cargado vía AJAX por aplicacion_luma.js -->
        </div>
    </div>
</section>

<!-- SECCIÓN EXPLICATIVA DE MICAS Y TRATAMIENTOS -->
<section id="seccion_guia_micas" class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="text-center max-w-700 mx-auto mb-5">
            <span class="badge bg-dark rounded-pill px-3 py-2 mb-2">Transparencia Total</span>
            <h2 class="fw-bold">Nuestras Micas y Tratamientos Ópticos</h2>
            <p class="text-muted">Sin costos ocultos. Conoce exactamente qué tecnología lleva tu lente graduado.</p>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-12">
                <h5 class="fw-bold mb-3"><i class="bi bi-layers me-2 text-teal"></i>1. Materiales e Índices de Refracción (Delgadez y Resistencia)</h5>
            </div>
            <?php foreach ($materiales_resumen as $mat): ?>
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="card h-100 border rounded-4 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-dark"><?= htmlspecialchars($mat['indice_refraccion']) ?></span>
                                <span class="fw-bold text-success">+$<?= number_format((float)$mat['precio_adicional'], 2) ?></span>
                            </div>
                            <h6 class="fw-bold"><?= htmlspecialchars($mat['nombre_material']) ?></h6>
                            <p class="small text-muted mb-2"><?= htmlspecialchars($mat['descripcion_corta']) ?></p>
                            <small class="text-secondary d-block"><?= htmlspecialchars($mat['beneficios_material']) ?></small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">
            <div class="col-12">
                <h5 class="fw-bold mb-3"><i class="bi bi-magic me-2 text-primary"></i>2. Tratamientos y Recubrimientos Especiales</h5>
            </div>
            <?php foreach ($tratamientos_resumen as $trat): ?>
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="card h-100 border <?= (int)$trat['es_favorito'] === 1 ? 'border-warning border-2' : '' ?> rounded-4 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge <?= (int)$trat['es_favorito'] === 1 ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                                    <?= htmlspecialchars($trat['etiqueta_destacada'] ?? 'Tratamiento') ?>
                                </span>
                                <span class="fw-bold text-primary">+$<?= number_format((float)$trat['precio_adicional'], 2) ?></span>
                            </div>
                            <h6 class="fw-bold"><?= htmlspecialchars($trat['nombre_tratamiento']) ?></h6>
                            <p class="small text-muted mb-2"><?= htmlspecialchars($trat['descripcion_tratamiento']) ?></p>
                            <small class="text-secondary d-block"><?= htmlspecialchars($trat['beneficios_tratamiento']) ?></small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SECCIÓN DE CONDICIONES COMERCIALES Y GARANTÍAS LUMA -->
<section id="seccion_beneficios" class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-3">
                    <div class="card-body">
                        <i class="bi bi-shield-check fs-1 text-success"></i>
                        <h5 class="fw-bold mt-3">Garantía de Adaptación 30 Días</h5>
                        <p class="text-muted small mb-0">
                            Todas las micas graduadas pasan por doble control óptico digital. Si sientes incomodidad con tu graduación o necesitas ajuste en tus primeros 30 días, nuestro equipo optométrico te asesora y ajusta sin costo.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-3">
                    <div class="card-body">
                        <i class="bi bi-truck fs-1 text-dark"></i>
                        <h5 class="fw-bold mt-3">Envío Gratis a Todo México</h5>
                        <p class="text-muted small mb-0">
                            Enviamos sin costo adicional a cualquier código postal de la República Mexicana con estuche rígido protector, microfibra Luma y líquido limpiador. Armazones solos salen en 24h; lentes graduados en 3 a 5 días hábiles.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 p-3">
                    <div class="card-body">
                        <i class="bi bi-file-earmark-medical fs-1 text-primary"></i>
                        <h5 class="fw-bold mt-3">Condiciones de Venta en Graduados</h5>
                        <p class="text-muted small mb-0">
                            Los armazones sin graduar y lentes de sol estándar cuentan con cambio o devolución directa. En lentes graduados tallados a medida, nuestro optometrista valida la coherencia de Esfera, Cilindro, Eje y DIP antes de entrar a laboratorio.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     MODAL CONFIGURADOR INTELIGENTE "LUMA EASY-RX" (4 PASOS + SIMULADOR EN VIVO)
     ========================================================================== -->
<div class="modal fade" id="modal_configurador_luma" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom bg-light">
                <div>
                    <span class="badge bg-dark mb-1">Configurador Óptico Luma Easy-Rx</span>
                    <h5 id="cfg_nombre_producto" class="modal-title fw-bold mb-0">Configurar Lentes</h5>
                    <small id="cfg_subtitulo_producto" class="text-muted"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Barra de Pasos del Wizard -->
                <div class="d-flex flex-wrap gap-2 mb-4 pb-3 border-bottom">
                    <div id="indicador_paso_1" class="paso-indicador activo" onclick="irAPasoConfigurador(1)">
                        <span class="badge rounded-pill bg-secondary">1</span> Uso / Tipo de Compra
                    </div>
                    <div id="indicador_paso_2" class="paso-indicador" onclick="irAPasoConfigurador(2)">
                        <span class="badge rounded-pill bg-secondary">2</span> Tu Graduación (OD, OI, DIP)
                    </div>
                    <div id="indicador_paso_3" class="paso-indicador" onclick="irAPasoConfigurador(3)">
                        <span class="badge rounded-pill bg-secondary">3</span> Material de Mica
                    </div>
                    <div id="indicador_paso_4" class="paso-indicador" onclick="irAPasoConfigurador(4)">
                        <span class="badge rounded-pill bg-secondary">4</span> Tratamientos y Resumen
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Columna Izquierda: Pasos Interactivos -->
                    <div class="col-lg-8">

                        <!-- PASO 1: MODALIDAD DE COMPRA -->
                        <div id="seccion_paso_1">
                            <h5 class="fw-bold mb-1">Paso 1: ¿Cómo deseas pedir este modelo?</h5>
                            <p class="text-muted small mb-3">Selecciona si necesitas graduación con receta, micas de descanso sin graduación o únicamente el armazón / lente de sol.</p>

                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <div class="tarjeta-opcion-configurador tarjeta-modalidad-compra h-100" data-modalidad="graduado_receta" onclick="seleccionarModalidadCompra('graduado_receta')">
                                        <div class="d-flex justify-content-between">
                                            <span class="badge bg-success mb-2">Más Solicitado</span>
                                            <i class="bi bi-file-medical fs-4 text-teal"></i>
                                        </div>
                                        <h6 class="fw-bold">Lentes Graduados (Con mi Receta)</h6>
                                        <p class="small text-muted mb-0">Para ver bien de lejos (miopía), de cerca (hipermetropía/vista cansada) o astigmatismo. Personaliza micas y tratamientos.</p>
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="tarjeta-opcion-configurador tarjeta-modalidad-compra h-100" data-modalidad="sin_graduacion_proteccion" onclick="seleccionarModalidadCompra('sin_graduacion_proteccion')">
                                        <div class="d-flex justify-content-between">
                                            <span class="badge bg-primary mb-2">Uso en Pantallas / Descanso</span>
                                            <i class="bi bi-laptop fs-4 text-primary"></i>
                                        </div>
                                        <h6 class="fw-bold">Sin Graduación + Filtro de Protección</h6>
                                        <p class="small text-muted mb-0">Micas neutras (0.00) con Antirreflejante, Antiblueray o Fotocromático para trabajar en computadora o salir al sol.</p>
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="tarjeta-opcion-configurador tarjeta-modalidad-compra h-100" data-modalidad="solo_armazon" onclick="seleccionarModalidadCompra('solo_armazon')">
                                        <div class="d-flex justify-content-between">
                                            <span class="badge bg-secondary mb-2">Envío Inmediato</span>
                                            <i class="bi bi-eyeglasses fs-4 text-dark"></i>
                                        </div>
                                        <h6 class="fw-bold">Solo el Armazón (Sin Micas Oftálmicas)</h6>
                                        <p class="small text-muted mb-0">Recibe únicamente el armazón con micas de presentación, estuche rígido y paño limpiador.</p>
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="tarjeta-opcion-configurador tarjeta-modalidad-compra h-100" data-modalidad="lente_sol" onclick="seleccionarModalidadCompra('lente_sol')">
                                        <div class="d-flex justify-content-between">
                                            <span class="badge bg-warning text-dark mb-2">UV400 Polarizado</span>
                                            <i class="bi bi-sunglasses fs-4 text-warning"></i>
                                        </div>
                                        <h6 class="fw-bold">Lente de Sol sin Graduación</h6>
                                        <p class="small text-muted mb-0">Listo para usarse bajo el sol con protección ultravioleta 100% UV400.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PASO 2: SELECTOR DE GRADUACIÓN FÁCIL "LUMA EASY-RX" -->
                        <div id="seccion_paso_2" class="d-none">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                                <div>
                                    <h5 class="fw-bold mb-0">Paso 2: Indica tu Graduación</h5>
                                    <small class="text-muted">Usa nuestro selector guiado sin errores o envíala por WhatsApp.</small>
                                </div>
                                <div class="btn-group btn-group-sm" role="group">
                                    <input type="radio" class="btn-check" name="metodo_captura_rx" id="btn_rx_interactiva" checked onchange="cambiarMetodoCapturaReceta('interactiva_asistida')">
                                    <label class="btn btn-outline-dark fw-semibold" for="btn_rx_interactiva">
                                        <i class="bi bi-sliders me-1"></i>Capturar Aquí (Fácil)
                                    </label>
                                    <input type="radio" class="btn-check" name="metodo_captura_rx" id="btn_rx_whatsapp" onchange="cambiarMetodoCapturaReceta('enviar_por_whatsapp')">
                                    <label class="btn btn-outline-success fw-semibold" for="btn_rx_whatsapp">
                                        <i class="bi bi-whatsapp me-1"></i>Enviar Foto / WhatsApp Después
                                    </label>
                                </div>
                            </div>

                            <!-- Panel A: Captura Interactiva Guiada -->
                            <div id="panel_captura_interactiva">
                                <div class="d-flex justify-content-between align-items-center bg-light p-2 px-3 rounded-3 mb-3 border">
                                    <span class="small text-secondary"><i class="bi bi-lightbulb text-warning me-1"></i><strong>Tip:</strong> Primero elige el signo (<code>-</code> Miopía o <code>+</code> Hipermetropía) y luego el valor en pasos de 0.25.</span>
                                    <button type="button" class="btn btn-sm btn-outline-dark rounded-pill" onclick="copiarOjoDerechoAlIzquierdo()">
                                        <i class="bi bi-files me-1"></i>Copiar OD a OI
                                    </button>
                                </div>

                                <div class="row g-3 mb-3">
                                    <!-- OJO DERECHO (OD) -->
                                    <div class="col-12 col-md-6">
                                        <div class="caja-ojo-rx ojo-derecho h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0"><i class="bi bi-eye-fill text-teal me-1"></i>Ojo Derecho (OD)</h6>
                                                <span class="badge bg-light text-dark border">Esfera / Cilindro</span>
                                            </div>

                                            <label class="form-label small fw-semibold mb-1">1. Signo de Esfera (SPH):</label>
                                            <div class="btn-group w-100 mb-2" role="group">
                                                <input type="radio" class="btn-check" name="od_signo" id="od_signo_neg" value="-" checked onchange="actualizarGraduacionDesdeControles()">
                                                <label class="btn btn-outline-dark btn-sm" for="od_signo_neg">(-) Miopía / Lejos</label>

                                                <input type="radio" class="btn-check" name="od_signo" id="od_signo_neutro" value="0" onchange="actualizarGraduacionDesdeControles()">
                                                <label class="btn btn-outline-secondary btn-sm" for="od_signo_neutro">0.00 Neutro</label>

                                                <input type="radio" class="btn-check" name="od_signo" id="od_signo_pos" value="+" onchange="actualizarGraduacionDesdeControles()">
                                                <label class="btn btn-outline-primary btn-sm" for="od_signo_pos">(+) Cerca</label>
                                            </div>

                                            <div id="bloque_esfera_od" class="mb-2">
                                                <label class="form-label small fw-semibold mb-1">2. Valor Esfera (SPH):</label>
                                                <select id="rx_od_valor_esfera" class="form-select form-select-sm fw-bold" onchange="actualizarGraduacionDesdeControles()"></select>
                                            </div>

                                            <div class="form-check form-switch my-2">
                                                <input class="form-check-input" type="checkbox" id="rx_od_tiene_astigmatismo" onchange="actualizarGraduacionDesdeControles()">
                                                <label class="form-check-label small fw-semibold" for="rx_od_tiene_astigmatismo">
                                                    Tengo Astigmatismo en Ojo Derecho (Cilindro)
                                                </label>
                                            </div>

                                            <div id="bloque_astigmatismo_od" class="row g-2 bg-light p-2 rounded border mb-2 d-none">
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold mb-1">Cilindro (CYL):</label>
                                                    <select id="rx_od_valor_cilindro" class="form-select form-select-sm" onchange="actualizarGraduacionDesdeControles()"></select>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold mb-1">Eje (1° a 180°):</label>
                                                    <input type="number" id="rx_od_eje" class="form-control form-control-sm" min="1" max="180" value="90" onchange="actualizarGraduacionDesdeControles()">
                                                </div>
                                            </div>

                                            <div>
                                                <label class="form-label small fw-semibold mb-1">Adición (ADD - Opcional Presbicia):</label>
                                                <select id="rx_od_adicion" class="form-select form-select-sm" onchange="actualizarGraduacionDesdeControles()"></select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- OJO IZQUIERDO (OI) -->
                                    <div class="col-12 col-md-6">
                                        <div class="caja-ojo-rx ojo-izquierdo h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="fw-bold mb-0"><i class="bi bi-eye-fill text-primary me-1"></i>Ojo Izquierdo (OI)</h6>
                                                <span class="badge bg-light text-dark border">Esfera / Cilindro</span>
                                            </div>

                                            <label class="form-label small fw-semibold mb-1">1. Signo de Esfera (SPH):</label>
                                            <div class="btn-group w-100 mb-2" role="group">
                                                <input type="radio" class="btn-check" name="oi_signo" id="oi_signo_neg" value="-" checked onchange="actualizarGraduacionDesdeControles()">
                                                <label class="btn btn-outline-dark btn-sm" for="oi_signo_neg">(-) Miopía / Lejos</label>

                                                <input type="radio" class="btn-check" name="oi_signo" id="oi_signo_neutro" value="0" onchange="actualizarGraduacionDesdeControles()">
                                                <label class="btn btn-outline-secondary btn-sm" for="oi_signo_neutro">0.00 Neutro</label>

                                                <input type="radio" class="btn-check" name="oi_signo" id="oi_signo_pos" value="+" onchange="actualizarGraduacionDesdeControles()">
                                                <label class="btn btn-outline-primary btn-sm" for="oi_signo_pos">(+) Cerca</label>
                                            </div>

                                            <div id="bloque_esfera_oi" class="mb-2">
                                                <label class="form-label small fw-semibold mb-1">2. Valor Esfera (SPH):</label>
                                                <select id="rx_oi_valor_esfera" class="form-select form-select-sm fw-bold" onchange="actualizarGraduacionDesdeControles()"></select>
                                            </div>

                                            <div class="form-check form-switch my-2">
                                                <input class="form-check-input" type="checkbox" id="rx_oi_tiene_astigmatismo" onchange="actualizarGraduacionDesdeControles()">
                                                <label class="form-check-label small fw-semibold" for="rx_oi_tiene_astigmatismo">
                                                    Tengo Astigmatismo en Ojo Izquierdo (Cilindro)
                                                </label>
                                            </div>

                                            <div id="bloque_astigmatismo_oi" class="row g-2 bg-light p-2 rounded border mb-2 d-none">
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold mb-1">Cilindro (CYL):</label>
                                                    <select id="rx_oi_valor_cilindro" class="form-select form-select-sm" onchange="actualizarGraduacionDesdeControles()"></select>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold mb-1">Eje (1° a 180°):</label>
                                                    <input type="number" id="rx_oi_eje" class="form-control form-control-sm" min="1" max="180" value="90" onchange="actualizarGraduacionDesdeControles()">
                                                </div>
                                            </div>

                                            <div>
                                                <label class="form-label small fw-semibold mb-1">Adición (ADD - Opcional Presbicia):</label>
                                                <select id="rx_oi_adicion" class="form-select form-select-sm" onchange="actualizarGraduacionDesdeControles()"></select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- DISTANCIA INTERPUPILAR (DIP / PD) -->
                                <div class="card border rounded-4 p-3 mb-3 bg-white">
                                    <div class="row align-items-center g-3">
                                        <div class="col-md-6">
                                            <h6 class="fw-bold mb-1"><i class="bi bi-arrows-expand-vertical me-1"></i>Distancia Interpupilar (DIP / PD)</h6>
                                            <small class="text-muted d-block mb-2">Distancia en milímetros entre el centro de tus pupilas.</small>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <input type="radio" class="btn-check" name="rx_tipo_dip" id="dip_simple" value="simple" checked onchange="actualizarGraduacionDesdeControles()">
                                                <label class="btn btn-outline-dark" for="dip_simple">1 Valor Total</label>

                                                <input type="radio" class="btn-check" name="rx_tipo_dip" id="dip_dual" value="dual" onchange="actualizarGraduacionDesdeControles()">
                                                <label class="btn btn-outline-dark" for="dip_dual">Dual (OD / OI)</label>

                                                <input type="radio" class="btn-check" name="rx_tipo_dip" id="dip_estandar" value="estandar_asistido" onchange="actualizarGraduacionDesdeControles()">
                                                <label class="btn btn-outline-secondary" for="dip_estandar">No la sé (Usar 62mm / Asistir)</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div id="contenedor_dip_simple">
                                                <label class="form-label small fw-semibold mb-1">Selecciona tu DIP Total (mm):</label>
                                                <select id="rx_dip_total_mm" class="form-select form-select-sm fw-bold" onchange="actualizarGraduacionDesdeControles()"></select>
                                            </div>
                                            <div id="contenedor_dip_dual" class="row g-2 d-none">
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold mb-1">DIP Derecho (mm):</label>
                                                    <input type="number" step="0.5" min="25" max="40" id="rx_dip_od_mm" class="form-control form-control-sm" value="31.0" onchange="actualizarGraduacionDesdeControles()">
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold mb-1">DIP Izquierdo (mm):</label>
                                                    <input type="number" step="0.5" min="25" max="40" id="rx_dip_oi_mm" class="form-control form-control-sm" value="31.0" onchange="actualizarGraduacionDesdeControles()">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Panel B: Enviar por WhatsApp Después -->
                            <div id="panel_captura_whatsapp" class="d-none">
                                <div class="alert alert-success rounded-4 p-4">
                                    <h6 class="fw-bold"><i class="bi bi-whatsapp me-2"></i>¡Sin complicaciones! Continúa eligiendo tu mica y tratamiento</h6>
                                    <p class="small mb-2">
                                        Al finalizar tu pedido recibirás tu <strong>Folio Luma</strong> y un botón directo para enviarnos por WhatsApp la foto de tu receta o de tus lentes actuales. Nuestro optometrista te confirmará los valores antes de tallar.
                                    </p>
                                    <textarea id="rx_comentarios_receta" class="form-control form-control-sm" rows="2" placeholder="Opcional: Escribe aquí alguna nota sobre tu receta o graduación..." onchange="actualizarGraduacionDesdeControles()"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- PASO 3: SELECCIÓN DE MATERIAL DE MICA -->
                        <div id="seccion_paso_3" class="d-none">
                            <h5 class="fw-bold mb-1">Paso 3: Selecciona el Material de tus Micas</h5>
                            <div id="banner_recomendacion_mica" class="alert alert-warning py-2 px-3 small rounded-3 mb-3">
                                <i class="bi bi-stars me-1"></i>Selecciona el índice de delgadez y resistencia ideal para tus ojos.
                            </div>
                            <div id="contenedor_opciones_materiales" class="row g-3">
                                <!-- Renderizado dinámico JS -->
                            </div>
                        </div>

                        <!-- PASO 4: TRATAMIENTOS Y RESUMEN -->
                        <div id="seccion_paso_4" class="d-none">
                            <h5 class="fw-bold mb-1">Paso 4: Elige el Tratamiento de Protección Visual</h5>
                            <p class="text-muted small mb-3">Usa el interruptor del simulador a la derecha para ver cómo se comportan tus lentes en interior y bajo el sol.</p>
                            <div id="contenedor_opciones_tratamientos" class="row g-3">
                                <!-- Renderizado dinámico JS -->
                            </div>
                        </div>

                    </div>

                    <!-- Columna Derecha: Simulador Visual en Vivo y Resumen de Precio -->
                    <div class="col-lg-4">
                        <div class="card border rounded-4 shadow-sm sticky-top" style="top: 1rem;">
                            <div class="card-body p-3">
                                <div id="escenario_simulador_lateral" class="escenario-simulador-mica mb-3 text-center">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-black bg-opacity-50 text-white">Vista Previa Interactiva</span>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button type="button" class="btn btn-sm btn-light py-0 px-2" onclick="cambiarAmbienteSimulador('interior')" title="Probar en Interior / Pantallas">
                                                <i class="bi bi-laptop"></i> Interior
                                            </button>
                                            <button type="button" class="btn btn-sm btn-warning py-0 px-2" onclick="cambiarAmbienteSimulador('exterior_sol')" title="Probar bajo el Sol UV">
                                                <i class="bi bi-sun-fill"></i> Sol UV
                                            </button>
                                        </div>
                                    </div>
                                    <div id="contenedor_svg_simulador" class="py-2"></div>
                                    <small class="d-block opacity-75">Cambia entre Interior y Sol UV para probar el efecto Fotocromático</small>
                                </div>

                                <h6 class="fw-bold border-bottom pb-2 mb-2">Tu Configuración Actual</h6>
                                <div class="small">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="text-muted">Armazón:</span>
                                        <strong id="resumen_precio_armazon">$0.00</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span id="resumen_nombre_mica" class="text-muted">Mica:</span>
                                        <strong id="resumen_precio_mica">$0.00</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span id="resumen_nombre_tratamiento" class="text-muted">Tratamiento:</span>
                                        <strong id="resumen_precio_tratamiento">$0.00</strong>
                                    </div>
                                    <div class="bg-light p-2 rounded border mb-2">
                                        <strong class="d-block small text-secondary">Graduación registrada:</strong>
                                        <div id="resumen_texto_graduacion"></div>
                                    </div>
                                    <div class="d-flex justify-content-between text-success mb-2">
                                        <span><i class="bi bi-truck me-1"></i>Envío a todo México:</span>
                                        <strong>GRATIS</strong>
                                    </div>
                                </div>

                                <div class="border-top pt-2 mt-2">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold">Total con Tarjeta:</span>
                                        <span id="resumen_total_configurador" class="fs-5 fw-bold text-dark">$0.00</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center text-success small fw-semibold">
                                        <span>Pagando con SPEI (-5%):</span>
                                        <span id="resumen_total_spei">$0.00</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light d-flex justify-content-between">
                <button type="button" id="btn_cfg_anterior" class="btn btn-outline-secondary rounded-pill px-4" onclick="irAPasoConfigurador(estadoAplicacionLuma.configurador.pasoActual - 1)">
                    <i class="bi bi-arrow-left me-1"></i>Paso Anterior
                </button>
                <div class="d-flex gap-2">
                    <button type="button" id="btn_cfg_siguiente" class="btn btn-dark rounded-pill px-4 fw-bold" onclick="irAPasoConfigurador(estadoAplicacionLuma.configurador.pasoActual + 1)">
                        Siguiente Paso <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                    <button type="button" id="btn_cfg_agregar_carrito" class="btn btn-success rounded-pill px-4 fw-bold d-none" onclick="agregarConfiguracionAlCarrito()">
                        <i class="bi bi-bag-plus-fill me-2"></i>Agregar al Carrito
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================================================
     OFFCANVAS DEL CARRITO DE COMPRAS
     ========================================================================== -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvas_carrito_luma" aria-labelledby="titulo_offcanvas_carrito" style="width: 420px;">
    <div class="offcanvas-header border-bottom bg-light">
        <h5 class="offcanvas-title fw-bold" id="titulo_offcanvas_carrito">
            <i class="bi bi-bag-check me-2"></i>Tu Carrito Óptica Luma
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <div id="contenedor_items_carrito" class="flex-grow-1 overflow-auto"></div>

        <div id="bloque_totales_carrito" class="border-top pt-3 mt-3 d-none">
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Subtotal:</span>
                <strong id="carrito_subtotal_txt">$0.00</strong>
            </div>
            <div class="d-flex justify-content-between small text-success mb-1">
                <span>Descuento 5% Transferencia SPEI:</span>
                <strong id="carrito_descuento_spei_txt">-$0.00</strong>
            </div>
            <div class="d-flex justify-content-between small text-success mb-2">
                <span>Envío Nacional (México):</span>
                <strong>GRATIS ($0.00)</strong>
            </div>
            <div class="d-flex justify-content-between fs-5 fw-bold mb-3">
                <span>Total Estimado:</span>
                <span id="carrito_total_final_txt">$0.00</span>
            </div>
            <button type="button" class="btn btn-dark btn-lg w-100 rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#modal_checkout_luma">
                Proceder al Pago y Envío <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </div>
    </div>
</div>

<!-- ==========================================================================
     MODAL DE CHECKOUT (ENVÍO A MÉXICO + TARJETA O SPEI)
     ========================================================================== -->
<div class="modal fade" id="modal_checkout_luma" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-shield-lock me-2"></i>Finalizar Compra · Envío Gratis a Todo México</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formulario_checkout_luma" onsubmit="confirmarPedidoCheckout(event)">
                <div class="modal-body p-4">
                    <h6 class="fw-bold mb-3 text-teal"><i class="bi bi-person-vcard me-2"></i>1. Datos de Contacto y Seguimiento Óptico</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nombre Completo *</label>
                            <input type="text" id="chk_nombre_cliente" class="form-control" required placeholder="Ej. Mariana Gómez Hernández">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Teléfono / WhatsApp (10 dígitos) *</label>
                            <input type="tel" id="chk_telefono_whatsapp" class="form-control" required placeholder="Ej. 5512345678">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Correo Electrónico *</label>
                            <input type="email" id="chk_correo_cliente" class="form-control" required placeholder="tu@correo.com">
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3 text-teal"><i class="bi bi-geo-alt-fill me-2"></i>2. Dirección de Envío Gratis en México</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Calle y Número Exterior / Interior *</label>
                            <input type="text" id="chk_calle_numero" class="form-control" required placeholder="Av. Insurgentes Sur 1450 Int 302">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Código Postal *</label>
                            <input type="text" id="chk_codigo_postal" class="form-control" required maxlength="5" placeholder="03100">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Colonia *</label>
                            <input type="text" id="chk_colonia" class="form-control" required placeholder="Del Valle">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Ciudad o Alcaldía *</label>
                            <input type="text" id="chk_ciudad" class="form-control" required placeholder="Benito Juárez">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Estado de la República *</label>
                            <select id="chk_estado_republica" class="form-select" required>
                                <option value="">Selecciona Estado...</option>
                                <?php foreach ($estados_mexico as $edo): ?>
                                    <option value="<?= htmlspecialchars($edo) ?>"><?= htmlspecialchars($edo) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Referencias de Entrega (Color de fachada, entre calles)</label>
                            <input type="text" id="chk_referencias" class="form-control" placeholder="Portón negro, frente a parque...">
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3 text-teal"><i class="bi bi-wallet2 me-2"></i>3. Método de Pago</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="form-check border rounded-3 p-3 bg-light">
                                <input class="form-check-input" type="radio" name="checkout_metodo_pago" id="pago_spei" value="transferencia_spei" checked onchange="alternarMetodoPagoCheckout()">
                                <label class="form-check-label fw-bold d-block" for="pago_spei">
                                    Transferencia Bancaria SPEI <span class="badge bg-success ms-1">-5% Descuento</span>
                                    <small class="text-muted d-block fw-normal mt-1">Obtén tu CLABE y folio de inmediato al confirmar.</small>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check border rounded-3 p-3 bg-light">
                                <input class="form-check-input" type="radio" name="checkout_metodo_pago" id="pago_tarjeta" value="tarjeta" onchange="alternarMetodoPagoCheckout()">
                                <label class="form-check-label fw-bold d-block" for="pago_tarjeta">
                                    Tarjeta de Crédito o Débito <i class="bi bi-credit-card ms-1"></i>
                                    <small class="text-muted d-block fw-normal mt-1">Visa, Mastercard o American Express.</small>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Información SPEI -->
                    <div id="bloque_info_spei" class="alert alert-success small rounded-3">
                        <i class="bi bi-check2-circle me-1"></i>
                        <strong>Beneficio SPEI aplicado:</strong> Recibes un <strong><?= htmlspecialchars($configuracion['porcentaje_descuento_spei'] ?? '5') ?>% de descuento directo</strong>. Al confirmar te mostraremos la CLABE interbancaria de <strong><?= htmlspecialchars($configuracion['spei_banco'] ?? 'BBVA') ?></strong> a nombre de <strong><?= htmlspecialchars($configuracion['spei_titular'] ?? 'Óptica Luma') ?></strong>.
                    </div>

                    <!-- Campos de Tarjeta -->
                    <div id="bloque_datos_tarjeta" class="card bg-light border rounded-3 p-3 mb-3 d-none">
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Número de Tarjeta (16 dígitos)</label>
                                <input type="text" class="form-control form-control-sm" maxlength="19" placeholder="4152 3138 0000 1234">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Vencimiento (MM/AA)</label>
                                <input type="text" class="form-control form-control-sm" maxlength="5" placeholder="08/29">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">CVV</label>
                                <input type="password" class="form-control form-control-sm" maxlength="4" placeholder="123">
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Notas adicionales para el laboratorio óptico (Opcional)</label>
                        <textarea id="chk_notas_cliente" class="form-control form-control-sm" rows="2" placeholder="Ej. Prefiero ajuste firme en varillas..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-lg rounded-pill px-5 fw-bold">
                        <i class="bi bi-check2-circle me-2"></i>Confirmar Pedido Luma
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL DE CONFIRMACIÓN DE ORDEN EXITOSA -->
<div class="modal fade" id="modal_confirmacion_orden" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div id="cuerpo_confirmacion_orden" class="modal-body p-4"></div>
        </div>
    </div>
</div>

<!-- MODAL DE RASTREO DE PEDIDO POR FOLIO -->
<div class="modal fade" id="modal_rastreo_pedido" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-box-seam me-2"></i>Rastrear mi Pedido Luma</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form onsubmit="consultarEstadoPedidoPorFolio(event)" class="mb-3">
                    <label class="form-label small fw-semibold">Ingresa tu Folio de Pedido (Ej. LUMA-261219-XXXX):</label>
                    <div class="input-group">
                        <input type="text" id="input_folio_rastreo" class="form-control font-monospace" placeholder="LUMA-..." required>
                        <button class="btn btn-dark fw-semibold" type="submit">Consultar</button>
                    </div>
                </form>
                <div id="resultado_rastreo_pedido"></div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL GUÍA RÁPIDA: CÓMO LEER MI RECETA -->
<div class="modal fade" id="modal_guia_graduacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold"><i class="bi bi-journal-medical me-2"></i>Guía Fácil: ¿Cómo leer tu receta óptica?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm align-middle text-center">
                        <thead class="table-dark">
                            <tr>
                                <th>Abreviatura</th>
                                <th>Nombre en Español</th>
                                <th>¿Qué significa en tu receta?</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            <tr>
                                <td class="fw-bold">OD / OI</td>
                                <td>Ojo Derecho / Ojo Izquierdo</td>
                                <td>En algunas recetas en inglés aparece como <strong>OD</strong> (Right) y <strong>OS</strong> (Left).</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">ESF / SPH</td>
                                <td>Esfera</td>
                                <td>Indica Miopía (signo <code>-</code>, ves borroso de lejos) o Hipermetropía (signo <code>+</code>). Avanza de 0.25 en 0.25.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">CIL / CYL</td>
                                <td>Cilindro (Astigmatismo)</td>
                                <td>Corrige el astigmatismo. Si tu receta lo tiene en blanco o dice <code>SPH / PL</code>, no tienes astigmatismo.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">EJE / AXIS</td>
                                <td>Eje del Astigmatismo</td>
                                <td>Un ángulo en grados de <strong>1° a 180°</strong>. Solo se llena si tienes valor en Cilindro.</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">DIP / PD / DNP</td>
                                <td>Distancia Interpupilar</td>
                                <td>Distancia en milímetros entre tus pupilas (el promedio en adultos es <strong>62 mm a 63 mm</strong>).</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="alert alert-info small mb-0">
                    <i class="bi bi-whatsapp me-1"></i><strong>¿Aún tienes dudas?</strong> Elige la opción <em>"Enviar Foto / WhatsApp Después"</em> dentro del configurador y nuestro optometrista transcribirá tu receta por ti sin costo adicional.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- PIE DE PÁGINA -->
<footer class="bg-dark text-white pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4 mb-4">
            <div class="col-md-5">
                <h5 class="fw-bold mb-2">ÓPTICA LUMA · MÉXICO</h5>
                <p class="small text-secondary mb-2"><?= htmlspecialchars($configuracion['eslogan_optica'] ?? '') ?></p>
                <p class="small text-secondary mb-0">
                    <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($configuracion['correo_contacto'] ?? 'hola@opticaluma.mx') ?> ·
                    <i class="bi bi-whatsapp ms-2 me-1"></i>+<?= htmlspecialchars($configuracion['telefono_whatsapp'] ?? '5215512345678') ?>
                </p>
            </div>
            <div class="col-md-4">
                <h6 class="fw-bold">Micas y Tecnología</h6>
                <ul class="list-unstyled small text-secondary mb-0">
                    <li>CR-39 Estándar · Policarbonato 1.59</li>
                    <li>Super Hi-Index 1.67 · Ultra Hi-Index 1.74</li>
                    <li>Antirreflejante · Antiblueray · Fotocromático</li>
                </ul>
            </div>
            <div class="col-md-3 text-md-end">
                <span class="badge bg-success mb-2"><i class="bi bi-shield-lock me-1"></i>Compra 100% Segura</span>
                <p class="small text-secondary mb-0">Envíos sin costo a los 32 estados de la República Mexicana.</p>
            </div>
        </div>
    </div>
</footer>

<!-- ==========================================================================
     CONSOLA DE DEBUG OBLIGATORIA (REGLA PERFIL_MAESTRO.md)
     ========================================================================== -->
<?php if (($configuracion['modo_debug_activo'] ?? '1') === '1'): ?>
<div class="consola-debug-luma">
    <div class="d-flex justify-content-between align-items-center px-3 py-1 bg-black border-bottom border-secondary">
        <div>
            <i class="bi bi-terminal-fill me-1 text-teal"></i>
            <strong>CONSOLA DEBUG LUMA</strong>
            <span class="badge bg-secondary ms-1" id="contador_eventos_debug"><?= count($GLOBALS['bitacora_debug_ejecucion']) ?></span>
            <small class="text-secondary ms-2 d-none d-md-inline">BD: u947744031_lumaventasweb | Entorno: <?= es_entorno_local() ? 'LOCAL XAMPP' : 'NUBE' ?></small>
        </div>
        <button class="btn btn-sm btn-link text-light text-decoration-none py-0" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_debug_luma">
            Mostrar / Ocultar Bitácora <i class="bi bi-chevron-up"></i>
        </button>
    </div>
    <div class="collapse" id="collapse_debug_luma">
        <div id="contenedor_lineas_debug" class="consola-debug-cuerpo">
            <?php foreach (array_reverse($GLOBALS['bitacora_debug_ejecucion']) as $item_debug): ?>
                <div class="linea-log-debug">
                    <span style="color:#94a3b8">[<?= htmlspecialchars($item_debug['hora']) ?>]</span>
                    <strong style="color:#34d399">[<?= htmlspecialchars($item_debug['modulo']) ?>]</strong>
                    <?= htmlspecialchars($item_debug['mensaje']) ?>
                    <?php if (!empty($item_debug['contexto'])): ?>
                        | <span class="text-secondary"><?= htmlspecialchars(json_encode($item_debug['contexto'], JSON_UNESCAPED_UNICODE)) ?></span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Bootstrap 5.3 JS Bundle + Lógica Principal Luma -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="recursos/js/aplicacion_luma.js"></script>
</body>
</html>
