(function () {
    const formulario = document.getElementById('permisos-esquema');
    const guardar = document.getElementById('esquema-guardar');
    if (!formulario || !guardar) return;

    const descartar = document.getElementById('esquema-descartar');
    const permisos = {
        tablas: Array.from(formulario.querySelectorAll('[data-permiso="tablas"]')),
        columnas: Array.from(formulario.querySelectorAll('[data-permiso="columnas"]')),
        relaciones: Array.from(formulario.querySelectorAll('[data-permiso="relaciones"]'))
    };

    function seleccion(propiedad) {
        return JSON.stringify(Object.fromEntries(Object.entries(permisos).map(([grupo, controles]) => [
            grupo,
            controles.filter(control => control[propiedad]).map(control => Number(control.value))
        ])));
    }

    const inicial = seleccion('defaultChecked');
    let hayCambios = false;
    let guardando = false;

    function actualizar() {
        const tablas = new Set(permisos.tablas.filter(control => control.checked).map(control => control.value));
        const columnas = new Set();
        permisos.columnas.forEach(control => {
            control.disabled = !tablas.has(control.dataset.tabla);
            if (!control.disabled && control.checked) columnas.add(control.value);
        });
        let autorizadas = 0;
        permisos.relaciones.forEach(control => {
            const efectiva = control.checked && control.dataset.extremos.split(' ').every(id => columnas.has(id));
            document.getElementById('relacion-estado-' + control.value).textContent = efectiva
                ? 'Autorizada' : 'Sin autorización';
            if (efectiva) autorizadas++;
        });

        document.getElementById('resumen-esquema').textContent =
            tablas.size + ' tablas, ' + columnas.size + ' campos y ' + autorizadas + ' relaciones autorizados.';
        hayCambios = seleccion('checked') !== inicial;
        guardar.disabled = !hayCambios || guardando;
        descartar.disabled = !hayCambios || guardando;
    }

    formulario.addEventListener('change', actualizar);
    descartar.addEventListener('click', function () {
        formulario.reset();
        actualizar();
    });
    formulario.addEventListener('submit', function (evento) {
        if (!hayCambios || guardando) {
            evento.preventDefault();
            return;
        }
        formulario.elements.seleccion.value = seleccion('checked');
        guardando = true;
        actualizar();
    });
    window.addEventListener('beforeunload', function (evento) {
        if (hayCambios && !guardando) {
            evento.preventDefault();
            evento.returnValue = '';
        }
    });
    actualizar();
})();
