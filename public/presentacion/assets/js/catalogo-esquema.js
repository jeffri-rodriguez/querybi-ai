(function () {
    const lista = document.getElementById('pares-catalogo');
    const agregar = document.getElementById('agregar-par');

    function actualizarPares() {
        const pares = [...lista.querySelectorAll('[data-par]')];
        pares.forEach(function (par, indice) {
            par.querySelector('legend').textContent = 'Par de campos ' + (indice + 1);
            const quitar = par.querySelector('[data-quitar-par]');
            quitar.hidden = pares.length === 1;
            quitar.setAttribute('aria-label', 'Quitar par ' + (indice + 1));
        });
    }

    agregar.addEventListener('click', function () {
        const par = lista.querySelector('[data-par]').cloneNode(true);
        par.querySelectorAll('select').forEach(control => { control.selectedIndex = 0; });
        lista.append(par);
        actualizarPares();
        par.querySelector('select').focus();
    });
    lista.addEventListener('click', function (evento) {
        const boton = evento.target.closest('[data-quitar-par]');
        if (boton && lista.querySelectorAll('[data-par]').length > 1) {
            boton.closest('[data-par]').remove();
            actualizarPares();
            agregar.focus();
        }
    });
    agregar.hidden = false;
    actualizarPares();
})();
