<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultas | QueryBI AI</title>
    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/aplicacion.css">
    <link rel="stylesheet" href="../assets/css/consultas.css">
    <script src="../assets/js/principal.js" defer></script>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    @include('compartido.navegacion')

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <div>
                <h1>¿Qué necesitas conocer?</h1>
                <p class="texto-secundario">Elige una fuente de datos y escribe tu pregunta.</p>
            </div>
            <a href="historial.php" class="boton boton-secundario">Ver historial</a>
        </div>

        <section class="tarjeta">
            <h2>Tu pregunta</h2>
            @if($error !== '')
                <p class="mensaje error" role="alert">{{ $error }}</p>
            @endif
            @if($fuentes)
                @if($iaDisponible)
                    <p>Gemini recibirá tu pregunta y el esquema autorizado para generar el SQL. Evita incluir información sensible en la pregunta. Las credenciales y las filas de la base no se envían a Gemini. La aplicación valida la consulta y conserva el resultado de lectura en tu historial.</p>
                @elseif($preguntasDemo)
                    <p>La IA no está configurada. Las preguntas compatibles con Tienda Demo ejecutan una consulta de solo lectura. Las demás quedan pendientes en tu historial.</p>
                @else
                    <p>La IA no está configurada. Las preguntas de tus fuentes se registran como pendientes en tu historial.</p>
                @endif
                @if($preguntasDemo)
                    <details class="espacio-superior">
                        <summary>{{ $iaDisponible ? 'Ideas de preguntas de Tienda Demo' : 'Preguntas disponibles en Tienda Demo' }}</summary>
                        <ul>
                            @foreach($preguntasDemo as $clave => $modelo)
                                <li><a href="consultas.php?ejemplo={!! rawurlencode($clave) !!}#pregunta">{{ $modelo['pregunta'] }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                @endif
                <form id="form-consulta" action="consultas.php" method="post" data-procesar="Consultando datos…" class="espacio-superior">
                    @csrf
                    <div class="campo">
                        <label for="fuente">Fuente de datos</label>
                        <select id="fuente" name="fuente" required>
                            <option value="">Selecciona una fuente</option>
                            @foreach($fuentes as $fuente)
                                <option value="{!! (int) $fuente['id'] !!}"{!! (int) $fuente['id'] === $fuenteId ? ' selected' : '' !!}>
                                    {{ $fuente['nombre'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="campo">
                        <label for="pregunta">¿Qué deseas conocer?</label>
                        <textarea id="pregunta" name="pregunta" minlength="5" maxlength="1000" required>{{ $pregunta }}</textarea>
                    </div>
                    <button id="guardar-pregunta" class="boton" type="submit">{{ $iaDisponible ? 'Consultar datos' : 'Enviar pregunta' }}</button>
                </form>
            @else
                <p class="aviso">Tu empresa necesita una fuente habilitada para registrar preguntas.</p>
            @endif
        </section>
        <section class="tarjeta espacio-superior">
            <h2>Explorar resultados de ejemplo</h2>
            <p>Revisa ejemplos preparados o ejecuta consultas de lectura sobre Tienda Demo.</p>
            <a href="ejemplos.php" class="boton boton-secundario">Abrir ejemplos</a>
        </section>
    </main>
    </div>

    <footer class="pie">
        @include('compartido.pie-marca')
    </footer>
</body>
</html>
