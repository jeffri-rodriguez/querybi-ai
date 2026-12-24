<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de consulta | QueryBI AI</title>
    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/aplicacion.css">
    <link rel="stylesheet" href="../assets/css/consultas.css">
    <script src="../assets/js/principal.js" defer></script>
    @if($resultado !== null && $resultado['filas'])
        <script src="../assets/js/visualizaciones.js" defer></script>
    @endif
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    @include('compartido.navegacion')

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <h1>Detalle de consulta</h1>
            <a href="historial.php">Volver al historial</a>
        </div>
        @if($guardada)
            <p class="mensaje" role="status">
                @if($esIA && $fila['estado'] === 'Completada')
                    Consulta ejecutada. Resultado guardado.
                @elseif($esIA && $fila['estado'] === 'Sin resultados')
                    Consulta ejecutada sin resultados.
                @elseif($esIA && $fila['estado_validacion'] === 'Valida' && $fila['estado'] === 'Pendiente')
                    SQL validado y guardado. Pendiente de ejecución.
                @elseif($esIA && $fila['estado_validacion'] === 'Rechazada')
                    SQL rechazado durante la validación.
                @elseif($esIA && $fila['sql_generado'] !== null && $fila['estado_validacion'] === 'Pendiente')
                    SQL generado y guardado. Pendiente de validación.
                @else
                    {{ $fila['estado'] === 'Pendiente' ? 'Pregunta registrada como pendiente.' : 'Pregunta registrada en tu historial.' }}
                @endif
            </p>
        @endif
        <section class="tarjeta">
            <h2>Pregunta registrada</h2>
            <p id="pregunta-detalle" class="pregunta-registrada">{{ $fila['pregunta_usuario'] }}</p>
            <div class="dos-columnas">
                <div><h3>Fuente</h3><p>{{ $fila['fuente'] }}</p></div>
                <div><h3>Fecha</h3><p>{!! \App\Services\ConsultasService::fecha($fila['fecha_consulta']) !!}</p></div>
                <div><h3>Tipo</h3><p>{{ $esIA ? 'Consulta con IA' : ($esEjecucion ? 'Consulta de lectura' : ($esEjemplo ? 'Ejemplo preparado' : 'Pregunta propia')) }}</p></div>
                <div><h3>Estado</h3><p>{{ \App\Services\ConsultasService::etiquetaEstado($fila) }}</p></div>
                @if($esEjecucion || $esIA)
                    <div><h3>Validación</h3><p>{{ $fila['estado_validacion'] === 'Valida' ? 'Válida' : $fila['estado_validacion'] }}</p></div>
                @endif
                @if($esIA)
                    <div><h3>Estrategia de generación</h3><p>{{ \App\Services\GeminiSqlService::METODOS[$fila['metodo_ia']] ?? $fila['metodo_ia'] }}</p></div>
                @endif
                @if($esIA && $fila['modelo_ia'] !== null)
                    <div><h3>Modelo de IA</h3><p>{{ $fila['modelo_ia'] }}</p></div>
                @endif
                @if($esIA && $fila['duracion_generacion_ms'] !== null)
                    <div><h3>Tiempo de generación</h3><p>{{ (int) $fila['duracion_generacion_ms'] }} ms</p></div>
                @endif
                @if($esEjecucion && $fila['duracion_ms'] !== null)
                    <div><h3>Tiempo de procesamiento</h3><p>{{ (int) $fila['duracion_ms'] }} ms</p></div>
                @endif
            </div>
            @if($fila['mensaje_error'] && ($esEjecucion || $esIA || $fila['estado'] === 'Pendiente'))
                <p class="aviso">{{ $fila['mensaje_error'] }}</p>
            @elseif($esEjemplo && !$esEjecucion)
                <p class="aviso">{!! $ejemploDisponible ? 'Este registro corresponde a un ejemplo preparado con datos ficticios.' : 'El ejemplo asociado a este registro ya no está disponible.' !!}</p>
            @elseif($esIA && $fila['estado_validacion'] === 'Valida' && $fila['estado'] === 'Pendiente')
                <p class="aviso">La consulta superó la validación de lectura y está pendiente de ejecución.</p>
            @elseif($esIA && $fila['estado_validacion'] === 'Pendiente')
                <p class="aviso">La consulta generada está pendiente de validación.</p>
            @elseif($fila['estado'] === 'Pendiente')
                <p class="aviso">Tu pregunta quedó pendiente. Revisa las opciones disponibles desde Consultas.</p>
            @endif
            <div class="acciones">
                @if($esIA && $fila['sql_generado'] !== null && $fila['estado'] === 'Pendiente' && $fila['estado_validacion'] === 'Pendiente')
                    <form action="validar-consulta.php" method="post">
                        @csrf
                        <input type="hidden" name="consulta" value="{{ $id }}">
                        <button class="boton" type="submit">Validar SQL</button>
                    </form>
                @elseif($esIA && $fila['sql_generado'] !== null && $fila['estado'] === 'Pendiente' && $fila['estado_validacion'] === 'Valida')
                    <form action="ejecutar-consulta.php" method="post">
                        @csrf
                        <input type="hidden" name="consulta" value="{{ $id }}">
                        <button class="boton" type="submit">Ejecutar consulta</button>
                    </form>
                @endif
                @if($ejemploDisponible)
                    <a href="ejemplos.php?consulta={!! $id !!}" class="boton">{!! $esEjecucion ? 'Ver ejecución' : 'Ver ejemplo preparado' !!}</a>
                @endif
                <a href="consultas.php" class="boton boton-secundario">Nueva pregunta</a>
            </div>
        </section>
        @if($esIA && $fila['sql_generado'] !== null && $resultado === null)
            <section class="tarjeta espacio-superior">
                <h2>SQL generado por IA</h2>
                <pre class="sql"><code>{{ $fila['sql_generado'] }}</code></pre>
            </section>
        @endif
        @if($resultado !== null)
            <section class="tarjeta espacio-superior">
                <div class="resumen-resultado">
                    <h2>Resultado de la consulta</h2>
                    @if($resultado['filas'])
                        <form action="reportes.php" method="post">
                            @csrf
                            <input type="hidden" name="accion" value="guardar">
                            <input type="hidden" name="consulta" value="{!! $id !!}">
                            <button class="boton boton-secundario" type="submit">Guardar reporte</button>
                        </form>
                    @endif
                </div>
                @if($resultado['filas'])
                    <p class="texto-secundario">{{ count($resultado['filas']) === 1 ? '1 fila guardada.' : count($resultado['filas']) . ' filas guardadas.' }}</p>
                    @if($resultado['truncado'])
                        <p class="aviso">Se muestran las filas guardadas hasta el límite de la consulta.</p>
                    @endif
                    @include('compartido.visualizacion-resultado', ['idVisualizacion' => 'visualizacion-consulta', 'datosVisualizacion' => $resultado])
                    <div class="tabla-contenedor espacio-superior">
                        <table>
                            <caption>Filas guardadas</caption>
                            <thead><tr>
                                @foreach($resultado['columnas'] as $columna)
                                    <th scope="col">{{ (string) $columna }}</th>
                                @endforeach
                            </tr></thead>
                            <tbody>
                                @foreach($resultado['filas'] as $valores)
                                    <tr>
                                        @foreach($valores as $celda)
                                            <td>{{ $celda === null ? 'NULL' : (string) $celda }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p>La consulta se ejecutó y no devolvió filas.</p>
                @endif
                @if($esIA && $fila['sql_generado'] !== null && $fila['sql_ejecutado'] !== $fila['sql_generado'])
                    <details class="espacio-superior">
                        <summary>SQL generado por IA</summary>
                        <pre class="sql"><code>{{ $fila['sql_generado'] }}</code></pre>
                    </details>
                @endif
                @if($fila['sql_generado'] !== null)
                    <details class="espacio-superior">
                        <summary>Ver SQL ejecutado</summary>
                        <pre class="sql"><code>{{ $fila['sql_ejecutado'] ?? $fila['sql_generado'] }}</code></pre>
                    </details>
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
