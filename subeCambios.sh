#!/bin/bash
# ==============================================================================
# SCRIPT DE DESPLIEGUE BLINDADO - EXCLUSIVO ÓPTICA LUMA VENTAS WEB (ventasweb/)
# ==============================================================================
# SEGURIDAD:
# - Sin parámetros: NO ejecuta nada, solo muestra la ayuda y termina.
# - Bloqueado exclusivamente al destino "luma" -> directorio "ventasweb/".
# - Eliminados "eco", "osa", "pos/" y "-g" para impedir sobrescrituras por error.
# ==============================================================================

# ------------------------------------------------------------------------------
# 1. LISTA FIJA DE ARCHIVOS POR DEFECTO (Cuando no pasas archivos por parámetro)
# ------------------------------------------------------------------------------
ARCHIVOS_DEFAULT=(
    "index.php"
    "configuracion/conexion_bd.php"
    "configuracion/credenciales_locales.php"
    "api/catalogo_api.php"
    "api/pedidos_api.php"
    "recursos/css/estilos_luma.css"
    "recursos/js/aplicacion_luma.js"
    "admin/panel_admin.php"
    "base_datos/esquema_luma.sql"
    "base_datos/instalar_bd_nube.php"
)

# ------------------------------------------------------------------------------
# 2. COLORES PARA MENSAJES CLAROS
# ------------------------------------------------------------------------------
VERDE='\033[0;32m'
ROJO='\033[0;31m'
AMARILLO='\033[1;33m'
AZUL='\033[0;36m'
NEGRITA='\033[1m'
NC='\033[0m' # Sin color

# ------------------------------------------------------------------------------
# 3. MOSTRAR SINTAXIS SIEMPRE AL INICIO
# ------------------------------------------------------------------------------
mostrar_sintaxis() {
    echo -e "${AZUL}================================================================================${NC}"
    echo -e "${NEGRITA}USO Y SINTAXIS DE ./subeCambios.sh (BLINDADO EXCLUSIVO PARA LUMA VENTAS WEB):${NC}"
    echo -e "  Destino único permitido: ${VERDE}opticaluma.com.mx/ventasweb/${NC}"
    echo -e ""
    echo -e "  1) Subir todos los archivos del proyecto a Luma Ventas Web:"
    echo -e "     ${VERDE}./subeCambios.sh -s luma${NC}"
    echo -e ""
    echo -e "  2) Subir únicamente archivos específicos a Luma Ventas Web:"
    echo -e "     ${VERDE}./subeCambios.sh -s luma index.php recursos/css/estilos_luma.css${NC}"
    echo -e "     ${VERDE}./subeCambios.sh -s luma index.php,api/pedidos_api.php${NC}"
    echo -e "${AZUL}================================================================================${NC}"
}

mostrar_sintaxis

# Si no se pasó ningún argumento, mostrar ayuda y terminar sin ejecutar nada
if [ $# -eq 0 ]; then
    echo -e "${AMARILLO}Modo seguro: No se pasaron parámetros. No se envió ningún archivo.${NC}"
    exit 0
fi

# ------------------------------------------------------------------------------
# 4. CONFIGURACIÓN EXCLUSIVA DEL SERVIDOR LUMA VENTAS WEB
# ------------------------------------------------------------------------------
# Cargar credenciales FTP privadas si existe .env.ftp (ignorado por Git)
if [ -f ".env.ftp" ]; then
    # shellcheck disable=SC1091
    source ".env.ftp"
fi

get_server_config() {
    local srv="$1"
    case "$srv" in
        luma)
            FTP_HOST="${LUMA_FTP_HOST:-31.170.167.70}"
            FTP_USER="${LUMA_FTP_USER:-u947744031.opticaluma.com.mx}"
            FTP_PASS="${LUMA_FTP_PASS:-}"
            FTP_DIR="ventasweb/"
            return 0
            ;;
        *)
            return 1
            ;;
    esac
}

