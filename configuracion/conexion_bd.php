<?php
/**
 * ARCHIVO DE CONEXIÓN Y DEPURACIÓN CENTRAL - ÓPTICA LUMA
 * Reglas aplicadas:
 * - Todo en ESPAÑOL (variables, funciones, BD, comentarios).
 * - Detección automática de entorno (Local XAMPP vs Nube Hosting).
 * - Mensajes de debug obligatorios en pantalla/consola (no eliminar sin consultar).
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('America/Mexico_City');

// Arreglo global en memoria para acumular mensajes de debug de la petición actual
$GLOBALS['bitacora_debug_ejecucion'] = [];

/**
 * Registra un mensaje de depuración en memoria y opcionalmente en la tabla logs_sistema
 */
function registrar_debug_luma(string $modulo_origen, string $mensaje_log, array $datos_contexto = [], string $nivel_log = 'DEBUG', ?PDO $conexion_bd = null): void
{
    $marca_tiempo = date('H:i:s.') . substr((string)microtime(), 2, 3);
    $entrada_debug = [
        'hora' => $marca_tiempo,
        'nivel' => $nivel_log,
        'modulo' => $modulo_origen,
        'mensaje' => $mensaje_log,
        'contexto' => $datos_contexto
    ];

    $GLOBALS['bitacora_debug_ejecucion'][] = $entrada_debug;

    // Si se proporciona conexión activa y es un evento relevante, guardar también en BD
    if ($conexion_bd !== null && in_array($nivel_log, ['INFO', 'EVENTO', 'ERROR', 'TRANSACCION'], true)) {
        try {
            $sentencia = $conexion_bd->prepare(
                "INSERT INTO logs_sistema (nivel_log, modulo_origen, mensaje_log, datos_contexto_json, ip_usuario)
                 VALUES (:nivel, :modulo, :mensaje, :contexto, :ip)"
            );
            $sentencia->execute([
                ':nivel' => $nivel_log,
                ':modulo' => $modulo_origen,
                ':mensaje' => $mensaje_log,
                ':contexto' => !empty($datos_contexto) ? json_encode($datos_contexto, JSON_UNESCAPED_UNICODE) : null,
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);
        } catch (Throwable $error_log) {
            // No interrumpir flujo si falla la escritura secundaria del log
            $GLOBALS['bitacora_debug_ejecucion'][] = [
                'hora' => $marca_tiempo,
                'nivel' => 'AVISO',
                'modulo' => 'SISTEMA_LOGS',
                'mensaje' => 'No se pudo escribir en tabla logs_sistema: ' . $error_log->getMessage(),
                'contexto' => []
            ];
        }
    }
}

/**
 * Determina si el sistema está corriendo en entorno local (XAMPP / CLI) o Nube
 */
function es_entorno_local(): bool
{
    $nombre_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $direccion_servidor = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';

    if (
        PHP_SAPI === 'cli' ||
        str_contains($nombre_host, 'localhost') ||
        str_contains($nombre_host, '127.0.0.1') ||
        str_contains($nombre_host, '.local') ||
        $direccion_servidor === '127.0.0.1' ||
        $direccion_servidor === '::1'
    ) {
        return true;
    }
    return false;
}

/**
 * Obtiene la instancia PDO conectada a u947744031_lumaventas
 */
function obtener_conexion_bd(): PDO
{
    static $instancia_pdo = null;

    if ($instancia_pdo !== null) {
        return $instancia_pdo;
    }

    $es_local = es_entorno_local();

    if ($es_local) {
        // Credenciales Locales (XAMPP Mac/Linux)
        $servidor_bd = '127.0.0.1';
        $puerto_bd = '3306';
        $nombre_bd = 'u947744031_lumaventasweb';
        $usuario_bd = 'root';
        $contrasena_bd = '';
        $socket_xampp = '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock';
    } else {
        // Credenciales Nube (Hostinger Producción opticaluma.com.mx/ventasweb/)
        $archivo_credenciales = __DIR__ . '/credenciales_locales.php';
        $credenciales_privadas = file_exists($archivo_credenciales) ? require $archivo_credenciales : [];

        $servidor_bd = $credenciales_privadas['LUMA_DB_HOST'] ?? (getenv('LUMA_DB_HOST') ?: 'localhost');
        $puerto_bd = $credenciales_privadas['LUMA_DB_PORT'] ?? (getenv('LUMA_DB_PORT') ?: '3306');
        $nombre_bd = $credenciales_privadas['LUMA_DB_NAME'] ?? (getenv('LUMA_DB_NAME') ?: 'u947744031_lumaventasweb');
        $usuario_bd = $credenciales_privadas['LUMA_DB_USER'] ?? (getenv('LUMA_DB_USER') ?: 'u947744031_lumaventasweb');
        $contrasena_bd = $credenciales_privadas['LUMA_DB_PASS'] ?? (getenv('LUMA_DB_PASS') ?: '');
        $socket_xampp = '';
    }

    try {
        if ($es_local && file_exists($socket_xampp)) {
            $cadena_dsn = "mysql:unix_socket={$socket_xampp};dbname={$nombre_bd};charset=utf8mb4";
        } else {
            $cadena_dsn = "mysql:host={$servidor_bd};port={$puerto_bd};dbname={$nombre_bd};charset=utf8mb4";
        }

        $opciones_pdo = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $instancia_pdo = new PDO($cadena_dsn, $usuario_bd, $contrasena_bd, $opciones_pdo);

        registrar_debug_luma(
            'CONEXION_BD',
            'Conexión establecida correctamente con MySQL.',
            [
                'entorno' => $es_local ? 'LOCAL_XAMPP' : 'NUBE_PRODUCCION',
                'base_datos' => $nombre_bd
            ]
        );

        return $instancia_pdo;
    } catch (PDOException $excepcion_bd) {
        registrar_debug_luma(
            'CONEXION_BD',
            'Error crítico al conectar con la base de datos: ' . $excepcion_bd->getMessage(),
            ['base_datos' => $nombre_bd],
            'ERROR'
        );
        throw new RuntimeException('Error de conexión a la base de datos de Óptica Luma: ' . $excepcion_bd->getMessage());
    }
}

/**
 * Carga toda la tabla configuracion_sistema en un arreglo asociativo clave => valor
 */
function obtener_configuracion_sistema(PDO $conexion_bd): array
{
    $sentencia = $conexion_bd->query("SELECT clave_configuracion, valor_configuracion FROM configuracion_sistema");
    $filas = $sentencia->fetchAll();
    $configuracion = [];

    foreach ($filas as $fila) {
        $configuracion[$fila['clave_configuracion']] = $fila['valor_configuracion'];
    }

    registrar_debug_luma(
        'CONFIGURACION',
        'Parámetros de configuracion_sistema cargados.',
        ['total_parametros' => count($configuracion)]
    );

    return $configuracion;
}
