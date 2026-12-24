<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mi perfil | QueryBI AI</title>

    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/aplicacion.css">

    <script src="../assets/js/principal.js" defer></script>
    <script src="../assets/js/perfil.js" defer></script>
</head>
<body>
    <noscript>
        <p class="aviso">
            Activa JavaScript para modificar las preferencias locales.
            Los datos de tu cuenta siguen disponibles.
        </p>
    </noscript>

    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>

    @include('compartido.navegacion')

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <div>
                <span class="rotulo">Cuenta</span>
                <h1>Mi perfil</h1>
                <p class="texto-secundario">
                    Gestiona los datos de tu cuenta, tu contraseña y tus preferencias de presentación.
                </p>
            </div>
        </div>

        @if(session('perfil_mensaje'))
            <p class="mensaje" role="status">{{ session('perfil_mensaje') }}</p>
        @endif
        @if($error !== '')
            <p class="mensaje error" role="alert">{{ $error }}</p>
        @endif

        <div class="dos-columnas">
            <section class="tarjeta">
                <h2>Cuenta autenticada</h2>

                <p>
                    <strong>Nombre:</strong>
                    {{ $cuenta['nombre'] }}
                </p>

                <p>
                    <strong>Correo:</strong>
                    {{ $cuenta['correo'] }}
                </p>

                <p>
                    <strong>Rol:</strong>
                    {{ \App\Support\Vista::nombreRol($cuenta['rol']) }}
                </p>

                <p>
                    <strong>Ámbito:</strong>
                    {{ $cuenta['empresa_nombre'] }}
                </p>

                <form method="post" action="{{ route('aplicacion.perfil') }}">
                    @csrf
                    <input type="hidden" name="accion" value="perfil">
                    <div class="campo">
                        <label for="nombre-cuenta">Nombre completo</label>
                        <input id="nombre-cuenta" name="nombre" value="{{ $nombre }}" minlength="2" maxlength="80" required autocomplete="name">
                    </div>
                    <div class="campo">
                        <label for="correo-cuenta">Correo de acceso</label>
                        <input id="correo-cuenta" name="correo" type="email" maxlength="120" value="{{ $correo }}" required autocomplete="email">
                    </div>
                    <div class="campo">
                        <label for="clave-correo">Contraseña actual (para cambiar el correo)</label>
                        <input id="clave-correo" name="clave_actual" type="password" autocomplete="current-password">
                    </div>
                    <button class="boton" type="submit">Guardar datos de cuenta</button>
                </form>
            </section>

            <section class="tarjeta">
                <h2>Nombre de presentación</h2>

                <p>
                    Personaliza el nombre utilizado en el saludo de tu panel.
                    Se guarda para esta cuenta en este navegador.
                    No cambia los datos de ingreso.
                </p>

                <form id="form-perfil">
                    <div class="campo">
                        <label for="nombre">Nombre de presentación</label>

                        <input
                            id="nombre"
                            type="text"
                            required
                            minlength="2"
                            maxlength="80"
                            value="{{ $cuenta['nombre'] }}"
                            disabled
                        >
                    </div>

                    <button
                        id="guardar-perfil"
                        class="boton"
                        type="submit"
                        disabled
                    >
                        Guardar nombre
                    </button>
                </form>

                <p
                    id="mensaje-perfil"
                    class="mensaje"
                    role="status"
                    hidden
                ></p>
            </section>
        </div>

        <section class="tarjeta espacio-superior">
            <h2>Contraseña y recuperación</h2>

            <p class="texto-secundario">Al cambiar la contraseña, tu sesión actual seguirá activa y tendrás que iniciar sesión de nuevo en otros dispositivos.</p>
            <form method="post" action="{{ route('aplicacion.perfil') }}">
                @csrf
                <input type="hidden" name="accion" value="clave">
                <div class="campo">
                    <label for="clave-actual">Contraseña actual</label>
                    <input id="clave-actual" name="clave_actual" type="password" required autocomplete="current-password">
                </div>
                <div class="dos-columnas">
                    <div class="campo">
                        <label for="clave-nueva">Nueva contraseña</label>
                        <input id="clave-nueva" name="clave_nueva" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
                    </div>
                    <div class="campo">
                        <label for="clave-confirmacion">Confirmar contraseña</label>
                        <input id="clave-confirmacion" name="clave_confirmacion" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
                    </div>
                </div>
                <button class="boton" type="submit">Cambiar contraseña</button>
            </form>
            <p class="espacio-superior"><a href="../paginas/recuperar-contrasena.html">Recuperar acceso si olvidaste tu contraseña</a></p>
        </section>

        <section class="tarjeta espacio-superior">
            <h2>Restablecer mi demostración</h2>

            <p>
                Restablece las preferencias y los datos de demostración de esta cuenta
                guardados en el navegador.
            </p>

            <p class="texto-secundario">
                Los reportes y el historial guardados en la plataforma se conservan.
            </p>

            <button
                id="restablecer"
                class="boton boton-secundario"
                type="button"
                disabled
            >
                Restablecer mis datos locales
            </button>

            <p
                id="mensaje-restablecer"
                class="mensaje"
                role="status"
                hidden
            ></p>
        </section>
    </main>
    </div>

    <footer class="pie">
        @include('compartido.pie-marca')
</footer>
</body>
</html>
