<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="QueryBI AI: prototipo académico de consulta y análisis de datos empresariales.">
        <title>Ejemplos | QueryBI AI</title>
        <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
        <link rel="stylesheet" href="../assets/css/estilos.css">
        <link rel="stylesheet" href="../assets/css/aplicacion.css">
        <link rel="stylesheet" href="../assets/css/consultas.css">
        <script src="../assets/js/principal.js" defer></script>
        <script src="../assets/js/graficos.js" defer></script>
        <script src="../assets/js/ejemplos.js" defer></script>
    </head>
    <body>
        <noscript>
            <p class="aviso">Activa JavaScript para ver las tablas y gráficos de ejemplo.</p>
        </noscript>
        <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
        @include('compartido.navegacion')
        <script>
            window.QBI_EJEMPLO = {!! json_encode($datosEjemplo,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
        </script>
            <main id="contenido" class="contenido-app">
                <span class="rotulo">Demostración / Tienda Demo</span>
                <a href="consultas.php">
                    Registrar una pregunta propia
                </a>
                <div class="cabecera-seccion">
                    <div>
                        <h1>Consultas de Tienda Demo</h1>
                        <p class="texto-secundario">Elige un escenario predefinido con datos sintéticos.</p>
                    </div>
                </div>
                <section class="tarjeta">
                    <h2>Pregunta del ejemplo</h2>
                    @if($error !== '')
                        <p class="mensaje error" role="alert">{{ $error }}</p>
                    @endif
                    @if($fuenteDemo && $fuenteDemo['habilitada'])
                        <form id="form-consulta" action="ejemplos.php" method="post">
                            @csrf
                            <div class="campo">
                                <label for="ejemplo">Ejemplo de {{ $fuenteDemo['nombre'] }}</label>
                                <select id="ejemplo" name="ejemplo" required>
                                    @foreach($ejemplos as $id => $ejemplo)
                                        <option value="{{ $id }}"{!! $id === $clave ? ' selected' : '' !!}>{{ $ejemplo['nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="campo">
                                <label for="pregunta">Pregunta del ejemplo</label>
                                <textarea id="pregunta" readonly>{{ $ejemplos[$clave]['pregunta'] }}</textarea>
                            </div>
                            <div class="acciones">
                                @if($lecturaDisponible)
                                    <button class="boton" type="submit" name="accion" value="ejecutar">Ejecutar en Tienda Demo</button>
                                @endif
                                <button id="boton-consultar" class="boton boton-secundario" type="submit" name="accion" value="preparado">Ver ejemplo preparado</button>
                            </div>
                        </form>
                        @if(!$lecturaDisponible)
                            <p class="texto-secundario">La ejecución estará disponible al configurar la conexión de lectura del servidor.</p>
                        @endif
                    @else
                        <p class="aviso">Tienda Demo no está habilitada para tu empresa.</p>
                    @endif
                    @if($registro)
                        <p><a href="detalle-consulta.php?consulta={!! (int) $registro['id'] !!}">Ver registro en el historial</a></p>
                        @if($registro['mensaje_error'])
                            <p class="mensaje error" role="alert">{{ $registro['mensaje_error'] }}</p>
                        @endif
                    @endif
                    <p id="estado-consulta" class="mensaje" role="status" hidden></p>
                </section>
                <section id="resultados" class="tarjeta espacio-superior" hidden>
                    <div class="resumen-resultado">
                        <div>
                            <span class="rotulo">Resultado / datos ficticios</span>
                            <h2 id="titulo-resultado"></h2>
                            <p id="total-resultado" class="importe"></p>
                        </div>
                        @if($registro && !empty($resultado['filas']))
                            <form action="reportes.php" method="post">
                                @csrf
                                <input type="hidden" name="accion" value="guardar">
                                <input type="hidden" name="consulta" value="{!! (int) $registro['id'] !!}">
                                <button id="guardar-reporte" class="boton boton-secundario" type="submit">Guardar reporte</button>
                            </form>
                        @endif
                    </div>
                    <div class="opciones-resultado" role="tablist" aria-label="Presentación del resultado">
                        <button id="tab-tabla" role="tab" aria-selected="true" aria-controls="tabla" type="button">Tabla</button>
                        <button id="tab-grafico" role="tab" aria-selected="false" aria-controls="grafico" tabindex="-1" type="button">Gráfico</button>
                        <button id="tab-sql" role="tab" aria-selected="false" aria-controls="sql" tabindex="-1" type="button">SQL</button>
                    </div>
                    <section id="tabla" role="tabpanel" aria-labelledby="tab-tabla"></section>
                    <section id="grafico" class="grafico" role="tabpanel" aria-labelledby="tab-grafico" hidden></section>
                    <section id="sql" role="tabpanel" aria-labelledby="tab-sql" hidden>
                        <pre class="sql">
                            <code id="codigo-sql"></code>
                        </pre>
                        <p id="tipo-sql"></p>
                        <button id="copiar-sql" class="boton boton-secundario" type="button">Copiar SQL</button>
                    </section>
                    <p id="mensaje-sql" class="mensaje" role="status" hidden></p>
                </section>
            </main>
        </div>
        <footer class="pie">
            @include('compartido.pie-marca')
        </footer>
    </body>
</html>
