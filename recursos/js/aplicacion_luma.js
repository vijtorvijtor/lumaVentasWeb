/**
 * LÓGICA DE INTERFAZ, CATÁLOGO ASÍNCRONO Y CONFIGURADOR INTELIGENTE LUMA EASY-RX
 * Reglas aplicadas:
 * - Todo en ESPAÑOL (variables, funciones, comentarios).
 * - Indicadores de carga (spinners) en todas las acciones asíncronas.
 * - Mensajes de debug obligatorios en consola del navegador y consola en pantalla.
 */

const estadoAplicacionLuma = {
    categoriaActual: 'todas',
    busquedaActual: '',
    rostroActual: 'todos',
    ordenActual: 'destacados',
    productosCargados: [],
    carritoCompras: [],
    // Estado temporal del Configurador Luma Easy-Rx
    configurador: {
        pasoActual: 1,
        productoSeleccionado: null,
        materialesDisponibles: [],
        tratamientosDisponibles: [],
        modalidadCompra: 'graduado_receta', // 'solo_armazon', 'sin_graduacion_proteccion', 'graduado_receta', 'lente_sol'
        idMaterialMica: 2, // Policarbonato por defecto en graduados
        idTratamientoMica: 4, // Fotocromático + Antiblueray favorito
        ambienteSimulador: 'interior', // 'interior' o 'exterior_sol'
        graduacion: {
            metodoCaptura: 'interactiva_asistida', // 'interactiva_asistida', 'enviar_por_whatsapp'
            odSignoEsfera: '-',
            odValorEsfera: 1.25,
            odTieneAstigmatismo: false,
            odValorCilindro: -0.50,
            odEje: 90,
            odAdicion: 0.00,
            oiSignoEsfera: '-',
            oiValorEsfera: 1.25,
            oiTieneAstigmatismo: false,
            oiValorCilindro: -0.50,
            oiEje: 90,
            oiAdicion: 0.00,
            tipoDip: 'simple', // 'simple', 'dual', 'estandar_asistido'
            dipTotalMm: 62.0,
            dipOdMm: 31.0,
            dipOiMm: 31.0,
            comentariosReceta: ''
        }
    }
};

/**
 * Registra un evento en la consola JS nativa y en el panel visual de Debug en pantalla
 */
function registrarDebugCliente(modulo, mensaje, datos = null, nivel = 'DEBUG') {
    const ahora = new Date();
    const horaFormateada = ahora.toTimeString().split(' ')[0] + '.' + String(ahora.getMilliseconds()).padStart(3, '0');
    const textoConsola = `[LUMA-${nivel}] [${horaFormateada}] [${modulo}] ${mensaje}`;

    if (datos !== null) {
        console.log(textoConsola, datos);
    } else {
        console.log(textoConsola);
    }

    const contenedorLogs = document.getElementById('contenedor_lineas_debug');
    const contadorEventos = document.getElementById('contador_eventos_debug');
    if (contenedorLogs) {
        const divLinea = document.createElement('div');
        divLinea.className = 'linea-log-debug';
        const colorNivel = nivel === 'ERROR' ? '#f87171' : (nivel === 'TRANSACCION' ? '#fbbf24' : '#34d399');
        const resumenDatos = datos ? ` | <span class="text-secondary">${JSON.stringify(datos)}</span>` : '';
        divLinea.innerHTML = `<span style="color:#94a3b8">[${horaFormateada}]</span> <strong style="color:${colorNivel}">[${modulo}]</strong> ${mensaje}${resumenDatos}`;
        contenedorLogs.prepend(divLinea);

        if (contadorEventos) {
            contadorEventos.textContent = String(contenedorLogs.children.length);
        }
    }
}

/**
 * Muestra u oculta el spinner global para operaciones asíncronas
 */
function mostrarSpinnerAsincrono(mostrar = true, mensaje = 'Procesando solicitud en Óptica Luma...') {
    const capaSpinner = document.getElementById('capa_spinner_global');
    const textoSpinner = document.getElementById('texto_spinner_global');
    if (!capaSpinner) return;

    if (textoSpinner) {
        textoSpinner.textContent = mensaje;
    }
    if (mostrar) {
        capaSpinner.classList.remove('d-none');
    } else {
        capaSpinner.classList.add('d-none');
    }
}

/**
 * Formatea cantidades numéricas a Pesos Mexicanos (MXN)
 */
function formatearMonedaMxn(monto) {
    const numero = Number(monto) || 0;
    return '$' + numero.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MXN';
}

/**
 * Genera dinámicamente una ilustración SVG de alta precisión para cada tipo de armazón, mica y tratamiento
 */
function generarSvgArmazonOptico(producto, opcionesSimulador = null) {
    const colorArmazon = producto.color_hex || '#212529';
    const esLenteSol = Number(producto.es_lente_sol) === 1;
    const incluyeClip = Number(producto.incluye_clip_solar) === 1;
    const sku = String(producto.codigo_sku || '');

    // Determinar color y reflejo de las micas según producto o simulador interactivo
    let rellenoMica = 'rgba(226, 232, 240, 0.28)';
    let opacidadReflejoAzul = 0;
    let opacidadDestelloAr = 0.25;
    let mostrarClipSolar = false;

    if (esLenteSol) {
        rellenoMica = sku.includes('008') ? 'rgba(146, 64, 14, 0.72)' : 'rgba(20, 83, 45, 0.76)';
    }

    if (opcionesSimulador) {
        const { modalidad, codigoTratamiento, ambiente } = opcionesSimulador;
        if (modalidad === 'lente_sol') {
            rellenoMica = 'rgba(15, 23, 42, 0.78)';
        } else if (modalidad === 'solo_armazon') {
            rellenoMica = 'rgba(241, 245, 249, 0.15)';
        } else {
            // Con micas graduadas o de protección
            if (codigoTratamiento === 'ANTIRREFLEJANTE') {
                rellenoMica = 'rgba(204, 251, 241, 0.22)';
                opacidadDestelloAr = 0.65;
            } else if (codigoTratamiento === 'ANTIBLUERAY') {
                rellenoMica = 'rgba(191, 219, 254, 0.30)';
                opacidadReflejoAzul = 0.75;
            } else if (codigoTratamiento === 'FOTOCROMATICO') {
                rellenoMica = ambiente === 'exterior_sol' ? 'rgba(30, 41, 59, 0.82)' : 'rgba(226, 232, 240, 0.25)';
                opacidadDestelloAr = 0.55;
            } else if (codigoTratamiento === 'FOTOCROMATICO_ANTIBLUERAY') {
                rellenoMica = ambiente === 'exterior_sol' ? 'rgba(15, 23, 42, 0.85)' : 'rgba(191, 219, 254, 0.32)';
                opacidadReflejoAzul = 0.80;
                opacidadDestelloAr = 0.60;
            }
        }
    } else if (incluyeClip) {
        mostrarClipSolar = true;
    }

    // Geometría de aro según modelo (Redondo/Hexagonal/CatEye/Rectangular)
    const esRedondoHex = sku.includes('003') || sku.includes('001');
    const radioBorde = esRedondoHex ? '26' : '12';

    return `
    <svg viewBox="0 0 320 125" width="100%" height="100%" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="${producto.nombre_producto}">
        <defs>
            <linearGradient id="reflejo_ar_${producto.id_producto}" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#ffffff" stop-opacity="${opacidadDestelloAr}" />
                <stop offset="45%" stop-color="#2dd4bf" stop-opacity="${opacidadDestelloAr * 0.5}" />
                <stop offset="100%" stop-color="#ffffff" stop-opacity="0" />
            </linearGradient>
            <linearGradient id="filtro_azul_${producto.id_producto}" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#3b82f6" stop-opacity="${opacidadReflejoAzul}" />
                <stop offset="60%" stop-color="#60a5fa" stop-opacity="${opacidadReflejoAzul * 0.4}" />
                <stop offset="100%" stop-color="#93c5fd" stop-opacity="0" />
            </linearGradient>
        </defs>

        <!-- Sombra inferior de apoyo -->
        <ellipse cx="160" cy="112" rx="115" ry="6" fill="rgba(15,23,42,0.08)" />

        <!-- Varillas en perspectiva -->
        <path d="M 28 45 L 12 34" stroke="${colorArmazon}" stroke-width="5" stroke-linecap="round" />
        <path d="M 292 45 L 308 34" stroke="${colorArmazon}" stroke-width="5" stroke-linecap="round" />

        <!-- Puente central -->
        <path d="M 138 46 Q 160 34 182 46" fill="none" stroke="${colorArmazon}" stroke-width="6" stroke-linecap="round" />
        ${sku.includes('007') ? `<path d="M 134 34 L 186 34" fill="none" stroke="${colorArmazon}" stroke-width="3.5" />` : ''}

        <!-- Aro Izquierdo (Ojo Derecho del usuario visto de frente) -->
        <rect x="30" y="24" width="108" height="72" rx="${radioBorde}" fill="${rellenoMica}" stroke="${colorArmazon}" stroke-width="7" />
        <!-- Aro Derecho (Ojo Izquierdo del usuario visto de frente) -->
        <rect x="182" y="24" width="108" height="72" rx="${radioBorde}" fill="${rellenoMica}" stroke="${colorArmazon}" stroke-width="7" />

        <!-- Destello Antirreflejante / Antiblueray -->
        <rect x="34" y="28" width="100" height="64" rx="${ Math.max(6, Number(radioBorde) - 4) }" fill="url(#reflejo_ar_${producto.id_producto})" />
        <rect x="186" y="28" width="100" height="64" rx="${ Math.max(6, Number(radioBorde) - 4) }" fill="url(#reflejo_ar_${producto.id_producto})" />

        ${opacidadReflejoAzul > 0 ? `
            <path d="M 42 82 L 78 34 L 96 34 L 60 82 Z" fill="url(#filtro_azul_${producto.id_producto})" />
            <path d="M 194 82 L 230 34 L 248 34 L 212 82 Z" fill="url(#filtro_azul_${producto.id_producto})" />
        ` : ''}

        <!-- Indicador visual de Clip-On Magnético si aplica en tarjeta de catálogo -->
        ${mostrarClipSolar ? `
            <g transform="translate(8, -8)">
                <rect x="182" y="24" width="108" height="72" rx="${radioBorde}" fill="rgba(15, 23, 42, 0.72)" stroke="#111827" stroke-width="3.5" stroke-dasharray="4 2" />
                <circle cx="192" cy="34" r="3" fill="#fbbf24" />
                <circle cx="280" cy="34" r="3" fill="#fbbf24" />
            </g>
        ` : ''}
    </svg>`;
}

