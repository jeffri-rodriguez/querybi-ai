<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluación de IA | QueryBI AI</title>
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
        <div class="cabecera-seccion"><h1>Evaluación de IA</h1></div>
        <p>Compara las estrategias de generación SQL con casos de referencia sobre los datos sintéticos de Tienda Demo.</p>
        @if(session('evaluacion_mensaje'))
            <p class="mensaje" role="status">{{ session('evaluacion_mensaje') }}</p>
        @endif
        <section class="tarjeta">
            <h2>Nueva prueba</h2>
            <p class="texto-secundario">Modelo configurado: {{ $modelo }} · Temperatura: 0</p>
            @if(!$fuenteDisponible)
                <p class="aviso">La evaluación requiere la fuente sintética Tienda Demo habilitada con su lector de demostración.</p>
            @elseif(!$iaDisponible)
                <p class="aviso">Configura Gemini para iniciar nuevas pruebas. Puedes consultar las evaluaciones registradas.</p>
            @else
                <form method="post" action="{{ route('administracion.evaluacion') }}" data-procesar="Evaluando estrategia…">
                    @csrf
                    <div class="campo">
                        <label for="caso-prueba">Caso de prueba</label>
                        <select id="caso-prueba" name="caso" required>
                            @foreach($casos as $clave => $prueba)
                                <option value="{{ $clave }}" @selected($clave === ($detalle?->caso_clave ?? $caso))>{{ $prueba['pregunta'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="campo">
                        <label for="metodo-prueba">Estrategia</label>
                        <select id="metodo-prueba" name="metodo" required>
                            @foreach($metodos as $clave => $nombre)
                                <option value="{{ $clave }}" @selected($clave === ($detalle?->metodo ?? 'contexto_esquema'))>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="texto-secundario">Zero-shot utiliza la pregunta y el motor. Few-shot añade tres ejemplos de un catálogo ficticio. Contexto de esquema incorpora el catálogo autorizado.</p>
                    <button class="boton" type="submit">Ejecutar prueba</button>
                </form>
            @endif
        </section>

        <section class="tarjeta espacio-superior">
            <h2>Comparación de estrategias</h2>
            <form method="get" action="{{ route('administracion.evaluacion') }}">
                <div class="campo">
                    <label for="filtro-caso">Filtrar por caso</label>
                    <select id="filtro-caso" name="caso">
                        <option value="">Todos los casos</option>
                        @foreach($casos as $clave => $prueba)
                            <option value="{{ $clave }}" @selected($clave === $caso)>{{ $prueba['pregunta'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="boton boton-secundario" type="submit">Aplicar filtro</button>
            </form>
            <p class="texto-secundario espacio-superior">Validez mide la autorización y preparación del SQL. Exactitud compara las filas con la referencia, por posición de columna, respetando duplicados y el orden cuando se solicita. Los fallos de disponibilidad se conservan como no evaluables. Compara métodos con los mismos casos y versiones.</p>
            @if($resumen)
                <div class="tabla-contenedor">
                    <table>
                        <caption>Métricas por método y versión</caption>
                        <thead><tr><th scope="col">Estrategia</th><th scope="col">Modelo / versión</th><th scope="col">Pruebas / casos</th><th scope="col">SQL válido</th><th scope="col">Exactitud</th><th scope="col">Generación media</th><th scope="col">Ejecución media</th></tr></thead>
                        <tbody>
                            @foreach($resumen as $item)
                                <tr>
                                    <td>{{ $metodos[$item['metodo']] ?? $item['metodo'] }}</td>
                                    <td>{{ $item['modelo'] }}<br><small>Prompt {{ $item['version_prompt'] }} · Casos {{ substr($item['version_casos'], 0, 8) }}</small></td>
                                    <td>{{ $item['intentos'] }} / {{ $item['casos'] }}</td>
                                    <td>{{ $item['evaluables_sql'] ? number_format(100 * $item['validos'] / $item['evaluables_sql'], 1) . '%' : '—' }}<br><small>{{ (int) $item['validos'] }}/{{ $item['evaluables_sql'] }} evaluables</small></td>
                                    <td>{{ $item['evaluables_exactitud'] ? number_format(100 * $item['aciertos'] / $item['evaluables_exactitud'], 1) . '%' : '—' }}<br><small>{{ (int) $item['aciertos'] }}/{{ $item['evaluables_exactitud'] }} evaluables</small></td>
                                    <td>{{ $item['promedio_generacion'] !== null ? number_format($item['promedio_generacion'], 0) . ' ms' : '—' }}</td>
                                    <td>{{ $item['promedio_ejecucion'] !== null ? number_format($item['promedio_ejecucion'], 0) . ' ms' : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p>No hay evaluaciones registradas para este filtro.</p>
            @endif
        </section>

        @if($listado->count())
            <section class="tarjeta espacio-superior">
                <h2>Historial de pruebas</h2>
                <div class="tabla-contenedor">
                    <table>
                        <thead><tr><th scope="col">Caso</th><th scope="col">Estrategia</th><th scope="col">SQL válido</th><th scope="col">Exactitud</th><th scope="col">Generación / ejecución</th><th scope="col">Fecha</th></tr></thead>
                        <tbody>
                            @foreach($listado as $item)
                                <tr>
                                    <td><a href="{{ route('administracion.evaluacion', ['caso' => $caso, 'evaluacion' => $item->id]) }}#detalle-evaluacion">{{ $casos[$item->caso_clave]['pregunta'] ?? $item->caso_clave }}</a></td>
                                    <td>{{ $metodos[$item->metodo] ?? $item->metodo }}</td>
                                    <td>{{ $item->sql_valido === null ? 'No evaluable' : ($item->sql_valido ? 'Sí' : 'No') }}</td>
                                    <td>{{ $item->exactitud === null ? 'No evaluable' : ($item->exactitud ? 'Sí' : 'No') }}</td>
                                    <td>{{ $item->generacion_ms !== null ? $item->generacion_ms . ' ms' : '—' }} / {{ $item->ejecucion_ms !== null ? $item->ejecucion_ms . ' ms' : '—' }}</td>
                                    <td>{{ \App\Services\ConsultasService::fecha($item->creacion) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="acciones espacio-superior">
                    @if($listado->previousPageUrl()) <a href="{{ $listado->previousPageUrl() }}">Anterior</a> @endif
                    <span>Página {{ $listado->currentPage() }} de {{ $listado->lastPage() }}</span>
                    @if($listado->nextPageUrl()) <a href="{{ $listado->nextPageUrl() }}">Siguiente</a> @endif
                </div>
            </section>
        @endif

        @if($detalle)
            @php($traza = $detalle->traza)
            <section class="tarjeta espacio-superior" id="detalle-evaluacion">
                <h2>Detalle de la prueba #{{ $detalle->id }}</h2>
                <p>{{ $traza['caso']['pregunta'] }}</p>
                <p>{{ $metodos[$detalle->metodo] ?? $detalle->metodo }} · {{ $detalle->modelo }} · {{ $traza['respuesta']['estado'] }}</p>
                @if($traza['respuesta']['mensaje']) <p class="aviso">{{ $traza['respuesta']['mensaje'] }}</p> @endif
                <div class="acciones">
                    <a class="boton boton-secundario" href="{{ route('administracion.evaluacion', ['descargar' => $detalle->id]) }}">Descargar traza JSON</a>
                </div>
                <div class="dos-columnas espacio-superior">
                    <div>
                        <h3>SQL de referencia</h3>
                        <pre class="sql">{{ $traza['caso']['sql'] }}</pre>
                        <h3>Resultado esperado</h3>
                        <pre class="sql">{{ json_encode($traza['referencia']['resultado'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                    <div>
                        <h3>SQL generado</h3>
                        <pre class="sql">{{ $traza['respuesta']['sql_generado'] ?? 'Sin SQL candidato' }}</pre>
                        <h3>Resultado obtenido</h3>
                        <pre class="sql">{{ $traza['respuesta']['resultado'] !== null ? json_encode($traza['respuesta']['resultado'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : 'Sin resultado disponible' }}</pre>
                    </div>
                </div>
                <details class="espacio-superior">
                    <summary>Solicitud y configuración de Gemini</summary>
                    <pre class="sql">{{ json_encode($traza['solicitud'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </details>
            </section>
        @endif
    </main>
</div>
<footer class="pie">@include('compartido.pie-marca')</footer>
</body>
</html>