es_servidor_conocido() {
    case "$1" in
        luma) return 0 ;;
        *) return 1 ;;
    esac
}

# ------------------------------------------------------------------------------
# 5. LECTURA ESTRICTA DE PARÁMETROS
# ------------------------------------------------------------------------------
SERVIDORES=()
ARCHIVOS=()

while [ $# -gt 0 ]; do
    case "$1" in
        -g|--global)
            echo -e "${ROJO}[BLOQUEO DE SEGURIDAD] La opción -g (--global) está deshabilitada en este proyecto para proteger otros servidores.${NC}"
            echo -e "${AMARILLO}Usa explícitamente: ./subeCambios.sh -s luma${NC}"
            exit 1
            ;;
        -s|--server|--servers)
            shift
            if [ $# -eq 0 ]; then
                echo -e "${ROJO}[ERROR] Debes indicar el servidor después de -s (único permitido: luma).${NC}"
                exit 1
            fi
            IFS=',' read -ra PARTES <<< "$1"
            for p in "${PARTES[@]}"; do
                if es_servidor_conocido "$p"; then
                    SERVIDORES+=("$p")
                else
                    echo -e "${ROJO}[BLOQUEO DE SEGURIDAD] El servidor '$p' NO está permitido en este proyecto. Solo se permite '-s luma' (ventasweb/).${NC}"
                    exit 1
                fi
            done
            shift
            ;;
        -h|--help)
            exit 0
            ;;
        -*)
            echo -e "${ROJO}[ERROR] Opción desconocida: '$1'. Usa ./subeCambios.sh -s luma${NC}"
            exit 1
            ;;
        *)
            IFS=',' read -ra ARCHS <<< "$1"
            for a in "${ARCHS[@]}"; do
                [ -n "$a" ] && ARCHIVOS+=("$a")
            done
            shift
            ;;
    esac
done

