<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} | QueryBI AI</title>
    <link rel="icon" href="{{ asset('presentacion/assets/imagenes/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('presentacion/assets/css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('presentacion/assets/css/publico.css') }}">
    <link rel="stylesheet" href="{{ asset('presentacion/assets/css/acceso.css') }}">
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    <header class="encabezado-publico">
        <div class="contenedor barra-publica">
            <a href="{{ route('publico.inicio') }}"><img class="logo" src="{{ asset('presentacion/assets/imagenes/logo.svg') }}" alt="QueryBI AI" width="155" height="40"></a>
            <a href="{{ route('login') }}">Acceder</a>
        </div>
    </header>
    <main id="contenido" class="contenedor">
        <section class="tarjeta acceso" aria-labelledby="titulo-error">
            <h1 id="titulo-error">{{ $titulo }}</h1>
            <p>{{ $mensaje }}</p>
            <div class="acciones"><a class="boton" href="{{ url($destino) }}">{{ $textoRegreso ?? 'Volver' }}</a></div>
        </section>
    </main>
    <footer class="pie">@include('compartido.pie-marca')</footer>
</body>
</html>
