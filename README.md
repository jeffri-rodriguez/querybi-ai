# QueryBI AI

Proyecto académico del Grupo 04 para el curso de Aplicaciones Distribuidas I de la Universidad Nacional del Santa.

QueryBI AI es una aplicación web orientada a consultar y analizar información empresarial mediante preguntas en lenguaje natural. Su propuesta comprende fuentes de datos autorizadas, configuración del esquema, generación de SQL mediante IA, validación en el servidor, visualizaciones, historial y reportes.

El proyecto fue migrado a una nueva aplicación Laravel 12 creada con Composer para el tercer hito. Los controladores MVC atienden las rutas, los modelos Eloquent representan las entidades de la base de datos y las vistas Blade muestran la interfaz. Laravel gestiona la sesión, la autenticación, el control de acceso y la protección CSRF. MariaDB en XAMPP y MySQL en el servidor del curso conservan el esquema empresarial existente y sus datos.

La interfaz pública y los módulos de administración y análisis mantienen las funcionalidades del avance anterior. La aplicación integra Google Gemini para generar SQL con el contexto autorizado de cada fuente. El SQL generado se valida contra el esquema autorizado y se ejecuta mediante una conexión de solo lectura. El historial conserva los resultados y el SQL realmente ejecutado.

## 1. Estado actual del proyecto

| Componente | Estado técnico actual |
|---|---|
| Sitio público principal | Inicio, Producto, Cómo funciona, Nosotros, Ayuda y recuperación de acceso servidos por Laravel y Blade |
| Navegación pública | Enlaces, menú móvil y accesos al login |
| Ejemplo público de Inicio | Tres ejemplos ilustrativos: ventas, productos y ciudades; resultados y SQL preparados |
| Centro de ayuda | 20 preguntas por temas, búsqueda local, coincidencias sin distinguir tildes o mayúsculas y mensaje sin resultados |
| Inicio y cierre de sesión | Autenticación y sesiones de Laravel con cuentas verificadas en MariaDB |
| Restricción de acceso por rol | Middleware de Laravel que verifica cuenta, rol y estado de la empresa en cada solicitud protegida |
| Panel empresarial | Consultas, reportes y actividad del usuario desde la base de datos |
| Panel general | Indicadores de empresas y administradores consultados en MariaDB |
| Apariencia del acceso y los paneles | Colores y tipografía alineados con la web pública; avisos técnicos conservados |
| Preguntas escritas | Generación de SQL con Gemini cuando está configurado; consultas predefinidas de demostración disponibles sin IA |
| Ejemplos internos | Resultados preparados y ejecución de cuatro consultas de lectura sobre Tienda Demo |
| Historial y detalle | Consultas, filtros y paginación desde la base de datos |
| Reportes | Guardado, edición, eliminación, vista previa y exportación CSV por cuenta |
| Fuentes de datos | Registro, edición, credenciales cifradas y prueba de conexión por empresa |
| Esquema | Registro y edición de tablas, campos y relaciones, con permisos por fuente |
| Permisos sobre consultas SQL | Comprobación de tablas, campos y relaciones antes de ejecutar los catálogos de lectura |
| Empresas y administradores | Registro, detalle, edición y activación o desactivación persistentes, a cargo del superadministrador |
| Usuarios empresariales | Gestión de cuentas de acceso persistentes por el administrador de cada empresa |
| Mi perfil | Edición persistente de nombre y correo, contraseña y preferencias locales de presentación |
| Recuperación y cambio de contraseña | Cambio de contraseña y recuperación por enlace SMTP temporal de un solo uso |
| Alta de empresas | Registro controlado por el superadministrador según los roles del proyecto |
| Conexión efectiva a fuentes empresariales | Consultas dinámicas y predefinidas mediante conexiones MySQL/MariaDB de lectura |
| Generación de SQL con IA | Google Gemini con contexto autorizado, validación de SQL y registro del modelo y tiempo |
| Ejecución SQL y resultados | Ejecución controlada del SQL autorizado, resultados persistentes y reportes CSV |
| Visualizaciones de resultados | Indicadores numéricos, gráficos de barras y líneas, selección de medida y categoría |
| Evaluación experimental de IA | Comparación de zero-shot, few-shot y contexto de esquema con métricas y trazas reproducibles |
| API REST/JSON | Autenticación Bearer, roles y recursos de consulta, fuentes, resultados, reportes y paneles |

La migración MVC conserva los módulos y los datos existentes. La generación, validación y ejecución dinámica de SQL mediante IA están integradas. La entrega completa del hito debe incluir además el informe, el diseño de datos y las evidencias exigidas por el curso.

## 2. Arquitectura MVC de Laravel

El navegador envía solicitudes HTTP al punto de entrada `public/index.php`. Laravel aplica el middleware, resuelve la ruta y ejecuta el controlador correspondiente. El controlador utiliza los modelos y los servicios de la aplicación, y devuelve una vista Blade o una respuesta HTTP.

| Componente | Ubicación | Responsabilidad |
|---|---|---|
| Rutas | `routes/web.php` | Asignar cada URL a su controlador y organizar el acceso por rol |
| Controladores | `app/Http/Controllers/` | Recibir solicitudes, validar entradas y devolver vistas, redirecciones o descargas |
| Modelos | `app/Models/` | Relacionar las entidades de MySQL/MariaDB mediante Eloquent |
| Servicios | `app/Services/` | Implementar las reglas de gestión, permisos, consultas, lectura y reportes |
| Vistas | `resources/views/` | Plantillas Blade y componentes compartidos de la interfaz |
| Middleware | `app/Http/Middleware/VerificarRol.php` | Verificar la cuenta, la empresa y el rol en las rutas protegidas |
| Configuración | `config/`, `.env` | Conexiones y ajustes del entorno |

**Flujo de una consulta.** Laravel recibe la pregunta de una sesión autenticada. Con Gemini configurado, construye el contexto autorizado de la fuente, genera SQL, lo valida y vuelve a verificar los permisos antes de ejecutarlo con una conexión de solo lectura. Conserva la pregunta, el SQL generado y ejecutado, el resultado y los tiempos en la base de la plataforma. El catálogo de Tienda Demo permanece disponible para la demostración sin IA.

### Almacenamiento

| Mecanismo | Uso actual |
|---|---|
| Sesión de Laravel | Identidad autenticada, mensajes temporales y protección CSRF |
| Base de datos de la plataforma | Empresas, cuentas, fuentes, metadatos, permisos, consultas, resultados y reportes |
| `resources/data/ejemplos.json` | Preguntas, resultados y SQL preparados |
| `localStorage` | Preferencias de presentación por navegador |

Los directorios internos se mantienen fuera del directorio público. Para una instalación en la raíz de `htdocs`, el `.htaccess` del proyecto bloquea el acceso HTTP a configuración, modelos y recursos privados, y dirige las solicitudes al punto de entrada Laravel.

## 3. Tecnologías

- PHP 8.2 y Laravel 12 (MVC, Eloquent ORM, Blade y middleware).
- Composer para gestionar las dependencias con `composer.lock`.
- HTML5, CSS3 y JavaScript en las interfaces.
- MySQL o MariaDB para la base de datos de plataforma y Tienda Demo.
- PDO para la conexión externa de solo lectura con Tienda Demo.
- Git y GitHub para el control de versiones; Python para las pruebas de integración.

## 4. Roles y acceso

### Superadministrador

Accede al panel general, Empresas, Administradores, Mi perfil y Ayuda. Su función es la gestión de la plataforma; no recibe acceso automático al espacio de análisis ni a la administración interna de las empresas.

Desde Empresas y Administradores, puede registrar y editar organizaciones y cuentas de administrador, y gestionar sus estados en MariaDB.

### Administrador de empresa

Accede al panel empresarial, Consultas, Ejemplos, Historial, Reportes, Fuentes de datos, Esquema y permisos, Usuarios, Evaluación de IA, Mi perfil y Ayuda.

Las fuentes y las cuentas de Usuario se gestionan con persistencia y separación por empresa. El servidor toma la empresa de la sesión al registrar un usuario.

### Usuario de empresa

Accede al panel empresarial, Consultas, Ejemplos, Historial, Reportes, Mi perfil y Ayuda. No puede abrir las páginas administrativas de fuentes, esquema, usuarios o plataforma.

