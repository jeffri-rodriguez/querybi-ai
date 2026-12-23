<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes | QueryBI AI</title>
    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/aplicacion.css">
    <link rel="stylesheet" href="../assets/css/consultas.css">
    <script src="../assets/js/principal.js" defer></script>
    @if($modo === 'ver' && $reporte && $unidad !== null)
        <script src="../assets/js/graficos.js" defer></script>
        <script src="../assets/js/reportes.js" defer></script>
    @endif
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    @include('compartido.navegacion')

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <h1>{!! match ($modo) {
                'editar' => 'Editar reporte', 'confirmar' => 'Eliminar reporte', default => 'Reportes'
            } !!}</h1>
            <a href="ejemplos.php">Explorar consultas de Tienda Demo</a>
        </div>

        @if($mensaje !== '')
            <p class="mensaje" role="status">{{ $mensaje }}</p>
        @endif

        @if($modo === 'editar')
            <section class="tarjeta">
                @if($errorFormulario !== '')
                    <p class="mensaje error" role="alert">{{ $errorFormulario }}</p>
                @endif
                <form action="reportes.php" method="post">
                    @csrf
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="reporte" value="{!! $idReporte !!}">
                    <div class="campo">
                        <label for="titulo-reporte">Título</label>
                        <input id="titulo-reporte" name="titulo" minlength="2" maxlength="150" required
                               value="{{ $reporte['titulo'] }}">
                    </div>
                    <div class="campo">
                        <label for="descripcion-reporte">Descripción (opcional)</label>
                        <textarea id="descripcion-reporte" name="descripcion">{{ $reporte['descripcion'] ?? '' }}</textarea>
                    </div>
                    <div class="acciones">
                        <button class="boton" type="submit">Guardar cambios</button>
                        <a href="reportes.php?reporte={!! $idReporte !!}">Cancelar</a>
                    </div>
                </form>
            </section>
        @elseif($modo === 'confirmar')
            <section class="tarjeta">
                <p class="pregunta-registrada">Se eliminará <strong>{{ $reporte['titulo'] }}</strong>. La consulta y sus filas guardadas seguirán disponibles.</p>
                <form action="reportes.php" method="post" class="acciones">
                    @csrf
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="reporte" value="{!! $idReporte !!}">
                    <button class="boton" type="submit">Eliminar reporte</button>
                    <a href="reportes.php?reporte={!! $idReporte !!}">Cancelar</a>
                </form>
            </section>
        @elseif(!$listado)
            <p>Todavía no tienes reportes. Abre un resultado de Tienda Demo para guardar el primero.</p>
        @else
            <section class="tarjeta">
                <div class="tabla-contenedor">
                    <table>
                        <caption>Reportes guardados</caption>
                        <thead><tr><th scope="col">Reporte</th><th scope="col">Fuente</th><th scope="col">Fecha</th></tr></thead>
                        <tbody>
                            @foreach($listado as $item)
                                <tr>
                                    <td><a href="reportes.php?reporte={!! (int) $item['id'] !!}"{!! (int) $item['id'] === $idReporte ? ' aria-current="true"' : '' !!}>
                                        {{ $item['titulo'] }}
                                    </a></td>
                                    <td>{{ $item['fuente'] }}</td>
                                    <td>{!! \App\Services\ConsultasService::fecha($item['creacion']) !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="tarjeta espacio-superior" id="vista-previa">
                <h2 id="titulo-reporte" class="pregunta-registrada">{{ $reporte['titulo'] }}</h2>
                @if($reporte['descripcion'] !== null)
                    <p class="pregunta-registrada">{{ $reporte['descripcion'] }}</p>
                @endif
                <p class="texto-secundario">
                    {!! $reporte['estado_validacion'] === 'No aplica' ? 'Ejemplo preparado' : 'Resultado de lectura' !!}
                    · {{ $reporte['fuente'] }}
                </p>
                @if($reporte['truncado'])
                    <p class="aviso">El reporte incluye las filas guardadas hasta el límite de la consulta.</p>
                @endif
                <div class="acciones">
                    <a id="descargar-reporte" href="reportes.php?descargar={!! $idReporte !!}" class="boton">Descargar CSV</a>
                    <a href="reportes.php?accion=editar&amp;reporte={!! $idReporte !!}">Editar</a>
                    <a href="reportes.php?accion=confirmar&amp;reporte={!! $idReporte !!}">Eliminar</a>
                    <a href="detalle-consulta.php?consulta={!! (int) $reporte['consulta_id'] !!}">Ver consulta</a>
                </div>
                <div class="tabla-contenedor espacio-superior" id="tabla-reporte">
                    <table>
                        <caption>Filas guardadas</caption>
                        <thead><tr>
                            @foreach($reporte['columnas'] as $columna)
                                <th scope="col">{{ (string) $columna }}</th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                            @foreach($reporte['filas'] as $fila)
                                <tr>
                                    @foreach($fila as $celda)
                                        <td>{{ $celda === null ? 'NULL' : (string) $celda }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($unidad !== null)
                    <div id="grafico-reporte" class="grafico"></div>
                    <script>
                        window.QBI_REPORTE = {!! json_encode(['filas' => $reporte['filas'], 'unidad' => $unidad],
                            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
                    </script>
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