/**
 * Carga el catálogo de productos desde la API con filtros y spinner
 */
async function cargarCatalogoProductos(mostrarOverlay = false) {
    const contenedorGrid = document.getElementById('contenedor_catalogo_productos');
    const spinnerCatalogo = document.getElementById('spinner_carga_catalogo');
    const contadorResultados = document.getElementById('contador_productos_mostrados');

    if (spinnerCatalogo) spinnerCatalogo.classList.remove('d-none');
    if (mostrarOverlay) mostrarSpinnerAsincrono(true, 'Actualizando catálogo de Óptica Luma...');

    try {
        const params = new URLSearchParams({
            accion: 'listar_catalogo',
            categoria: estadoAplicacionLuma.categoriaActual,
            busqueda: estadoAplicacionLuma.busquedaActual,
            rostro: estadoAplicacionLuma.rostroActual,
            orden: estadoAplicacionLuma.ordenActual
        });

        registrarDebugCliente('CATALOGO_FETCH', 'Solicitando catálogo a API...', Object.fromEntries(params));

        const respuesta = await fetch(`api/catalogo_api.php?${params.toString()}`);
        const datos = await respuesta.json();

        if (!datos.exito) {
            throw new Error(datos.mensaje || 'Error al cargar catálogo');
        }

        estadoAplicacionLuma.productosCargados = datos.productos || [];
        if (contadorResultados) {
            contadorResultados.textContent = `${estadoAplicacionLuma.productosCargados.length} modelos disponibles`;
        }

        renderizarTarjetasCatalogo(estadoAplicacionLuma.productosCargados);
        registrarDebugCliente('CATALOGO_OK', `Se renderizaron ${estadoAplicacionLuma.productosCargados.length} productos.`, {
            categoria: estadoAplicacionLuma.categoriaActual
        });
    } catch (error) {
        registrarDebugCliente('CATALOGO_ERROR', error.message, null, 'ERROR');
        if (contenedorGrid) {
            contenedorGrid.innerHTML = `
                <div class="col-12">
                    <div class="alert alert-danger shadow-sm">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        Ocurrió un problema al cargar el catálogo: ${error.message}
                    </div>
                </div>`;
        }
    } finally {
        if (spinnerCatalogo) spinnerCatalogo.classList.add('d-none');
        if (mostrarOverlay) mostrarSpinnerAsincrono(false);
    }
}

/**
 * Dibuja las tarjetas de productos en el grid de Bootstrap 5
 */
function renderizarTarjetasCatalogo(listaProductos) {
    const contenedorGrid = document.getElementById('contenedor_catalogo_productos');
    if (!contenedorGrid) return;

    if (listaProductos.length === 0) {
        contenedorGrid.innerHTML = `
            <div class="col-12 text-center py-5">
                <div class="p-4 bg-white rounded-4 border shadow-sm d-inline-block">
                    <i class="bi bi-eyeglasses fs-1 text-secondary"></i>
                    <h5 class="mt-3 fw-bold">No encontramos armazones con ese filtro</h5>
                    <p class="text-muted mb-3">Prueba limpiando tu búsqueda o seleccionando "Todos los modelos".</p>
                    <button class="btn btn-dark btn-sm rounded-pill px-4" onclick="restablecerFiltrosCatalogo()">
                        Ver todos los lentes
                    </button>
                </div>
            </div>`;
        return;
    }

    contenedorGrid.innerHTML = listaProductos.map(prod => {
        const tieneOferta = prod.precio_anterior_oferta && Number(prod.precio_anterior_oferta) > Number(prod.precio_base_armazon);
        const svgHtml = generarSvgArmazonOptico(prod);

        return `
        <div class="col-12 col-md-6 col-lg-3">
            <div class="tarjeta-producto h-100 d-flex flex-column">
                <div class="contenedor-svg-producto">
                    ${prod.etiqueta_promocion ? `
                        <span class="etiqueta-flotante ${Number(prod.incluye_clip_solar) === 1 ? 'bg-warning text-dark' : 'bg-dark text-white'}">
                            ${prod.etiqueta_promocion}
                        </span>
                    ` : ''}
                    <div class="w-100 h-100 d-flex align-items-center justify-content-center" onclick="abrirConfiguradorProducto(${prod.id_producto})" style="cursor:pointer;">
                        ${svgHtml}
                    </div>
                </div>
                <div class="p-3 d-flex flex-column flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="badge bg-light text-secondary border">${prod.nombre_categoria}</span>
                        <span class="medidas-tecnicas-badge" title="Ancho Mica - Puente - Varilla">
                            <i class="bi bi-rulers me-1"></i>${prod.medida_ancho_mica_mm}-${prod.medida_puente_mm}-${prod.medida_varilla_mm}
                        </span>
                    </div>
                    <h5 class="fw-bold mb-1 text-dark">${prod.nombre_producto}</h5>
                    <p class="text-muted small mb-2">${prod.subtitulo_producto}</p>

                    <div class="small text-secondary mb-3">
                        <div class="mb-1">
                            <span class="circulo-color-armazon me-1" style="background-color:${prod.color_hex};"></span>
                            <strong>Color:</strong> ${prod.color_armazon}
                        </div>
                        <div>
                            <i class="bi bi-person-bounding-box text-teal me-1"></i>
                            <strong>Ideal:</strong> ${prod.forma_rostro_recomendada}
                        </div>
                    </div>

                    <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between">
                        <div>
                            ${tieneOferta ? `<small class="text-decoration-line-through text-muted d-block">${formatearMonedaMxn(prod.precio_anterior_oferta)}</small>` : '<small class="text-muted d-block">Armazón desde</small>'}
                            <span class="fs-5 fw-bold text-dark">${formatearMonedaMxn(prod.precio_base_armazon)}</span>
                        </div>
                        <button type="button" class="btn btn-dark rounded-pill px-3 py-2 fw-semibold" onclick="abrirConfiguradorProducto(${prod.id_producto})">
                            <i class="bi bi-sliders me-1"></i>Configurar
                        </button>
                    </div>
                </div>
            </div>
        </div>`;
    }).join('');
}

