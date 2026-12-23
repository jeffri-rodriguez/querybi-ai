'use strict';

const VisualizacionesQBI = (() => {
    const numero = valor => {
        if (typeof valor === 'number') return Number.isFinite(valor) ? valor : null;
        if (typeof valor !== 'string' || !/^-?(?:0|[1-9]\d*)(?:\.\d+)?(?:[eE][+-]?\d+)?$/.test(valor)) return null;
        const convertido = Number(valor);
        return Number.isFinite(convertido) ? convertido : null;
    };

    function nombreColumna(columnas, indice) {
        const nombre = String(columnas[indice] ?? '').trim();
        if (!nombre) return `Columna ${indice + 1}`;
        return columnas.filter(columna => String(columna).trim() === nombre).length > 1 ? `${nombre} (columna ${indice + 1})` : nombre;
    }

    function esIdentificador(nombre) {
        return /(?:^|[\s_])(?:id|ruc|dni|codigo|código|cod|telefono|teléfono|postal)(?:$|[\s_])/iu.test(nombre)
            || /^(?:id|cod)[A-Z]|[a-z](?:Id|ID)$/.test(nombre);
    }

    function esPeriodo(nombre, valores) {
        const unidad = nombre.match(/^(mes|month|trimestre|quarter|día|dia|day|week|semana)(?:$|[\s_(])/iu)?.[1].toLowerCase();
        const maximo = { mes: 12, month: 12, trimestre: 4, quarter: 4, día: 31, dia: 31, day: 31, week: 53, semana: 53 }[unidad];
        return Boolean(maximo && valores.length && valores.every(valor => Number.isInteger(numero(valor)) && numero(valor) >= 1 && numero(valor) <= maximo));
    }

    // Se reconocen fechas ISO completas, meses y años, sin interpretar etiquetas ambiguas como fechas.
    function fecha(valor, nombre) {
        if (valor === null || valor === undefined) return null;
        const texto = String(valor);
        const anio = /^(?:año|anio|year)(?:$|[\s_(])/iu.test(nombre) || /^(?:YEAR|EXTRACT)\(/i.test(nombre);
        if (anio && /^(?:19|20|21)\d{2}$/.test(texto)) return Date.UTC(Number(texto), 0, 1);
        if (!/^\d{4}-\d{2}(?:-\d{2}(?:[ T]\d{2}:\d{2}:\d{2})?)?$/.test(texto)) return null;
        const fechaCompleta = texto.length === 7 ? `${texto}-01` : texto;
        const iso = fechaCompleta.length === 10 ? `${fechaCompleta}T00:00:00Z` : `${fechaCompleta.replace(' ', 'T')}Z`;
        const tiempo = Date.parse(iso);
        if (!Number.isFinite(tiempo)) return null;
        const normalizada = new Date(tiempo).toISOString();
        return normalizada.slice(0, fechaCompleta.length) === fechaCompleta.replace(' ', 'T') ? tiempo : null;
    }

    function analizar(columnas, filas) {
        const campos = columnas.map((_, indice) => {
            const nombre = nombreColumna(columnas, indice);
            const nombreOriginal = String(columnas[indice] ?? '');
            const valores = filas.map(fila => fila[indice]).filter(valor => valor !== null && valor !== undefined);
            const temporal = valores.length > 0 && valores.every(valor => fecha(valor, nombreOriginal) !== null);
            const numerico = valores.length > 0 && valores.every(valor => numero(valor) !== null);
            return { indice, nombre, temporal, numerico, periodo: esPeriodo(nombreOriginal, valores), identificador: esIdentificador(nombreOriginal), disponible: valores.length > 0 };
        });
        const medidas = campos.filter(campo => campo.numerico && !campo.temporal && !campo.periodo && !campo.identificador);
        const dimensiones = campos;
        const dimensionInicial = campos.find(campo => campo.temporal)
            ?? campos.find(campo => campo.periodo)
            ?? campos.find(campo => campo.disponible && !campo.numerico && !campo.identificador)
            ?? campos.find(campo => campo.disponible && !campo.numerico);
        return { campos, medidas, dimensiones, dimensionInicial: dimensionInicial?.indice ?? -1 };
    }

    function crearSerie(datos, medida, dimension) {
        const nombre = dimension === -1 ? 'Fila' : nombreColumna(datos.columnas, dimension);
        let omitidas = 0;
        const puntos = [];
        datos.filas.forEach((fila, indice) => {
            const valor = numero(fila[medida]);
            if (valor === null) {
                omitidas++;
                return;
            }
            const categoria = dimension === -1 ? null : fila[dimension];
            const etiqueta = dimension === -1 ? `Fila ${indice + 1}` : (categoria === null || categoria === undefined ? 'Sin valor' : String(categoria));
            puntos.push({ etiqueta, valor, original: fila[medida], fecha: dimension === -1 ? null : fecha(categoria, String(datos.columnas[dimension] ?? '')), fila: indice + 1 });
        });
        const repeticiones = new Map();
        puntos.forEach(punto => repeticiones.set(punto.etiqueta, (repeticiones.get(punto.etiqueta) ?? 0) + 1));
        const fechas = new Set(puntos.map(punto => punto.fecha));
        const temporal = puntos.length > 1 && !fechas.has(null) && fechas.size === puntos.length;
        puntos.forEach(punto => {
            if (repeticiones.get(punto.etiqueta) > 1) punto.etiqueta += ` · fila ${punto.fila}`;
        });
        return { puntos, temporal, omitidas, nombre };
    }

    function formatear(valor) {
        const convertido = numero(valor);
        if (convertido === null) return String(valor ?? '');
        // Conserva la representación de decimales extensos y enteros fuera de la precisión de JavaScript.
        if (typeof valor === 'string' && valor.replace(/[^0-9]/g, '').length > 15) return valor;
        if (Math.abs(convertido) >= 1e15 || (convertido !== 0 && Math.abs(convertido) < 1e-6)) return String(valor);
        return new Intl.NumberFormat('es-PE', { maximumFractionDigits: 12 }).format(convertido);
    }

    function elemento(etiqueta, clase, texto) {
        const nodo = document.createElement(etiqueta);
        if (clase) nodo.className = clase;
        if (texto !== undefined) nodo.textContent = texto;
        return nodo;
    }

    function campoSelector(id, titulo, opciones, valor) {
        const campo = elemento('div', 'campo');
        const label = elemento('label', null, titulo);
        label.htmlFor = id;
        const select = elemento('select');
        select.id = id;
        opciones.forEach(opcion => {
            const nodo = elemento('option', null, opcion.nombre);
            nodo.value = String(opcion.indice);
            select.append(nodo);
        });
        select.value = String(valor);
        campo.append(label, select);
        return { campo, select };
    }

    function indicadores(contenedor, medidas, fila) {
        const rejilla = elemento('div', 'visual-indicadores');
        medidas.forEach(medida => {
            const tarjeta = elemento('div', 'visual-indicador');
            tarjeta.append(elemento('span', 'texto-secundario', medida.nombre), elemento('strong', 'visual-importe', formatear(fila[medida.indice])));
            rejilla.append(tarjeta);
        });
        contenedor.append(rejilla);
    }

    function escala(puntos) {
        // Normalizar antes de calcular el rango evita un desbordamiento con valores grandes de signos opuestos.
        const factor = Math.max(1, ...puntos.map(punto => Math.abs(punto.valor)));
        const valores = puntos.map(punto => punto.valor / factor);
        const minimo = Math.min(0, ...valores);
        const maximo = Math.max(0, ...valores);
        const amplitud = maximo - minimo || 1;
        return { minimo, maximo, factor, posicion: valor => (valor / factor - minimo) / amplitud };
    }

    function barras(contenedor, puntos, medida) {
        const lista = elemento('div', 'visual-barras');
        const rango = escala(puntos);
        const cero = rango.posicion(0) * 100;
        puntos.forEach(punto => {
            const fila = elemento('div', 'visual-fila');
            const cabecera = elemento('div', 'dato-grafico');
            cabecera.append(elemento('span', 'visual-etiqueta', punto.etiqueta), elemento('strong', null, formatear(punto.original)));
            const pista = elemento('div', 'visual-pista');
            pista.setAttribute('aria-hidden', 'true');
            const eje = elemento('span', 'visual-cero');
            eje.style.left = `${cero}%`;
            const barra = elemento('span', punto.valor < 0 ? 'visual-barra negativa' : 'visual-barra');
            const posicion = rango.posicion(punto.valor) * 100;
            barra.style.left = `${Math.min(cero, posicion)}%`;
            barra.style.width = `${Math.abs(posicion - cero)}%`;
            pista.append(eje, barra);
            fila.append(cabecera, pista);
            lista.append(fila);
        });
        lista.setAttribute('aria-label', `Gráfico de barras de ${medida}`);
        contenedor.append(lista);
    }

    function lineas(contenedor, puntos, medida) {
        const ordenados = [...puntos].sort((a, b) => a.fecha - b.fecha);
        const rango = escala(ordenados);
        const ancho = 740, alto = 286, izquierda = 98, derecha = 26, arriba = 22, abajo = 47;
        const x = punto => izquierda + (punto.fecha - ordenados[0].fecha) / (ordenados.at(-1).fecha - ordenados[0].fecha) * (ancho - izquierda - derecha);
        const y = valor => alto - abajo - rango.posicion(valor) * (alto - arriba - abajo);
        const svg = (nombre, atributos = {}, texto) => {
            const nodo = document.createElementNS('http://www.w3.org/2000/svg', nombre);
            Object.entries(atributos).forEach(([clave, valor]) => nodo.setAttribute(clave, String(valor)));
            if (texto !== undefined) nodo.textContent = texto;
            return nodo;
        };
        const grafico = svg('svg', { viewBox: `0 0 ${ancho} ${alto}`, role: 'img', 'aria-label': `Gráfico de líneas de ${medida} por fecha` });
        grafico.append(svg('title', {}, `${medida} por fecha`));
        const marcas = rango.minimo === rango.maximo ? [0] : Array.from({ length: 5 }, (_, i) => rango.minimo + (rango.maximo - rango.minimo) * i / 4);
        marcas.forEach(marca => {
            const valor = marca * rango.factor;
            grafico.append(svg('line', { x1: izquierda, y1: y(valor), x2: ancho - derecha, y2: y(valor), class: 'visual-cuadricula' }));
            const redondeado = Number(valor.toPrecision(4));
            grafico.append(svg('text', { x: izquierda - 9, y: y(valor) + 4, 'text-anchor': 'end', class: 'visual-texto-eje' }, formatear(Number.isFinite(redondeado) ? redondeado : valor)));
        });
        const indices = new Set(Array.from({ length: Math.min(5, ordenados.length) }, (_, i) => Math.round(i * (ordenados.length - 1) / (Math.min(5, ordenados.length) - 1))));
        indices.forEach(indice => {
            const punto = ordenados[indice];
            const etiqueta = punto.etiqueta.length > 10 ? punto.etiqueta.slice(0, 16) : punto.etiqueta;
            grafico.append(svg('text', { x: x(punto), y: alto - 15, 'text-anchor': indice === 0 ? 'start' : (indice === ordenados.length - 1 ? 'end' : 'middle'), class: 'visual-texto-eje' }, etiqueta));
        });
        grafico.append(svg('polyline', { points: ordenados.map(punto => `${x(punto)},${y(punto.valor)}`).join(' '), class: 'visual-linea' }));
        ordenados.forEach(punto => {
            const marca = svg('circle', { cx: x(punto), cy: y(punto.valor), r: ordenados.length > 30 ? 3 : 4.5, class: 'visual-punto' });
            marca.append(svg('title', {}, `${punto.etiqueta}: ${formatear(punto.original)}`));
            grafico.append(marca);
        });
        const marco = elemento('div', 'visual-lineas');
        marco.append(grafico);
        contenedor.append(marco);
    }

    function montar(contenedor, datos) {
        const { medidas, dimensiones, dimensionInicial } = analizar(datos.columnas, datos.filas);
        const contenido = elemento('div', 'visual-contenido');
        contenedor.replaceChildren(elemento('h3', null, 'Visualización'), contenido);
        contenedor.hidden = false;
        if (!medidas.length) {
            contenido.append(elemento('p', 'texto-secundario', 'Este resultado no contiene medidas numéricas para graficar. Consulta las filas en la tabla.'));
            return;
        }
        if (datos.filas.length === 1) {
            indicadores(contenido, medidas, datos.filas[0]);
            return;
        }

        const prefijo = contenedor.id;
        const medida = campoSelector(`${prefijo}-medida`, 'Medida', medidas, medidas[0].indice);
        const dimension = campoSelector(`${prefijo}-dimension`, 'Categoría', [{ indice: -1, nombre: 'Número de fila' }, ...dimensiones.filter(campo => campo.indice !== medidas[0].indice)], dimensionInicial === medidas[0].indice ? -1 : dimensionInicial);
        const tipo = campoSelector(`${prefijo}-tipo`, 'Gráfico', [{ indice: 'barras', nombre: 'Barras' }, { indice: 'lineas', nombre: 'Líneas' }], 'barras');
        const controles = elemento('div', 'visual-controles');
        controles.append(medida.campo, dimension.campo, tipo.campo);
        const resumen = elemento('p', 'texto-secundario visual-resumen');
        resumen.setAttribute('role', 'status');
        const grafico = elemento('div', 'visual-grafico');
        contenido.append(controles, resumen, grafico);

        function actualizar(preferirTipo = false) {
            const indiceMedida = Number(medida.select.value);
            const anterior = Number(dimension.select.value);
            dimension.select.replaceChildren();
            [{ indice: -1, nombre: 'Número de fila' }, ...dimensiones.filter(campo => campo.indice !== indiceMedida)].forEach(campo => {
                const opcion = elemento('option', null, campo.nombre);
                opcion.value = String(campo.indice);
                dimension.select.append(opcion);
            });
            dimension.select.value = String(indiceMedida === anterior ? -1 : anterior);
            const serie = crearSerie(datos, indiceMedida, Number(dimension.select.value));
            tipo.select.options[1].disabled = !serie.temporal;
            if (!serie.temporal) tipo.select.value = 'barras';
            else if (preferirTipo) tipo.select.value = 'lineas';
            const nombre = nombreColumna(datos.columnas, indiceMedida);
            resumen.textContent = `${nombre} por ${serie.nombre} · ${serie.puntos.length} ${serie.puntos.length === 1 ? 'valor' : 'valores'}`
                + (serie.omitidas ? ` · ${serie.omitidas} sin valor numérico` : '') + (datos.truncado ? ' · Solo filas guardadas' : '');
            grafico.replaceChildren();
            if (serie.temporal && tipo.select.value === 'lineas') lineas(grafico, serie.puntos, nombre);
            else barras(grafico, serie.puntos, nombre);
        }

        medida.select.addEventListener('change', () => actualizar());
        dimension.select.addEventListener('change', () => actualizar(true));
        tipo.select.addEventListener('change', () => actualizar());
        actualizar(true);
    }

    function inicializar() {
        document.querySelectorAll('[data-visualizacion]').forEach(contenedor => {
            const fuente = document.getElementById(contenedor.dataset.visualizacion);
            if (!fuente) return;
            try {
                const datos = JSON.parse(fuente.textContent);
                if (Array.isArray(datos.columnas) && Array.isArray(datos.filas) && datos.filas.length) montar(contenedor, datos);
            } catch (error) {
                contenedor.hidden = true;
            }
        });
    }

    return { numero, fecha, analizar, crearSerie, formatear, escala, inicializar };
})();

if (typeof document !== 'undefined') VisualizacionesQBI.inicializar();
if (typeof module !== 'undefined' && module.exports) module.exports = VisualizacionesQBI;
