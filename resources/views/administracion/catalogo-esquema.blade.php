<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo }} | QueryBI AI</title>
    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/aplicacion.css">
    <link rel="stylesheet" href="../assets/css/administracion.css">
    <script src="../assets/js/principal.js" defer></script>
    @if($tipo === 'relacion')
        <script src="../assets/js/catalogo-esquema.js" defer></script>
    @endif
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    @include('compartido.navegacion')

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <h1>{{ $titulo }}</h1>
            <a href="{{ $volver }}">Volver al esquema</a>
        </div>
        <p class="texto-secundario">Fuente de datos <strong>{{ $fuente['nombre'] }}</strong></p>
        @if($vista['error'] !== '')
            <p class="mensaje error" role="alert">{{ $vista['error'] }}</p>
        @endif

        <form method="post" action="{{ $accion }}" class="tarjeta formulario-administracion espacio-superior">
            @csrf
            <input type="hidden" name="revision" value="{{ $vista['revision'] }}">
            @if($tipo === 'campo')
                @if($id === null)
                    <div class="campo">
                        <label for="tabla-catalogo">Tabla</label>
                        <select id="tabla-catalogo" name="tabla_id" required>
                            <option value="">Selecciona una tabla</option>
                            @foreach($vista['tablas'] as $tablaId => $tabla)
                                <option value="{!! $tablaId !!}"{!! (string) $tablaId === $datos['tabla_id'] ? ' selected' : '' !!}>{{ $tabla['nombre'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <p>Tabla <strong>{{ $vista['registro']['tabla'] }}</strong></p>
                @endif
            @endif

            <div class="campo">
                <label for="nombre-catalogo">Nombre de {!! $nombreTipo !!}</label>
                <input id="nombre-catalogo" name="nombre" maxlength="64" value="{{ $datos['nombre'] }}" required>
            </div>
            @if($tipo === 'campo')
                <div class="campo">
                    <label for="tipo-catalogo">Tipo de dato</label>
                    <input id="tipo-catalogo" name="tipo" maxlength="100" value="{{ $datos['tipo'] }}" placeholder="VARCHAR(100)" required>
                </div>
                <div class="campo">
                    <label><input type="checkbox" name="permite_nulos" value="1"{!! $datos['permite_nulos'] ? ' checked' : '' !!}> Permite valores nulos</label>
                    <label><input type="checkbox" name="es_clave_primaria" value="1"{!! $datos['es_clave_primaria'] ? ' checked' : '' !!}> Es clave primaria</label>
                </div>
            @endif

            @if($tipo === 'relacion')
                <div class="campo">
                    <label for="cardinalidad-catalogo">Cardinalidad</label>
                    <select id="cardinalidad-catalogo" name="cardinalidad" required>
                        <option value="1:N"{!! $datos['cardinalidad'] === '1:N' ? ' selected' : '' !!}>Uno a muchos (1:N)</option>
                        <option value="1:1"{!! $datos['cardinalidad'] === '1:1' ? ' selected' : '' !!}>Uno a uno (1:1)</option>
                    </select>
                </div>
                <p class="texto-secundario">Selecciona el campo referenciado y su clave foránea. Si la relación es compuesta, agrega un par por cada campo en el orden de la clave.</p>
                <div id="pares-catalogo">
                    @for($i = 0, $cantidad = max(1, count($datos['referencias']), count($datos['foraneas'])); $i < $cantidad; $i++)
                        <fieldset class="tarjeta esquema-tabla espacio-superior" data-par>
                            <legend>Par de campos {!! $i + 1 !!}</legend>
                            <div class="dos-columnas">
                                @foreach(['referencias' => 'Campo referenciado', 'foraneas' => 'Campo foráneo'] as $grupo => $etiqueta)
                                    @php
$seleccion = \App\Services\CatalogoService::id($datos[$grupo][$i] ?? null);
@endphp
                                    <div class="campo">
                                        <label>{!! $etiqueta !!}
                                            <select name="{!! $grupo !!}[]" required>
                                                <option value="">Selecciona un campo</option>
                                                @foreach($vista['tablas'] as $tabla)
                                                    @php
if (!$tabla['columnas']) continue;
@endphp
                                                    <optgroup label="{{ $tabla['nombre'] }}">
                                                        @foreach($tabla['columnas'] as $campoId => $campo)
                                                            <option value="{!! $campoId !!}"{!! $campoId === $seleccion ? ' selected' : '' !!}>{{ $campo['nombre'] }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="boton boton-secundario" data-quitar-par hidden>Quitar par</button>
                        </fieldset>
                    @endfor
                </div>
                <button id="agregar-par" type="button" class="boton boton-secundario espacio-superior" hidden>Agregar par</button>
            @else
                <div class="campo">
                    <label for="descripcion-catalogo">Descripción (opcional)</label>
                    <textarea id="descripcion-catalogo" name="descripcion" maxlength="400">{{ $datos['descripcion'] }}</textarea>
                </div>
            @endif
            @if($id === null)
                <p class="texto-secundario">Al guardar, el registro queda disponible en el esquema. Autorízalo desde los permisos de la fuente.</p>
            @endif
            <div class="acciones">
                <button class="boton" type="submit">Guardar {!! $nombreTipo !!}</button>
                <a href="{{ $volver }}">Cancelar</a>
            </div>
        </form>
    </main>
    </div>
    <footer class="pie">
        @include('compartido.pie-marca')
    </footer>
</body>
</html>
