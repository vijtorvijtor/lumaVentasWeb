<?php
/**
 * API DE CATÁLOGO Y CONFIGURADOR ÓPTICO - ÓPTICA LUMA
 * Reglas aplicadas:
 * - Todo en ESPAÑOL.
 * - Incluye bitácora de depuración (debug) en cada respuesta JSON.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../configuracion/conexion_bd.php';

try {
    $conexion_bd = obtener_conexion_bd();
    $accion = $_GET['accion'] ?? $_POST['accion'] ?? 'listar_catalogo';

    registrar_debug_luma('API_CATALOGO', "Petición recibida con acción: {$accion}", $_GET);

    if ($accion === 'listar_catalogo') {
        $categoria_filtro = trim((string)($_GET['categoria'] ?? 'todas'));
        $busqueda_filtro = trim((string)($_GET['busqueda'] ?? ''));
        $rostro_filtro = trim((string)($_GET['rostro'] ?? ''));
        $orden_filtro = trim((string)($_GET['orden'] ?? 'destacados'));

        $sql_productos = "
            SELECT 
                p.*,
                c.nombre_categoria,
                c.identificador_url AS slug_categoria,
                c.icono_bootstrap
            FROM productos p
            INNER JOIN categorias c ON p.id_categoria = c.id_categoria
            WHERE p.activo = 1
        ";
        $parametros_sql = [];

        if ($categoria_filtro !== '' && $categoria_filtro !== 'todas') {
            $sql_productos .= " AND c.identificador_url = :categoria";
            $parametros_sql[':categoria'] = $categoria_filtro;
        }

        if ($busqueda_filtro !== '') {
            $sql_productos .= " AND (
                p.nombre_producto LIKE :busqueda1 
                OR p.subtitulo_producto LIKE :busqueda2 
                OR p.material_armazon LIKE :busqueda3 
                OR p.color_armazon LIKE :busqueda4
                OR p.codigo_sku LIKE :busqueda5
            )";
            $termino = '%' . $busqueda_filtro . '%';
            $parametros_sql[':busqueda1'] = $termino;
            $parametros_sql[':busqueda2'] = $termino;
            $parametros_sql[':busqueda3'] = $termino;
            $parametros_sql[':busqueda4'] = $termino;
            $parametros_sql[':busqueda5'] = $termino;
        }

        if ($rostro_filtro !== '' && $rostro_filtro !== 'todos') {
            $sql_productos .= " AND (p.forma_rostro_recomendada LIKE :rostro OR p.forma_rostro_recomendada LIKE '%Todo%')";
            $parametros_sql[':rostro'] = '%' . $rostro_filtro . '%';
        }

        switch ($orden_filtro) {
            case 'precio_asc':
                $sql_productos .= " ORDER BY p.precio_base_armazon ASC";
                break;
            case 'precio_desc':
                $sql_productos .= " ORDER BY p.precio_base_armazon DESC";
                break;
            case 'nombre_asc':
                $sql_productos .= " ORDER BY p.nombre_producto ASC";
                break;
            default:
                $sql_productos .= " ORDER BY p.es_destacado DESC, p.id_producto ASC";
                break;
        }

        $sentencia_productos = $conexion_bd->prepare($sql_productos);
        $sentencia_productos->execute($parametros_sql);
        $lista_productos = $sentencia_productos->fetchAll();

        registrar_debug_luma(
            'API_CATALOGO',
            'Consulta de productos ejecutada correctamente.',
            [
                'total_encontrados' => count($lista_productos),
                'categoria' => $categoria_filtro,
                'busqueda' => $busqueda_filtro,
                'rostro' => $rostro_filtro,
                'orden' => $orden_filtro
            ]
        );

        echo json_encode([
            'exito' => true,
            'total_productos' => count($lista_productos),
            'productos' => $lista_productos,
            'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($accion === 'obtener_datos_configurador') {
        $id_producto = (int)($_GET['id_producto'] ?? 0);

        $sentencia_prod = $conexion_bd->prepare("
            SELECT p.*, c.nombre_categoria, c.identificador_url AS slug_categoria
            FROM productos p
            INNER JOIN categorias c ON p.id_categoria = c.id_categoria
            WHERE p.id_producto = :id_producto AND p.activo = 1
            LIMIT 1
        ");
        $sentencia_prod->execute([':id_producto' => $id_producto]);
        $producto = $sentencia_prod->fetch();

        if (!$producto) {
            registrar_debug_luma('API_CONFIGURADOR', "Producto ID {$id_producto} no encontrado", [], 'ERROR');
            http_response_code(404);
            echo json_encode([
                'exito' => false,
                'mensaje' => 'El armazón seleccionado no existe o no está disponible.',
                'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $materiales_micas = $conexion_bd->query("
            SELECT * FROM micas_materiales WHERE activo = 1 ORDER BY orden_visualizacion ASC
        ")->fetchAll();

        $tratamientos_micas = $conexion_bd->query("
            SELECT * FROM micas_tratamientos WHERE activo = 1 ORDER BY orden_visualizacion ASC
        ")->fetchAll();

        registrar_debug_luma(
            'API_CONFIGURADOR',
            "Datos de configurador cargados para {$producto['nombre_producto']} ({$producto['codigo_sku']})",
            [
                'id_producto' => $id_producto,
                'materiales_disponibles' => count($materiales_micas),
                'tratamientos_disponibles' => count($tratamientos_micas)
            ]
        );

        echo json_encode([
            'exito' => true,
            'producto' => $producto,
            'materiales_micas' => $materiales_micas,
            'tratamientos_micas' => $tratamientos_micas,
            'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Acción de API no reconocida: ' . $accion,
        'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $error_api) {
    registrar_debug_luma('API_ERROR', $error_api->getMessage(), ['linea' => $error_api->getLine()], 'ERROR');
    http_response_code(500);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Error interno en el servidor: ' . $error_api->getMessage(),
        'debug_servidor' => $GLOBALS['bitacora_debug_ejecucion']
    ], JSON_UNESCAPED_UNICODE);
}