function restablecerFiltrosCatalogo() {
    estadoAplicacionLuma.categoriaActual = 'todas';
    estadoAplicacionLuma.busquedaActual = '';
    estadoAplicacionLuma.rostroActual = 'todos';
    estadoAplicacionLuma.ordenActual = 'destacados';

    const inputBusqueda = document.getElementById('input_busqueda_catalogo');
    const selectRostro = document.getElementById('select_filtro_rostro');
    const selectOrden = document.getElementById('select_orden_catalogo');
    if (inputBusqueda) inputBusqueda.value = '';
    if (selectRostro) selectRostro.value = 'todos';
    if (selectOrden) selectOrden.value = 'destacados';

    document.querySelectorAll('.btn-filtro-categoria').forEach(btn => {
        btn.classList.toggle('activo', btn.dataset.categoria === 'todas');
    });

    cargarCatalogoProductos(true);
}

// ============================================================================
// CONFIGURADOR INTELIGENTE "LUMA EASY-RX" (FASE 3)
// ============================================================================

async function abrirConfiguradorProducto(idProducto) {
    mostrarSpinnerAsincrono(true, 'Cargando configurador óptico Luma Easy-Rx...');

    try {
        const respuesta = await fetch(`api/catalogo_api.php?accion=obtener_datos_configurador&id_producto=${idProducto}`);
        const datos = await respuesta.json();

        if (!datos.exito) {
            throw new Error(datos.mensaje || 'No se pudo cargar el configurador');
        }

        const cfg = estadoAplicacionLuma.configurador;
        cfg.productoSeleccionado = datos.producto;
        cfg.materialesDisponibles = datos.materiales_micas;
        cfg.tratamientosDisponibles = datos.tratamientos_micas;
        cfg.pasoActual = 1;

        // Si es lente de sol, preseleccionar modalidad solar o graduado
        if (Number(datos.producto.es_lente_sol) === 1) {
            cfg.modalidadCompra = 'lente_sol';
        } else {
            cfg.modalidadCompra = 'graduado_receta';
        }

        cfg.idMaterialMica = 2; // Policarbonato inicial sugerido
        cfg.idTratamientoMica = 4; // Fotocromático + Antiblueray inicial sugerido
        cfg.ambienteSimulador = 'interior';

        poblarSelectoresGraduacion();
        sincronizarInterfazConfigurador();

        const modalElemento = document.getElementById('modal_configurador_luma');
        const instanciaModal = bootstrap.Modal.getOrCreateInstance(modalElemento);
        instanciaModal.show();

        registrarDebugCliente('CONFIGURADOR_ABIERTO', `Configurando: ${datos.producto.nombre_producto}`, {
            sku: datos.producto.codigo_sku,
            precio_base: datos.producto.precio_base_armazon
        });
    } catch (error) {
        registrarDebugCliente('CONFIGURADOR_ERROR', error.message, null, 'ERROR');
        alert('Error al abrir configurador: ' + error.message);
    } finally {
        mostrarSpinnerAsincrono(false);
    }
}

/**
 * Genera las opciones de Esfera (0.00 a 16.00 en pasos de 0.25), Cilindro, Adición y DIP
 */
function poblarSelectoresGraduacion() {
    const selectOdEsfera = document.getElementById('rx_od_valor_esfera');
    const selectOiEsfera = document.getElementById('rx_oi_valor_esfera');
    const selectOdCilindro = document.getElementById('rx_od_valor_cilindro');
    const selectOiCilindro = document.getElementById('rx_oi_valor_cilindro');
    const selectOdAdicion = document.getElementById('rx_od_adicion');
    const selectOiAdicion = document.getElementById('rx_oi_adicion');
    const selectDipTotal = document.getElementById('rx_dip_total_mm');

    if (!selectOdEsfera || selectOdEsfera.options.length > 0) return;

    // Valores de magnitud de esfera: 0.00 a 15.00 en saltos de 0.25
    let htmlEsfera = '';
    for (let v = 0.00; v <= 15.00; v += 0.25) {
        const texto = v.toFixed(2);
        const sel = v === 1.25 ? 'selected' : '';
        htmlEsfera += `<option value="${texto}" ${sel}>${texto} D</option>`;
    }
    selectOdEsfera.innerHTML = htmlEsfera;
    selectOiEsfera.innerHTML = htmlEsfera;

    // Valores de cilindro (Astigmatismo): -0.25 a -6.00 en saltos de 0.25
    let htmlCilindro = '';
    for (let c = 0.25; c <= 6.00; c += 0.25) {
        const valorNeg = (-c).toFixed(2);
        const sel = c === 0.50 ? 'selected' : '';
        htmlCilindro += `<option value="${valorNeg}" ${sel}>${valorNeg} D</option>`;
    }
    selectOdCilindro.innerHTML = htmlCilindro;
    selectOiCilindro.innerHTML = htmlCilindro;

    // Valores de Adición (Vista cansada / Presbicia): 0.00 o +0.75 a +3.50
    let htmlAdicion = '<option value="0.00" selected>Sin Adición (Visión Sencilla)</option>';
    for (let a = 0.75; a <= 3.50; a += 0.25) {
        htmlAdicion += `<option value="${a.toFixed(2)}">+${a.toFixed(2)} D</option>`;
    }
    selectOdAdicion.innerHTML = htmlAdicion;
    selectOiAdicion.innerHTML = htmlAdicion;

    // Valores de Distancia Interpupilar (DIP Total: 52mm a 75mm)
    let htmlDip = '';
    for (let d = 52; d <= 75; d += 1) {
        const sel = d === 62 ? 'selected' : '';
        const etiquetaPromedio = d === 62 ? '62 mm (Promedio Adulto Estándar ★)' : `${d} mm`;
        htmlDip += `<option value="${d}" ${sel}>${etiquetaPromedio}</option>`;
    }
    selectDipTotal.innerHTML = htmlDip;
}

/**
 * Cambia la modalidad de compra en el Paso 1
 */
function seleccionarModalidadCompra(modalidad) {
    const cfg = estadoAplicacionLuma.configurador;
    cfg.modalidadCompra = modalidad;

    if (modalidad === 'solo_armazon' || modalidad === 'lente_sol') {
        cfg.idMaterialMica = null;
        cfg.idTratamientoMica = null;
    } else if (modalidad === 'sin_graduacion_proteccion') {
        cfg.idMaterialMica = 1; // CR-39 Neutro incluido en selección
        cfg.idTratamientoMica = 2; // Antiblueray por defecto para descanso
    } else if (modalidad === 'graduado_receta') {
        if (!cfg.idMaterialMica) cfg.idMaterialMica = 2;
        if (!cfg.idTratamientoMica) cfg.idTratamientoMica = 4;
    }

    registrarDebugCliente('MODALIDAD_COMPRA', `Modalidad cambiada a: ${modalidad}`);
    sincronizarInterfazConfigurador();
}

/**
 * Lee los controles del formulario interactivo de graduación y actualiza el estado
 */
