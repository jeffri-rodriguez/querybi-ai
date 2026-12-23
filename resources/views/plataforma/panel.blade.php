<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Plataforma | QueryBI AI</title>

    <link rel="icon" href="../assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <link rel="stylesheet" href="../assets/css/aplicacion.css">

    <script src="../assets/js/principal.js" defer></script>
    <script src="../assets/js/plataforma.js" defer></script>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>

    @include('compartido.navegacion')

    <main id="contenido" class="contenido-app">
        <div class="cabecera-seccion">
            <div>
                <span class="rotulo">Administración de la plataforma</span>
                <h1>Panel general</h1>

                <p id="saludo-plataforma" class="texto-secundario">
                    Bienvenido, {{ \App\Support\Vista::cuenta()['nombre'] }}.
                </p>
            </div>
        </div>

        <div class="tres-columnas">
            <section class="tarjeta">
                <h2>Empresas</h2>
                <p class="importe" id="cantidad-empresas">{!! (int) $indicadores['empresas'] !!}</p>
                <a href="empresas.php">Gestionar empresas</a>
            </section>

            <section class="tarjeta">
                <h2>Empresas activas</h2>
                <p class="importe" id="cantidad-empresas-activas">{!! (int) $indicadores['empresas_activas'] !!}</p>
            </section>

            <section class="tarjeta">
                <h2>Administradores de empresa</h2>
                <p class="importe" id="cantidad-administradores">{!! (int) $indicadores['administradores'] !!}</p>
                <a href="administradores.php">Gestionar administradores</a>
            </section>
        </div>
    </main>
    </div>

    <footer class="pie">
        @include('compartido.pie-marca')
    </footer>
</body>
</html>
