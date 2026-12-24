<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Recuperar contraseña | QueryBI AI</title>

    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/publico.css">
    <link rel="stylesheet" href="../assets/css/acceso.css">
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>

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

            <a href="../acceso/login.php">Ingresar</a>
        </div>
    </header>

    <main id="contenido" class="contenedor">
        <section class="tarjeta acceso">
            <span class="rotulo">Cuenta / acceso</span>

            <h1>Recuperación de acceso</h1>

            <p>Escribe el correo asociado a tu cuenta para recibir un enlace de recuperación de un solo uso, válido durante 30 minutos.</p>

            @if(session('recuperacion_mensaje'))
                <p class="mensaje" role="status">{{ session('recuperacion_mensaje') }}</p>
                <p>Revisa también el correo no deseado. Si no llega el mensaje, comunícate con el administrador de tu organización.</p>
            @endif
            @if(!$disponible)
                <p class="aviso">El servicio de envío de correo todavía no está configurado. Comunícate con el administrador de tu organización para recuperar el acceso.</p>
            @endif
            <form action="{{ route('acceso.recuperar') }}" method="post">
                @csrf
                <div class="campo">
                    <label for="correo">Correo de acceso</label>
                    <input id="correo" name="correo" type="email" value="{{ $correo }}" maxlength="120" required autocomplete="email">
                </div>
                @if($error !== '') <p class="mensaje error" role="alert">{{ $error }}</p> @endif
                <button class="boton" type="submit" @disabled(!$disponible)>Enviar enlace de recuperación</button>
            </form>

            <a class="enlace-regreso" href="../acceso/login.php">Volver al ingreso</a>
        </section>
    </main>

    <footer class="pie">
        <p>© 2026 QueryBI AI · Todos los derechos reservados</p>
    </footer>
</body>
</html>
