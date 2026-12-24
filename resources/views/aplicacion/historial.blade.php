<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial | QueryBI AI</title>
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
            <h1>Historial</h1>
            <a href="consultas.php" class="boton">Nueva pregunta</a>
        </div>

        <section class="tarjeta">
            <form action="historial.php" method="get">
                <div class="dos-columnas">
                    <div class="campo">
                        <label for="buscar">Buscar por pregunta</label>
                        <input id="buscar" name="buscar" type="search" maxlength="1000" value="{{ $buscar }}">
                    </div>
                    <div class="campo">
                        <label for="filtro-estado">Estado</label>
                        <select id="filtro-estado" name="estado">
                            @foreach($estados as $opcion)
                                <option value="{{ $opcion }}"{!! $estado === $opcion ? ' selected' : '' !!}>
                                    {{ $opcion }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="acciones">
                    <button class="boton boton-secundario" type="submit">Filtrar</button>
                    <a href="historial.php">Limpiar filtros</a>
                </div>
            </form>

            <p role="status">{!! $total !!} {!! $total === 1 ? 'registro encontrado.' : 'registros encontrados.' !!}</p>
            @include('compartido.tabla-consultas')
            @if($paginas > 1)
                <nav class="acciones espacio-superior" aria-label="Páginas del historial">
                    @if($pagina > 1)
                        <a href="{{ $enlacePagina($pagina - 1) }}">Anterior</a>
                    @endif
                    <span>Página {!! $pagina !!} de {!! $paginas !!}</span>
                    @if($pagina < $paginas)
                        <a href="{{ $enlacePagina($pagina + 1) }}">Siguiente</a>
                    @endif
                </nav>
            @endif
        </section>
    </main>
    </div>

    <footer class="pie">
        @include('compartido.pie-marca')
    </footer>
</body>
</html>
