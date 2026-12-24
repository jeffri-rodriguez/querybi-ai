// Funciones compartidas. localStorage pertenece al navegador, no a un servidor.
const sesionQbi = JSON.parse(document.getElementById('qbi-sesion')?.textContent || 'null');
const QBI = {
    prefijo: 'querybi-demo-v3-'
    + (sesionQbi ? sesionQbi.id : 'visitante')
    + '-',
    temporal: {},

    leer: function (clave, valorInicial) {
        if (Object.prototype.hasOwnProperty.call(this.temporal, clave)) {
            return this.temporal[clave];
        }
        try {
            const texto = localStorage.getItem(this.prefijo + clave);
            if (texto !== null) {
                return JSON.parse(texto);
            }
        } catch (error) {
            // Si el navegador bloquea el almacenamiento, se usa el valor inicial.
        }
        return JSON.parse(JSON.stringify(valorInicial));
    },

    guardar: function (clave, valor) {
        this.temporal[clave] = valor;
        try {
            localStorage.setItem(this.prefijo + clave, JSON.stringify(valor));
            return true;
        } catch (error) {
            this.avisoAlmacenamiento();
            return false;
        }
    },

    avisoAlmacenamiento: function () {
        if (!document.getElementById('aviso-almacenamiento')) {
            const aviso = document.createElement('p');
            aviso.id = 'aviso-almacenamiento';
            aviso.className = 'aviso';
            aviso.setAttribute('role', 'status');
            aviso.textContent = 'El navegador no permite guardar datos. Los cambios durarán solo mientras permanezcas en esta página.';
            document.querySelector('main').prepend(aviso);
        }
    },

    mensaje: function (id, texto, error = false) {
        const elemento = document.getElementById(id);
        elemento.textContent = texto;
        elemento.className = error ? 'mensaje error' : 'mensaje';
        elemento.hidden = false;
    },

    numero: function (valor) {
        return new Intl.NumberFormat('es-PE', { maximumFractionDigits: 2 }).format(valor);
    },

    moneda: function (valor) {
        return new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' }).format(valor);
    },

    // textContent evita interpretar como HTML lo escrito por el usuario.
    tabla: function (contenedor, columnas, filas, titulo) {
        contenedor.replaceChildren();
        const marco = document.createElement('div');
        marco.className = 'tabla-contenedor';
        const tabla = document.createElement('table');
        const caption = document.createElement('caption');
        caption.textContent = titulo;
        tabla.append(caption);
        const encabezado = document.createElement('thead');
        const filaTitulos = document.createElement('tr');
        columnas.forEach(function (texto) {
            const celda = document.createElement('th');
            celda.scope = 'col';
            celda.textContent = texto;
            filaTitulos.append(celda);
        });
        encabezado.append(filaTitulos);
        tabla.append(encabezado);
        const cuerpo = document.createElement('tbody');
        filas.forEach(function (valores) {
            const fila = document.createElement('tr');
            valores.forEach(function (valor) {
                const celda = document.createElement('td');
                if (valor instanceof Node) {
                    celda.append(valor);
                } else {
                    celda.textContent = valor;
                }
                fila.append(celda);
            });
            cuerpo.append(fila);
        });
        tabla.append(cuerpo);
        marco.append(tabla);
        contenedor.append(marco);
    },

    perfil: function () {
        const cuenta = sesionQbi;

        if (!cuenta) {
            return {
                nombre: 'Visitante',
                correo: '',
                rol: 'Sin sesión'
            };
        }

        const preferencias = this.leer('perfil', null);

        const alias = preferencias
            && typeof preferencias.nombre === 'string'
                ? preferencias.nombre.trim()
                : '';

        return {
            nombre: alias.length >= 2 && alias.length <= 80
                ? alias
                : cuenta.nombre,
            correo: cuenta.correo,
            rol: cuenta.nombre_rol
        };
    }
};

document.addEventListener('DOMContentLoaded', function () {
    const menu = document.querySelector('.menu-lateral');
    if (menu) {
        menu.id = 'menu-lateral';
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'boton boton-secundario menu-boton';
        boton.textContent = 'Menú';
        boton.setAttribute('aria-controls', 'menu-lateral');
        boton.setAttribute('aria-expanded', 'false');
        menu.classList.add('cerrado');
        boton.addEventListener('click', function () {
            const cerrado = menu.classList.toggle('cerrado');
            boton.setAttribute('aria-expanded', String(!cerrado));
        });
        document.querySelector('.encabezado-app').append(boton);
    }
});