function actualizarGraduacionDesdeControles() {
    const cfg = estadoAplicacionLuma.configurador;
    const rx = cfg.graduacion;

    const signoOd = document.querySelector('input[name="od_signo"]:checked')?.value || '-';
    const magnitudOd = parseFloat(document.getElementById('rx_od_valor_esfera')?.value || '0');
    rx.odSignoEsfera = signoOd;
    rx.odValorEsfera = signoOd === '0' ? 0.00 : (signoOd === '-' ? -magnitudOd : magnitudOd);

    rx.odTieneAstigmatismo = Boolean(document.getElementById('rx_od_tiene_astigmatismo')?.checked);
    rx.odValorCilindro = rx.odTieneAstigmatismo ? parseFloat(document.getElementById('rx_od_valor_cilindro')?.value || '-0.25') : 0.00;
    rx.odEje = rx.odTieneAstigmatismo ? parseInt(document.getElementById('rx_od_eje')?.value || '90', 10) : null;
    rx.odAdicion = parseFloat(document.getElementById('rx_od_adicion')?.value || '0');

    const signoOi = document.querySelector('input[name="oi_signo"]:checked')?.value || '-';
    const magnitudOi = parseFloat(document.getElementById('rx_oi_valor_esfera')?.value || '0');
    rx.oiSignoEsfera = signoOi;
    rx.oiValorEsfera = signoOi === '0' ? 0.00 : (signoOi === '-' ? -magnitudOi : magnitudOi);

    rx.oiTieneAstigmatismo = Boolean(document.getElementById('rx_oi_tiene_astigmatismo')?.checked);
    rx.oiValorCilindro = rx.oiTieneAstigmatismo ? parseFloat(document.getElementById('rx_oi_valor_cilindro')?.value || '-0.25') : 0.00;
    rx.oiEje = rx.oiTieneAstigmatismo ? parseInt(document.getElementById('rx_oi_eje')?.value || '90', 10) : null;
    rx.oiAdicion = parseFloat(document.getElementById('rx_oi_adicion')?.value || '0');

    rx.tipoDip = document.querySelector('input[name="rx_tipo_dip"]:checked')?.value || 'simple';
    if (rx.tipoDip === 'dual') {
        rx.dipOdMm = parseFloat(document.getElementById('rx_dip_od_mm')?.value || '31.0');
        rx.dipOiMm = parseFloat(document.getElementById('rx_dip_oi_mm')?.value || '31.0');
        rx.dipTotalMm = Number((rx.dipOdMm + rx.dipOiMm).toFixed(1));
    } else if (rx.tipoDip === 'estandar_asistido') {
        rx.dipTotalMm = 62.0;
        rx.dipOdMm = 31.0;
        rx.dipOiMm = 31.0;
    } else {
        rx.dipTotalMm = parseFloat(document.getElementById('rx_dip_total_mm')?.value || '62.0');
        rx.dipOdMm = Number((rx.dipTotalMm / 2).toFixed(1));
        rx.dipOiMm = Number((rx.dipTotalMm / 2).toFixed(1));
    }

    rx.comentariosReceta = document.getElementById('rx_comentarios_receta')?.value || '';

    // Mostrar/ocultar bloques de astigmatismo y DIP dual
    document.getElementById('bloque_astigmatismo_od')?.classList.toggle('d-none', !rx.odTieneAstigmatismo);
    document.getElementById('bloque_astigmatismo_oi')?.classList.toggle('d-none', !rx.oiTieneAstigmatismo);
    document.getElementById('bloque_esfera_od')?.classList.toggle('opacity-50', signoOd === '0');
    document.getElementById('bloque_esfera_oi')?.classList.toggle('opacity-50', signoOi === '0');

    document.getElementById('contenedor_dip_simple')?.classList.toggle('d-none', rx.tipoDip !== 'simple');
    document.getElementById('contenedor_dip_dual')?.classList.toggle('d-none', rx.tipoDip !== 'dual');

    // Calcular recomendación inteligente de material según dioptría máxima
    recomendarMaterialSegunGraduacion();
    sincronizarInterfazConfigurador();
}

/**
 * Botón de ayuda rápida: Copia todos los valores del Ojo Derecho (OD) al Ojo Izquierdo (OI)
 */
function copiarOjoDerechoAlIzquierdo() {
    const signoOd = document.querySelector('input[name="od_signo"]:checked')?.value || '-';
    const radioOi = document.querySelector(`input[name="oi_signo"][value="${signoOd}"]`);
    if (radioOi) radioOi.checked = true;

    document.getElementById('rx_oi_valor_esfera').value = document.getElementById('rx_od_valor_esfera').value;
    document.getElementById('rx_oi_tiene_astigmatismo').checked = document.getElementById('rx_od_tiene_astigmatismo').checked;
    document.getElementById('rx_oi_valor_cilindro').value = document.getElementById('rx_od_valor_cilindro').value;
    document.getElementById('rx_oi_eje').value = document.getElementById('rx_od_eje').value;
    document.getElementById('rx_oi_adicion').value = document.getElementById('rx_od_adicion').value;

    registrarDebugCliente('EASY_RX', 'Valores de Ojo Derecho (OD) copiados al Ojo Izquierdo (OI).');
    actualizarGraduacionDesdeControles();
}

/**
 * Evalúa la graduación máxima (Esfera + Cilindro) y sugiere automáticamente el material de mica ideal
 */
function recomendarMaterialSegunGraduacion() {
    const rx = estadoAplicacionLuma.configurador.graduacion;
    const potenciaMax = Math.max(
        Math.abs(rx.odValorEsfera) + Math.abs(rx.odValorCilindro),
        Math.abs(rx.oiValorEsfera) + Math.abs(rx.oiValorCilindro)
    );

    const bannerRecomendacion = document.getElementById('banner_recomendacion_mica');
    let codigoSugerido = 'CR39';
    let explicacionOptica = 'Para tu graduación ligera (≤ 2.00 D), la mica CR-39 o Policarbonato ofrecen excelente nitidez.';

    if (potenciaMax > 6.00) {
        codigoSugerido = 'ULTRA_HI_INDEX';
        explicacionOptica = `Detectamos graduación alta (${potenciaMax.toFixed(2)} D). Recomendamos ampliamente Ultra Hi-Index 1.74 para máxima delgadez y evitar efecto lupa.`;
    } else if (potenciaMax > 4.00) {
        codigoSugerido = 'SUPER_HI_INDEX';
        explicacionOptica = `Para tu graduación moderada-alta (${potenciaMax.toFixed(2)} D), Super Hi-Index 1.67 reduce hasta 40% el grosor y peso.`;
    } else if (potenciaMax > 2.00) {
        codigoSugerido = 'POLICARBONATO';
        explicacionOptica = `Para tu graduación (${potenciaMax.toFixed(2)} D), Policarbonato 1.59 te brinda ligereza y resistencia a impactos.`;
    }

    if (bannerRecomendacion) {
        bannerRecomendacion.innerHTML = `<i class="bi bi-stars text-warning me-2"></i><strong>Sugerencia del Optometrista Luma:</strong> ${explicacionOptica}`;
    }

    estadoAplicacionLuma.configurador.codigoMaterialRecomendado = codigoSugerido;
}

/**
 * Cambia de paso dentro del Wizard del Configurador con validación óptica
 */
function irAPasoConfigurador(nuevoPaso) {
    const cfg = estadoAplicacionLuma.configurador;

    // Si la modalidad es solo armazón o lente de sol sin graduación, saltar directo al resumen si avanza del paso 1
    if ((cfg.modalidadCompra === 'solo_armazon' || cfg.modalidadCompra === 'lente_sol') && nuevoPaso > 1) {
        nuevoPaso = 4;
    }

    // Si es sin graduación con protección, saltar el paso 2 (receta) e ir al paso 3 (material/tratamiento)
    if (cfg.modalidadCompra === 'sin_graduacion_proteccion' && nuevoPaso === 2) {
        nuevoPaso = cfg.pasoActual < 2 ? 3 : 1;
    }

    // Validar Paso 2 antes de avanzar si es graduado con captura interactiva
    if (cfg.pasoActual === 2 && nuevoPaso > 2 && cfg.modalidadCompra === 'graduado_receta' && cfg.graduacion.metodoCaptura === 'interactiva_asistida') {
        const rx = cfg.graduacion;
        if (rx.odTieneAstigmatismo && (!rx.odEje || rx.odEje < 1 || rx.odEje > 180)) {
            alert('Atención en Ojo Derecho (OD): Si activas Astigmatismo (Cilindro), debes indicar un Eje entre 1° y 180°.');
            return;
        }
        if (rx.oiTieneAstigmatismo && (!rx.oiEje || rx.oiEje < 1 || rx.oiEje > 180)) {
            alert('Atención en Ojo Izquierdo (OI): Si activas Astigmatismo (Cilindro), debes indicar un Eje entre 1° y 180°.');
            return;
        }
    }

    cfg.pasoActual = nuevoPaso;
    registrarDebugCliente('WIZARD_PASO', `Navegando al paso ${nuevoPaso} del configurador.`);
    sincronizarInterfazConfigurador();
}

