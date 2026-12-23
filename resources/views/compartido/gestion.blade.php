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
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    @include('compartido.navegacion')

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <div>
                <span class="rotulo">Gestión administrativa</span>
                <h1>{{ $titulo }}</h1>
                @if($tipoGestion === 'usuarios')
                    <p class="texto-secundario">{{ \App\Support\Vista::cuenta()['empresa_nombre'] }}</p>
                @endif
            </div>
            @if($accion === 'lista')
                <a class="boton" href="{{ $base . '?accion=nuevo' }}">
                    Registrar {{ $entidad }}
                </a>
            @else
                <a href="{{ $base }}">Volver al listado</a>
            @endif
        </div>

        @if($accion === 'lista')
            <section class="tarjeta" aria-label="Listado de registros">
                <form method="get" action="{{ $base }}">
                    <div class="dos-columnas">
                        <div class="campo">
                            <label for="buscar-registro">Buscar por nombre, correo{!! $esEmpresa ? ' o RUC' : '' !!}</label>
                            <input id="buscar-registro" name="buscar" type="search" maxlength="100"
                                   value="{{ $vista['buscar'] }}">
                        </div>
                        <div class="campo">
                            <label for="filtro-activo">Estado</label>
                            <select id="filtro-activo" name="estado">
                                @foreach(['todos' => 'Todos', 'activos' => 'Activos', 'inactivos' => 'Inactivos'] as $valor => $texto)
                                    <option value="{!! $valor !!}"{!! $valor === $vista['estado'] ? ' selected' : '' !!}>{!! $texto !!}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="acciones">
                        <button class="boton boton-secundario" type="submit">Filtrar</button>
                        <a href="{{ $base }}">Limpiar filtros</a>
                    </div>
                </form>
                @if(!$vista['registros'])
                    <p>No hay registros que coincidan con este listado.</p>
                @else
                    <div class="tabla-contenedor espacio-superior">
                        <table>
                            <caption>{{ $tituloGestion }} ({!! count($vista['registros']) !!})</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Nombre</th>
                                    <th scope="col">{!! $esEmpresa ? 'Correo de contacto' : 'Correo' !!}</th>
                                    @if($esEmpresa || $esAdministrador)
                                        <th scope="col">{!! $esEmpresa ? 'RUC' : 'Empresa' !!}</th>
                                    @endif
                                    <th scope="col">Estado</th>
                                    <th scope="col">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($vista['registros'] as $fila)
                                    @php
$urlDetalle = $base . '?accion=detalle&id=' . (int) $fila['id'];
@endphp
                                    <tr>
                                        <td>{{ $fila['nombre'] }}</td>
                                        <td>{{ $fila['correo'] }}</td>
                                        @if($esEmpresa || $esAdministrador)
                                            <td>{{ (string) ($esEmpresa ? $fila['ruc'] : $fila['empresa']) }}</td>
                                        @endif
                                        <td><span class="{!! $fila['activo'] ? 'estado-activo' : 'estado-inactivo' !!}">{!! $fila['activo'] ? 'Activo' : 'Inactivo' !!}</span></td>
                                        <td>
                                            <div class="acciones-tabla">
                                                <a href="{{ $urlDetalle }}">Ver detalle</a>
                                                <a href="{{ $base . '?accion=editar&id=' . (int) $fila['id'] }}">Editar</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @elseif($accion === 'detalle')
            @php
$datos = $vista['datos'];
@endphp
            @if($vista['guardado'])
                <p class="mensaje" role="status">Registro guardado correctamente.</p>
            @endif
            <section class="tarjeta">
                <h2>{{ $datos['nombre'] }}</h2>
                <dl class="detalle-fuente">
                    <dt>{!! $esEmpresa ? 'Correo de contacto' : 'Correo' !!}</dt>
                    <dd>{{ $datos['correo'] }}</dd>
                    @if($esEmpresa)
                        <dt>RUC</dt><dd>{{ (string) $datos['ruc'] }}</dd>
                    @else
                        <dt>Rol</dt><dd>{!! $esAdministrador ? 'Administrador' : 'Usuario' !!}</dd>
                        <dt>Empresa</dt><dd>{{ $datos['empresa'] }}</dd>
                        <dt>Estado de la empresa</dt><dd>{{ $datos['estado_empresa'] }}</dd>
                    @endif
                    <dt>Estado del registro</dt><dd>{!! $datos['activo'] ? 'Activo' : 'Inactivo' !!}</dd>
                </dl>
                <a class="boton" href="{{ $base . '?accion=editar&id=' . (int) $datos['id'] }}">Editar</a>
            </section>
        @else
            @php
