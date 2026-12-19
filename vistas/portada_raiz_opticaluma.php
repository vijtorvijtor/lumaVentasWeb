<?php
/**
 * PORTADA PRINCIPAL DE LA RAÍZ DEL DOMINIO (https://opticaluma.com.mx/index.php)
 * Punto de entrada institucional de Óptica Luma que conecta con:
 * - Tienda en Línea (/ventasweb/)
 * - Atención y Examen Visual por WhatsApp
 * - Sistema Interno POS (/pos/)
 */

declare(strict_types=1);
date_default_timezone_set('America/Mexico_City');
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Óptica Luma | Salud Visual, Lentes Graduados y Tienda en Línea en México</title>
    <meta name="description" content="Óptica Luma: Lentes graduados a tu medida, armazones oftálmicos, lentes de sol y micas con Antirreflejante, Antiblueray y Fotocromático. Envío gratis a todo México.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --luma-dark: #0f172a;
            --luma-teal: #0d9488;
            --luma-teal-hover: #0f766e;
            --luma-bg: #f8fafc;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--luma-bg);
            color: #1e293b;
        }
        .topbar-luma {
            background: linear-gradient(90deg, #0f172a 0%, #134e4a 50%, #0f172a 100%);
            color: #ffffff;
            font-size: 0.85rem;
        }
        .hero-portada {
            background: radial-gradient(circle at top right, #ccfbf1 0%, #f8fafc 50%, #e2e8f0 100%);
            min-height: 78vh;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
        }
        .btn-tienda-principal {
            background-color: var(--luma-teal);
            color: #ffffff;
            border: none;
            transition: all 0.2s ease;
        }
        .btn-tienda-principal:hover {
            background-color: var(--luma-teal-hover);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(13, 148, 136, 0.3);
        }
        .tarjeta-acceso {
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            background: #ffffff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .tarjeta-acceso:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08);
        }
    </style>
</head>
<body>

<!-- Cintillo Superior -->
<div class="topbar-luma py-2 px-3 text-center">
    <div class="container d-flex flex-wrap justify-content-center align-items-center gap-2">
        <span class="badge bg-warning text-dark fw-bold"><i class="bi bi-truck me-1"></i>ENVÍO GRATIS A TODO MÉXICO</span>
        <span>Compra tus lentes graduados, solares o armazones en línea y recíbelos directo en casa</span>
    </div>
</div>

<!-- Barra de Navegación -->
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top py-3">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4 text-dark d-flex align-items-center gap-2" href="/">
            <i class="bi bi-eyeglasses fs-2" style="color: var(--luma-teal);"></i>
            <span>ÓPTICA <span style="color: var(--luma-teal);">LUMA</span></span>
        </a>
        <div class="d-flex align-items-center gap-2">
            <a href="ventasweb/" class="btn btn-dark rounded-pill px-4 fw-bold">
                <i class="bi bi-bag-heart-fill me-2 text-warning"></i>Tienda en Línea
            </a>
            <a href="pos/" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Acceso Personal Sucursal (POS)">
                <i class="bi bi-shield-lock me-1"></i>Sucursal POS
            </a>
        </div>
    </div>
</nav>

<!-- Hero Principal -->
<section class="hero-portada py-5">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge bg-dark rounded-pill px-3 py-2 mb-3">Salud Visual y Diseño Independiente</span>
                <h1 class="display-4 fw-bold text-dark mb-3">
                    Claridad y estilo para tus ojos, en sucursal o en línea.
                </h1>
                <p class="lead text-secondary mb-4">
                    En <strong>Óptica Luma</strong> combinamos precisión optométrica con armazones ligeros y resistentes. Ahora puedes configurar tus <strong>lentes graduados (CR-39, Policarbonato, Super Hi-Index y Ultra Hi-Index)</strong> con tratamientos <strong>Antirreflejante, Antiblueray y Fotocromático</strong> desde nuestra tienda en línea con envío gratis a toda la República Mexicana.
                </p>

                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="ventasweb/" class="btn btn-tienda-principal btn-lg rounded-pill px-5 py-3 fw-bold fs-5 shadow">
                        <i class="bi bi-cart-check-fill me-2"></i>Entrar a Comprar en Línea
                    </a>
                    <a href="ventasweb/#seccion_catalogo" class="btn btn-outline-dark btn-lg rounded-pill px-4 py-3 fw-semibold bg-white">
                        <i class="bi bi-sliders me-2"></i>Cotizar mi Graduación
                    </a>
                </div>

                <div class="row g-3 pt-2">
                    <div class="col-sm-4">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-truck fs-3 text-success"></i>
                            <div class="small">
                                <strong class="d-block text-dark">Envío Gratis Nacional</strong>
                                <span class="text-muted">A los 32 estados de México</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-credit-card-2-front fs-3 text-primary"></i>
                            <div class="small">
                                <strong class="d-block text-dark">Tarjeta o SPEI (-5%)</strong>
                                <span class="text-muted">Compra segura y rápida</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-award fs-3 text-warning"></i>
                            <div class="small">
                                <strong class="d-block text-dark">Garantía 30 Días</strong>
                                <span class="text-muted">Adaptación garantizada</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="tarjeta-acceso p-4 shadow-lg">
                    <div class="text-center mb-3">
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 mb-2">
                            Nuevo Configurador Luma Easy-Rx
                        </span>
                        <h4 class="fw-bold mb-1">¿Qué buscas el día de hoy?</h4>
                        <p class="text-muted small mb-0">Selecciona una categoría para ir directo al catálogo en línea:</p>
                    </div>

                    <div class="d-grid gap-3">
                        <a href="ventasweb/" class="btn btn-light border text-start p-3 rounded-4 d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="fw-bold mb-1 text-dark"><i class="bi bi-eyeglasses me-2 text-teal"></i>Lentes Graduados con Receta</h6>
                                <small class="text-muted">Captura fácil de Ojo Derecho, Izquierdo y DIP</small>
                            </div>
                            <i class="bi bi-chevron-right fs-5 text-secondary"></i>
                        </a>

                        <a href="ventasweb/" class="btn btn-light border text-start p-3 rounded-4 d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="fw-bold mb-1 text-dark"><i class="bi bi-layers-half me-2 text-warning"></i>Armazones 2 en 1 (Con Clip Solar)</h6>
                                <small class="text-muted">Tus lentes oftálmicos + sobrepuesto magnético polarizado</small>
                            </div>
                            <i class="bi bi-chevron-right fs-5 text-secondary"></i>
                        </a>

                        <a href="ventasweb/" class="btn btn-light border text-start p-3 rounded-4 d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="fw-bold mb-1 text-dark"><i class="bi bi-laptop me-2 text-primary"></i>Lentes Antiblueray y Fotocromáticos</h6>
                                <small class="text-muted">Con o sin graduación para máxima protección en pantallas y sol</small>
                            </div>
                            <i class="bi bi-chevron-right fs-5 text-secondary"></i>
                        </a>

                        <a href="ventasweb/" class="btn btn-dark btn-lg rounded-pill fw-bold mt-2">
                            Ver Todo el Catálogo en Línea <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Pie de Página -->
<footer class="bg-dark text-white py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 small">
        <div>
            <strong>ÓPTICA LUMA MÉXICO</strong> · Todos los derechos reservados <?= date('Y') ?>.
        </div>
        <div class="d-flex gap-3">
            <a href="ventasweb/" class="text-white text-decoration-none">Tienda en Línea</a>
            <a href="ventasweb/admin/panel_admin.php" class="text-secondary text-decoration-none">Admin Ventas Web</a>
            <a href="pos/" class="text-secondary text-decoration-none">Acceso Sucursal (POS)</a>
        </div>
    </div>
</footer>

<script>
    console.log("[LUMA-PORTADA] Portada institucional de Óptica Luma cargada correctamente. Enlace activo hacia /ventasweb/");
</script>
</body>
</html>
