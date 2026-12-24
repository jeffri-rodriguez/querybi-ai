<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $v['titulo'] }} | QueryBI AI</title>
    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/aplicacion.css">
    <link rel="stylesheet" href="../assets/css/administracion.css">
    <script src="../assets/js/principal.js" defer></script>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    @include('compartido.navegacion')
    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <div><span class="rotulo">Administración / fuentes</span><h1>{{ $v['titulo'] }}</h1></div>
            <a href="{!! $v['pantalla'] === 'lista' ? 'configurar-fuente.php' : 'fuentes.php' !!}">
                {!! $v['pantalla'] === 'lista' ? 'Nueva fuente' : 'Volver a fuentes' !!}
            </a>
        </div>
        @if($v['pantalla'] === 'lista')
            <section class="tarjeta">
                <h2>Catálogo de tu empresa</h2>
                <form method="get" action="fuentes.php">
                    <div class="dos-columnas">
                        <div class="campo"><label for="buscar">Nombre, base o servidor</label>
                            <input id="buscar" name="buscar" type="search" maxlength="100" value="{{ $v['buscar'] }}"></div>
                        <div class="campo"><label for="estado">Estado</label>
                            <select id="estado" name="estado">
                                @foreach(['todos' => 'Todas', 'habilitadas' => 'Habilitadas', 'deshabilitadas' => 'Deshabilitadas'] as $valor => $texto)
                                    <option value="{!! $valor !!}"{!! $v['estado'] === $valor ? ' selected' : '' !!}>{!! $texto !!}</option>
                                @endforeach
                            </select></div>
                    </div>
                    <div class="acciones"><button class="boton" type="submit">Filtrar</button><a href="fuentes.php">Limpiar filtros</a></div>
                </form>
                <p>{!! count($v['fuentes']) !!} de {!! $v['total'] !!} fuentes.</p>
                @if(!$v['fuentes'])
                    <p>{!! $v['total'] === 0 ? 'Todavía no hay fuentes registradas para tu empresa.' : 'No hay fuentes que coincidan con los filtros.' !!}</p>
                @else
                    <div class="tabla-contenedor"><table>
                        <caption>Fuentes registradas en MariaDB</caption>
                        <thead><tr><th scope="col">Nombre</th><th scope="col">Motor</th><th scope="col">Base</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
                        <tbody>
                            @foreach($v['fuentes'] as $fuente)
                                <tr><td>{{ $fuente['nombre'] }}</td><td>{{ $fuente['motor'] }}</td><td>{{ $fuente['base'] }}</td>
                                    <td>{{ $fuente['base_reservada'] ? 'Bloqueada' : ($fuente['habilitada'] ? 'Habilitada' : 'Deshabilitada') }}</td>
                                    <td><div class="acciones-tabla">
                                        <a href="detalle-fuente.php?id={!! (int) $fuente['id'] !!}">Ver detalle</a>
                                        <a href="configurar-fuente.php?id={!! (int) $fuente['id'] !!}">Editar</a>
                                    </div></td></tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @endif
            </section>
        @elseif($v['pantalla'] === 'formulario')
            <section class="tarjeta formulario-administracion">
                <h2>Configuración de la fuente</h2>
                <p>Registra el acceso de lectura a una base empresarial. Después de guardar, podrás comprobar la conexión.</p>
                @if($v['error'] !== '')<p class="mensaje error" role="alert">{{ $v['error'] }}</p>@endif
                <form method="post" action="configurar-fuente.php{!! $v['id'] === null ? '' : '?id=' . $v['id'] !!}">
                    @csrf
                    <div class="dos-columnas">
                        @foreach([
                            'nombre' => ['Nombre visible', 80], 'servidor' => ['Servidor', 255],
                            'base' => ['Base de datos', 64], 'usuario' => ['Usuario de conexión', 128]
                        ] as $campo => [$etiqueta, $maximo])
                            <div class="campo"><label for="{!! $campo !!}">{!! $etiqueta !!}</label>
                                <input id="{!! $campo !!}" name="{!! $campo !!}" maxlength="{!! $maximo !!}" required value="{{ (string) $v['datos'][$campo] }}"></div>
                        @endforeach
                        <div class="campo"><label for="motor">Motor</label><select id="motor" name="motor" required>
                            @foreach(['MariaDB', 'MySQL'] as $motor)
                                <option value="{!! $motor !!}"{!! $v['datos']['motor'] === $motor ? ' selected' : '' !!}>{!! $motor !!}</option>
                            @endforeach
                        </select></div>
                        <div class="campo"><label for="puerto">Puerto</label>
                            <input id="puerto" name="puerto" type="number" min="1" max="65535" step="1" required value="{{ (string) $v['datos']['puerto'] }}"></div>
                    </div>
                    <div class="campo">
                        <label for="clave-conexion">Contraseña del usuario de conexión</label>
                        <input id="clave-conexion" name="clave_conexion" type="password" maxlength="1024" autocomplete="new-password">
                        <small class="texto-secundario">
                            @if($v['datos']['credencial_guardada'] || $v['datos']['referencia_credencial'])
                                Deja el campo vacío para conservar las credenciales actuales.
                            @else
                                Se almacenará cifrada. Utiliza una cuenta de base de datos con permisos de lectura.
                            @endif
                        </small>
                    </div>
                    <p><label><input type="checkbox" name="sin_clave" value="1"> La cuenta de conexión tiene una contraseña vacía</label></p>
                    @if($v['datos']['credencial_guardada'] || $v['datos']['referencia_credencial'])
                        <p><label><input type="checkbox" name="retirar_credencial" value="1"> Retirar la credencial de conexión actual</label></p>
                    @endif
                    <div class="campo"><label for="descripcion">Descripción (opcional)</label>
                        <textarea id="descripcion" name="descripcion" maxlength="400">{{ $v['datos']['descripcion'] ?? '' }}</textarea></div>
                    <p><label><input type="checkbox" name="habilitada" value="1"{!! $v['datos']['habilitada'] ? ' checked' : '' !!}> Habilitar fuente en el catálogo</label></p>
                    <p class="texto-secundario">Al modificar el servidor, puerto, base, motor o usuario, debes registrar sus credenciales de nuevo y revisar el esquema.</p>
                    <div class="acciones"><button class="boton" type="submit">Guardar fuente</button><a href="fuentes.php">Cancelar</a></div>
                </form>
            </section>
        @else
            @php