/**
 * Actualiza toda la vista del modal configurador (tarjetas, precios en vivo, simulador visual y resumen)
 */
function sincronizarInterfazConfigurador() {
    const cfg = estadoAplicacionLuma.configurador;
    const prod = cfg.productoSeleccionado;
    if (!prod) return;

    // Encabezado del producto
    document.getElementById('cfg_nombre_producto').textContent = prod.nombre_producto;
    document.getElementById('cfg_subtitulo_producto').textContent = `${prod.color_armazon} · Medidas: ${prod.medida_ancho_mica_mm}-${prod.medida_puente_mm}-${prod.medida_varilla_mm} mm`;

    // Indicadores de pasos
    for (let p = 1; p <= 4; p++) {
        const ind = document.getElementById(`indicador_paso_${p}`);
        const seccion = document.getElementById(`seccion_paso_${p}`);
        if (ind) {
            ind.classList.remove('activo', 'completado');
            if (p === cfg.pasoActual) ind.classList.add('activo');
            else if (p < cfg.pasoActual) ind.classList.add('completado');
        }
        if (seccion) {
            seccion.classList.toggle('d-none', p !== cfg.pasoActual);
        }
    }

    // Marcar tarjeta activa de modalidad en Paso 1
    document.querySelectorAll('.tarjeta-modalidad-compra').forEach(el => {
        el.classList.toggle('seleccionada', el.dataset.modalidad === cfg.modalidadCompra);
    });

    // Renderizar tarjetas de Materiales de Mica (Paso 3)
    const contenedorMateriales = document.getElementById('contenedor_opciones_materiales');
    if (contenedorMateriales) {
        contenedorMateriales.innerHTML = cfg.materialesDisponibles.map(mat => {
            const idMat = Number(mat.id_material_mica);
            const seleccionado = Number(cfg.idMaterialMica) === idMat;
            const esRecomendado = cfg.codigoMaterialRecomendado === mat.codigo_material;
            return `
            <div class="col-12 col-md-6">
                <div class="tarjeta-opcion-configurador h-100 ${seleccionado ? 'seleccionada' : ''}" onclick="seleccionarMaterialMica(${idMat})">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <span class="badge bg-dark me-1">${mat.indice_refraccion}</span>
                            ${esRecomendado ? '<span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Ideal para tu Receta</span>' : (mat.etiqueta_sugerencia ? `<span class="badge bg-secondary">${mat.etiqueta_sugerencia}</span>` : '')}
                        </div>
                        <span class="fw-bold text-teal">+${formatearMonedaMxn(mat.precio_adicional)}</span>
                    </div>
                    <h6 class="fw-bold mb-1 mt-2">${mat.nombre_material}</h6>
                    <p class="small text-muted mb-2">${mat.descripcion_corta}</p>
                    <div class="mt-auto">
                        <div class="d-flex justify-content-between small text-secondary mb-1">
                            <span>Perfil de delgadez estética:</span>
                            <strong>${100 - Number(mat.grosor_relativo_porcentaje) + 30}% más estética</strong>
                        </div>
                        <div class="barra-grosor-mica">
                            <div class="barra-grosor-relleno" style="width: ${mat.grosor_relativo_porcentaje}%;"></div>
                        </div>
                    </div>
                </div>
            </div>`;
        }).join('');
    }

    // Renderizar tarjetas de Tratamientos de Mica (Paso 4)
    const contenedorTratamientos = document.getElementById('contenedor_opciones_tratamientos');
    if (contenedorTratamientos) {
        if (cfg.modalidadCompra === 'solo_armazon' || cfg.modalidadCompra === 'lente_sol') {
            contenedorTratamientos.innerHTML = `
                <div class="col-12">
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        Has elegido <strong>${cfg.modalidadCompra === 'lente_sol' ? 'Lente Solar UV400 Polarizado' : 'Solo Armazón sin micas graduadas'}</strong>. Tu producto está listo para agregarse al carrito.
                    </div>
                </div>`;
        } else {
            contenedorTratamientos.innerHTML = cfg.tratamientosDisponibles.map(trat => {
                const idTrat = Number(trat.id_tratamiento_mica);
                const seleccionado = Number(cfg.idTratamientoMica) === idTrat;
                return `
                <div class="col-12 col-md-6">
                    <div class="tarjeta-opcion-configurador h-100 ${seleccionado ? 'seleccionada' : ''}" onclick="seleccionarTratamientoMica(${idTrat})">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <span class="badge ${Number(trat.es_favorito) === 1 ? 'bg-warning text-dark' : 'bg-light text-dark border'}">
                                ${trat.etiqueta_destacada || 'Tratamiento Luma'}
                            </span>
                            <span class="fw-bold text-teal">+${formatearMonedaMxn(trat.precio_adicional)}</span>
                        </div>
                        <h6 class="fw-bold mb-1 mt-1">${trat.nombre_tratamiento}</h6>
                        <p class="small text-muted mb-1">${trat.descripcion_tratamiento}</p>
                        <small class="text-secondary d-block"><i class="bi bi-shield-check text-success me-1"></i>${trat.beneficios_tratamiento}</small>
                    </div>
                </div>`;
            }).join('');
        }
    }

    // Actualizar Simulador Visual Lateral y Totales
    const objMaterial = cfg.materialesDisponibles.find(m => Number(m.id_material_mica) === Number(cfg.idMaterialMica)) || null;
    const objTratamiento = cfg.tratamientosDisponibles.find(t => Number(t.id_tratamiento_mica) === Number(cfg.idTratamientoMica)) || null;

    const escenarioSimulador = document.getElementById('escenario_simulador_lateral');
    if (escenarioSimulador) {
        escenarioSimulador.classList.toggle('modo-exterior-sol', cfg.ambienteSimulador === 'exterior_sol');
    }

    const vistaPreviaSvg = document.getElementById('contenedor_svg_simulador');
    if (vistaPreviaSvg) {
        vistaPreviaSvg.innerHTML = generarSvgArmazonOptico(prod, {
            modalidad: cfg.modalidadCompra,
            codigoTratamiento: objTratamiento ? objTratamiento.codigo_tratamiento : 'NINGUNO',
            ambiente: cfg.ambienteSimulador
        });
    }

    // Cálculo de precios desglosados en vivo
    const precioArmazon = Number(prod.precio_base_armazon) || 0;
    const precioMica = objMaterial ? Number(objMaterial.precio_adicional) : 0;
    const precioTratamiento = objTratamiento ? Number(objTratamiento.precio_adicional) : 0;
    const totalConfigurado = precioArmazon + precioMica + precioTratamiento;

    document.getElementById('resumen_precio_armazon').textContent = formatearMonedaMxn(precioArmazon);
    document.getElementById('resumen_nombre_mica').textContent = objMaterial ? objMaterial.nombre_material : 'No aplica (Sin mica graduada)';
    document.getElementById('resumen_precio_mica').textContent = objMaterial ? `+${formatearMonedaMxn(precioMica)}` : '$0.00 MXN';

    document.getElementById('resumen_nombre_tratamiento').textContent = objTratamiento ? objTratamiento.nombre_tratamiento : 'Estándar de armazón';
    document.getElementById('resumen_precio_tratamiento').textContent = objTratamiento ? `+${formatearMonedaMxn(precioTratamiento)}` : '$0.00 MXN';

    document.getElementById('resumen_total_configurador').textContent = formatearMonedaMxn(totalConfigurado);
    document.getElementById('resumen_total_spei').textContent = formatearMonedaMxn(totalConfigurado * 0.95);

    // Actualizar resumen textual de graduación
    const cajaResumenRx = document.getElementById('resumen_texto_graduacion');
    if (cajaResumenRx) {
        if (cfg.modalidadCompra === 'graduado_receta') {
            if (cfg.graduacion.metodoCaptura === 'enviar_por_whatsapp') {
                cajaResumenRx.innerHTML = `<span class="badge bg-warning text-dark">Receta vía WhatsApp/Foto al finalizar</span>`;
            } else {
                const rx = cfg.graduacion;
                const odTexto = `OD: Esf ${rx.odValorEsfera >= 0 ? '+' : ''}${rx.odValorEsfera.toFixed(2)}` + (rx.odTieneAstigmatismo ? ` | Cil ${rx.odValorCilindro.toFixed(2)} x ${rx.odEje}°` : '');
                const oiTexto = `OI: Esf ${rx.oiValorEsfera >= 0 ? '+' : ''}${rx.oiValorEsfera.toFixed(2)}` + (rx.oiTieneAstigmatismo ? ` | Cil ${rx.oiValorCilindro.toFixed(2)} x ${rx.oiEje}°` : '');
                cajaResumenRx.innerHTML = `<div class="small font-monospace">${odTexto}<br>${oiTexto}<br>DIP: ${rx.dipTotalMm} mm</div>`;
            }
        } else {
            cajaResumenRx.innerHTML = `<span class="text-muted small">Sin graduación oftálmica</span>`;
        }
    }

    // Botones Anterior / Siguiente / Agregar al Carrito
    const btnAnterior = document.getElementById('btn_cfg_anterior');
    const btnSiguiente = document.getElementById('btn_cfg_siguiente');
    const btnAgregarCarrito = document.getElementById('btn_cfg_agregar_carrito');

    if (btnAnterior) btnAnterior.disabled = cfg.pasoActual === 1;
    if (btnSiguiente) btnSiguiente.classList.toggle('d-none', cfg.pasoActual === 4);
    if (btnAgregarCarrito) btnAgregarCarrito.classList.toggle('d-none', cfg.pasoActual !== 4);
}

