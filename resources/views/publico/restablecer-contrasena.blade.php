<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>Restablecer contraseña | QueryBI AI</title>
    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/publico.css">
    <link rel="stylesheet" href="../assets/css/acceso.css">
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    <header class="encabezado-publico">
        <div class="contenedor barra-publica">
            <a href="../index.html"><img class="logo" src="../assets/imagenes/logo.svg" alt="QueryBI AI" width="155" height="40"></a>
            <a href="../acceso/login.php">Ingresar</a>
        </div>
    </header>
    <main id="contenido" class="contenedor">
        <section class="tarjeta acceso">
            <span class="rotulo">Cuenta / acceso</span>
            <h1>Restablecer contraseña</h1>
            @if($vigente)
                <p>Elige una nueva contraseña para recuperar el acceso a tu cuenta. Se cerrarán tus otras sesiones y accesos de API.</p>
                <form action="{{ route('acceso.restablecer') }}" method="post">
                    @csrf
                    <div class="campo">
                        <label for="clave-nueva">Nueva contraseña</label>
                        <input id="clave-nueva" name="clave_nueva" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
                    </div>
                    <div class="campo">
                        <label for="clave-confirmacion">Confirmar contraseña</label>
                        <input id="clave-confirmacion" name="clave_confirmacion" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
                    </div>
                    @if($error !== '') <p class="mensaje error" role="alert">{{ $error }}</p> @endif
                    <button class="boton" type="submit">Restablecer contraseña</button>
                </form>
            @else
                <p class="aviso" role="alert">Este enlace ya no es válido o ha caducado. Solicita uno nuevo.</p>
                <div class="acciones"><a class="boton" href="{{ route('acceso.recuperar') }}">Solicitar un nuevo enlace</a></div>
            @endif
            <a class="enlace-regreso" href="../acceso/login.php">Volver al ingreso</a>
        </section>
    </main>
    <footer class="pie">@include('compartido.pie-marca')</footer>
</body>
</html>
