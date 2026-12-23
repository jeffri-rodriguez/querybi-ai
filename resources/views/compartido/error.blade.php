<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} | QueryBI AI</title>
    <link rel="stylesheet" href="{{ asset('presentacion/assets/css/estilos.css') }}">
</head>
<body>
    <main class="contenedor tarjeta espacio-superior">
        <h1>{{ $titulo }}</h1>
        <p>{{ $mensaje }}</p>
        <a class="boton" href="{{ url($destino) }}">Volver</a>
    </main>
</body>
</html>