function seleccionarMaterialMica(idMaterial) {
    estadoAplicacionLuma.configurador.idMaterialMica = idMaterial;
    registrarDebugCliente('SELECCION_MICA', `Material de mica seleccionado ID: ${idMaterial}`);
    sincronizarInterfazConfigurador();
}

function seleccionarTratamientoMica(idTratamiento) {
    estadoAplicacionLuma.configurador.idTratamientoMica = idTratamiento;
    registrarDebugCliente('SELECCION_TRATAMIENTO', `Tratamiento seleccionado ID: ${idTratamiento}`);
    sincronizarInterfazConfigurador();
}

function cambiarAmbienteSimulador(ambiente) {
    estadoAplicacionLuma.configurador.ambienteSimulador = ambiente;
    registrarDebugCliente('SIMULADOR_LUZ', `Simulador cambiado a ambiente: ${ambiente}`);
    sincronizarInterfazConfigurador();
}

function cambiarMetodoCapturaReceta(metodo) {
    estadoAplicacionLuma.configurador.graduacion.metodoCaptura = metodo;
    document.getElementById('panel_captura_interactiva')?.classList.toggle('d-none', metodo !== 'interactiva_asistida');
    document.getElementById('panel_captura_whatsapp')?.classList.toggle('d-none', metodo !== 'enviar_por_whatsapp');
    registrarDebugCliente('METODO_RECETA', `Método de captura seleccionado: ${metodo}`);
    sincronizarInterfazConfigurador();
}

// ============================================================================
// CARRITO DE COMPRAS Y CHECKOUT (TARJETA / SPEI)
// ============================================================================

function cargarCarritoDesdeStorage() {
    try {
        const guardado = localStorage.getItem('luma_carrito_compras_v1');
        if (guardado) {
            estadoAplicacionLuma.carritoCompras = JSON.parse(guardado);
        }
    } catch (e) {
        estadoAplicacionLuma.carritoCompras = [];
    }
    actualizarVistaCarrito();
}

function guardarCarritoEnStorage() {
    localStorage.setItem('luma_carrito_compras_v1', JSON.stringify(estadoAplicacionLuma.carritoCompras));
    actualizarVistaCarrito();
}

function agregarConfiguracionAlCarrito() {
    const cfg = estadoAplicacionLuma.configurador;
    const prod = cfg.productoSeleccionado;
    if (!prod) return;

    const objMaterial = cfg.materialesDisponibles.find(m => Number(m.id_material_mica) === Number(cfg.idMaterialMica)) || null;
    const objTratamiento = cfg.tratamientosDisponibles.find(t => Number(t.id_tratamiento_mica) === Number(cfg.idTratamientoMica)) || null;

    const precioArmazon = Number(prod.precio_base_armazon) || 0;
    const precioMica = objMaterial ? Number(objMaterial.precio_adicional) : 0;
    const precioTratamiento = objTratamiento ? Number(objTratamiento.precio_adicional) : 0;
    const subtotalPartida = precioArmazon + precioMica + precioTratamiento;

    const nuevaPartida = {
        id_partida_temporal: Date.now(),
        id_producto: Number(prod.id_producto),
        codigo_sku: prod.codigo_sku,
        nombre_producto: prod.nombre_producto,
        color_armazon: prod.color_armazon,
        color_hex: prod.color_hex,
        modalidad_compra: cfg.modalidadCompra,
        id_material_mica: objMaterial ? Number(objMaterial.id_material_mica) : null,
        nombre_material_mica: objMaterial ? objMaterial.nombre_material : 'Sin mica graduada',
        id_tratamiento_mica: objTratamiento ? Number(objTratamiento.id_tratamiento_mica) : null,
        nombre_tratamiento_mica: objTratamiento ? objTratamiento.nombre_tratamiento : 'Estándar',
        cantidad: 1,
        precio_unitario_armazon: precioArmazon,
        precio_unitario_mica: precioMica,
        precio_unitario_tratamiento: precioTratamiento,
        subtotal_partida: subtotalPartida,
        graduacion: cfg.modalidadCompra === 'graduado_receta' ? {
            metodo_captura: cfg.graduacion.metodoCaptura,
            od_esfera: cfg.graduacion.odValorEsfera,
            od_tiene_astigmatismo: cfg.graduacion.odTieneAstigmatismo ? 1 : 0,
            od_cilindro: cfg.graduacion.odValorCilindro,
            od_eje: cfg.graduacion.odEje,
            od_adicion: cfg.graduacion.odAdicion,
            oi_esfera: cfg.graduacion.oiValorEsfera,
            oi_tiene_astigmatismo: cfg.graduacion.oiTieneAstigmatismo ? 1 : 0,
            oi_cilindro: cfg.graduacion.oiValorCilindro,
            oi_eje: cfg.graduacion.oiEje,
            oi_adicion: cfg.graduacion.oiAdicion,
            tipo_dip: cfg.graduacion.tipoDip,
            dip_total_mm: cfg.graduacion.dipTotalMm,
            dip_od_mm: cfg.graduacion.dipOdMm,
            dip_oi_mm: cfg.graduacion.dipOiMm,
            comentarios_receta: cfg.graduacion.comentariosReceta
        } : null
    };

    estadoAplicacionLuma.carritoCompras.push(nuevaPartida);
    guardarCarritoEnStorage();

    registrarDebugCliente('CARRITO_ADD', `Producto agregado al carrito: ${prod.nombre_producto}`, {
        modalidad: nuevaPartida.modalidad_compra,
        subtotal: nuevaPartida.subtotal_partida
    }, 'TRANSACCION');

    // Cerrar modal configurador y abrir Offcanvas de Carrito
    const modalEl = document.getElementById('modal_configurador_luma');
    const modalInst = bootstrap.Modal.getInstance(modalEl);
    if (modalInst) modalInst.hide();

    const offcanvasEl = document.getElementById('offcanvas_carrito_luma');
    if (offcanvasEl) {
        const offcanvasInst = bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl);
        offcanvasInst.show();
    }
}

