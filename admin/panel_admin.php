<?php
/**
 * PANEL DE ADMINISTRACIÓN Y LABORATORIO ÓPTICO - ÓPTICA LUMA
 * Permite modificar SPEI, WhatsApp, Precios de Micas/Tratamientos y gestionar Pedidos/Graduaciones.
 * Reglas aplicadas: Todo en ESPAÑOL, Bootstrap 5, bitácora de debug activa.
 */

declare(strict_types=1);

require_once __DIR__ . '/../configuracion/conexion_bd.php';

$conexion_bd = obtener_conexion_bd();
$mensaje_alerta = '';
$tipo_alerta = 'success';

// Procesar formularios POST de administración
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion_admin = $_POST['accion_admin'] ?? '';

    if ($accion_admin === 'guardar_configuracion') {
        $campos_config = $_POST['cfg'] ?? [];
        $stmt_upd = $conexion_bd->prepare("
            UPDATE configuracion_sistema SET valor_configuracion = :valor WHERE clave_configuracion = :clave
        ");
        foreach ($campos_config as $clave => $valor) {
            $stmt_upd->execute([
                ':valor' => trim((string)$valor),
                ':clave' => trim((string)$clave)
            ]);
        }
        registrar_debug_luma('ADMIN_CONFIG', 'Parámetros de configuracion_sistema actualizados.', array_keys($campos_config), 'EVENTO', $conexion_bd);
        $mensaje_alerta = 'Parámetros generales, SPEI y contacto actualizados correctamente.';
    }

    if ($accion_admin === 'guardar_precios_micas') {
        $precios_materiales = $_POST['precio_material'] ?? [];
        $stmt_mat = $conexion_bd->prepare("UPDATE micas_materiales SET precio_adicional = :precio WHERE id_material_mica = :id");
        foreach ($precios_materiales as $id_mat => $precio) {
            $stmt_mat->execute([':precio' => (float)$precio, ':id' => (int)$id_mat]);
        }

        $precios_tratamientos = $_POST['precio_tratamiento'] ?? [];
        $stmt_trat = $conexion_bd->prepare("UPDATE micas_tratamientos SET precio_adicional = :precio WHERE id_tratamiento_mica = :id");
        foreach ($precios_tratamientos as $id_trat => $precio) {
            $stmt_trat->execute([':precio' => (float)$precio, ':id' => (int)$id_trat]);
        }

        registrar_debug_luma('ADMIN_PRECIOS', 'Precios de micas y tratamientos actualizados.', [], 'EVENTO', $conexion_bd);
        $mensaje_alerta = 'Precios de Materiales de Micas y Tratamientos actualizados correctamente.';
    }

    if ($accion_admin === 'actualizar_estado_pedido') {
        $id_pedido = (int)($_POST['id_pedido'] ?? 0);
        $nuevo_estado = (string)($_POST['estado_pedido'] ?? 'pendiente_pago');
        $stmt_ped = $conexion_bd->prepare("UPDATE pedidos SET estado_pedido = :estado WHERE id_pedido = :id");
        $stmt_ped->execute([':estado' => $nuevo_estado, ':id' => $id_pedido]);

        registrar_debug_luma('ADMIN_PEDIDO', "Estado del pedido #{$id_pedido} cambiado a {$nuevo_estado}", [], 'EVENTO', $conexion_bd);
        $mensaje_alerta = "Estado del pedido actualizado a: {$nuevo_estado}.";
    }
}

$configuracion_filas = $conexion_bd->query("SELECT * FROM configuracion_sistema ORDER BY id_configuracion ASC")->fetchAll();
$materiales_micas = $conexion_bd->query("SELECT * FROM micas_materiales ORDER BY orden_visualizacion ASC")->fetchAll();
$tratamientos_micas = $conexion_bd->query("SELECT * FROM micas_tratamientos ORDER BY orden_visualizacion ASC")->fetchAll();

