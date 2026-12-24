@php
$cuenta = \App\Support\Vista::cuenta();

$contexto = $cuenta;
$contexto['nombre_rol'] = \App\Support\Vista::nombreRol($cuenta['rol']);

$grupos = [];

if ($cuenta['rol'] === 'superadministrador') {
    $grupos['Plataforma'] = [
        ['presentacion/plataforma/panel.php', 'Panel general'],
        ['presentacion/plataforma/empresas.php', 'Empresas'],
        ['presentacion/plataforma/administradores.php', 'Administradores']
    ];
} else {
    $grupos['Análisis'] = [
        ['presentacion/aplicacion/panel.php', 'Panel'],
        ['presentacion/aplicacion/consultas.php', 'Consultas'],
        ['presentacion/aplicacion/ejemplos.php', 'Ejemplos'],
        ['presentacion/aplicacion/historial.php', 'Historial'],
        ['presentacion/aplicacion/reportes.php', 'Reportes']
    ];
}

if ($cuenta['rol'] === 'administrador') {
    $grupos['Administración'] = [
        ['presentacion/administracion/fuentes.php', 'Fuentes de datos'],
        ['presentacion/administracion/esquema.php', 'Esquema y permisos'],
        ['presentacion/administracion/usuarios.php', 'Usuarios'],
        ['presentacion/administracion/evaluacion-ia.php', 'Evaluación de IA']
    ];
}

$grupos['Cuenta'] = [
    ['presentacion/aplicacion/perfil.php', 'Mi perfil'],
    ['presentacion/paginas/ayuda.html', 'Ayuda']
];
@endphp

<script type="application/json" id="qbi-sesion">{!! json_encode(
        $contexto,
        JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_UNESCAPED_UNICODE
    ) !!}</script>

<header class="encabezado-app">
    <a href="{{ url(\App\Support\Vista::inicio()) }}">
        <img
            class="logo"
            src="{{ url('presentacion/assets/imagenes/logo.svg') }}"
            alt="QueryBI AI"
            width="155"
            height="40"
        >
    </a>

    <nav class="enlaces-cuenta" aria-label="Cuenta">
        <span class="etiqueta">
            {{ \App\Support\Vista::nombreRol($cuenta['rol']) }}
        </span>

        <a
            href="{{ url(\App\Support\Vista::inicio()) }}"
            title="Ir al panel"
        >
            {{ $cuenta['empresa_nombre'] }}
        </a>

        <a href="{{ url('presentacion/aplicacion/perfil.php') }}">
            Mi perfil
        </a>

        <form
            action="{{ url('presentacion/acceso/salir.php') }}"
            method="post"
        >
            @csrf

            <button
                class="boton boton-secundario boton-pequeno"
                type="submit"
            >
                Cerrar sesión
            </button>
        </form>
    </nav>
</header>

<div class="estructura-app">
    <nav class="menu-lateral" aria-label="Menú de la aplicación">
        @foreach($grupos as $titulo => $enlaces)
            <h2>{{ $titulo }}</h2>

            <div class="grupo-menu">
                @foreach($enlaces as [$ruta, $nombre])
                    <a
                        href="{{ url($ruta) }}"
                        {!! request()->is($ruta)
                            ? 'aria-current="page"'
                            : '' !!}
                    >
                        {{ $nombre }}
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