function eliminarPartidaCarrito(idPartidaTemporal) {
    estadoAplicacionLuma.carritoCompras = estadoAplicacionLuma.carritoCompras.filter(
        item => item.id_partida_temporal !== idPartidaTemporal
    );
    guardarCarritoEnStorage();
    registrarDebugCliente('CARRITO_DEL', `Partida eliminada del carrito: ${idPartidaTemporal}`);
}

function actualizarVistaCarrito() {
    const carrito = estadoAplicacionLuma.carritoCompras;
    const insignias = document.querySelectorAll('.contador-carrito-badge');
    insignias.forEach(el => {
        el.textContent = String(carrito.length);
    });

    const contenedorItems = document.getElementById('contenedor_items_carrito');
    const bloqueTotales = document.getElementById('bloque_totales_carrito');
    if (!contenedorItems) return;

    if (carrito.length === 0) {
        contenedorItems.innerHTML = `
            <div class="text-center py-5 text-muted">
                <i class="bi bi-bag-x fs-1"></i>
                <p class="mt-2 mb-0 fw-semibold">Tu carrito está vacío</p>
                <small>Configura tus lentes oftálmicos, solares o con filtro azul.</small>
            </div>`;
        if (bloqueTotales) bloqueTotales.classList.add('d-none');
        return;
    }

    if (bloqueTotales) bloqueTotales.classList.remove('d-none');

    let subtotal = 0;
    contenedorItems.innerHTML = carrito.map(item => {
        subtotal += Number(item.subtotal_partida);
        let detalleRxHtml = '';
        if (item.modalidad_compra === 'graduado_receta' && item.graduacion) {
            if (item.graduacion.metodo_captura === 'enviar_por_whatsapp') {
                detalleRxHtml = `<div class="badge bg-warning text-dark mt-1">Receta por WhatsApp</div>`;
            } else {
                const g = item.graduacion;
                detalleRxHtml = `
                    <div class="bg-light p-2 rounded mt-1 small font-monospace text-secondary border">
                        <div><strong>OD:</strong> Esf ${g.od_esfera >= 0 ? '+' : ''}${Number(g.od_esfera).toFixed(2)} ${g.od_tiene_astigmatismo ? `Cil ${Number(g.od_cilindro).toFixed(2)} Eje ${g.od_eje}°` : ''}</div>
                        <div><strong>OI:</strong> Esf ${g.oi_esfera >= 0 ? '+' : ''}${Number(g.oi_esfera).toFixed(2)} ${g.oi_tiene_astigmatismo ? `Cil ${Number(g.oi_cilindro).toFixed(2)} Eje ${g.oi_eje}°` : ''}</div>
                        <div><strong>DIP:</strong> ${g.dip_total_mm} mm</div>
                    </div>`;
            }
        }

        return `
        <div class="card border shadow-sm mb-3 rounded-3">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="fw-bold mb-0">${item.nombre_producto}</h6>
                        <small class="text-muted">${item.color_armazon} · SKU: ${item.codigo_sku}</small>
                    </div>
                    <button class="btn btn-sm btn-outline-danger border-0" onclick="eliminarPartidaCarrito(${item.id_partida_temporal})" title="Quitar">
                        <i class="bi bi-trash3"></i>
                    </button>
                </div>
                <div class="small mt-2">
                    <div><strong>Mica:</strong> ${item.nombre_material_mica}</div>
                    <div><strong>Tratamiento:</strong> ${item.nombre_tratamiento_mica}</div>
                    ${detalleRxHtml}
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-truck me-1"></i>Envío Gratis México
                    </span>
                    <strong class="text-dark">${formatearMonedaMxn(item.subtotal_partida)}</strong>
                </div>
            </div>
        </div>`;
    }).join('');

    const metodoPagoCheckout = document.querySelector('input[name="checkout_metodo_pago"]:checked')?.value || 'transferencia_spei';
    const descuentoSpei = metodoPagoCheckout === 'transferencia_spei' ? subtotal * 0.05 : 0;
    const totalFinal = subtotal - descuentoSpei;

    const elSubtotal = document.getElementById('carrito_subtotal_txt');
    const elDescuento = document.getElementById('carrito_descuento_spei_txt');
    const elTotal = document.getElementById('carrito_total_final_txt');

    if (elSubtotal) elSubtotal.textContent = formatearMonedaMxn(subtotal);
    if (elDescuento) elDescuento.textContent = `-${formatearMonedaMxn(descuentoSpei)}`;
    if (elTotal) elTotal.textContent = formatearMonedaMxn(totalFinal);
}

function alternarMetodoPagoCheckout() {
    const metodo = document.querySelector('input[name="checkout_metodo_pago"]:checked')?.value || 'transferencia_spei';
    document.getElementById('bloque_datos_tarjeta')?.classList.toggle('d-none', metodo !== 'tarjeta');
    document.getElementById('bloque_info_spei')?.classList.toggle('d-none', metodo !== 'transferencia_spei');
    actualizarVistaCarrito();
}

/**
 * Envía el pedido final al servidor (api/pedidos_api.php) con spinner de carga
 */
async function confirmarPedidoCheckout(evento) {
    evento.preventDefault();

    if (estadoAplicacionLuma.carritoCompras.length === 0) {
        alert('Tu carrito está vacío.');
        return;
    }

    const metodoPago = document.querySelector('input[name="checkout_metodo_pago"]:checked')?.value || 'transferencia_spei';

    const payloadPedido = {
        cliente: {
            nombre_cliente: document.getElementById('chk_nombre_cliente')?.value || '',
            correo_cliente: document.getElementById('chk_correo_cliente')?.value || '',
            telefono_whatsapp: document.getElementById('chk_telefono_whatsapp')?.value || '',
            calle_numero_envio: document.getElementById('chk_calle_numero')?.value || '',
            colonia_envio: document.getElementById('chk_colonia')?.value || '',
            codigo_postal_envio: document.getElementById('chk_codigo_postal')?.value || '',
            ciudad_municipio_envio: document.getElementById('chk_ciudad')?.value || '',
            estado_republica_envio: document.getElementById('chk_estado_republica')?.value || '',
            referencias_envio: document.getElementById('chk_referencias')?.value || '',
            metodo_pago: metodoPago,
            notas_cliente: document.getElementById('chk_notas_cliente')?.value || ''
        },
        partidas_carrito: estadoAplicacionLuma.carritoCompras
    };

    mostrarSpinnerAsincrono(true, 'Procesando tu pedido y registrando graduación en Óptica Luma...');

    try {
        registrarDebugCliente('CHECKOUT_POST', 'Enviando orden de compra a api/pedidos_api.php', {
            metodo_pago: metodoPago,
            partidas: payloadPedido.partidas_carrito.length
        });

        const respuesta = await fetch('api/pedidos_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payloadPedido)
        });

        const resultado = await respuesta.json();

        if (!resultado.exito) {
            throw new Error(resultado.mensaje || 'No se pudo completar el pedido');
        }

        // Limpiar carrito tras éxito
        estadoAplicacionLuma.carritoCompras = [];
        guardarCarritoEnStorage();

        // Cerrar modal de checkout y mostrar comprobante de confirmación
        const modalChk = bootstrap.Modal.getInstance(document.getElementById('modal_checkout_luma'));
        if (modalChk) modalChk.hide();

        mostrarComprobanteOrdenExitosa(resultado);
        registrarDebugCliente('PEDIDO_CONFIRMADO', `Folio generado: ${resultado.folio_pedido}`, resultado, 'TRANSACCION');
    } catch (error) {
        registrarDebugCliente('CHECKOUT_ERROR', error.message, null, 'ERROR');
        alert('Atención: ' + error.message);
    } finally {
        mostrarSpinnerAsincrono(false);
    }
}