if [ ${#SERVIDORES[@]} -eq 0 ]; then
    echo -e "${ROJO}[ERROR] No especificaste el servidor. Por seguridad debes escribir: ./subeCambios.sh -s luma${NC}"
    exit 1
fi

# Si no se pasaron archivos por parámetro, usar la lista fija interna
if [ ${#ARCHIVOS[@]} -eq 0 ]; then
    ARCHIVOS=("${ARCHIVOS_DEFAULT[@]}")
    echo -e "${AZUL}-> Usando lista de archivos interna del script:${NC} ${ARCHIVOS[*]}"
else
    echo -e "${AZUL}-> Usando lista de archivos indicada por comando:${NC} ${ARCHIVOS[*]}"
fi

# Validar que los archivos existan localmente antes de conectar
ARCHIVOS_VALIDOS=()
for f in "${ARCHIVOS[@]}"; do
    if [ -f "$f" ]; then
        ARCHIVOS_VALIDOS+=("$f")
    else
        echo -e "${ROJO}[ERROR LOCAL] El archivo local '$f' NO existe en $(pwd).${NC}"
    fi
done

if [ ${#ARCHIVOS_VALIDOS[@]} -eq 0 ]; then
    echo -e "${ROJO}Abortando: Ninguno de los archivos indicados existe localmente.${NC}"
    exit 1
fi

# ------------------------------------------------------------------------------
# 6. FUNCIÓN DE DIAGNÓSTICO DE ERRORES FTP
# ------------------------------------------------------------------------------
diagnosticar_error_ftp() {
    local codigo="$1"
    local detalle="$2"
    local srv="$3"
    local host="$4"
    local user="$5"
    local dir="$6"

    echo -e "${ROJO}   ✖ FALLÓ EN SERVIDOR [$srv]:${NC}"
    if [ "$codigo" -eq 6 ] || [ "$codigo" -eq 7 ]; then
        echo -e "${ROJO}     -> CAUSA: No se pudo conectar al servidor FTP ($host). Verifica IP/Red.${NC}"
    elif [ "$codigo" -eq 67 ] || echo "$detalle" | grep -qi "530"; then
        echo -e "${ROJO}     -> CAUSA (Error 530): Usuario ('$user') no existe o la contraseña NO coincide.${NC}"
    elif [ "$codigo" -eq 9 ] || echo "$detalle" | grep -qi "550"; then
        echo -e "${ROJO}     -> CAUSA (Error 550): El directorio destino ('$dir') NO existe en el servidor o no tienes permisos.${NC}"
    elif [ "$codigo" -eq 28 ]; then
        echo -e "${ROJO}     -> CAUSA: Tiempo de espera agotado (Timeout) conectando a $host.${NC}"
    else
        echo -e "${ROJO}     -> CAUSA (Código $codigo): $detalle${NC}"
    fi
}

# ------------------------------------------------------------------------------
# 7. SUBIDA Y VERIFICACIÓN A VENTASWEB/
# ------------------------------------------------------------------------------
TOTAL_OK=0
TOTAL_ERR=0

for srv in "${SERVIDORES[@]}"; do
    if ! get_server_config "$srv"; then
        echo -e "${ROJO}[ERROR] Servidor no permitido: '$srv' (único válido: luma)${NC}"
        ((TOTAL_ERR++))
        continue
    fi

    # Verificación adicional de seguridad: jamás permitir que FTP_DIR esté vacío o apunte a pos/
    if [ "$FTP_DIR" != "ventasweb/" ]; then
        echo -e "${ROJO}[ALERTA CRÍTICA] FTP_DIR debe ser exactamente 'ventasweb/'. Abortando por seguridad.${NC}"
        exit 1
    fi

    echo -e "\n${NEGRITA}--------------------------------------------------------------------------------${NC}"
    echo -e "${NEGRITA}Conectando a [${AZUL}$srv${NC}${NEGRITA}] -> Host: $FTP_HOST | Usuario: $FTP_USER | Dir: $FTP_DIR${NC}"
    echo -e "${NEGRITA}--------------------------------------------------------------------------------${NC}"

    CHECK_OUT=$(curl -sS --connect-timeout 10 --max-time 20 --ftp-pasv \
        --user "$FTP_USER:$FTP_PASS" \
        "ftp://$FTP_HOST/" 2>&1)
    CHECK_CODE=$?

    if [ $CHECK_CODE -ne 0 ]; then
        diagnosticar_error_ftp "$CHECK_CODE" "$CHECK_OUT" "$srv" "$FTP_HOST" "$FTP_USER" "$FTP_DIR"
        ((TOTAL_ERR++))
        continue
    fi

    echo -e "${VERDE}   ✓ Conexión y credenciales FTP verificadas correctamente. Destino aislado: '$FTP_DIR'${NC}"

    for archivo in "${ARCHIVOS_VALIDOS[@]}"; do
        echo -ne "   Subiendo ${NEGRITA}$archivo${NC} -> ${FTP_DIR}${archivo} ... "
        UP_OUT=$(curl -sS --connect-timeout 10 --max-time 20 --ftp-pasv --ftp-create-dirs \
            --user "$FTP_USER:$FTP_PASS" \
            -T "$archivo" \
            "ftp://$FTP_HOST/${FTP_DIR}${archivo}" 2>&1)
        UP_CODE=$?

        if [ $UP_CODE -eq 0 ]; then
            echo -e "${VERDE}OK ✓${NC}"
            ((TOTAL_OK++))
        else
            echo -e "${ROJO}ERROR ✖${NC}"
            diagnosticar_error_ftp "$UP_CODE" "$UP_OUT" "$srv" "$FTP_HOST" "$FTP_USER" "${FTP_DIR}${archivo}"
            ((TOTAL_ERR++))
        fi
    done
done

echo -e "\n${AZUL}================================================================================${NC}"
echo -e "${NEGRITA}RESUMEN FINAL:${NC} ${VERDE}${TOTAL_OK} archivos subidos con éxito a ventasweb/${NC} | ${ROJO}${TOTAL_ERR} errores${NC}"
echo -e "${AZUL}================================================================================${NC}"
