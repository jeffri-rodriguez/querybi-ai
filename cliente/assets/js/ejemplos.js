const configuracion = window.QBI_EJEMPLO;
const selectorEjemplo = document.getElementById('ejemplo');
const seccionResultados = document.getElementById('resultados');
let resultadoActual = configuracion.resultado;
const consultaActual = configuracion.consulta;

if (selectorEjemplo) {
    selectorEjemplo.addEventListener('change', function () {
        document.getElementById('pregunta').value = configuracion.preguntas[selectorEjemplo.value];
        resultadoActual = null;
        seccionResultados.hidden = true;
        document.getElementById('estado-consulta').hidden = true;
    });
}

function cambiarVista(id, enfocar = false) {
    ['tabla', 'grafico', 'sql'].forEach(function (nombre) {
        const activo = nombre === id;
        document.getElementById(nombre).hidden = !activo;
        const boton = document.getElementById('tab-' + nombre);
        boton.setAttribute('aria-selected', String(activo));
        boton.tabIndex = activo ? 0 : -1;
        if (activo && enfocar) boton.focus();
    });
}

function mostrarResultado(ejemplo) {
    resultadoActual = ejemplo;
    document.getElementById('mensaje-reporte').hidden = true;
    const sinFilas = ejemplo.filas.length === 0;
    if (sinFilas && !ejemplo.ejecutado) {
        seccionResultados.hidden = true;
        QBI.mensaje('estado-consulta', 'No hay registros para 2024 en esta demostración. Prueba otro ejemplo.');
        return;
    }
    seccionResultados.hidden = false;
    document.getElementById('titulo-resultado').textContent = ejemplo.titulo;
    document.getElementById('guardar-reporte').disabled = sinFilas;
    const total = ejemplo.filas.reduce(function (suma, fila) { return suma + Number(fila[1]); }, 0);
    document.getElementById('total-resultado').textContent = ejemplo.unidad === 'soles' ? QBI.moneda(total) : QBI.numero(total) + ' unidades';
    QBI.tabla(document.getElementById('tabla'), ejemplo.columnas, ejemplo.filas, ejemplo.titulo);
    dibujarGrafico(document.getElementById('grafico'), ejemplo.filas, ejemplo.unidad);
    document.getElementById('codigo-sql').textContent = ejemplo.sql;
    document.getElementById('tipo-sql').textContent = ejemplo.ejecutado
        ? 'Consulta ejecutada en Tienda Demo.' : 'SQL de referencia del ejemplo preparado.';
    cambiarVista('tabla');
    let mensaje = 'Resultado preparado registrado en el historial.';
    if (ejemplo.ejecutado) {
        mensaje = sinFilas ? 'Consulta ejecutada sin filas. El resultado quedó guardado.'
            : 'Consulta ejecutada. El resultado quedó guardado en el historial.';
        if (ejemplo.truncado) mensaje += ' Se alcanzó el límite de filas.';
    }
    QBI.mensaje('estado-consulta', mensaje);
}

const tabs = ['tabla', 'grafico', 'sql'];
tabs.forEach(function (nombre, indice) {
    const boton = document.getElementById('tab-' + nombre);
    boton.addEventListener('click', function () { cambiarVista(nombre); });
    boton.addEventListener('keydown', function (evento) {
        let destino = indice;
        if (evento.key === 'ArrowRight') destino = (indice + 1) % tabs.length;
        else if (evento.key === 'ArrowLeft') destino = (indice + tabs.length - 1) % tabs.length;
        else if (evento.key === 'Home') destino = 0;
        else if (evento.key === 'End') destino = tabs.length - 1;
        else return;
        evento.preventDefault();
        cambiarVista(tabs[destino], true);
    });
});

document.getElementById('guardar-reporte').addEventListener('click', function () {
    if (!resultadoActual || !resultadoActual.filas.length) return;
    const reportes = QBI.reportes();
    if (reportes.some(function (reporte) { return reporte.consultaId === consultaActual; })) {
        QBI.mensaje('mensaje-reporte', 'Esta consulta ya está guardada en Reportes.');
        return;
    }
    reportes.unshift({ id: QBI.crearId(), consultaId: consultaActual, fecha: new Date().toISOString(), datos: JSON.parse(JSON.stringify(resultadoActual)) });
    const guardado = QBI.guardarLista('reportes', reportes);
    QBI.mensaje('mensaje-reporte', guardado ? 'Reporte guardado en este navegador. Puedes abrirlo desde Reportes.' : 'No se pudo guardar el reporte entre páginas.');
});

document.getElementById('copiar-sql').addEventListener('click', async function () {
    try {
        await navigator.clipboard.writeText(resultadoActual.sql);
        QBI.mensaje('mensaje-reporte', 'SQL copiado.');
    } catch (error) {
        const rango = document.createRange();
        rango.selectNodeContents(document.getElementById('codigo-sql'));
        const seleccion = window.getSelection();
        seleccion.removeAllRanges();
        seleccion.addRange(rango);
        QBI.mensaje('mensaje-reporte', 'El navegador no permite copiar automáticamente. El texto está seleccionado: usa Ctrl+C o Cmd+C.');
    }
});

if (resultadoActual) {
    mostrarResultado(resultadoActual);
}