function mostrarComprobanteOrdenExitosa(datosOrden) {
    const contenedor = document.getElementById('cuerpo_confirmacion_orden');
    if (!contenedor) return;

    const esSpei = datosOrden.metodo_pago === 'transferencia_spei';
    const spei = datosOrden.datos_spei || {};
    const mensajeWhatsapp = encodeURIComponent(`Hola Óptica Luma, acabo de realizar el pedido con folio ${datosOrden.folio_pedido} por ${formatearMonedaMxn(datosOrden.total_pedido)}.`);

    contenedor.innerHTML = `
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-success text-white rounded-circle mb-3" style="width:64px;height:64px;">
                <i class="bi bi-check-lg fs-2"></i>
            </div>
            <h4 class="fw-bold mb-1">¡Gracias por tu compra en Óptica Luma!</h4>
            <p class="text-muted mb-2">Tu orden y graduación han quedado registradas con éxito.</p>
            <div class="badge bg-dark fs-6 px-3 py-2 font-monospace">FOLIO: ${datosOrden.folio_pedido}</div>
        </div>

        <div class="card bg-light border-0 rounded-4 mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1">
                    <span>Subtotal:</span>
                    <strong>${formatearMonedaMxn(datosOrden.subtotal_pedido)}</strong>
                </div>
                ${Number(datosOrden.descuento_aplicado) > 0 ? `
                <div class="d-flex justify-content-between mb-1 text-success">
                    <span>Descuento 5% Pago SPEI:</span>
                    <strong>-${formatearMonedaMxn(datosOrden.descuento_aplicado)}</strong>
                </div>` : ''}
                <div class="d-flex justify-content-between mb-1 text-success">
                    <span>Envío Nacional (Todo México):</span>
                    <strong>GRATIS ($0.00 MXN)</strong>
                </div>
                <hr class="my-2">
                <div class="d-flex justify-content-between fs-5 fw-bold">
                    <span>Total a Pagar:</span>
                    <span>${formatearMonedaMxn(datosOrden.total_pedido)}</span>
                </div>
            </div>
        </div>

        ${esSpei ? `
        <div class="alert alert-warning border-warning rounded-4">
            <h6 class="fw-bold mb-2"><i class="bi bi-bank2 me-2"></i>Instrucciones para Transferencia SPEI</h6>
            <div class="small">
                <div><strong>Banco:</strong> ${spei.banco}</div>
                <div><strong>Beneficiario:</strong> ${spei.titular}</div>
                <div><strong>CLABE Interbancaria:</strong> <span class="font-monospace fw-bold user-select-all">${spei.clabe}</span></div>
                <div><strong>Concepto de Pago:</strong> <span class="font-monospace fw-bold text-danger">${datosOrden.folio_pedido}</span></div>
            </div>
        </div>
        ` : `
        <div class="alert alert-success rounded-4">
            <i class="bi bi-credit-card-2-check-fill me-2"></i>
            <strong>Pago con tarjeta aprobado:</strong> Referencia <code>${datosOrden.referencia_pago}</code>. Tu pedido ya pasó a revisión por nuestro optometrista.
        </div>
        `}

        <div class="d-grid gap-2 mt-3">
            <a href="https://wa.me/${spei.whatsapp}?text=${mensajeWhatsapp}" target="_blank" class="btn btn-success btn-lg rounded-pill fw-bold">
                <i class="bi bi-whatsapp me-2"></i>Enviar Comprobante / Receta por WhatsApp
            </a>
            <button type="button" class="btn btn-outline-dark rounded-pill" data-bs-dismiss="modal">
                Volver a la tienda
            </button>
        </div>
    `;

    const modalExito = bootstrap.Modal.getOrCreateInstance(document.getElementById('modal_confirmacion_orden'));
    modalExito.show();
}

/**
 * Rastreo rápido de pedidos por folio
 */
async function consultarEstadoPedidoPorFolio(evento) {
    evento.preventDefault();
    const inputFolio = document.getElementById('input_folio_rastreo');
    const contenedorResultado = document.getElementById('resultado_rastreo_pedido');
    const folio = (inputFolio?.value || '').trim();

    if (!folio) return;

    mostrarSpinnerAsincrono(true, `Buscando pedido ${folio}...`);
    try {
        const resp = await fetch(`api/pedidos_api.php?accion=consultar_pedido&folio=${encodeURIComponent(folio)}`);
        const datos = await resp.json();

        if (!datos.exito) {
            contenedorResultado.innerHTML = `<div class="alert alert-warning mb-0">${datos.mensaje}</div>`;
            return;
        }

        const p = datos.pedido;
        contenedorResultado.innerHTML = `
            <div class="card border-success shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-dark font-monospace">${p.folio_pedido}</span>
                        <span class="badge bg-teal text-uppercase bg-success">${p.estado_pedido.replaceAll('_', ' ')}</span>
                    </div>
                    <p class="mb-1"><strong>Cliente:</strong> ${p.nombre_cliente} (${p.ciudad_municipio_envio}, ${p.estado_republica_envio})</p>
                    <p class="mb-2"><strong>Total:</strong> ${formatearMonedaMxn(p.total_pedido)} (${p.metodo_pago.toUpperCase()})</p>
                    <hr class="my-2">
                    <h6 class="small fw-bold text-secondary">Lentes en esta orden:</h6>
                    <ul class="small mb-0">
                        ${datos.partidas.map(item => `
                            <li>
                                <strong>${item.nombre_producto}</strong> (${item.modalidad_compra})
                                ${item.nombre_material ? ` - Mica: ${item.nombre_material}` : ''}
                                ${item.nombre_tratamiento ? ` + ${item.nombre_tratamiento}` : ''}
                            </li>
                        `).join('')}
                    </ul>
                </div>
            </div>`;
    } catch (e) {
        contenedorResultado.innerHTML = `<div class="alert alert-danger mb-0">Error al consultar el folio.</div>`;
    } finally {
        mostrarSpinnerAsincrono(false);
    }
}

// Inicialización de eventos al cargar el DOM
document.addEventListener('DOMContentLoaded', () => {
    registrarDebugCliente('INICIO_DOM', 'Aplicación web Óptica Luma inicializada en cliente.');
    cargarCarritoDesdeStorage();
    cargarCatalogoProductos(false);

    // Eventos de botones de categoría
    document.querySelectorAll('.btn-filtro-categoria').forEach(boton => {
        boton.addEventListener('click', () => {
            document.querySelectorAll('.btn-filtro-categoria').forEach(b => b.classList.remove('activo'));
            boton.classList.add('activo');
            estadoAplicacionLuma.categoriaActual = boton.dataset.categoria || 'todas';
            cargarCatalogoProductos(true);
        });
    });

    // Búsqueda con debounce
    let temporizadorBusqueda = null;
    const inputBusqueda = document.getElementById('input_busqueda_catalogo');
    if (inputBusqueda) {
        inputBusqueda.addEventListener('input', () => {
            clearTimeout(temporizadorBusqueda);
            temporizadorBusqueda = setTimeout(() => {
                estadoAplicacionLuma.busquedaActual = inputBusqueda.value.trim();
                cargarCatalogoProductos(false);
            }, 300);
        });
    }

    // Filtro por forma de rostro y ordenamiento
    const selectRostro = document.getElementById('select_filtro_rostro');
    if (selectRostro) {
        selectRostro.addEventListener('change', () => {
            estadoAplicacionLuma.rostroActual = selectRostro.value;
            cargarCatalogoProductos(true);
        });
    }

    const selectOrden = document.getElementById('select_orden_catalogo');
    if (selectOrden) {
        selectOrden.addEventListener('change', () => {
            estadoAplicacionLuma.ordenActual = selectOrden.value;
            cargarCatalogoProductos(true);
        });
    }
});
