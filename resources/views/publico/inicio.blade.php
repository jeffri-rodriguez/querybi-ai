<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Conecta tus bases de datos y obtén respuestas con QueryBI AI. Consultas en lenguaje natural, SQL verificable y resultados visuales para tu empresa.">
    <title>QueryBI AI | Tus datos, en tus propias palabras</title>
    <link rel="icon" href="assets/imagenes/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/sitio-publico.css">
    <script src="assets/js/sitio-publico.js" defer></script>
</head>
<body class="web-publica">
    <a class="pub-saltar" href="#contenido">Saltar al contenido</a>

    <header class="pub-encabezado">
        <div class="pub-contenedor pub-barra">
            <a class="pub-logo" href="index.html" aria-label="QueryBI AI, inicio">
                <img src="assets/imagenes/logo.svg" alt="QueryBI AI" width="190" height="44">
            </a>
            <button class="pub-menu-boton" id="boton-menu-publico" type="button" aria-controls="navegacion-publica" aria-expanded="false" hidden>
                Menú <span aria-hidden="true">☰</span>
            </button>
            <nav class="pub-nav" id="navegacion-publica" aria-label="Navegación principal">
                <a href="index.html" aria-current="page">Inicio</a>
                <a href="paginas/producto.html">Producto</a>
                <a href="paginas/como-funciona.html">Cómo funciona</a>
                <a href="paginas/nosotros.html">Nosotros</a>
                <a href="paginas/ayuda.html">Ayuda</a>
                <a class="pub-boton pub-boton-principal" href="acceso/login.php">Acceder <span aria-hidden="true">↗</span></a>
            </nav>
        </div>
    </header>

    <main id="contenido">
        <section class="pub-hero" aria-labelledby="titulo-inicio">
            <div class="pub-contenedor pub-hero-grid">
                <div>
                    <p class="pub-insignia"><span aria-hidden="true">✦</span> Inteligencia de negocios con IA</p>
                    <h1 id="titulo-inicio">Haz preguntas.<br>Encuentra<br><span>respuestas.</span></h1>
                    <p class="pub-intro">Conecta los datos de tu empresa y conviértelos en respuestas claras. Consulta en lenguaje natural, explora resultados y comprende lo que está pasando en tu negocio.</p>
                    <div class="pub-acciones">
                        <a class="pub-boton pub-boton-principal" href="acceso/login.php">Entrar a QueryBI <span aria-hidden="true">→</span></a>
                        <a class="pub-boton pub-boton-secundario" href="#ejemplo">Ver un ejemplo <span aria-hidden="true">↓</span></a>
                    </div>
                    <p class="pub-nota">Tu equipo conoce el negocio. QueryBI acerca las respuestas.</p>
                </div>

                <aside class="pub-ejemplo" id="ejemplo" aria-labelledby="titulo-ejemplo">
                    <div class="pub-ejemplo-cabecera">
                        <h2 id="titulo-ejemplo">De una pregunta a un resultado</h2>
                        <span class="pub-fuente">Fuente · Tienda Demo</span>
                    </div>
                    <div class="pub-selector" role="group" aria-label="Ejemplos disponibles">
                        <button type="button" data-ejemplo-publico="ventas" aria-pressed="true" hidden>Ventas</button>
                        <button type="button" data-ejemplo-publico="productos" aria-pressed="false" hidden>Productos</button>
                        <button type="button" data-ejemplo-publico="ciudades" aria-pressed="false" hidden>Ciudades</button>
                    </div>
                    <p class="pub-pregunta" id="publico-pregunta">¿Cuánto vendimos por mes en el primer trimestre de 2025?</p>
                    <div class="pub-resultado">
                        <p class="pub-resultado-etiqueta" id="publico-etiqueta">Ventas del trimestre</p>
                        <strong class="pub-cifra" id="publico-total">S/ 2,405</strong>
                    </div>
                    <div class="pub-grafico" id="publico-grafico" role="group" aria-label="Ventas del primer trimestre de 2025">
                        <div class="pub-fila-dato"><span>Enero</span><meter class="pub-medidor" min="0" max="1214" value="347" aria-label="Enero: S/ 347"></meter><span class="pub-valor">S/ 347</span></div>
                        <div class="pub-fila-dato"><span>Febrero</span><meter class="pub-medidor" min="0" max="1214" value="844" aria-label="Febrero: S/ 844"></meter><span class="pub-valor">S/ 844</span></div>
                        <div class="pub-fila-dato"><span>Marzo</span><meter class="pub-medidor" min="0" max="1214" value="1214" aria-label="Marzo: S/ 1,214"></meter><span class="pub-valor">S/ 1,214</span></div>
                    </div>
                    <details class="pub-sql">
                        <summary>Ver consulta SQL</summary>
                        <pre><code id="publico-sql">SELECT DATE_FORMAT(fecha_venta, '%Y-%m') AS mes,
       SUM(total_importe) AS total
FROM ventas
WHERE fecha_venta &gt;= '2025-01-01'
  AND fecha_venta &lt; '2025-04-01'