### Matriz de acceso

| Área | Superadministrador | Administrador | Usuario |
|---|---|---|---|
| Páginas públicas y Ayuda | Sí | Sí | Sí |
| Panel de plataforma | Sí | No | No |
| Empresas | Sí | No | No |
| Administradores de empresa | Sí | No | No |
| Panel empresarial | No | Sí | Sí |
| Consultas y Ejemplos | No | Sí | Sí |
| Historial y Reportes | No | Sí | Sí |
| Fuentes de datos | No | Sí | No |
| Esquema y permisos | No | Sí | No |
| Usuarios de empresa | No | Sí | No |
| Evaluación de IA (Tienda Demo) | No | Sí | No |
| Mi perfil | Sí | Sí | Sí |

Las páginas públicas también están disponibles sin sesión. El rol de la cuenta autenticada se obtiene desde MariaDB, no desde un selector del formulario de ingreso ni desde `localStorage`.

## 5. Estructura de carpetas

```text
querybi-ai/
├── app/
│   ├── Http/Controllers/        # Controladores MVC de cada módulo
│   ├── Http/Middleware/         # Acceso por rol y cuenta activa
│   ├── Models/                 # Entidades Eloquent y relaciones
│   ├── Services/               # Reglas y operaciones de negocio
│   └── Support/                # Datos de presentación compartidos
├── bootstrap/                  # Arranque y configuración de middleware
├── config/                     # Configuración de Laravel y Tienda Demo
├── database/sql/                # Script de instalación y actualización
├── public/
│   ├── index.php               # Punto de entrada Laravel
│   └── presentacion/assets/    # CSS, JavaScript e imágenes
├── resources/
│   ├── data/ejemplos.json      # Catálogo de demostración
│   └── views/                  # Vistas Blade públicas, acceso, administración y análisis
├── routes/web.php               # Rutas web con nombre y permisos
├── storage/                    # Sesiones, caché, vistas compiladas y registros
├── pruebas/                    # Verificación automatizada de integración
├── .env.example                # Plantilla de configuración sin credenciales reales
├── artisan                      # Consola de Laravel
├── composer.json
├── composer.lock
├── index.php                    # Entrada compatible con XAMPP bajo htdocs
└── README.md
```

Las URLs del avance anterior permanecen disponibles como rutas de Laravel para conservar la navegación y los enlaces guardados. Los archivos PHP de la antigua estructura se trasladaron a módulos MVC.

## 6. Instalación local con XAMPP

### 6.1. Requisitos

- XAMPP para Windows con Apache, PHP y el módulo que el panel llama **MySQL**. En la instalación local del grupo, ese módulo ejecuta MariaDB 10.4.32.
- PHP 8.2 o posterior, Composer 2 y extensiones `PDO`, `pdo_mysql` y OpenSSL habilitadas. Ejecutar `composer check-platform-reqs --no-dev` para comprobar las extensiones que requiere el archivo de bloqueo.
- Navegador con JavaScript, cookies y `localStorage` disponibles para los módulos que los utilizan.
- Git, si se obtiene o actualiza el código desde el repositorio.

### 6.2. Preparar las bases de datos

1. Abrir el panel de XAMPP y pulsar **Start** en **Apache** y **MySQL**.
2. Abrir `http://localhost/phpmyadmin/`. Si Apache usa otro puerto, añadirlo a la URL.
3. Desde la pantalla principal de phpMyAdmin, abrir **Importar** y seleccionar `database/sql/scriptBD_compatible.sql` desde el repositorio, en formato SQL y codificación UTF-8. Desmarcar la opción de importación parcial si aparece. Ejecutar el archivo completo en una sola sesión, con una cuenta de MySQL o MariaDB con permisos para crear y actualizar tablas en ambas bases. El script indica la base de cada tabla en sus sentencias. Si ya existe una instalación anterior, hacer primero una copia de seguridad.

#### Instalación nueva

El script crea `rkhklybi_QueryBI` con doce tablas y `rkhklybi_QueryBI_TiendaDemo` con ocho. Carga las cuentas, fuentes, metadatos y datos sintéticos iniciales en los esquemas vacíos. Comprobar los recuentos que muestra la importación.

Si una instalación ya tiene datos bajo nombres de bases distintos, exportar ambas bases y migrar los datos que se quieran conservar antes de apuntar la aplicación a los esquemas nuevos.

#### Actualización de una instalación con los nombres actuales

1. Exportar una copia de `rkhklybi_QueryBI` antes de actualizar.
2. Revisar si alguna empresa tiene un RUC pendiente o con formato incorrecto. Completar el RUC que corresponde a cada registro. Para la empresa ficticia precargada con RUC `NULL`, dejar que lo asigne la migración.

   ```sql
   SELECT id, nombre_empresa
   FROM rkhklybi_QueryBI.empresas
   WHERE ruc IS NULL OR ruc NOT REGEXP '^[0-9]{11}$';
   ```

3. Importar el mismo `database/sql/scriptBD_compatible.sql` en una sola sesión. La actualización asigna `00000000001` exclusivamente a la empresa ficticia precargada si todavía tiene el RUC vacío (`NULL`). Reservar ese valor para la demostración. Si la importación devuelve un error, corregir su causa antes de repetirla.
4. Verificar que `ruc` indique `IS_NULLABLE = NO` y que aparezcan `tipo_dato`, `pregunta_usuario`, `sql_generado`, `fecha_consulta` y `ejemplo_clave`. Reimportar el mismo archivo actualiza una instalación previa del segundo avance y conserva su historial.

### 6.3. Qué contiene y cómo se utiliza cada base

| Base | Contenido | Uso actual |
|---|---|---|
| `rkhklybi_QueryBI` | Empresas, cuentas, fuentes, esquema, historial, resultados y reportes | PHP guarda y consulta los registros de la plataforma. Los reportes se vinculan con las filas guardadas de cada consulta. |
| `rkhklybi_QueryBI_TiendaDemo` | Datos sintéticos de una tienda: sucursales, empleados, proveedores, clientes, productos, inventario, ventas y detalle | Incluye el esquema y los datos para las consultas de solo lectura de Tienda Demo. |

La plataforma contiene doce tablas:

- `empresas`
- `usuarios`
- `tokens_api`
- `tokens_recuperacion`
- `fuentes_datos`
- `esquema_tablas`
- `esquema_columnas`
- `esquema_relaciones`
- `historial_consultas`
- `resultados_consulta`
- `evaluaciones_ia`
- `reportes`

La tienda contiene ocho tablas:

- `sucursales`
- `empleados`
- `proveedores`
- `clientes`
- `productos`
- `inventario`
- `ventas`
- `detalle_ventas`

El SQL precarga una empresa, tres cuentas web, una fuente, metadatos y datos ficticios de la tienda. El historial se llena al registrar preguntas o usar los ejemplos. Cada ejecución de lectura satisfactoria guarda sus filas en `resultados_consulta`, incluso cuando la consulta no devuelve filas.

Durante la importación, el script consulta `INFORMATION_SCHEMA` para registrar las tablas, columnas y relaciones de Tienda Demo. El administrador puede registrar el esquema de otras fuentes desde la aplicación.

El valor inicial `querybi_lector_demo` identifica la cuenta de lectura que puede crear el administrador de la base usando las sentencias al final del mismo SQL.

### 6.4. Configuración de la plataforma

Desde la raíz del repositorio, instalar las dependencias de Laravel 12:

```powershell
composer install
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
```

Editar `.env` con los datos de MySQL o MariaDB de la instalación:

```dotenv
APP_NAME="QueryBI AI"
APP_URL=http://127.0.0.1:8000
APP_ENV=local
APP_DEBUG=false
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rkhklybi_QueryBI
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=file
CACHE_STORE=file
```

Los valores anteriores son un ejemplo para XAMPP. En el servidor del curso, usar las credenciales asignadas. Laravel carga los valores mediante `config/database.php`; las credenciales quedan en `.env`, excluido del repositorio. Si cambia la configuración, ejecutar `php artisan config:clear`.