$datos = $vista['datos'];
            $nuevaCuenta = !$esEmpresa && $accion === 'nuevo';
            $elegirEmpresa = $esAdministrador && $nuevaCuenta;
            $sinEmpresas = $elegirEmpresa && !$vista['empresas'];
            $accionFormulario = $base . '?accion=' . $accion
                . ($vista['id'] === null ? '' : '&id=' . $vista['id']);
@endphp
            <section class="tarjeta formulario-administracion">
                @if($vista['error'] !== '')
                    <p class="mensaje error" role="alert">{{ $vista['error'] }}</p>
                @endif
                @if($sinEmpresas)
                    <p>Registra una empresa para asignarle un administrador.</p>
                    <a class="boton" href="empresas.php?accion=nuevo">Registrar empresa</a>
                @else
                    <form method="post" action="{{ $accionFormulario }}">
                        @csrf
                        <div class="campo">
                            <label for="nombre-registro">Nombre</label>
                            <input id="nombre-registro" name="nombre" minlength="2" maxlength="80" required
                                   value="{{ $datos['nombre'] }}">
                        </div>
                        <div class="campo">
                            <label for="correo-registro">{!! $esEmpresa ? 'Correo de contacto' : 'Correo' !!}</label>
                            <input id="correo-registro" name="correo" type="email" maxlength="120" required
                                   value="{{ $datos['correo'] }}">
                        </div>
                        @if($esEmpresa)
                            <div class="campo">
                                <label for="ruc-registro">RUC</label>
                                <input id="ruc-registro" name="ruc" inputmode="numeric" pattern="[0-9]{11}"
                                       maxlength="11" required aria-describedby="ayuda-ruc"
                                       value="{{ (string) $datos['ruc'] }}">
                                <small id="ayuda-ruc">11 dígitos.</small>
                            </div>
                        @elseif($elegirEmpresa)
                            <div class="campo">
                                <label for="empresa-registro">Empresa</label>
                                <select id="empresa-registro" name="empresa_id" required>
                                    <option value="">Seleccionar empresa</option>
                                    @foreach($vista['empresas'] as $empresa)
                                        <option value="{!! (int) $empresa['id'] !!}"{!! (string) $empresa['id'] === (string) $datos['empresa_id'] ? ' selected' : '' !!}>
                                            {{ $empresa['nombre'] }}{!! $empresa['activo'] ? '' : ' (inactiva)' !!}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif($esAdministrador)
                            <p>Empresa asignada: <strong>{{ $vista['actual']['empresa'] }}</strong></p>
                        @endif
                        @if($nuevaCuenta)
                            <div class="campo">
                                <label for="clave-registro">Contraseña inicial</label>
                                <input id="clave-registro" name="clave" type="password" autocomplete="new-password"
                                       minlength="8" maxlength="72" required aria-describedby="ayuda-clave">
                                <small id="ayuda-clave">Al menos 8 caracteres.</small>
                            </div>
                        @endif
                        <p>
                            <label>
                                <input name="activo" type="checkbox" value="1"{!! $datos['activo'] ? ' checked' : '' !!}>
                                {!! $esEmpresa ? 'Empresa activa' : 'Cuenta habilitada para ingresar' !!}
                            </label>
                        </p>
                        <div class="acciones">
                            <button class="boton" type="submit">Guardar registro</button>
                            <a href="{{ $base }}">Cancelar</a>
                        </div>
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