$fuente = $v['datos'];
@endphp
            @if($v['guardada'])<p class="mensaje" role="status">Fuente guardada correctamente en MariaDB.</p>@endif
            <section class="tarjeta">
                <h2>Configuración registrada</h2>
                @if($fuente['base_reservada'])
                    <p class="aviso">Esta base está reservada. Edita la fuente para indicar una base empresarial autorizada.</p>
                @endif
                <dl class="detalle-fuente">
                    @foreach(['motor' => 'Motor', 'servidor' => 'Servidor', 'puerto' => 'Puerto', 'base' => 'Base de datos', 'usuario' => 'Usuario de conexión', 'creacion' => 'Registro', 'actualizacion' => 'Última modificación'] as $campo => $etiqueta)
                        <dt>{!! $etiqueta !!}</dt><dd>{{ (string) $fuente[$campo] }}</dd>
                    @endforeach
                    <dt>Estado</dt><dd>{{ $fuente['base_reservada'] ? 'Bloqueada' : ($fuente['habilitada'] ? 'Habilitada' : 'Deshabilitada') }}</dd>
                    <dt>Credencial de conexión</dt>
                    <dd>
                        @if($v['credencial_disponible'])
                            Configurada
                        @elseif($fuente['credencial_guardada'])
                            Guardada
                        @elseif($fuente['referencia_credencial'])
                            Configuración del servidor pendiente de comprobar
                        @else
                            Sin configurar
                        @endif
                    </dd>
                    <dt>Descripción</dt><dd>{{ $fuente['descripcion'] ?: 'Sin descripción.' }}</dd>
                </dl>
                @if($v['conexion_prueba'])
                    <p class="mensaje {{ $v['conexion_prueba']['ok'] ? '' : 'error' }}" role="{{ $v['conexion_prueba']['ok'] ? 'status' : 'alert' }}">{{ $v['conexion_prueba']['mensaje'] }}</p>
                @endif
                <div class="acciones">
                    <a class="boton" href="configurar-fuente.php?id={!! (int) $fuente['id'] !!}">Editar fuente</a>
                    @if($fuente['habilitada'])
                        <form action="{{ route('administracion.fuentes.probar') }}" method="post" data-procesar="Comprobando conexión…">
                            @csrf
                            <input type="hidden" name="id" value="{{ $fuente['id'] }}">
                            <button class="boton boton-secundario" type="submit">Probar conexión</button>
                        </form>
                    @endif
                </div>
                <p class="texto-secundario">La comprobación abre una conexión de solo lectura y verifica que el servidor responde.</p>
            </section>
            <section class="tarjeta espacio-superior">
                <h2>Tablas registradas del esquema</h2>
                <p><a href="esquema.php?fuente={!! (int) $fuente['id'] !!}">{!! $fuente['habilitada'] ? 'Configurar esquema y permisos' : 'Ver esquema y permisos' !!}</a></p>
                @if(!$v['tablas'])<p>Esta fuente todavía no tiene tablas registradas.</p>
                @else
                    <div class="tabla-contenedor"><table><caption>Metadatos del esquema</caption>
                        <thead><tr><th scope="col">Tabla</th><th scope="col">Campos registrados</th></tr></thead>
                        <tbody>@foreach($v['tablas'] as $tabla)<tr><td>{{ $tabla['nombre_tabla'] }}</td><td>{!! (int) $tabla['campos'] !!}</td></tr>@endforeach</tbody>
                    </table></div>
                @endif
            </section>
        @endif
    </main>
    </div>
    <footer class="pie">@include('compartido.pie-marca')<small>Catálogo persistente de fuentes.</small></footer>
</body>
</html>
