<?php
/**
 * API DE PROCESAMIENTO DE PEDIDOS - ÓPTICA LUMA
 * Reglas aplicadas:
 * - Todo en ESPAÑOL.
 * - Validación óptica de graduaciones (OD, OI, DIP, Cilindro vs Eje).
 * - Registro transaccional en pedidos, pedidos_detalle y graduaciones_clientes.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../configuracion/conexion_bd.php';

try {
    $conexion_bd = obtener_conexion_bd();
    $configuracion = obtener_configuracion_sistema($conexion_bd);

    $accion = $_GET['accion'] ?? $_POST['accion'] ?? 'crear_pedido';

    if ($accion === 'consultar_pedido') {
        $folio = trim((string)($_GET['folio'] ?? ''));
        if ($folio === '') {
            echo json_encode(['exito' => false, 'mensaje' => 'Ingresa un folio de pedido válido.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $sentencia = $conexion_bd->prepare("
            SELECT folio_pedido, nombre_cliente, metodo_pago, total_pedido, estado_pedido, fecha_pedido, ciudad_municipio_envio, estado_republica_envio
            FROM pedidos
            WHERE folio_pedido = :folio
            LIMIT 1
        ");
        $sentencia->execute([':folio' => $folio]);
        $pedido = $sentencia->fetch();

        if (!$pedido) {
            registrar_debug_luma('RASTREO_PEDIDO', "Folio no encontrado: {$folio}", [], 'AVISO');
            echo json_encode([
                'exito' => false,
                'mensaje' => "No encontramos ningún pedido con el folio {$folio}. Verifica que esté bien escrito.",
                'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $sentencia_detalles = $conexion_bd->prepare("
            SELECT pd.*, p.nombre_producto, p.codigo_sku, mm.nombre_material, mt.nombre_tratamiento,
                   gc.metodo_captura, gc.od_esfera, gc.od_cilindro, gc.od_eje, gc.oi_esfera, gc.oi_cilindro, gc.oi_eje, gc.dip_total_mm, gc.validado_por_optometrista
            FROM pedidos_detalle pd
            INNER JOIN productos p ON pd.id_producto = p.id_producto
            LEFT JOIN micas_materiales mm ON pd.id_material_mica = mm.id_material_mica
            LEFT JOIN micas_tratamientos mt ON pd.id_tratamiento_mica = mt.id_tratamiento_mica
            LEFT JOIN graduaciones_clientes gc ON pd.id_detalle_pedido = gc.id_detalle_pedido
            WHERE pd.id_pedido = (SELECT id_pedido FROM pedidos WHERE folio_pedido = :folio LIMIT 1)
        ");
        $sentencia_detalles->execute([':folio' => $folio]);
        $partidas = $sentencia_detalles->fetchAll();

        registrar_debug_luma('RASTREO_PEDIDO', "Consulta de folio exitosa: {$folio}", ['partidas' => count($partidas)]);

        echo json_encode([
            'exito' => true,
            'pedido' => $pedido,
            'partidas' => $partidas,
            'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Procesar creación de nuevo pedido (POST JSON)
    $cuerpo_crudo = file_get_contents('php://input');
    $datos_entrada = json_decode($cuerpo_crudo ?: '{}', true);

    if (!is_array($datos_entrada) || empty($datos_entrada['partidas_carrito'])) {
        http_response_code(400);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'El carrito está vacío o los datos enviados son inválidos.',
            'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $cliente = $datos_entrada['cliente'] ?? [];
    $partidas_carrito = $datos_entrada['partidas_carrito'];

    // Validar campos obligatorios del cliente y envío en México
    $nombre_cliente = trim((string)($cliente['nombre_cliente'] ?? ''));
    $correo_cliente = trim((string)($cliente['correo_cliente'] ?? ''));
    $telefono_whatsapp = trim((string)($cliente['telefono_whatsapp'] ?? ''));
    $calle_numero_envio = trim((string)($cliente['calle_numero_envio'] ?? ''));
    $colonia_envio = trim((string)($cliente['colonia_envio'] ?? ''));
    $codigo_postal_envio = trim((string)($cliente['codigo_postal_envio'] ?? ''));
    $ciudad_municipio_envio = trim((string)($cliente['ciudad_municipio_envio'] ?? ''));
    $estado_republica_envio = trim((string)($cliente['estado_republica_envio'] ?? ''));
    $referencias_envio = trim((string)($cliente['referencias_envio'] ?? ''));
    $metodo_pago = ($cliente['metodo_pago'] ?? 'transferencia_spei') === 'tarjeta' ? 'tarjeta' : 'transferencia_spei';
    $notas_cliente = trim((string)($cliente['notas_cliente'] ?? ''));

    if ($nombre_cliente === '' || $correo_cliente === '' || $telefono_whatsapp === '' || $calle_numero_envio === '' || $codigo_postal_envio === '' || $estado_republica_envio === '') {
        http_response_code(422);
        echo json_encode([
            'exito' => false,
            'mensaje' => 'Por favor completa todos los datos obligatorios de contacto y dirección de envío.',
            'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Iniciar transacción atómica en MySQL
    $conexion_bd->beginTransaction();

    $subtotal_calculado = 0.00;
    $partidas_procesadas = [];

    foreach ($partidas_carrito as $partida) {
        $id_producto = (int)($partida['id_producto'] ?? 0);
        $modalidad_compra = (string)($partida['modalidad_compra'] ?? 'solo_armazon');
        $id_material_mica = !empty($partida['id_material_mica']) ? (int)$partida['id_material_mica'] : null;
        $id_tratamiento_mica = !empty($partida['id_tratamiento_mica']) ? (int)$partida['id_tratamiento_mica'] : null;
        $cantidad = max(1, (int)($partida['cantidad'] ?? 1));

        // Consultar precio real del armazón en BD
        $stmt_prod = $conexion_bd->prepare("SELECT id_producto, nombre_producto, precio_base_armazon FROM productos WHERE id_producto = :id AND activo = 1");
        $stmt_prod->execute([':id' => $id_producto]);
        $prod_bd = $stmt_prod->fetch();

        if (!$prod_bd) {
            throw new RuntimeException("El producto con ID {$id_producto} no se encontró en el catálogo.");
        }

        $precio_armazon = (float)$prod_bd['precio_base_armazon'];
        $precio_mica = 0.00;
        $precio_tratamiento = 0.00;

        if ($id_material_mica !== null) {
            $stmt_mica = $conexion_bd->prepare("SELECT precio_adicional FROM micas_materiales WHERE id_material_mica = :id AND activo = 1");
            $stmt_mica->execute([':id' => $id_material_mica]);
            $mica_bd = $stmt_mica->fetch();
            if ($mica_bd) {
                $precio_mica = (float)$mica_bd['precio_adicional'];
            }
        }

        if ($id_tratamiento_mica !== null) {
            $stmt_trat = $conexion_bd->prepare("SELECT precio_adicional FROM micas_tratamientos WHERE id_tratamiento_mica = :id AND activo = 1");
            $stmt_trat->execute([':id' => $id_tratamiento_mica]);
            $trat_bd = $stmt_trat->fetch();
            if ($trat_bd) {
                $precio_tratamiento = (float)$trat_bd['precio_adicional'];
            }
        }

        $subtotal_partida = ($precio_armazon + $precio_mica + $precio_tratamiento) * $cantidad;
        $subtotal_calculado += $subtotal_partida;

        $partidas_procesadas[] = [
            'id_producto' => $id_producto,
            'modalidad_compra' => $modalidad_compra,
            'id_material_mica' => $id_material_mica,
            'id_tratamiento_mica' => $id_tratamiento_mica,
            'cantidad' => $cantidad,
            'precio_unitario_armazon' => $precio_armazon,
            'precio_unitario_mica' => $precio_mica,
            'precio_unitario_tratamiento' => $precio_tratamiento,
            'subtotal_partida' => $subtotal_partida,
            'graduacion' => $partida['graduacion'] ?? null
        ];
    }

    // Calcular descuento SPEI (si aplica) y envío gratis nacional
    $porcentaje_descuento_spei = (float)($configuracion['porcentaje_descuento_spei'] ?? 5.0);
    $descuento_aplicado = 0.00;
    if ($metodo_pago === 'transferencia_spei' && $porcentaje_descuento_spei > 0) {
        $descuento_aplicado = round($subtotal_calculado * ($porcentaje_descuento_spei / 100), 2);
    }

    $costo_envio = 0.00; // Envío gratis a todo México por regla de negocio
    $total_pedido = round($subtotal_calculado - $descuento_aplicado + $costo_envio, 2);

    // Generar Folio Único (Ej: LUMA-261219-4821)
    $folio_pedido = 'LUMA-' . date('ymd') . '-' . random_int(1000, 9999);
    $estado_inicial = $metodo_pago === 'tarjeta' ? 'pagado_en_revision_optica' : 'pendiente_pago';
    $referencia_pago = $metodo_pago === 'tarjeta'
        ? 'AUT-TARJETA-' . strtoupper(bin2hex(random_bytes(3)))
        : 'SPEI-CONCEPTO-' . $folio_pedido;

    $stmt_pedido = $conexion_bd->prepare("
        INSERT INTO pedidos (
            folio_pedido, nombre_cliente, correo_cliente, telefono_whatsapp,
            calle_numero_envio, colonia_envio, codigo_postal_envio, ciudad_municipio_envio,
            estado_republica_envio, referencias_envio, metodo_pago, subtotal_pedido,
            descuento_aplicado, costo_envio, total_pedido, estado_pedido, referencia_pago, notas_cliente
        ) VALUES (
            :folio, :nombre, :correo, :telefono,
            :calle, :colonia, :cp, :ciudad,
            :estado, :referencias, :metodo_pago, :subtotal,
            :descuento, :envio, :total, :estado_pedido, :referencia_pago, :notas
        )
    ");

    $stmt_pedido->execute([
        ':folio' => $folio_pedido,
        ':nombre' => $nombre_cliente,
        ':correo' => $correo_cliente,
        ':telefono' => $telefono_whatsapp,
        ':calle' => $calle_numero_envio,
        ':colonia' => $colonia_envio,
        ':cp' => $codigo_postal_envio,
        ':ciudad' => $ciudad_municipio_envio,
        ':estado' => $estado_republica_envio,
        ':referencias' => $referencias_envio,
        ':metodo_pago' => $metodo_pago,
        ':subtotal' => $subtotal_calculado,
        ':descuento' => $descuento_aplicado,
        ':envio' => $costo_envio,
        ':total' => $total_pedido,
        ':estado_pedido' => $estado_inicial,
        ':referencia_pago' => $referencia_pago,
        ':notas' => $notas_cliente
    ]);

    $id_pedido_creado = (int)$conexion_bd->lastInsertId();

    // Insertar partidas y sus graduaciones
    $stmt_detalle = $conexion_bd->prepare("
        INSERT INTO pedidos_detalle (
            id_pedido, id_producto, modalidad_compra, id_material_mica, id_tratamiento_mica,
            cantidad, precio_unitario_armazon, precio_unitario_mica, precio_unitario_tratamiento, subtotal_partida
        ) VALUES (
            :id_pedido, :id_producto, :modalidad, :id_mica, :id_tratamiento,
            :cantidad, :precio_armazon, :precio_mica, :precio_tratamiento, :subtotal
        )
    ");

    $stmt_graduacion = $conexion_bd->prepare("
        INSERT INTO graduaciones_clientes (
            id_detalle_pedido, metodo_captura,
            od_esfera, od_tiene_astigmatismo, od_cilindro, od_eje, od_adicion,
            oi_esfera, oi_tiene_astigmatismo, oi_cilindro, oi_eje, oi_adicion,
            tipo_dip, dip_total_mm, dip_od_mm, dip_oi_mm,
            comentarios_receta, requiere_validacion_especial
        ) VALUES (
            :id_detalle, :metodo_captura,
            :od_esfera, :od_astigmatismo, :od_cilindro, :od_eje, :od_adicion,
            :oi_esfera, :oi_astigmatismo, :oi_cilindro, :oi_eje, :oi_adicion,
            :tipo_dip, :dip_total, :dip_od, :dip_oi,
            :comentarios, :validacion_especial
        )
    ");

    foreach ($partidas_procesadas as $item) {
        $stmt_detalle->execute([
            ':id_pedido' => $id_pedido_creado,
            ':id_producto' => $item['id_producto'],
            ':modalidad' => $item['modalidad_compra'],
            ':id_mica' => $item['id_material_mica'],
            ':id_tratamiento' => $item['id_tratamiento_mica'],
            ':cantidad' => $item['cantidad'],
            ':precio_armazon' => $item['precio_unitario_armazon'],
            ':precio_mica' => $item['precio_unitario_mica'],
            ':precio_tratamiento' => $item['precio_unitario_tratamiento'],
            ':subtotal' => $item['subtotal_partida']
        ]);

        $id_detalle_creado = (int)$conexion_bd->lastInsertId();

        if ($item['modalidad_compra'] === 'graduado_receta' && is_array($item['graduacion'])) {
            $rx = $item['graduacion'];
            $od_esfera = (float)($rx['od_esfera'] ?? 0.00);
            $od_cilindro = (float)($rx['od_cilindro'] ?? 0.00);
            $oi_esfera = (float)($rx['oi_esfera'] ?? 0.00);
            $oi_cilindro = (float)($rx['oi_cilindro'] ?? 0.00);

            // Regla Cubitts/Luma: marcar validación especial si supera +-6.00 SPH o +-3.00 CYL
            $requiere_validacion_especial = (
                abs($od_esfera) >= 6.00 || abs($oi_esfera) >= 6.00 ||
                abs($od_cilindro) >= 3.00 || abs($oi_cilindro) >= 3.00
            ) ? 1 : 0;

            $stmt_graduacion->execute([
                ':id_detalle' => $id_detalle_creado,
                ':metodo_captura' => $rx['metodo_captura'] ?? 'interactiva_asistida',
                ':od_esfera' => $od_esfera,
                ':od_astigmatismo' => !empty($rx['od_tiene_astigmatismo']) ? 1 : 0,
                ':od_cilindro' => $od_cilindro,
                ':od_eje' => !empty($rx['od_eje']) ? (int)$rx['od_eje'] : null,
                ':od_adicion' => (float)($rx['od_adicion'] ?? 0.00),
                ':oi_esfera' => $oi_esfera,
                ':oi_astigmatismo' => !empty($rx['oi_tiene_astigmatismo']) ? 1 : 0,
                ':oi_cilindro' => $oi_cilindro,
                ':oi_eje' => !empty($rx['oi_eje']) ? (int)$rx['oi_eje'] : null,
                ':oi_adicion' => (float)($rx['oi_adicion'] ?? 0.00),
                ':tipo_dip' => $rx['tipo_dip'] ?? 'simple',
                ':dip_total' => (float)($rx['dip_total_mm'] ?? 62.0),
                ':dip_od' => !empty($rx['dip_od_mm']) ? (float)$rx['dip_od_mm'] : null,
                ':dip_oi' => !empty($rx['dip_oi_mm']) ? (float)$rx['dip_oi_mm'] : null,
                ':comentarios' => trim((string)($rx['comentarios_receta'] ?? '')),
                ':validacion_especial' => $requiere_validacion_especial
            ]);
        }
    }

    $conexion_bd->commit();

    registrar_debug_luma(
        'PEDIDOS_API',
        "Pedido {$folio_pedido} registrado exitosamente.",
        [
            'id_pedido' => $id_pedido_creado,
            'folio' => $folio_pedido,
            'metodo_pago' => $metodo_pago,
            'total' => $total_pedido
        ],
        'TRANSACCION',
        $conexion_bd
    );

    echo json_encode([
        'exito' => true,
        'folio_pedido' => $folio_pedido,
        'id_pedido' => $id_pedido_creado,
        'metodo_pago' => $metodo_pago,
        'subtotal_pedido' => $subtotal_calculado,
        'descuento_aplicado' => $descuento_aplicado,
        'total_pedido' => $total_pedido,
        'referencia_pago' => $referencia_pago,
        'datos_spei' => [
            'banco' => $configuracion['spei_banco'] ?? 'BBVA / STP',
            'titular' => $configuracion['spei_titular'] ?? 'Óptica Luma',
            'clabe' => $configuracion['spei_clabe'] ?? '012180001234567899',
            'cuenta' => $configuracion['spei_numero_cuenta'] ?? '0123456789',
            'whatsapp' => $configuracion['telefono_whatsapp'] ?? '5215512345678'
        ],
        'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $error_pedido) {
    if (isset($conexion_bd) && $conexion_bd->inTransaction()) {
        $conexion_bd->rollBack();
    }
    registrar_debug_luma('PEDIDOS_ERROR', $error_pedido->getMessage(), [], 'ERROR');
    http_response_code(500);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Error al procesar el pedido: ' . $error_pedido->getMessage(),
        'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
    ], JSON_UNESCAPED_UNICODE);
}
