<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Esquema y permisos | QueryBI AI</title>
    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/aplicacion.css">
    <link rel="stylesheet" href="../assets/css/administracion.css">
    <script src="../assets/js/principal.js" defer></script>
    <script src="../assets/js/esquema.js" defer></script>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    @include('compartido.navegacion')

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <h1>Esquema y permisos</h1>
            <a href="fuentes.php">Volver a fuentes</a>
        </div>

        @if($vista['fuentes'])
            <form action="esquema.php" method="get" class="tarjeta">
                <div class="campo">
                    <label for="fuente-esquema">Fuente de datos</label>
                    <select id="fuente-esquema" name="fuente" required>
                        @foreach($vista['fuentes'] as $opcion)
                            <option value="{!! (int) $opcion['id'] !!}"{!! (int) $opcion['id'] === (int) ($fuente['id'] ?? 0) ? ' selected' : '' !!}>
                                {{ $opcion['nombre'] }}{!! $opcion['habilitada'] ? '' : ' (deshabilitada)' !!}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button class="boton boton-secundario" type="submit">Ver esquema</button>
            </form>
        @else
            <p>No hay fuentes registradas para tu empresa. <a href="configurar-fuente.php">Registrar una fuente</a></p>
        @endif

        @if($vista['error'] !== '')
            <p class="mensaje error" role="alert">{{ $vista['error'] }}</p>
        @elseif($vista['guardado'])
            <p class="mensaje" role="status">Permisos guardados para esta fuente.</p>
        @elseif($vista['catalogo_guardado'])
            <p class="mensaje" role="status">Catálogo actualizado para esta fuente.</p>
        @endif

        @if($fuente)
            <section class="espacio-superior">
                <h2>{{ $fuente['nombre'] }}</h2>
                @if($editable)
                    @php
$catalogo = 'catalogo-esquema.php?fuente=' . (int) $fuente['id'];
                    $cantidadCampos = array_sum(array_map(static fn(array $tabla): int => count($tabla['columnas']), $vista['esquema']['tablas']));
@endphp
                    <div class="acciones">
                        <a class="boton boton-secundario" href="{!! $catalogo !!}&amp;tipo=tabla">Registrar tabla</a>
                        @if($vista['esquema']['tablas'])
                            <a class="boton boton-secundario" href="{!! $catalogo !!}&amp;tipo=campo">Registrar campo</a>
                        @endif
                        @if($cantidadCampos >= 2)
                            <a class="boton boton-secundario" href="{!! $catalogo !!}&amp;tipo=relacion">Registrar relación</a>
                        @endif
                    </div>
                @else
                    @if($fuente['base_reservada'])
                        <p class="aviso">La base está reservada. <a href="configurar-fuente.php?id={!! (int) $fuente['id'] !!}">Edita la fuente</a> para seleccionar una base empresarial.</p>
                    @else
                        <p class="aviso">La fuente está deshabilitada. <a href="configurar-fuente.php?id={!! (int) $fuente['id'] !!}">Habilita la fuente</a> para editar su catálogo y sus permisos.</p>
                    @endif
                @endif

                @if(!$vista['esquema']['tablas'])
                    <p class="espacio-superior">Esta fuente todavía no tiene un esquema registrado.</p>
                @else
                    @php