GROUP BY mes
ORDER BY mes;</code></pre>
                    </details>
                    <p class="pub-demo-nota">Ejemplo ilustrativo con datos de una tienda ficticia.</p>
                    <p class="pub-sr" id="publico-anuncio" aria-live="polite" aria-atomic="true"></p>
                </aside>
            </div>
        </section>

        <div class="pub-contenedor pub-conexiones" aria-label="Fuentes y funciones">
            <span>Conecta información. Abre posibilidades.</span>
            <strong>MySQL</strong>
            <strong>MariaDB</strong>
            <span>Lenguaje natural</span>
            <span>SQL verificable</span>
        </div>

        <section class="pub-seccion" id="producto" aria-labelledby="titulo-producto">
            <div class="pub-contenedor">
                <div class="pub-seccion-titulo">
                    <span class="pub-rotulo">Conoce QueryBI</span>
                    <h2 id="titulo-producto">Todo empieza con una buena pregunta.</h2>
                    <p>Une tus fuentes de información con una forma más sencilla de consultarlas. Del dato al resultado, en un mismo espacio.</p>
                </div>
                <div class="pub-funciones">
                    <article class="pub-funcion">
                        <span class="pub-icono" aria-hidden="true">DB</span>
                        <h3>Conecta tus datos</h3>
                        <p>Integra tus bases MySQL o MariaDB y configura las tablas, campos y relaciones que tu equipo puede consultar.</p>
                    </article>
                    <article class="pub-funcion">
                        <span class="pub-icono" aria-hidden="true">AI</span>
                        <h3>Pregunta con naturalidad</h3>
                        <p>Describe lo que necesitas saber. La IA transforma tu pregunta en SQL y QueryBI valida la consulta antes de ejecutarla.</p>
                    </article>
                    <article class="pub-funcion">
                        <span class="pub-icono" aria-hidden="true">BI</span>
                        <h3>Comprende cada resultado</h3>
                        <p>Explora tablas y gráficos, revisa el SQL y conserva el historial y los reportes que ayudan a tu equipo a decidir.</p>
                    </article>
                </div>
                <a class="pub-enlace" href="paginas/como-funciona.html">Descubre cómo funciona <span aria-hidden="true">→</span></a>
            </div>
        </section>

        <section class="pub-seccion pub-seccion-suave" aria-labelledby="titulo-recorrido">
            <div class="pub-contenedor">
                <div class="pub-seccion-titulo">
                    <span class="pub-rotulo">De tus datos a tus decisiones</span>
                    <h2 id="titulo-recorrido">Un recorrido claro, de principio a fin.</h2>
                </div>
                <div class="pub-pasos">
                    <article class="pub-paso">
                        <span>01 / CONFIGURA</span>
                        <h3>Prepara tu fuente</h3>
                        <p>El administrador conecta la base y define qué información estará disponible para el equipo.</p>
                    </article>
                    <article class="pub-paso">
                        <span>02 / PREGUNTA</span>
                        <h3>Expresa lo que necesitas</h3>
                        <p>Selecciona una fuente y escribe tu pregunta con el tema y el período que quieres analizar.</p>
                    </article>
                    <article class="pub-paso">
                        <span>03 / EXPLORA</span>
                        <h3>Encuentra el siguiente paso</h3>
                        <p>Revisa resultados y visualizaciones, comprende la consulta y guarda los análisis relevantes.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="pub-seccion" aria-labelledby="titulo-casos">
            <div class="pub-contenedor pub-casos">
                <div class="pub-seccion-titulo">
                    <span class="pub-rotulo">Preguntas que mueven tu negocio</span>
                    <h2 id="titulo-casos">Información útil para las decisiones de cada día.</h2>
                    <p>Acerca los datos a ventas, administración y operaciones con preguntas que tu equipo ya se está haciendo.</p>
                    <a class="pub-enlace" href="#ejemplo">Explora los ejemplos <span aria-hidden="true">↑</span></a>
                </div>
                <div class="pub-lista-casos">
                    <article class="pub-caso">
                        <h3>Ventas y evolución</h3>
                        <p>«¿Cómo cambiaron nuestras ventas durante el trimestre?»</p>
                    </article>
                    <article class="pub-caso">
                        <h3>Productos y demanda</h3>
                        <p>«¿Qué productos concentran la mayor cantidad de ventas?»</p>
                    </article>
                    <article class="pub-caso">
                        <h3>Clientes y mercados</h3>
                        <p>«¿En qué ciudades estamos vendiendo más?»</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="pub-cta" aria-labelledby="titulo-empezar">
            <div class="pub-contenedor">
                <div class="pub-cta-interior">
                    <div>
                        <h2 id="titulo-empezar">Tu próxima decisión puede empezar con una pregunta.</h2>
                        <p>Conecta con la información de tu negocio y descubre lo que tus datos tienen para decir.</p>
                    </div>
                    <a class="pub-boton" href="acceso/login.php">Acceder a QueryBI <span aria-hidden="true">→</span></a>
                </div>
            </div>
        </section>
    </main>

    <footer class="pub-pie">
        <div class="pub-contenedor">
            <div class="pub-pie-grid">
                <div class="pub-pie-marca">
                    <a class="pub-logo" href="index.html" aria-label="QueryBI AI, inicio">
                        <img src="assets/imagenes/logo.svg" alt="QueryBI AI" width="190" height="44">
                    </a>
                    <p class="pub-pie-descripcion">Inteligencia de negocios en tus propias palabras. Conecta, pregunta y comprende.</p>
                </div>
                <div>
                    <h2>Plataforma</h2>
                    <nav class="pub-pie-enlaces" aria-label="Plataforma">
                        <a href="paginas/producto.html">Producto</a>
                        <a href="paginas/como-funciona.html">Cómo funciona</a>
                        <a href="acceso/login.php">Acceder</a>
                    </nav>
                </div>
                <div>
                    <h2>Conoce QueryBI</h2>
                    <nav class="pub-pie-enlaces" aria-label="Información y ayuda">
                        <a href="paginas/nosotros.html">Nosotros</a>
                        <a href="paginas/ayuda.html">Centro de ayuda</a>
                        <a href="#ejemplo">Ver un ejemplo</a>
                    </nav>
                </div>
            </div>
            <div class="pub-pie-final">
                <p>© 2026 QueryBI AI. Todos los derechos reservados.</p>
                <p>Hecho para acercar los datos a las personas.</p>
            </div>
        </div>
    </footer>
</body>
</html>
