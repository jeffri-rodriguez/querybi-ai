<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ingresar | QueryBI AI</title>

    <link
        rel="icon"
        href="../assets/imagenes/favicon.svg"
        type="image/svg+xml"
    >

    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/publico.css">
    <link rel="stylesheet" href="../assets/css/acceso.css">
</head>

<body>
    <a class="saltar-contenido" href="#contenido">
        Saltar al contenido
    </a>

    <header class="encabezado-publico">
        <div class="contenedor barra-publica">
            <a href="../index.html">
                <img
                    class="logo"
                    src="../assets/imagenes/logo.svg"
                    alt="QueryBI AI"
                    width="155"
                    height="40"
                >
            </a>

            <a href="../index.html">Volver al inicio</a>
        </div>
    </header>

    <main id="contenido" class="contenedor">
        <section class="tarjeta acceso">
            <span class="rotulo">Acceso a QueryBI AI</span>

            <h1>Bienvenido de nuevo.</h1>

            <p>
                Ingresa con tu cuenta. Las secciones disponibles
                dependen de tus permisos.
            </p>

            @if(session('acceso_mensaje'))
                <p class="mensaje" role="status">{{ session('acceso_mensaje') }}</p>
            @endif

            <form action="login.php" method="post">
                @csrf

                <div class="campo">
                    <label for="correo">Correo</label>

                    <input
                        id="correo"
                        name="correo"
                        type="email"
                        autocomplete="username"
                        value="{{ $correo }}"
                        required
                    >
                </div>

                <div class="campo">
                    <label for="clave">Contraseña</label>

                    <input
                        id="clave"
                        name="clave"
                        type="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                @if($error !== '')
                    <p class="mensaje error" role="alert">
                        {{ $error }}
                    </p>
                @endif

                <button class="boton" type="submit">
                    Ingresar
                </button>
            </form>

            <a
                href="../paginas/recuperar-contrasena.html"
                class="enlace-regreso"
            >
                Recuperar acceso
            </a>
        </section>
    </main>
    <footer class="pie">
        @include('compartido.pie-marca')
    </footer>
</body>
</html>