$autorizado = $vista['autorizado'];
@endphp
                    <p class="texto-secundario">
                        Deshabilitar una tabla conserva la selección de sus campos. Para autorizar una relación,
                        deben estar habilitados la relación y todos sus campos.
                    </p>
                    @if($editable)
                        <noscript><p class="aviso">Activa JavaScript para guardar los permisos del esquema.</p></noscript>
                    @endif
                    <form id="permisos-esquema" method="post" action="esquema.php?fuente={!! (int) $fuente['id'] !!}">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $vista['revision'] }}">
                        <input type="hidden" name="seleccion" value="">
                        <div class="dos-columnas">
                            @foreach($vista['esquema']['tablas'] as $tablaId => $tabla)
                                <fieldset class="tarjeta esquema-tabla"{!! $editable ? '' : ' disabled' !!}>
                                    <legend>{{ $tabla['nombre'] }}</legend>
                                    @if($editable)
                                        <p class="acciones-tabla"><a href="{!! $catalogo !!}&amp;tipo=tabla&amp;id={!! $tablaId !!}">Editar tabla</a></p>
                                    @endif
                                    @if($tabla['descripcion'] !== '')
                                        <p class="texto-secundario">{{ $tabla['descripcion'] }}</p>
                                    @endif
                                    <label>
                                        <input type="checkbox" data-permiso="tablas" value="{!! $tablaId !!}"{!! $tabla['habilitada'] ? ' checked' : '' !!}>
                                        Habilitar tabla
                                    </label>

                                    @if($tabla['columnas'])
                                        <ul class="lista-permisos">
                                            @foreach($tabla['columnas'] as $columnaId => $columna)
                                                <li>
                                                    <label>
                                                        <input type="checkbox" data-permiso="columnas" data-tabla="{!! $tablaId !!}"
                                                               value="{!! $columnaId !!}"{!! $columna['habilitada'] ? ' checked' : '' !!}{!! $tabla['habilitada'] ? '' : ' disabled' !!}>
                                                        {{ $columna['nombre'] }} <small>{{ $columna['tipo'] }}</small>
                                                    </label>
                                                    @if($columna['descripcion'] !== '')
                                                        <small class="descripcion-campo">{{ $columna['descripcion'] }}</small>
                                                    @endif
                                                    @if($editable)
                                                        <small class="descripcion-campo"><a href="{!! $catalogo !!}&amp;tipo=campo&amp;id={!! $columnaId !!}" aria-label="Editar campo {{ $columna['nombre'] }}">Editar campo</a></small>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p>Sin campos registrados.</p>
                                    @endif
                                </fieldset>
                            @endforeach
                        </div>

                        <fieldset class="tarjeta esquema-tabla espacio-superior"{!! $editable ? '' : ' disabled' !!}>
                            <legend>Relaciones</legend>
                            @if(!$vista['esquema']['relaciones'])
                                <p>Sin relaciones registradas.</p>
                            @else
                                <ul class="lista-permisos">
                                    @foreach($vista['esquema']['relaciones'] as $relacionId => $relacion)
                                        @php
$extremos = [];
                                        foreach ($relacion['partes'] as $parte) {
                                            $extremos[] = $parte['referencia_id'];
                                            $extremos[] = $parte['foranea_id'];
                                        }
@endphp
                                        <li>
                                            <label>
                                                <input type="checkbox" data-permiso="relaciones" value="{!! $relacionId !!}"
                                                       data-extremos="{{ implode(' ', $extremos) }}"{!! $relacion['habilitada'] ? ' checked' : '' !!}>
                                                {{ $relacion['nombre'] }} <small>{{ $relacion['cardinalidad'] }}</small>
                                            </label>
                                            <small id="relacion-estado-{!! $relacionId !!}">{!! isset($autorizado['relaciones'][$relacionId]) ? 'Autorizada' : 'Sin autorización' !!}</small>
                                            @if($editable)
                                                <small class="descripcion-campo"><a href="{!! $catalogo !!}&amp;tipo=relacion&amp;id={!! $relacionId !!}" aria-label="Editar relación {{ $relacion['nombre'] }}">Editar relación</a></small>
                                            @endif
                                            <ul class="lista-relaciones">
                                                @foreach($relacion['partes'] as $parte)
                                                    <li>{{ $parte['referencia'] }} → {{ $parte['foranea'] }}</li>
                                                @endforeach
                                            </ul>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </fieldset>

                        <p id="resumen-esquema" role="status">
                            {!! count($autorizado['tablas']) !!} tablas, {!! count($autorizado['columnas']) !!} campos y
                            {!! count($autorizado['relaciones']) !!} relaciones autorizados.
                        </p>
                        @if($editable)
                            <div class="acciones">
                                <button id="esquema-guardar" class="boton" type="submit" disabled>Guardar permisos</button>
                                <button id="esquema-descartar" class="boton boton-secundario" type="button" disabled>Descartar cambios</button>
                            </div>
                        @endif
                    </form>
                @endif
            </section>
        @endif
    </main>
    </div>

    <footer class="pie">
        @include('compartido.pie-marca')
    </footer>
</body>
</html>
