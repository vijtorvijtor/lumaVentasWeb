<?php
/**
 * INSTALADOR DE ESQUEMA MYSQL EN LA NUBE - ÓPTICA LUMA
 * Importa las tablas y datos iniciales en u947744031_lumaventasweb si aún no existen.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../configuracion/conexion_bd.php';

try {
    $clave_seguridad = $_GET['token'] ?? '';
    if ($clave_seguridad !== 'luma_instalar_2026') {
        http_response_code(403);
        echo json_encode(['exito' => false, 'mensaje' => 'Token de instalación no autorizado.']);
        exit;
    }

    $conexion_bd = obtener_conexion_bd();

    // Verificar si ya existen las tablas
    $tablas_actuales = $conexion_bd->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    if (in_array('productos', $tablas_actuales, true) && empty($_GET['forzar'])) {
        echo json_encode([
            'exito' => true,
            'mensaje' => 'La base de datos u947744031_lumaventasweb ya cuenta con las tablas instaladas.',
            'tablas' => $tablas_actuales
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $ruta_sql = __DIR__ . '/esquema_luma.sql';
    if (!file_exists($ruta_sql)) {
        throw new RuntimeException('No se encontró el archivo esquema_luma.sql');
    }

    $contenido_sql = file_get_contents($ruta_sql);
    // Eliminar sentencias CREATE DATABASE y USE para compatibilidad con usuarios compartidos de Hostinger
    $lineas_limpias = [];
    foreach (explode("\n", (string)$contenido_sql) as $linea) {
        $linea_trim = trim($linea);
        if (
            $linea_trim === '' ||
            str_starts_with($linea_trim, '--') ||
            stripos($linea_trim, 'CREATE DATABASE') === 0 ||
            stripos($linea_trim, 'CHARACTER SET utf8mb4') === 0 ||
            stripos($linea_trim, 'COLLATE utf8mb4') === 0 ||
            stripos($linea_trim, 'USE ') === 0
        ) {
            continue;
        }
        $lineas_limpias[] = $linea;
    }

    $sql_ejecutable = implode("\n", $lineas_limpias);
    $conexion_bd->exec('SET FOREIGN_KEY_CHECKS = 0;');

    $sentencias = array_filter(array_map('trim', explode(";\n", $sql_ejecutable)));
    $ejecutadas = 0;
    foreach ($sentencias as $sentencia_individual) {
        if ($sentencia_individual !== '') {
            $conexion_bd->exec($sentencia_individual);
            $ejecutadas++;
        }
    }

    $conexion_bd->exec('SET FOREIGN_KEY_CHECKS = 1;');

    $tablas_finales = $conexion_bd->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    registrar_debug_luma(
        'INSTALADOR_BD_NUBE',
        'Esquema instalado correctamente en u947744031_lumaventasweb',
        ['sentencias' => $ejecutadas, 'tablas' => count($tablas_finales)],
        'EVENTO',
        $conexion_bd
    );

    echo json_encode([
        'exito' => true,
        'mensaje' => 'Base de datos u947744031_lumaventasweb inicializada con éxito en la nube.',
        'sentencias_ejecutadas' => $ejecutadas,
        'tablas_creadas' => $tablas_finales
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Error al inicializar BD en la nube: ' . $error->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