La instalación inicial del esquema se realiza con `database/sql/scriptBD_compatible.sql`. El script incluye tanto la plataforma como Tienda Demo y conserva los registros existentes. Después de importar las bases, ejecutar `php artisan migrate` para registrar las migraciones de Laravel. Las migraciones de Laravel añaden, si faltan, la columna `credencial_cifrada` de las fuentes los metadatos de generación de IA y SQL ejecutado del historial y las tablas `tokens_api`, `evaluaciones_ia` y `tokens_recuperacion`.

Conservar el valor de `APP_KEY` de la instalación. Laravel lo utiliza para cifrar y recuperar las credenciales de fuentes.

Para habilitar la generación de SQL, obtener una clave en [Google AI Studio](https://aistudio.google.com/apikey) y configurar en el `.env` local:

```dotenv
GEMINI_API_KEY=
GEMINI_MODEL=gemini-3.5-flash-lite
```

Completar la clave localmente y usar un modelo de generación de texto compatible con respuestas JSON. Ejecutar `php artisan config:clear` después de cambiar la configuración. QueryBI envía a Gemini la pregunta y los metadatos del esquema autorizado, sin enviar credenciales de las fuentes ni sus filas.

### 6.5. Ejecutar Laravel con Artisan

1. Colocar el repositorio en `C:/xampp/htdocs/querybi-ai/`.
2. Configurar `.env` e instalar las dependencias, según la sección 6.4.
3. Iniciar **MySQL** desde XAMPP. Este servicio ejecuta MariaDB y permite acceder a las bases de datos.
4. Desde la raíz del proyecto, ejecutar:

```powershell
php artisan migrate
php artisan serve
```

Abrir `http://127.0.0.1:8000/`. El servidor de Laravel atiende las solicitudes HTTP y MariaDB proporciona la persistencia. Como alternativa, la aplicación se puede alojar con Apache de XAMPP en `http://localhost/querybi-ai/`, habilitando `mod_rewrite` y las reglas de `.htaccess`. La raíz web recomendada para un servidor de producción es `public/`.

### 6.6. Consideraciones de ejecución

- Ejecutar los comandos Artisan desde la raíz del proyecto Laravel.
- Abrir la aplicación mediante HTTP en el servidor PHP; `file://` no ejecuta PHP.
- Live Server por sí solo no procesa el login ni las páginas protegidas.
- Mantener el mismo host y puerto durante las pruebas: `localStorage` depende del origen utilizado.
- Realizar una recarga forzada cuando se actualicen CSS o JavaScript y el navegador conserve versiones anteriores.
- MariaDB debe estar disponible al ingresar y al abrir páginas protegidas. Las páginas públicas estáticas no requieren consultar la base.

### 6.7. Habilitar la lectura de Tienda Demo

1. Al final de `database/sql/scriptBD_compatible.sql` se encuentran las sentencias para crear `querybi_lector_demo` y otorgar `SELECT` sobre los campos necesarios. Ejecutarlas con una clave propia y el host autorizado por MySQL o MariaDB.
2. Configurar las siguientes variables en `.env` con los mismos datos que se registraron para la fuente de Tienda Demo:

```dotenv
TIENDA_DEMO_HOST=127.0.0.1
TIENDA_DEMO_PORT=3306
TIENDA_DEMO_DATABASE=rkhklybi_QueryBI_TiendaDemo
TIENDA_DEMO_USERNAME=querybi_lector_demo
TIENDA_DEMO_REGISTERED_USERNAME=
TIENDA_DEMO_PASSWORD=
```

`TIENDA_DEMO_REGISTERED_USERNAME` puede indicar el usuario registrado en la fuente si el nombre real de la cuenta lectora es distinto. La plataforma conserva la referencia `tienda_demo` en la base y Laravel carga la conexión desde `config/querybi.php`. Ejecutar `php artisan config:clear` después de cambiar el archivo.

La lectura usa una conexión separada, una cuenta de permisos mínimos, una transacción de solo lectura, límite de tiempo y límite de resultados.

### 6.8. Verificar Laravel

```powershell
php artisan about
php artisan route:list
php artisan view:cache
```

La ruta `/up` permite comprobar el arranque del framework. Cuando el proyecto se aloja en una subcarpeta de XAMPP, usar `http://localhost/querybi-ai/up`.

## 7. Cuentas de prueba

| Rol | Correo | Contraseña |
|---|---|---|
| Superadministrador | superadmin@querybi.test | SuperDemo2026! |
| Administrador | admin@tienda.test | AdminDemo2026! |
| Usuario | usuario@tienda.test | UsuarioDemo2026! |

Estas credenciales corresponden únicamente al entorno académico de demostración.

Las cuentas iniciales se insertan mediante el SQL y se leen desde `usuarios`, junto con el estado de `empresas`. PHP verifica el hash de la contraseña y obtiene el rol desde MariaDB. No existe un acceso alternativo mediante cuentas fijas en archivos.

El usuario no selecciona ni modifica su rol desde el formulario de ingreso.

Toda cuenta registrada desde Administradores o Usuarios puede ingresar con su correo y contraseña inicial cuando tanto la cuenta como su empresa están activas.

## 8. Funcionalidades

### 8.1. Sitio público

La presentación principal comprende cinco páginas:

| Página | URL | Contenido |
|---|---|---|
| Inicio | `presentacion/index.html` | Propuesta del producto, ejemplo interactivo, funciones, recorrido y casos de uso |
| Producto | `presentacion/paginas/producto.html` | Fuentes, esquema, IA, SQL, visualizaciones, reportes y responsabilidades del equipo |
| Cómo funciona | `presentacion/paginas/como-funciona.html` | Conectar, configurar, preguntar y explorar resultados |
| Nosotros | `presentacion/paginas/nosotros.html` | Propósito de la marca, principios y enfoque de trabajo |
| Ayuda | `presentacion/paginas/ayuda.html` | 20 preguntas en cinco categorías y búsqueda local |

Se utiliza una presentación de producto completo, según el enfoque del frontend solicitado para el curso. La descripción comercial de una función no acredita que su integración de servidor esté terminada en el primer hito; su estado real aparece en este README.

Las cinco páginas cargan `sitio-publico.css` y `sitio-publico.js`, sin depender de los estilos ni de los scripts de los paneles.

El ejemplo de Inicio alterna entre ventas mensuales, productos y ciudades. Utiliza datos y SQL preparados en el JavaScript público; no ejecuta consultas ni depende de la fuente habilitada en el panel. Es independiente de los ejemplos internos sujetos al catálogo empresarial.

Ayuda permite buscar en preguntas y respuestas sin distinguir mayúsculas ni tildes. Filtra las categorías, muestra las coincidencias, despliega las respuestas encontradas, informa cuando no hay resultados y permite limpiar la búsqueda. Este proceso se realiza en el navegador, sin modificar datos empresariales.

La navegación y las preguntas frecuentes se pueden consultar sin JavaScript; el buscador y los selectores interactivos se muestran al habilitar sus funciones.

El acceso y los paneles utilizan sus propias hojas de estilo, ajustadas a la misma identidad visual de la web pública. La actualización conserva la estructura funcional, los formularios y los mensajes de cada módulo. Las páginas de error HTTP ofrecen una explicación en español y enlaces de retorno. Los formularios de consultas, evaluación y prueba de conexión muestran el estado de procesamiento y evitan envíos repetidos desde el mismo navegador. El pie de marca compartido sustituye el crédito académico y mantiene las notas técnicas existentes.

### 8.2. Autenticación y sesiones

El ingreso utiliza el guard de autenticación de Laravel, Hash y el modelo Eloquent Usuario asociado a MariaDB. Las cuentas iniciales son de demostración, pero su autenticación utiliza los registros de la base de datos.

Las páginas protegidas comprueban la sesión y el rol:

- Sin sesión, se redirige al formulario de ingreso.
- Con un rol no autorizado, se responde con acceso denegado.
- Cada solicitud protegida vuelve a comprobar la cuenta, su rol y el estado de su empresa.
- Si la base no está disponible, se responde con un mensaje controlado y código 503.
- El cierre de sesión se procesa mediante una solicitud POST y sigue disponible aunque falle la BD.
- Los formularios de ingreso y salida utilizan un token de protección CSRF. Los intentos fallidos de inicio de sesión web y API comparten un límite por correo e IP. Las solicitudes repetidas a los módulos de consultas y evaluación también se limitan.

La información disponible en JavaScript se utiliza como contexto de la interfaz. La autorización de las páginas se decide en el servidor.

### 8.3. Panel empresarial

Muestra:

- Cantidad de registros del historial.
- Cantidad de preguntas pendientes.
- Cantidad de reportes guardados.
- Actividad reciente.
- Accesos a preguntas y ejemplos.

El panel consulta los indicadores y la actividad reciente de la cuenta desde la base de datos.

Las respuestas de Laravel incorporan una política de seguridad de contenido (CSP) para los recursos locales, protección frente a la carga en marcos externos y cabeceras de tipo de contenido y referente. Los recursos de autenticación, administración, análisis y API utilizan `Cache-Control: private, no-store`. Los datos JavaScript de sesión y de ejemplos se entregan como JSON no ejecutable.

### 8.4. Consultas escritas

La pantalla Consultas permite:

1. Seleccionar una fuente habilitada del catálogo de su empresa, obtenido desde MariaDB.
2. Escribir una pregunta de entre 5 y 1000 caracteres.
3. Pulsar **Enviar pregunta**.
4. Revisar el estado o las filas en **Detalle de consulta**.

Con Gemini configurado, cada pregunta se envía al servicio con el esquema autorizado de su fuente. El historial muestra el SQL candidato, el modelo, el tiempo de generación, el resultado de validación y las filas obtenidas por la ejecución. El validador admite SELECT de lectura con campos explícitos, funciones incorporadas de análisis, filtros, agrupaciones y JOIN de relaciones autorizadas completas. Rechaza escrituras, consultas múltiples, comentarios, tablas de otras bases, funciones no permitidas, subconsultas, CTE y operaciones de conjuntos. En consultas con varias tablas exige calificar los campos. GROUP BY y HAVING usan los campos o expresiones originales.

Después de verificar el catálogo, se prepara el SQL con PDO nativo en la fuente para comprobar sintaxis, objetos existentes y permisos de lectura. Si resulta válido, la aplicación vuelve a comprobar los permisos vigentes y lo ejecuta en una transacción de solo lectura. Se limita la ejecución a dos segundos y se guardan hasta 100 filas, con aviso si se obtuvieron más. Se respeta un LIMIT menor y se conserva el OFFSET solicitado.

El SQL generado y el realmente ejecutado se registran por separado, junto con las columnas, filas, estado y tiempo de ejecución. Una consulta rechazada conserva su motivo. Si falta la conexión, la validación queda pendiente y puede reintentarse desde el detalle. Las consultas anteriormente validadas se pueden ejecutar desde el historial. Un resultado con filas puede guardarse como reporte y descargarse como CSV.

La visualización se construye con las filas guardadas: muestra indicadores para una fila con medidas numéricas, barras para categorías y líneas para series de fechas. En un resultado de varias filas se puede elegir la medida y la categoría. Se conservan las etiquetas y valores originales, sin sumar filas repetidas ni convertir NULL en cero. La tabla está disponible en todos los resultados; si no hay medidas numéricas compatibles, se utiliza la tabla. Este mismo componente se usa al abrir los reportes, incluidos los ejemplos guardados.

Sin una clave de IA configurada, se mantiene el recorrido de demostración. Con **Tienda Demo** seleccionada, **Preguntas disponibles en Tienda Demo** muestra las cuatro preguntas que se pueden ejecutar y permite cargar una en el formulario. El servidor reconoce esas preguntas y sus variantes registradas, independientemente de las mayúsculas, las tildes y los espacios consecutivos. Por ejemplo, *Ventas mensuales del primer trimestre de 2025* ejecuta la consulta de importes mensuales.

En el recorrido sin IA, la pregunta original y su resultado quedan asociados a la cuenta, la empresa y la fuente. La ejecución usa el catálogo predefinido de SQL y las mismas comprobaciones de permisos que **Ejemplos**. Un resultado con filas se puede guardar como reporte desde el detalle y descargar como CSV.

Sin Gemini configurado, las preguntas fuera del catálogo, las enviadas a otras fuentes y las consultas compatibles con la lectura de Tienda Demo por configurar quedan registradas como **Pendiente**. El servidor rechaza el registro con una fuente ajena o deshabilitada.

### 8.5. Ejemplos de consultas

**Ver ejemplo preparado** usa las preguntas, filas y SQL de referencia de `resources/data/ejemplos.json`. **Ejecutar en Tienda Demo** ejecuta una de cuatro consultas predefinidas de lectura y muestra los datos obtenidos, el gráfico y el SQL que se ejecutó.

El servidor elige el SQL por el identificador del ejemplo y verifica los permisos de las tablas, las columnas y las uniones requeridas para la fuente 1 de la empresa. La ejecución usa la cuenta lectora, una transacción de solo lectura, un límite SQL de 2 segundos y un máximo de 100 filas guardadas. El escenario de productos devuelve hasta cinco.

El historial registra la validación, el estado y el tiempo de procesamiento. Al reabrir una ejecución se muestran sus filas almacenadas, con un aviso si se alcanzó el límite. Los rechazos y errores conservan un mensaje en el historial.

### 8.6. Historial y detalle

El historial reúne:

- Preguntas propias completadas, pendientes u otros estados de ejecución.
- Ejemplos preparados y ejecuciones de lectura.

Permite buscar por pregunta, filtrar por estado, avanzar entre páginas y abrir el detalle. El listado, el detalle y la reapertura de un ejemplo requieren que el registro pertenezca al usuario y a la empresa de la sesión. Los registros previos de demostración que existían solamente en el navegador quedan fuera del historial de la plataforma.

El detalle de una lectura completada desde Consultas muestra las filas guardadas y el SQL ejecutado. El detalle de una pregunta pendiente muestra su estado. Los ejemplos conservan el enlace a su demostración.

### 8.7. Reportes

Desde el detalle de una consulta completada o un ejemplo de Tienda Demo con filas, elegir **Guardar reporte**. Cada consulta tiene un solo reporte. Si está guardado, el servidor abre ese mismo reporte. Los ejemplos preparados conservan una copia de sus filas cuando se guarda el reporte por primera vez.

En **Reportes**, el propietario puede ver la tabla y el gráfico, editar el título y la descripción, descargar un CSV en UTF-8 o eliminar el reporte. La descarga usa las filas guardadas de la consulta original. Eliminar el reporte conserva la consulta y su resultado.

La vista, la descarga y los cambios requieren que el reporte pertenezca al usuario y a la empresa de la sesión. Los reportes antiguos de demostración que solo existían en el navegador quedan fuera del listado de la plataforma.

### 8.8. Fuentes de datos

El administrador puede crear, listar, filtrar, consultar el detalle y editar
fuentes de su empresa. Estas operaciones guardan y leen datos de MariaDB.

- La empresa se obtiene de la sesión; no de un campo del formulario.
- El servidor valida nombre, motor, servidor, puerto, base, usuario y descripción.
- Los nombres de fuente no se repiten dentro de la misma empresa.
- Los formularios POST comprueban el token CSRF.
- Después de guardar se redirige al detalle para evitar reenviar el formulario al recargar.
- Los registros inaccesibles para la empresa responden con el mismo error 404 que un registro inexistente.
- El detalle muestra también el resumen de tablas y campos registrados en el esquema.
- El catálogo funciona sin JavaScript. JavaScript se mantiene para la navegación y otros módulos.

El administrador puede proporcionar una contraseña de conexión para cada fuente. Laravel la cifra antes de almacenarla y la excluye de la interfaz. También se puede registrar una cuenta con contraseña vacía mediante la opción explícita del formulario, sustituir la credencial o retirarla. Cambiar el servidor, puerto, base, motor o usuario requiere registrar nuevamente la credencial.

Desde el detalle de una fuente habilitada, pulsar **Probar conexión**. La aplicación abre la conexión con el usuario configurado, inicia una transacción de solo lectura y ejecuta `SELECT 1`. Si el servidor responde, muestra la confirmación. Los errores se presentan sin publicar las credenciales.

La base interna de QueryBI y los esquemas de sistema de MySQL/MariaDB están reservados y se bloquean como fuentes analíticas, incluso si existían registros anteriores. Las fuentes empresariales habilitadas deben usar un lector con permisos limitados. El esquema y sus permisos se configuran por separado. Gemini puede generar SQL a partir de las preguntas de las fuentes empresariales y su contexto autorizado. El validador dinámico comprueba el esquema autorizado, prepara el SQL y vuelve a verificar los permisos antes de la ejecución real.

El selector de Nueva pregunta obtiene un resumen de las fuentes de la empresa
desde PHP y deja de utilizar el catálogo de fuentes de localStorage.
Las preguntas se guardan en el historial del usuario con la fuente seleccionada.

### 8.9. Empresas y administradores

El superadministrador usa los catálogos de Empresas y Administradores para listar, buscar, filtrar por estado, crear, consultar detalles y editar registros en MariaDB. El panel general consulta sus indicadores desde la base de datos.

Reglas del catálogo:

- No se permiten nombres de empresa duplicados, ignorando mayúsculas y tildes.
- Cada empresa requiere un RUC único de 11 dígitos.
- El correo de acceso es único en todas las cuentas de la plataforma.
- La empresa del administrador se asigna al crear la cuenta. La edición actualiza su nombre, correo y estado.
- La contraseña inicial se almacena como hash bcrypt.
- Un administrador activo requiere una empresa activa.
- Para desactivar una empresa deben desactivarse primero sus administradores.
- Las bajas se gestionan mediante desactivación para conservar los registros relacionados. La sesión se invalida al realizar la siguiente solicitud protegida si la cuenta o la empresa están inactivas.

### 8.10. Usuarios de empresa

El administrador empresarial puede listar, buscar, filtrar, crear, consultar, editar y desactivar cuentas de Usuario de su empresa. PHP fija el rol y la empresa de cada cuenta y aplica ambos filtros al consultar o editar un registro. Una cuenta activa puede ingresar con su correo y contraseña inicial.

### 8.11. Esquema y permisos

Desde **Esquema y permisos** o el detalle de la fuente, el administrador puede revisar y editar su catálogo. Los metadatos describen las tablas, los campos y las relaciones de la base asociada. El servidor delimita los cambios a las fuentes habilitadas de la empresa de la sesión.

1. Seleccionar la fuente y elegir **Registrar tabla**. Introducir el nombre que tiene en la base asociada.
2. En **Registrar campo**, seleccionar la tabla e indicar el nombre, el tipo de dato, si admite nulos y si forma parte de la clave primaria.
3. En **Registrar relación**, elegir la cardinalidad y el campo referenciado junto con su clave foránea. Para una clave compuesta, agregar un par por cada campo en el orden de la relación.
4. Habilitar los registros que corresponda en **Esquema y permisos** y pulsar **Guardar permisos**.

- Los registros nuevos quedan deshabilitados hasta que se guarden sus permisos. Cambiar el nombre de una tabla, el nombre o tipo de un campo, o editar una relación requiere volver a autorizar el registro.
- Los cambios quedan disponibles para los administradores de la misma empresa en sesiones posteriores.
- Al deshabilitar una tabla, sus campos dejan de autorizarse y conservan sus marcas para cuando se habilite de nuevo.
- Cada relación compuesta se selecciona como una unidad. Para autorizarla, deben estar habilitados todos los campos que la componen y sus tablas.
- Una fuente deshabilitada permite revisar su esquema. Para editarlo, primero hay que habilitarla en Fuentes de datos.
- Si el esquema cambia después de abrir el formulario, el servidor muestra los permisos actuales para revisar la selección.

El editor requiere JavaScript para enviar las selecciones. El servidor aplica los permisos al ejecutar las consultas predefinidas.

El servicio de esquema construye el contexto de consulta con el motor, las tablas y campos autorizados, sus tipos y descripciones, y todas las partes de cada relación autorizada. El contexto omite credenciales, datos de conexión y metadatos deshabilitados. También se utiliza para validar las consultas predefinidas y generar, validar y ejecutar SQL mediante IA.

### 8.12. Perfil y recuperación de acceso

El perfil permite actualizar el nombre y el correo de la cuenta autenticada, conservando el rol y ámbito asignados. Cambiar el correo requiere la contraseña actual y un correo que no utilice otra cuenta. Los datos se conservan en MariaDB.

Permite guardar un nombre de presentación para el saludo del panel.
Esta preferencia pertenece a la cuenta actual en el navegador y no
modifica sus credenciales ni permisos.

El nombre debe tener entre 2 y 80 caracteres. Si el almacenamiento falla,
se conserva la preferencia anterior y se muestra un mensaje de error.

El usuario puede restablecer sus datos locales después de confirmar
la operación. Se eliminan únicamente las claves correspondientes
a su cuenta; se conservan las de otras cuentas y otras aplicaciones.

Para cambiar la contraseña, el usuario introduce la actual y confirma una nueva de al menos ocho caracteres y hasta 72 bytes. La contraseña se guarda con bcrypt. Al cambiar correo o contraseña se invalidan las demás sesiones web al solicitar una página protegida y se revocan los tokens de API. La sesión que realizó el cambio se renueva. Las sesiones iniciadas con versiones anteriores sin huella de credenciales deben volver a iniciar sesión.

Desde Ingresar, **Recuperar acceso** permite solicitar un enlace por correo. Las solicitudes para cuentas válidas, inexistentes o deshabilitadas reciben la misma respuesta pública. El enlace aleatorio de 256 bits caduca a los 30 minutos, se almacena únicamente su huella SHA-256 y se invalida al utilizarlo, emitir otro enlace o modificar las credenciales de la cuenta. Se limita la frecuencia de las solicitudes y cada cuenta espera un minuto entre envíos. El restablecimiento revoca las sesiones anteriores y los tokens API.

Para habilitar la entrega, configurar un servidor SMTP en el `.env` privado (los nombres de las variables están en `.env.example`). `APP_URL` debe ser la URL base accesible de la aplicación, incluida su subcarpeta. Por ejemplo, en Apache de XAMPP `APP_URL=http://localhost/querybi-ai`. En producción utilizar HTTPS y el dominio de despliegue. La URL del enlace se construye a partir de esta configuración.

Completar `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME` con los datos del proveedor. Para un SMTP local de pruebas sin autenticación, dejar usuario y contraseña vacíos. Si el proveedor requiere SMTPS, configurar `MAIL_SCHEME=smtps`; para SMTP con STARTTLS utilizar `smtp`. Ejecutar `php artisan config:clear` después de modificar el `.env`. Las direcciones `.test` son ficticias y pueden recibir mensajes en el buzón simulado de la suite, no en un servidor público. La suite de integración prueba el correo con un servidor SMTP temporal en localhost.

### 8.13. Evaluación de IA

El administrador de Tienda Demo puede abrir **Administración > Evaluación de IA**, elegir un caso de referencia y ejecutar uno de los tres métodos de Gemini. Los ocho casos predefinidos incluyen filtros temporales, conteos, agregaciones, relaciones, clasificación y un resultado vacío.

- **Zero-shot:** pregunta y motor de base de datos, sin catálogo ni ejemplos.
- **Few-shot:** pregunta, motor y tres ejemplos de un catálogo ficticio independiente.
- **Contexto de esquema:** pregunta y catálogo autorizado de la fuente, estrategia empleada en Consultas y API REST.

Todas las estrategias utilizan la misma configuración de generación, validación de permisos y ejecución en solo lectura. La referencia se calcula localmente antes de llamar a Gemini; se compara el número de columnas y las filas por posición de columna, normalizando los valores numéricos, conservando duplicados y respetando el orden en los casos que lo solicitan. Una respuesta truncada se considera incorrecta. La validez indica si el SQL supera la comprobación del catálogo autorizado y su preparación nativa. Los rechazos cuentan como pruebas sin acierto; los fallos de disponibilidad sin SQL válido o resultado se registran como no evaluables. La interfaz muestra los denominadores, los tiempos de generación y ejecución medidos y el número de casos por estrategia y versión.

Cada prueba conserva una copia de la pregunta, el SQL de referencia, el resultado esperado, el SQL generado y ejecutado, el estado, el resultado obtenido, la configuración y solicitud de Gemini, las versiones y las métricas. La traza JSON se descarga desde el detalle. Las credenciales y los resultados de referencia no se envían a Gemini. El conjunto de casos se identifica por su huella SHA-256 y las pruebas se limitan al lector configurado para la fuente sintética precargada. Para una comparación experimental, ejecutar los mismos casos con cada método, utilizando la misma versión del modelo y repetir las pruebas según el diseño de investigación.

## API REST/JSON

La API se encuentra en `/api/v1` (en XAMPP, `http://localhost/querybi-ai/api/v1`). El acceso utiliza tokens Bearer individuales, válidos durante 24 horas, emitidos mediante las mismas credenciales que la web. Se almacena únicamente su huella SHA-256 y pueden revocarse al cerrar sesión. Inicia sesión mediante HTTPS al desplegar el servicio. Los cuerpos POST y PATCH deben ser JSON.

| Método | Ruta relativa a `/api/v1` | Acceso |
|---|---|---|
| POST | `/auth/login` | Credenciales `correo`, `clave` |
| GET | `/auth/perfil` | Cuenta autenticada |
| POST | `/auth/logout` | Revoca el token actual |
| GET | `/panel` | Administrador y usuario, indicadores propios |
| GET | `/fuentes` | Administrador y usuario, fuentes habilitadas de su empresa |
| GET | `/fuentes/{id}/esquema` | Administrador de la fuente, esquema autorizado |
| GET | `/consultas` | Historial propio, filtros `buscar`, `estado` y `pagina` |
| POST | `/consultas` | `fuente_id`, `pregunta`; utiliza el mismo flujo de Gemini/lectura de la web |
| GET | `/consultas/{id}` | Consulta propia y resultado si existe |
| GET | `/consultas/{id}/resultado` | Resultado persistido de la consulta propia |
| POST | `/consultas/{id}/validar` | Reintenta una validación de IA pendiente |
| POST | `/consultas/{id}/ejecutar` | Ejecuta una consulta propia validada y pendiente |
| GET, POST | `/reportes` | Lista reportes propios; POST guarda mediante `consulta_id` |
| GET, PATCH, DELETE | `/reportes/{id}` | Consulta, edita `titulo` o `descripcion`, o elimina un reporte propio |
| GET | `/plataforma/indicadores` | Superadministrador |

Las respuestas correctas devuelven un objeto JSON con `datos`. Las solicitudes fallidas incluyen `mensaje` y, cuando hay errores de validación, `errores`. Utiliza `Authorization: Bearer TOKEN` después del login. El token se devuelve al iniciar sesión y debe conservarse de forma privada. Las consultas creadas devuelven HTTP 201 y su ubicación; las eliminaciones y el cierre de sesión devuelven 204. Los errores habituales son 401 (token inválido), 403 (rol sin permiso), 404 (recurso ajeno o inexistente), 409 (estado incompatible), 422 (datos inválidos) y 429 (límite de solicitudes).

## 9. Datos locales y restablecimiento

Los registros de demostración se guardan utilizando claves separadas por el identificador de la cuenta.

Esto permite mantener separados los datos locales utilizados por las distintas cuentas de prueba en un mismo navegador.

Sin embargo:

- Los cambios no se sincronizan entre usuarios.
- Los cambios no se comparten entre dispositivos.
- Los cambios pueden perderse al borrar los datos del navegador.
- El almacenamiento puede estar bloqueado por la configuración del navegador.
- localStorage puede ser inspeccionado y modificado desde las herramientas del navegador.

Por ello, localStorage no se utiliza como autoridad para autenticar usuarios o autorizar páginas.

Las restricciones de acceso a páginas se comprueban mediante la autenticación y el middleware de Laravel.

### Restablecer la demostración

Desde Mi perfil se pueden restablecer los datos locales de la cuenta actual.

La acción elimina sus registros locales y permite volver a cargar los valores iniciales.

No modifica las cuentas ni las fuentes de MariaDB, ni elimina los datos locales correspondientes a otras cuentas.

## 10. Pruebas y evidencias

### Pruebas ejecutables en Windows

Desde la raíz del repositorio, instalar primero las dependencias con `composer install` y ejecutar en PowerShell con Python 3.9 o posterior. El ejemplo usa los binarios de XAMPP. Para probar MySQL, indicar la carpeta `bin` de esa instalación.

```powershell
py -3 .\pruebas\verificar.py --php 'C:\xampp\php\php.exe' --mysql-bin 'C:\xampp\mysql\bin' --resultado "$env:TEMP\querybi-resultados.json"
```

Con Node.js disponible, ejecutar `node pruebas/verificar_visualizaciones.js` para comprobar la clasificación de medidas, fechas, categorías y valores de los gráficos.

La suite usa los binarios de XAMPP para levantar una instancia de MariaDB y un servidor PHP temporales en `127.0.0.1`. Importa el SQL unificado, usa datos de demostración y elimina su entorno al terminar. La prueba manual en el navegador se hace con **Apache** y **MySQL** iniciados desde el panel de XAMPP. Python se utiliza solo para las pruebas automatizadas.

La verificación cubre la importación y reimportación del SQL, la aplicación publicada en una subcarpeta, el acceso por rol, la gestión de usuarios y fuentes por empresa, el registro de metadatos y los permisos de esquema, el envío de preguntas, las cuatro lecturas de Tienda Demo y los reportes con descarga CSV. `--resultado` guarda un JSON con la versión del motor y, por cada caso ejecutado, su código, requisito, entrada, resultado esperado, resultado obtenido y estado. `--sql-anterior` permite verificar la actualización importando primero una copia del SQL del primer hito preparada con los nombres actuales de ambas bases.

### Comprobación manual

Realizar estas comprobaciones en la instalación local y repetir las pertinentes en el servidor del curso. Guardar evidencias de los resultados obtenidos.

### Sitio público

| Prueba | Resultado esperado |
|---|---|
| Abrir la raíz del proyecto | Redirección a Inicio |
| Navegar por las cinco páginas | Enlaces, imágenes y estilos disponibles |
| Alternar Ventas, Productos y Ciudades en Inicio | Cambian pregunta, cifras, gráfico y SQL preparados |
| Desplegar el SQL de un ejemplo | Se muestra la consulta de referencia |
| Buscar `contraseña` y `contrasena` en Ayuda | Se encuentra la misma pregunta |
| Buscar un término inexistente | Se muestra el mensaje sin resultados |
| Limpiar la búsqueda | Reaparecen las 20 preguntas y las cinco categorías |
| Probar una pantalla estrecha | Menú público utilizable y contenido sin desbordamiento horizontal |
| Pulsar Acceder | Se abre el login actual |

### Acceso y persistencia en la base de datos

| Prueba | Resultado esperado |
|---|---|
| Ingresar con cada cuenta de demostración | Panel correspondiente a su rol |
| Ingresar con contraseña incorrecta | Acceso rechazado |
| Solicitar una página protegida sin sesión | Redirección al ingreso |
| Abrir una URL de otro rol | Respuesta de acceso denegado |
| Cerrar sesión y volver a una página protegida | Se requiere ingresar nuevamente |
| Registrar una fuente como administrador | Registro guardado en `fuentes_datos` y visible en su listado |
| Abrir otra sesión autorizada de la misma empresa | La fuente registrada continúa disponible |
| Editar la fuente y consultar su detalle | Cambios recuperados desde MariaDB |
| Repetir un nombre de fuente en la misma empresa | Rechazo del duplicado |
| Consultar una fuente ajena o inexistente | Respuesta que no expone datos de otras empresas |
| Abrir Esquema de la fuente inicial | Tablas, campos y relaciones registrados disponibles |
| Registrar y editar tablas, campos y una relación para una fuente nueva | Los metadatos aparecen en Esquema y se pueden autorizar para esa fuente |
| Registrar un duplicado o relacionar un campo de otra fuente | El servidor rechaza el registro y conserva el catálogo previo |
| Guardar cambios de esquema y abrir la fuente con otro administrador de la misma empresa | La selección persiste y aparece en ambas sesiones |
| Abrir una fuente ajena o guardar cambios en una fuente deshabilitada | El servidor rechaza la operación y conserva los permisos guardados |
| Deshabilitar una tabla que forma parte de una relación compuesta | Sus campos dejan de contar y la relación pierde autorización efectiva |
| Registrar una empresa con un RUC válido y después repetir ese RUC | La primera empresa aparece en el panel general y el duplicado se rechaza |
| Crear un administrador y un usuario e ingresar con las cuentas nuevas | Cada cuenta abre las pantallas autorizadas para su rol |
| Consultar o editar un usuario ajeno con la sesión de un administrador | Respuesta 404 y registro intacto |
| Desactivar a un administrador y consultar una pantalla con su sesión anterior | Se requiere ingresar nuevamente |
| Desactivar una empresa que tiene un administrador activo | El servidor solicita desactivar primero los administradores activos |
| Con Gemini configurado, preguntar el importe total vendido durante el primer trimestre de 2025 en Tienda Demo | SQL validado, resultado real de S/ 2.405,00 guardado y opción de generar reporte |
| Sin Gemini configurado, enviar una pregunta fuera del catálogo y abrir otra sesión con la misma cuenta | La pregunta pendiente aparece en el historial y en el panel |
| Enviar *Ventas mensuales del primer trimestre de 2025* a Tienda Demo desde Consultas | El detalle muestra las tres filas guardadas y permite guardar un reporte y descargar el CSV |
| Sin Gemini configurado, pedir el número de ventas o cambiar el período de la pregunta mensual | La pregunta queda pendiente para preservar el significado y el período solicitados |
| Abrir el detalle de una consulta de otra cuenta | Respuesta 404, incluso entre usuarios de la misma empresa |
| Registrar un ejemplo y recargar su URL | Aparece una sola entrada de ejemplo, con acceso desde el historial |
| Ejecutar un ejemplo con la cuenta de lectura | Ejemplos muestra las filas de Tienda Demo y el historial conserva la ejecución |
| Deshabilitar una columna necesaria y ejecutar su ejemplo | El historial registra un rechazo de permisos |
| Ejecutar el escenario de 2024 | La operación se registra sin filas y se puede reabrir desde el historial |
| Guardar dos veces el reporte de un resultado con filas | Se abre el mismo reporte y aparece una sola vez en el panel |
| Reabrir un reporte desde otra sesión con la misma cuenta | El reporte conserva su título y filas. El CSV coincide con la vista previa |
| Intentar abrir o descargar un reporte de otra cuenta | El servidor devuelve 404 |
| Eliminar un reporte y volver a la consulta original | La consulta y sus filas guardadas permanecen en el historial |

Para demostrar el flujo persistente mínimo, registrar una fuente con nombre de prueba, abrir su detalle, verificar el registro en MariaDB y consultarlo en una nueva sesión autorizada. Crear una fuente no carga automáticamente sus metadatos ni prueba la conexión a su base.

### Módulos con almacenamiento local

| Prueba | Resultado esperado |
|---|---|
| Restablecer datos desde Mi perfil | Se limpian las preferencias locales. Los reportes y el historial de la plataforma permanecen disponibles |

Revisar también validaciones, cancelación de formularios, enlaces de retorno, consola y solicitudes de recursos en el navegador.

### Evidencias de la entrega

Preparar capturas y archivos que documenten:

- Navegación pública y pantallas internas relacionadas con el dominio.
- Acceso por roles y rechazo de una ruta no autorizada.
- Registro y consulta persistente de una fuente.
- Bases y tablas creadas desde el SQL.
- ERD, diccionario de datos y relaciones.
- Validaciones y mensajes de los formularios.
- Historial de Git y forma de ejecución.

Las evidencias deben proceder de la ejecución real. Identificar el alcance de los ejemplos preparados de consultas al explicar el producto. El informe y los mockups deben corresponder a las interfaces finales utilizadas en la demostración.

## 11. Estado del tercer hito y desarrollo posterior

La migración se inició creando un proyecto Laravel 12 nuevo con `composer create-project laravel/laravel querybi-ai "12.*"`. Los módulos del avance anterior se trasladaron a los controladores, modelos Eloquent, middleware, servicios y vistas Blade del proyecto nuevo. Se conserva la base de datos de plataforma y la tienda de demostración.

Para completar el producto final del curso quedan el despliegue reproducible, la realización del estudio experimental mediante el módulo de evaluación de IA y la documentación final. La pantalla Ejemplos mantiene el catálogo predefinido de Tienda Demo.

## 12. Trabajo con Git y GitHub

El repositorio mantiene el historial de cambios mediante Git.

Cada commit debe representar una mejora concreta y comprobable, por ejemplo:

- Incorporar sesiones y restricciones por rol.
- Completar la gestión de fuentes.
- Separar preguntas libres de ejemplos.
- Incorporar los catálogos administrativos.
- Renovar Inicio, Producto, Cómo funciona, Nosotros y Ayuda.
- Actualizar la documentación.

### Preparación inicial

Clonar el repositorio utilizando su dirección real:

```bash
git clone URL_DEL_REPOSITORIO
cd NOMBRE_DE_LA_CARPETA
```

Configurar la identidad utilizada en los commits:

```bash
git config user.name "Tu Nombre"
git config user.email "tu-correo@ejemplo.com"
```

Después, iniciar el servidor PHP como se indica en la sección de ejecución local.

### Ramas de trabajo

Los siguientes ejemplos utilizan `main` como rama principal. Si el repositorio utiliza otro nombre, adaptar los comandos.

Para comenzar una tarea, con el trabajo anterior ya guardado:

```bash
git switch main
git pull
git switch -c feature/nombre-de-la-tarea
```

Si ya se está trabajando en una rama para la tarea actual, se continúa en esa misma rama.

### Guardar avances

Revisar los cambios:

```bash
git status
git diff
```

Agregar únicamente los archivos del bloque:

```bash
git add ruta/al/archivo1 ruta/al/archivo2
```

Revisar lo preparado:

```bash
git diff --cached
```

Crear el commit:

```bash
git commit -m "feat: describir la funcionalidad incorporada"
```

Se pueden utilizar estos prefijos:

| Prefijo | Uso |
|---|---|
| feat | Funcionalidad nueva |
| fix | Corrección de un error |
| docs | Documentación |
| style | Cambios de formato sin modificar el comportamiento |
| refactor | Reorganización del código conservando su comportamiento |

### Publicar una rama

La primera vez:

```bash
git push -u origin feature/nombre-de-la-tarea
```

En las siguientes publicaciones de esa rama:

```bash
git push
```

En GitHub se abre un Pull Request hacia `main`, indicando:

- Qué problema o necesidad resuelve.
- Qué cambió.
- Cómo comprobarlo.
- Qué limitaciones permanecen.

Revisar el cambio y sus pruebas antes de integrarlo.

### Después de integrar una rama

```bash
git switch main
git pull
git branch -d feature/nombre-de-la-tarea
```

### Conflictos

Si Git informa de un conflicto:

1. Revisar los archivos afectados.
2. Comparar ambas versiones.
3. Conservar la combinación correcta.
4. Eliminar las marcas de conflicto.
5. Probar nuevamente el funcionamiento.
6. Agregar los archivos resueltos y finalizar el merge.

No se deben descartar cambios de otro integrante sin revisarlos.

### Archivos que no deben subirse

- Datos personales o empresariales reales.
- Archivos temporales.
- Registros de ejecución.
- Copias comprimidas del proyecto.
- Configuraciones particulares del editor que no necesite el equipo.
- Archivos `.env` y dependencias de Composer (`vendor/`).

Las cuentas incluidas en este proyecto son exclusivamente de demostración.

## 13. Despliegue reproducible y publicación en el servidor del curso

La aplicación está preparada para alojarse en Apache con PHP 8.2 o posterior, MySQL/MariaDB y `pdo_mysql`. La raíz web recomendada es el directorio `public/` del proyecto. La entrada y las reglas `.htaccess` de la raíz permiten también la instalación en una subcarpeta de Apache cuando el alojamiento del curso solo proporciona acceso FTP.

### 13.1. Preparar una versión limpia

Desde la raíz del repositorio en Windows, con Git, Composer y Python 3.9 o posterior en PATH, ejecutar:

```powershell
python .\pruebas\preparar_publicacion.py --destino 'C:\ruta\QueryBI-AI-FTP.zip' --php 'C:\xampp\php\php.exe' --mysql-bin 'C:\xampp\mysql\bin' --resultado 'C:\ruta\verificacion-publicacion.json'
```

El script extrae el commit `HEAD` con `git archive`, instala las versiones exactas de `composer.lock`, comprueba PHP y sus extensiones, ejecuta las pruebas automatizadas en una instalación temporal y genera un ZIP con la aplicación y sus dependencias listas para transferir. Si se omiten `--php` y `--mysql-bin`, se prepara el paquete y se comprueban las dependencias; las pruebas de integración pueden ejecutarse por separado con los pasos de la sección 10. Para verificar la actualización desde el avance previo, añadir `--sql-anterior` seguido de la ruta de su script SQL. La prueba compara registros anteriores con los posteriores a la importación, incluidos los datos de consulta, reporte y ventas. El ZIP contiene el identificador del commit, `aplicacion/`, `base-datos/scriptBD_compatible.sql` y este README. Se excluyen `.env`, archivos locales de conexión, historial Git, sesiones, logs y cachés del entorno de construcción.

### 13.2. Preparar ambas bases de datos

1. Confirmar la versión de PHP y MySQL/MariaDB en el servidor del curso. En una instalación existente, respaldar las dos bases antes de ejecutar cualquier actualización.
2. Importar `base-datos/scriptBD_compatible.sql` mediante phpMyAdmin o la cuenta administradora del servidor. El script crea y actualiza las tablas de `rkhklybi_QueryBI` y `rkhklybi_QueryBI_TiendaDemo`, conserva los datos existentes y crea las cuentas de demostración cuando corresponde. Si el grupo no dispone de permisos de creación de bases o usuarios, solicitar la importación y los permisos al profesor.
3. Crear la cuenta de lectura de Tienda Demo según las sentencias `CREATE USER` y `GRANT SELECT` comentadas al final del SQL y la sección 6.7. Usar una clave propia, independiente de la cuenta que escribe en la plataforma. Verificar que el host, puerto, base y usuario registrados en la fuente de demostración y los valores `TIENDA_DEMO_*` correspondan al servidor. Si el usuario real es distinto al registrado, usar `TIENDA_DEMO_REGISTERED_USERNAME`.

### 13.3. Configurar la aplicación

Si el servidor dispone de SSH o terminal, instalar las dependencias en la raíz del proyecto con `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction`. Si solo dispone de FTP, utilizar las dependencias ya instaladas en la carpeta `aplicacion/` del ZIP.

Crear un archivo `.env` privado a partir de `.env.example` y completar estos ajustes **en el servidor**:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://dominio-del-servidor/querybi-ai
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Usar como `APP_URL` la URL base asignada, incluyendo su subcarpeta si existe. En una URL sin HTTPS, `SESSION_SECURE_COOKIE` debe ser `false` para que funcione el ingreso; limitar esa instalación a los datos y cuentas de demostración. Utilizar HTTPS para una instalación que procese información real. Completar `DB_*`, `TIENDA_DEMO_*`, `GEMINI_API_KEY` y `GEMINI_MODEL` con las credenciales y modelo autorizados. Configurar SMTP según la sección 8.12 cuando exista un servicio de correo disponible. Mantener `APP_DEBUG=false`.

En una instalación nueva, generar una `APP_KEY` única con `php artisan key:generate`. Si solo hay FTP, generar la clave en una copia local privada de la instalación y trasladarla al `.env` de destino. Al actualizar una instalación de Laravel existente, conservar su `APP_KEY` para que las credenciales cifradas de sus fuentes sigan siendo utilizables. Conservar también su `.env` y modificar solo los valores que deban cambiar.

### 13.4. Transferir por FTP y comprobar permisos

1. Extraer el ZIP y subir únicamente el contenido de `aplicacion/` a la carpeta asignada, conservando archivos ocultos como `.htaccess`. Utilizar SFTP o FTPS para transferir credenciales y archivos privados. Mantener el SQL y README fuera de la raíz web.
2. Si puede configurarse el sitio, indicar `public/` como raíz web y mantener el resto del proyecto fuera de la exposición HTTP. Si el curso utiliza la carpeta del proyecto como raíz de una subcarpeta en Apache, habilitar `mod_rewrite`, `AllowOverride` y las reglas `.htaccess`. Comprobar que `.env`, `vendor/autoload.php`, `config/database.php` y `storage/logs/laravel.log` responden 403 o 404 desde la URL pública antes de introducir credenciales reales.
3. Otorgar permisos de escritura al proceso de PHP en `storage/` y `bootstrap/cache/`; los demás archivos de código y `.env` deben tener los permisos mínimos adecuados. No transferir sesiones, logs ni cachés de otra instalación.

Con terminal disponible, ejecutar desde la raíz del proyecto, después de configurar las bases y el `.env`:

```powershell
php artisan config:clear
php artisan migrate --force
php artisan querybi:verificar --demo --ia
php artisan optimize
```

`querybi:verificar` comprueba el entorno, la clave de Laravel, los permisos de escritura, el esquema de la plataforma y la configuración de Gemini y SMTP; la opción `--demo` ejecuta una lectura autorizada de Tienda Demo. `--ia` y `--smtp` permiten exigir que esos servicios estén configurados, respectivamente. La configuración se comprueba sin mostrar credenciales ni consumir solicitudes de IA o correo. Si el servidor solo admite FTP, el SQL unificado ya contiene el esquema final necesario y las comprobaciones se realizan desde el navegador. Las migraciones se pueden registrar posteriormente con Artisan cuando se disponga de terminal.

### 13.5. Verificación final desde la URL publicada

- Abrir `/up`, la raíz de la aplicación y las páginas públicas; verificar que carguen los recursos visuales.
- Ingresar con los roles de demostración, comprobar los permisos y verificar el cierre de sesión.
- Seleccionar Tienda Demo en Consultas, enviar una pregunta real con Gemini, confirmar SQL validado, resultados e historial. Guardar un reporte y descargar su CSV.
- Abrir Evaluación de IA con el administrador de Tienda Demo y ejecutar una estrategia; revisar sus métricas y la descarga de traza.
- Verificar una solicitud autenticada de la API REST; la sección API del README describe las rutas y respuestas.
- Probar cambio de contraseña con una cuenta de prueba y recuperación si se configuró SMTP. El entorno local automatizado utiliza un buzón SMTP simulado.
- Confirmar que el servidor deniega las rutas internas del proyecto y que la aplicación conserva la separación de datos entre cuentas y empresas.

El sitio publicado utiliza sus propias sesiones y preferencias locales por navegador. Los resultados, historial, reportes y evaluaciones se guardan en la base de datos de la instalación. GitHub contiene el código versionado; para ejecutar QueryBI AI se necesita un servidor PHP/MySQL con la configuración anterior.

## 14. Problemas frecuentes

| Situación | Qué revisar |
|---|---|
| El login muestra servicio no disponible | Servicio MySQL o MariaDB iniciado, extensión `pdo_mysql`, credenciales y nombre de base en la configuración |
| La raíz no abre correctamente en XAMPP | Apache iniciado en el panel de XAMPP, puerto HTTP correcto y `index.php` en `C:/xampp/htdocs/querybi-ai/` |
| El navegador descarga PHP o muestra su código | El servidor utilizado no está procesando PHP |
| CSS, JavaScript o imágenes no aparecen | Archivos en `public/presentacion/assets/`, reglas de reescritura, rutas relativas y recarga forzada |
| Cambios de diseño no se reflejan | Caché del navegador; recargar con Ctrl + F5 |
| El SQL informa que el RUC debe tener 11 dígitos | Revisar y corregir los RUC pendientes con la consulta de la sección 6.2 |
| Una fuente nueva tiene el esquema vacío | Abrir Esquema y permisos y registrar sus tablas, campos y relaciones |
| No aparecen preguntas o reportes en otro equipo | Confirmar que se accedió a la misma instalación y con la misma cuenta |
| Una cuenta registrada no puede ingresar | Revisar que el correo, la contraseña y los estados de la cuenta y la empresa sean correctos |
| La recuperación no envía un correo | Comprobar APP_URL, configuración SMTP privada, remitente, disponibilidad del servidor y carpeta de correo no deseado |
| Abrir archivos compartidos o de configuración devuelve acceso denegado | Son archivos internos; se utilizan a través de las páginas de la aplicación |

## 15. Equipo

- Universidad: Universidad Nacional del Santa.
- Escuela profesional: Ingeniería de Sistemas e Informática.
- Curso: Aplicaciones Distribuidas I.
- Grupo: 04.
- Proyecto: QueryBI AI.