$pedidos_recientes = $conexion_bd->query("
    SELECT * FROM pedidos ORDER BY id_pedido DESC LIMIT 30
")->fetchAll();

$ultimos_logs = $conexion_bd->query("
    SELECT * FROM logs_sistema ORDER BY id_log DESC LIMIT 25
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración y Laboratorio | Óptica Luma</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../recursos/css/estilos_luma.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark py-3 mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="panel_admin.php">
            <i class="bi bi-sliders2-vertical me-2 text-warning"></i>ADMIN &amp; LABORATORIO · ÓPTICA LUMA
        </a>
        <div class="d-flex gap-2">
            <a href="../index.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="bi bi-shop me-1"></i>Ir a la Tienda Pública
            </a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <?php if ($mensaje_alerta !== ''): ?>
        <div class="alert alert-<?= $tipo_alerta ?> alert-dismissible fade show shadow-sm rounded-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($mensaje_alerta) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <ul class="nav nav-pills mb-4 gap-2" id="tabs_admin" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active rounded-pill fw-semibold" data-bs-toggle="pill" data-bs-target="#tab_pedidos" type="button">
                <i class="bi bi-receipt me-1"></i>Pedidos y Recetas Graduadas (<?= count($pedidos_recientes) ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-pill fw-semibold" data-bs-toggle="pill" data-bs-target="#tab_configuracion" type="button">
                <i class="bi bi-bank me-1"></i>Datos SPEI, WhatsApp y Sistema
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-pill fw-semibold" data-bs-toggle="pill" data-bs-target="#tab_precios" type="button">
                <i class="bi bi-tags me-1"></i>Precios de Micas y Tratamientos
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-pill fw-semibold" data-bs-toggle="pill" data-bs-target="#tab_bitacora" type="button">
                <i class="bi bi-terminal me-1"></i>Bitácora de Logs BD
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- PESTAÑA 1: PEDIDOS Y RECETAS -->
        <div class="tab-pane fade show active" id="tab_pedidos">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Órdenes Recibidas y Graduaciones para Laboratorio</h5>
                    <span class="badge bg-dark">Base de datos: u947744031_lumaventasweb</span>
                </div>
                <div class="card-body">
                    <?php if (empty($pedidos_recientes)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-1"></i>
                            <p class="mt-2 mb-0">Aún no hay pedidos registrados. Realiza una compra de prueba desde la tienda.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pedidos_recientes as $ped): ?>
                            <?php
                            $stmt_det = $conexion_bd->prepare("
                                SELECT pd.*, p.nombre_producto, p.codigo_sku,
                                       mm.nombre_material, mt.nombre_tratamiento,
                                       gc.metodo_captura, gc.od_esfera, gc.od_tiene_astigmatismo, gc.od_cilindro, gc.od_eje, gc.od_adicion,
                                       gc.oi_esfera, gc.oi_tiene_astigmatismo, gc.oi_cilindro, gc.oi_eje, gc.oi_adicion,
                                       gc.tipo_dip, gc.dip_total_mm, gc.dip_od_mm, gc.dip_oi_mm, gc.comentarios_receta, gc.requiere_validacion_especial
                                FROM pedidos_detalle pd
                                INNER JOIN productos p ON pd.id_producto = p.id_producto
                                LEFT JOIN micas_materiales mm ON pd.id_material_mica = mm.id_material_mica
                                LEFT JOIN micas_tratamientos mt ON pd.id_tratamiento_mica = mt.id_tratamiento_mica
                                LEFT JOIN graduaciones_clientes gc ON pd.id_detalle_pedido = gc.id_detalle_pedido
                                WHERE pd.id_pedido = :id_pedido
                            ");
                            $stmt_det->execute([':id_pedido' => $ped['id_pedido']]);
                            $detalles_orden = $stmt_det->fetchAll();
                            ?>
                            <div class="card border mb-3 rounded-3">
                                <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <span class="badge bg-dark font-monospace fs-6 me-2"><?= htmlspecialchars($ped['folio_pedido']) ?></span>
                                        <strong><?= htmlspecialchars($ped['nombre_cliente']) ?></strong>
                                        <small class="text-muted ms-2">
                                            <i class="bi bi-whatsapp text-success"></i> <?= htmlspecialchars($ped['telefono_whatsapp']) ?> |
                                            <?= htmlspecialchars($ped['ciudad_municipio_envio']) ?>, <?= htmlspecialchars($ped['estado_republica_envio']) ?> (CP <?= htmlspecialchars($ped['codigo_postal_envio']) ?>)
                                        </small>
                                    </div>
                                    <form method="post" class="d-flex align-items-center gap-2">
                                        <input type="hidden" name="accion_admin" value="actualizar_estado_pedido">
                                        <input type="hidden" name="id_pedido" value="<?= (int)$ped['id_pedido'] ?>">
                                        <select name="estado_pedido" class="form-select form-select-sm">
                                            <?php
                                            $estados_posibles = [
                                                'pendiente_pago' => 'Pendiente de Pago SPEI',
                                                'pagado_en_revision_optica' => 'Pagado / En Revisión Óptica',
                                                'en_laboratorio' => 'En Tallado de Laboratorio',
                                                'enviado' => 'Enviado a Domicilio',
                                                'entregado' => 'Entregado',
                                                'cancelado' => 'Cancelado'
                                            ];
                                            foreach ($estados_posibles as $val => $etq):
                                                $sel = $ped['estado_pedido'] === $val ? 'selected' : '';
                                            ?>
                                                <option value="<?= $val ?>" <?= $sel ?>><?= $etq ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-dark">Guardar</button>
                                    </form>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row g-2 mb-2 small">
                                        <div class="col-md-8">
                                            <strong>Dirección Envío Gratis:</strong>
                                            <?= htmlspecialchars($ped['calle_numero_envio']) ?>, Col. <?= htmlspecialchars($ped['colonia_envio']) ?>, CP <?= htmlspecialchars($ped['codigo_postal_envio']) ?>, <?= htmlspecialchars($ped['ciudad_municipio_envio']) ?>, <?= htmlspecialchars($ped['estado_republica_envio']) ?>.
                                        </div>
                                        <div class="col-md-4 text-md-end">
                                            <strong>Método:</strong> <?= strtoupper(htmlspecialchars($ped['metodo_pago'])) ?> |
                                            <strong>Total: <span class="text-success">$<?= number_format((float)$ped['total_pedido'], 2) ?> MXN</span></strong>
                                        </div>
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered mb-0 small align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Armazón / SKU</th>
                                                    <th>Modalidad</th>
                                                    <th>Material Mica</th>
                                                    <th>Tratamiento</th>
                                                    <th>Graduación (OD / OI / DIP)</th>
                                                    <th>Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($detalles_orden as $det): ?>
                                                    <tr>
                                                        <td><strong><?= htmlspecialchars($det['nombre_producto']) ?></strong><br><span class="text-muted"><?= htmlspecialchars($det['codigo_sku']) ?></span></td>
                                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($det['modalidad_compra']) ?></span></td>
                                                        <td><?= htmlspecialchars($det['nombre_material'] ?? 'N/A') ?></td>
                                                        <td><?= htmlspecialchars($det['nombre_tratamiento'] ?? 'N/A') ?></td>
                                                        <td class="font-monospace">
                                                            <?php if ($det['modalidad_compra'] === 'graduado_receta'): ?>
                                                                <?php if ($det['metodo_captura'] === 'enviar_por_whatsapp'): ?>
                                                                    <span class="badge bg-warning text-dark">Pendiente recibir por WhatsApp</span>
                                                                <?php else: ?>
                                                                    <div><strong>OD:</strong> Esf <?= (float)$det['od_esfera'] >= 0 ? '+' : '' ?><?= number_format((float)$det['od_esfera'], 2) ?> <?= (int)$det['od_tiene_astigmatismo'] === 1 ? '| Cil ' . number_format((float)$det['od_cilindro'], 2) . ' x ' . (int)$det['od_eje'] . '°' : '' ?></div>
                                                                    <div><strong>OI:</strong> Esf <?= (float)$det['oi_esfera'] >= 0 ? '+' : '' ?><?= number_format((float)$det['oi_esfera'], 2) ?> <?= (int)$det['oi_tiene_astigmatismo'] === 1 ? '| Cil ' . number_format((float)$det['oi_cilindro'], 2) . ' x ' . (int)$det['oi_eje'] . '°' : '' ?></div>
                                                                    <div><strong>DIP:</strong> <?= number_format((float)$det['dip_total_mm'], 1) ?> mm (<?= htmlspecialchars($det['tipo_dip']) ?>)</div>
                                                                    <?php if ((int)$det['requiere_validacion_especial'] === 1): ?>
                                                                        <span class="badge bg-danger mt-1">Graduación Alta: Revisión Especial</span>
                                                                    <?php endif; ?>
                                                                <?php endif; ?>
                                                            <?php else: ?>
                                                                <span class="text-muted">Sin graduación</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="fw-bold">$<?= number_format((float)$det['subtotal_partida'], 2) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- PESTAÑA 2: CONFIGURACIÓN SPEI, WHATSAPP Y SISTEMA -->
        <div class="tab-pane fade" id="tab_configuracion">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Configuración de Cuenta SPEI, WhatsApp y Parámetros de Óptica Luma</h5>
                </div>
                <form method="post" class="card-body">
                    <input type="hidden" name="accion_admin" value="guardar_configuracion">
                    <div class="row g-3">
                        <?php foreach ($configuracion_filas as $fila_cfg): ?>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small mb-1">
                                    <?= htmlspecialchars($fila_cfg['descripcion_configuracion']) ?>
                                    <code class="ms-1 text-muted">(<?= htmlspecialchars($fila_cfg['clave_configuracion']) ?>)</code>
                                </label>
                                <input type="text" name="cfg[<?= htmlspecialchars($fila_cfg['clave_configuracion']) ?>]" class="form-control" value="<?= htmlspecialchars($fila_cfg['valor_configuracion']) ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-dark rounded-pill px-4 fw-bold">
                            <i class="bi bi-save me-2"></i>Guardar Cambios en Base de Datos
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- PESTAÑA 3: PRECIOS DE MICAS Y TRATAMIENTOS -->
        <div class="tab-pane fade" id="tab_precios">
            <form method="post" class="card border-0 shadow-sm rounded-4">
                <input type="hidden" name="accion_admin" value="guardar_precios_micas">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">Actualizar Precios de Materiales de Micas y Tratamientos (MXN)</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="fw-bold text-teal mb-3">Materiales de Mica (CR-39, Policarbonato, SuperHi, UltraHi)</h6>
                            <?php foreach ($materiales_micas as $m): ?>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold mb-1"><?= htmlspecialchars($m['nombre_material']) ?> (<?= htmlspecialchars($m['indice_refraccion']) ?>)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" name="precio_material[<?= (int)$m['id_material_mica'] ?>]" class="form-control fw-bold" value="<?= htmlspecialchars((string)$m['precio_adicional']) ?>">
                                        <span class="input-group-text">MXN</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold text-primary mb-3">Tratamientos (Antirreflejante, Antiblueray, Fotocromático)</h6>
                            <?php foreach ($tratamientos_micas as $t): ?>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold mb-1"><?= htmlspecialchars($t['nombre_tratamiento']) ?></label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" name="precio_tratamiento[<?= (int)$t['id_tratamiento_mica'] ?>]" class="form-control fw-bold" value="<?= htmlspecialchars((string)$t['precio_adicional']) ?>">
                                        <span class="input-group-text">MXN</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold mt-2">
                        <i class="bi bi-check2-circle me-2"></i>Actualizar Tarifas Ópticas
                    </button>
                </div>
            </form>
        </div>

        <!-- PESTAÑA 4: BITÁCORA DE LOGS EN BD -->
        <div class="tab-pane fade" id="tab_bitacora">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-terminal me-2"></i>Bitácora de Eventos y Transacciones (`logs_sistema`)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-sm mb-0 small font-monospace">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Fecha</th>
                                    <th>Nivel</th>
                                    <th>Módulo</th>
                                    <th>Mensaje</th>
                                    <th>Contexto JSON</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimos_logs as $log): ?>
                                    <tr>
                                        <td><?= (int)$log['id_log'] ?></td>
                                        <td><?= htmlspecialchars($log['fecha_evento']) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($log['nivel_log']) ?></span></td>
                                        <td class="fw-bold"><?= htmlspecialchars($log['modulo_origen']) ?></td>
                                        <td><?= htmlspecialchars($log['mensaje_log']) ?></td>
                                        <td class="text-muted"><?= htmlspecialchars((string)($log['datos_contexto_json'] ?? '')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
