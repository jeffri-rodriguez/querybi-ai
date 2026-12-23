'use strict';

const assert = require('node:assert/strict');
const path = require('node:path');
const visual = require(path.join(process.cwd(), 'public/presentacion/assets/js/visualizaciones.js'));

function resultado(columnas, filas, truncado = false) {
    return { columnas, filas, truncado };
}

const total = resultado(['total_vendido'], [['2405.00']]);
assert.deepEqual(visual.analizar(total.columnas, total.filas).medidas.map(campo => campo.indice), [0]);
assert.equal(visual.formatear('2405.00'), new Intl.NumberFormat('es-PE').format(2405));
assert.equal(visual.formatear('12345678901234567890.50'), '12345678901234567890.50');
assert.equal(visual.numero(null), null);
assert.equal(visual.numero(''), null);
assert.equal(visual.numero('00123'), null);
assert.equal(visual.numero('0x10'), null);
assert.equal(visual.numero(true), null);
assert.equal(visual.numero('1e999'), null);
assert.equal(visual.numero('-0.5'), -0.5);

const ciudades = resultado(['ciudad', 'total_vendido', 'cantidad'], [['Arequipa', '839.00', 4], ['Lima', '-819.00', 5], ['Trujillo', '747.00', 3]]);
const analisis = visual.analizar(ciudades.columnas, ciudades.filas);
assert.equal(analisis.dimensionInicial, 0);
assert.deepEqual(analisis.medidas.map(campo => campo.indice), [1, 2]);
const serieCiudades = visual.crearSerie(ciudades, 1, 0);
assert.equal(serieCiudades.temporal, false);
assert.deepEqual(serieCiudades.puntos.map(punto => punto.valor), [839, -819, 747]);
const escala = visual.escala(serieCiudades.puntos);
assert(escala.posicion(0) > 0 && escala.posicion(0) < 1);
assert.equal(escala.posicion(-819), 0);
assert.equal(escala.posicion(839), 1);
assert.equal(visual.escala([{ valor: 0 }]).posicion(0), 0);

const meses = resultado(['mes', 'ventas'], [['2025-03', '1214'], ['2025-01', '347'], ['2025-02', '844']]);
assert.equal(visual.analizar(meses.columnas, meses.filas).dimensionInicial, 0);
const serieMeses = visual.crearSerie(meses, 1, 0);
assert.equal(serieMeses.temporal, true);
assert.deepEqual([...serieMeses.puntos].sort((a, b) => a.fecha - b.fecha).map(punto => punto.valor), [347, 844, 1214]);
assert.equal(visual.fecha('2025-02-30', 'fecha'), null);
assert.equal(visual.fecha('2024-02-29', 'fecha'), Date.UTC(2024, 1, 29));
assert.equal(visual.fecha('2025-01-02 12:30:00', 'fecha'), Date.UTC(2025, 0, 2, 12, 30));
assert.equal(visual.fecha(2025, 'año'), Date.UTC(2025, 0, 1));
assert.equal(visual.fecha(2025, 'importe'), null);

const periodos = resultado(['mes', 'total'], [[1, 347], [2, 844], [3, 1214]]);
assert.deepEqual(visual.analizar(periodos.columnas, periodos.filas).medidas.map(campo => campo.indice), [1]);
assert.equal(visual.analizar(periodos.columnas, periodos.filas).dimensionInicial, 0);

const mixto = resultado(['ciudad', 'importe', 'id_cliente', 'codigo', 'sin_datos'], [['Lima', '8.5', 1, '001', null], ['Lima', null, 2, '002', null], ['Lima', '0', 3, '003', null], [null, '-3', 4, '004', null]]);
assert.deepEqual(visual.analizar(mixto.columnas, mixto.filas).medidas.map(campo => campo.indice), [1]);
const serieMixta = visual.crearSerie(mixto, 1, 0);
assert.equal(serieMixta.omitidas, 1);
assert.deepEqual(serieMixta.puntos.map(punto => punto.etiqueta), ['Lima · fila 1', 'Lima · fila 3', 'Sin valor']);
assert.deepEqual(serieMixta.puntos.map(punto => punto.valor), [8.5, 0, -3]);
const serieFilas = visual.crearSerie(mixto, 1, -1);
assert.deepEqual(serieFilas.puntos.map(punto => punto.etiqueta), ['Fila 1', 'Fila 3', 'Fila 4']);

const fechasRepetidas = resultado(['fecha', 'cantidad'], [['2025-01-01', 3], ['2025-01-01', 5]]);
assert.equal(visual.crearSerie(fechasRepetidas, 1, 0).temporal, false);
const soloTexto = resultado(['nombre', 'codigo', 'id'], [['Ana', '001', 1], ['Luis', '002', 2]]);
assert.equal(visual.analizar(soloTexto.columnas, soloTexto.filas).medidas.length, 0);
const duplicados = resultado(['total', 'total'], [[1, 2], [3, 4]]);
assert.deepEqual(visual.analizar(duplicados.columnas, duplicados.filas).medidas.map(campo => campo.nombre), ['total (columna 1)', 'total (columna 2)']);

console.log('VIS-01 | Aprobado | Indicadores, series categóricas y temporales, medidas múltiples, valores negativos, nulos, identificadores y precisión comprobados.');
