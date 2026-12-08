# QueryBI AI

Proyecto académico del Grupo 04 para el curso de Aplicaciones Distribuidas I de la Universidad Nacional del Santa.

QueryBI AI es una aplicación web orientada a consultar y analizar información empresarial mediante preguntas en lenguaje natural. Su propuesta comprende fuentes de datos autorizadas, configuración del esquema, generación de SQL mediante IA, validación en el servidor, visualizaciones, historial y reportes.

El repositorio conserva el prototipo del primer hito y desarrolla la actualización para el segundo. La aplicación utiliza una arquitectura cliente-servidor con HTML, CSS, JavaScript y PHP. La base de datos utiliza MariaDB en XAMPP para el desarrollo local y MySQL en el servidor del curso. La autenticación, las restricciones de acceso por rol, la gestión de fuentes, empresas y cuentas, y el historial están implementados en el servidor.

La web pública presenta la experiencia del producto completo, con una identidad de marca y textos orientados a empresas. Este README documenta el estado técnico real del avance: la generación de SQL mediante IA y la ejecución sobre bases empresariales todavía están pendientes.

## 1. Estado actual del proyecto

| Componente | Estado técnico actual |
|---|---|
| Sitio público principal | Inicio, Producto, Cómo funciona, Nosotros y Ayuda renovados |
| Navegación pública | Enlaces, menú móvil y accesos al login |
| Ejemplo público de Inicio | Tres ejemplos ilustrativos: ventas, productos y ciudades; resultados y SQL preparados |
| Centro de ayuda | 20 preguntas por temas, búsqueda local, coincidencias sin distinguir tildes o mayúsculas y mensaje sin resultados |
| Inicio y cierre de sesión | Sesiones PHP con cuentas verificadas en MariaDB |
| Restricción de acceso por rol | Validación en PHP; cuenta, rol y estado de la empresa revisados en cada solicitud protegida |
| Panel empresarial | Consultas, reportes y actividad del usuario desde la base de datos |
| Panel general | Indicadores de empresas y administradores consultados en MariaDB |
| Apariencia del acceso y los paneles | Colores y tipografía alineados con la web pública; avisos técnicos conservados |
| Preguntas escritas | Lectura de preguntas compatibles con Tienda Demo y registro de las demás como pendientes |
| Ejemplos internos | Resultados preparados y ejecución de cuatro consultas de lectura sobre Tienda Demo |
| Historial y detalle | Consultas, filtros y paginación desde la base de datos |
| Reportes | Guardado, edición, eliminación, vista previa y exportación CSV por cuenta |
| Fuentes de datos | Registro, listado, filtros, detalle, edición y estado persistentes en MariaDB, por empresa |
| Esquema | Registro y edición de tablas, campos y relaciones, con permisos por fuente |
| Permisos sobre consultas SQL | Comprobación de tablas, campos y relaciones antes de ejecutar los catálogos de lectura |
| Empresas y administradores | Registro, detalle, edición y activación o desactivación persistentes, a cargo del superadministrador |
| Usuarios empresariales | Gestión de cuentas de acceso persistentes por el administrador de cada empresa |
| Mi perfil | Datos de sesión y preferencias locales de presentación |
| Recuperación y cambio de contraseña | Pendientes; la página de recuperación informa sobre su disponibilidad |
| Registro autónomo de empresas | Pendiente |
| Conexión efectiva a fuentes empresariales | Tienda Demo con una cuenta lectora configurada en el servidor |
| Generación de SQL con IA | Pospuesta |
| Ejecución SQL y resultados | Consultas predefinidas de solo lectura y resultados persistentes de Tienda Demo |

El rediseño público no cambia las funciones de los paneles ni añade por sí mismo integración con IA. La entrega completa del hito debe incluir además el informe, el diseño de datos y las evidencias exigidas por el curso.

## 2. Arquitectura cliente-servidor

Se mantiene la arquitectura cliente-servidor indicada por el docente para el primer avance. La organización de carpetas distingue los recursos estáticos del código procesado en el servidor.

### Cliente

El navegador:

- Muestra el HTML y los estilos CSS.
- Ejecuta JavaScript para menús, formularios, filtros, gráficos y búsqueda de ayuda.
- Mantiene en `localStorage` las preferencias de presentación.
- Presenta los resultados preparados de demostración.

### Servidor

PHP:

- Consulta las cuentas de MariaDB y verifica sus contraseñas con `password_verify`.
- Crea, mantiene y cierra la sesión.
- Comprueba la identidad, el rol y el estado de la empresa antes de entregar páginas protegidas.
- Valida, registra y edita fuentes mediante PDO, consultas preparadas y protección CSRF.
- Restringe las fuentes y sus metadatos a la empresa de la sesión.
- Registra y edita empresas y cuentas con validaciones del lado servidor, protección CSRF y transacciones para cambios de estado.
- Genera la navegación y el contexto de las pantallas internas.

Las páginas PHP están dentro de `servidor/`: se procesan allí y entregan HTML al navegador. Su ubicación no impide que formen parte de la interfaz visible.

Las comprobaciones por rol se realizan también al solicitar directamente una URL; ocultar un enlace del menú no es el mecanismo de autorización.

### Almacenamiento

| Mecanismo | Uso actual |
|---|---|
| Sesión PHP | Identidad y contexto de la cuenta autenticada |
| Base de datos de la plataforma | Empresas, cuentas, fuentes, metadatos, permisos, consultas, resultados y reportes |
| Archivo JSON de ejemplos | Preguntas, resultados y SQL preparados |
| `localStorage` | Preferencias de presentación |

`localStorage` conserva información entre visitas en un mismo navegador, pero no proporciona almacenamiento compartido entre dispositivos ni constituye una autoridad para autenticar o autorizar usuarios.

## 3. Tecnologías

- HTML5 para las páginas y la estructura de las interfaces.
- CSS3 en archivos externos para la presentación.
- JavaScript para las interacciones y el almacenamiento local.
- PHP para las sesiones, las páginas protegidas y las operaciones del servidor.
- PDO y `pdo_mysql` para acceder a MySQL y MariaDB.
- MariaDB 10.4.32 en XAMPP y MySQL 8.4.13 en la verificación de compatibilidad.
- Git y GitHub para el control de versiones y la integración del código.

El segundo avance mantiene el backend en PHP con arquitectura cliente-servidor y se ejecuta sin dependencias de npm o Composer. La integración con IA se pospone.

## 4. Roles y acceso

### Superadministrador

Accede al panel general, Empresas, Administradores, Mi perfil y Ayuda. Su función es la gestión de la plataforma; no recibe acceso automático al espacio de análisis ni a la administración interna de las empresas.

Desde Empresas y Administradores, puede registrar y editar organizaciones y cuentas de administrador, y gestionar sus estados en MariaDB.

### Administrador de empresa

Accede al panel empresarial, Consultas, Ejemplos, Historial, Reportes, Fuentes de datos, Esquema y permisos, Usuarios, Mi perfil y Ayuda.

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
| Mi perfil | Sí | Sí | Sí |

Las páginas públicas también están disponibles sin sesión. El rol de la cuenta autenticada se obtiene desde MariaDB, no desde un selector del formulario de ingreso ni desde `localStorage`.

## 5. Estructura de carpetas

Las rutas siguientes se interpretan desde la raíz del proyecto:

```text
querybi-ai/
    index.php
    README.md
    .gitignore
    scriptBD_compatible.sql

    pruebas/
        verificar.py

    cliente/
        index.html

        paginas/
            producto.html
            como-funciona.html
            nosotros.html
            ayuda.html
            recuperar-contrasena.html

        assets/
            css/
                sitio-publico.css
                estilos.css
                publico.css
                acceso.css
                aplicacion.css
                consultas.css
                administracion.css

            js/
                sitio-publico.js
                principal.js
                panel.js
                ejemplos.js
                graficos.js
                reportes.js
                perfil.js
                esquema.js
                catalogo-esquema.js
                plataforma.js

            datos/
                ejemplos.json

            imagenes/
                logo.svg
                favicon.svg

    servidor/
        configuracion.local.php

        compartido/
            sesion.php
            base-datos.php
            consultas.php
            fuentes.php
            esquema.php
            catalogo-esquema.php
            gestion.php
            lectura.php
            reportes.php
            navegacion.php
            vista-fuentes.php
            vista-gestion.php
            tabla-consultas.php
            pie-marca.php

        acceso/
            login.php
            salir.php

        aplicacion/
            panel.php
            consultas.php
            detalle-consulta.php
            ejemplos.php
            historial.php
            reportes.php
            perfil.php

        administracion/
            fuentes.php
            configurar-fuente.php
            detalle-fuente.php
            esquema.php
            catalogo-esquema.php
            usuarios.php

        plataforma/
            panel.php
            empresas.php
            administradores.php
```

### Responsabilidades

| Ubicación | Responsabilidad |
|---|---|
| `index.php` | Punto de entrada que redirige a `cliente/index.html` |
| `cliente/index.html` | Portada pública |
| `cliente/paginas/` | Producto, funcionamiento, empresa, ayuda y recuperación informativa |
| `cliente/assets/` | CSS, JavaScript, datos ilustrativos e imágenes |
| `servidor/acceso/` | Procesamiento del ingreso y la salida |
| `servidor/aplicacion/` | Páginas PHP del espacio empresarial y del perfil |
| `servidor/administracion/` | Administración de fuentes, esquema y usuarios de empresa |
| `servidor/plataforma/` | Páginas del superadministrador |
| `servidor/compartido/` | Sesiones, conexión PDO, gestión de fuentes y cuentas, y vistas compartidas |
| `servidor/configuracion.local.php` | Configuración única de la conexión de la plataforma |

### Archivos principales

- `servidor/compartido/sesion.php`: sesión, comprobación de roles, contexto y utilidades de URL.
- `servidor/compartido/base-datos.php`: conexión PDO; carga la configuración desde la carpeta superior.
- `servidor/compartido/fuentes.php`: validaciones y operaciones persistentes de fuentes.
- `servidor/compartido/esquema.php`: lectura y guardado de permisos del esquema por empresa y fuente.
- `servidor/compartido/catalogo-esquema.php`: registro y edición de metadatos de una fuente.
- `servidor/compartido/navegacion.php`: encabezado y menú según el rol.
- `servidor/compartido/vista-fuentes.php`: listado, formulario y detalle de fuentes.
- `servidor/compartido/gestion.php`: permisos, validaciones y operaciones de empresas y cuentas.
- `servidor/compartido/vista-gestion.php`: listados, detalles y formularios de las áreas de gestión.
- `servidor/compartido/pie-marca.php`: fragmento de marca compartido por el pie del login y de los módulos internos; se inserta dentro del footer existente y conserva sus notas técnicas.
- `cliente/assets/css/sitio-publico.css`: diseño exclusivo de las cinco páginas públicas principales.
- `cliente/assets/js/sitio-publico.js`: menú público, ejemplos de Inicio y búsqueda en Ayuda.
- `cliente/assets/js/principal.js`: utilidades y almacenamiento de los módulos internos.

`publico.css` se conserva porque la página de recuperación todavía utiliza ese diseño. Los estilos de acceso y de los paneles mantienen sus archivos propios.

## 6. Instalación local con XAMPP

### 6.1. Requisitos

- XAMPP para Windows con Apache, PHP y el módulo que el panel llama **MySQL**. En la instalación local del grupo, ese módulo ejecuta MariaDB 10.4.32.
- Extensiones `PDO` y `pdo_mysql` habilitadas en el PHP de XAMPP.
- Navegador con JavaScript, cookies y `localStorage` disponibles para los módulos que los utilizan.
- Git, si se obtiene o actualiza el código desde el repositorio.

### 6.2. Preparar las bases de datos

1. Abrir el panel de XAMPP y pulsar **Start** en **Apache** y **MySQL**.
2. Abrir `http://localhost/phpmyadmin/`. Si Apache usa otro puerto, añadirlo a la URL.
3. Desde la pantalla principal de phpMyAdmin, abrir **Importar** y seleccionar `scriptBD_compatible.sql` desde el repositorio, en formato SQL y codificación UTF-8. Este único archivo instala o actualiza las dos bases de datos. Si ya existe una instalación anterior, hacer primero la copia de seguridad descrita abajo.

#### Instalación nueva

El script crea `querybi_ai_pagina` con nueve tablas y `db_empresa_demo` con ocho. Carga las cuentas, fuentes, metadatos y datos sintéticos iniciales en los esquemas vacíos. Comprobar los recuentos que muestra la importación.

#### Actualización de una instalación existente

1. Exportar una copia de `querybi_ai_pagina` antes de actualizar.
2. Revisar si alguna empresa tiene un RUC pendiente o con formato incorrecto. Completar el RUC que corresponde a cada registro. Para la empresa ficticia precargada con RUC `NULL`, dejar que lo asigne la migración.

   ```sql
   SELECT id, nombre_empresa
   FROM querybi_ai_pagina.empresas
   WHERE ruc IS NULL OR ruc NOT REGEXP '^[0-9]{11}$';
   ```

3. Importar el mismo `scriptBD_compatible.sql` en una sola sesión. La actualización asigna `00000000001` exclusivamente a la empresa ficticia precargada si todavía tiene el RUC vacío (`NULL`). Reservar ese valor para la demostración. Si la importación devuelve un error, corregir su causa antes de repetirla.
4. Verificar que `ruc` indique `IS_NULLABLE = NO` y que aparezcan `tipo_dato`, `pregunta_usuario`, `sql_generado`, `fecha_consulta` y `ejemplo_clave`. Reimportar el mismo archivo actualiza una instalación previa del segundo avance y conserva su historial.

### 6.3. Qué contiene y cómo se utiliza cada base

| Base | Contenido | Uso actual |
|---|---|---|
| `querybi_ai_pagina` | Empresas, cuentas, fuentes, esquema, historial, resultados y reportes | PHP guarda y consulta los registros de la plataforma. Los reportes se vinculan con las filas guardadas de cada consulta. |
| `db_empresa_demo` | Datos sintéticos de una tienda: sucursales, empleados, proveedores, clientes, productos, inventario, ventas y detalle | Incluye el esquema y los datos para las consultas de solo lectura de Tienda Demo. |

La plataforma contiene nueve tablas:

- `empresas`
- `usuarios`
- `fuentes_datos`
- `esquema_tablas`
- `esquema_columnas`
- `esquema_relaciones`
- `historial_consultas`
- `resultados_consulta`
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

### 6.4. Conexión de la plataforma

Utilizar el archivo existente:

```text
servidor/configuracion.local.php
```

El archivo incluido en Git sirve como configuración inicial de desarrollo. En la copia que ejecutará Apache, usar los datos de acceso a MariaDB de XAMPP. Si se cambió el puerto del módulo **MySQL** del panel, actualizar `puerto` con ese valor.

La estructura de configuración es la siguiente; sustituir los valores de usuario y contraseña por los de la instalación:

```php
<?php
if (!defined('QBI_SERVIDOR')) {
    http_response_code(403);
    exit;
}

return [
    'host' => '127.0.0.1',
    'puerto' => 3306,
    'nombre' => 'querybi_ai_pagina',
    'usuario' => 'USUARIO_DE_LA_BASE',
    'clave' => 'CONTRASENA_DE_LA_BASE'
];
```

- `host`: servidor de la base de la plataforma, visto desde PHP.
- `puerto`: entero, sin comillas, correspondiente al servicio MySQL o MariaDB.
- `nombre`: base interna de QueryBI; localmente `querybi_ai_pagina`.
- `usuario` y `clave`: credenciales del servidor de bases de datos, distintas de las cuentas web de demostración.

`nombre` indica el esquema de la plataforma. La conexión comercial de Tienda Demo se configura por separado.

Las credenciales asignadas por el profesor se conservan en la copia configurada en su servidor, fuera del historial de Git.

### 6.5. Ejecutar con Apache de XAMPP

1. Colocar `index.php`, `cliente/` y `servidor/` en `C:/xampp/htdocs/querybi-ai/`.
2. Confirmar que **Apache** y **MySQL** estén iniciados en el panel de XAMPP, que las bases estén importadas y que `servidor/configuracion.local.php` en `htdocs` tenga los datos de ese MariaDB.
3. Abrir la raíz del proyecto.

```text
http://localhost/querybi-ai/
```

El `index.php` de la raíz redirige a `cliente/index.html`.

Para acceder directamente al ingreso:

```text
http://localhost/querybi-ai/servidor/acceso/login.php
```

Las URL usan el nombre de carpeta `querybi-ai` y el puerto HTTP 80 de Apache. Si se cambia el nombre o el puerto de Apache, ajustar la URL. El puerto de MariaDB se configura en `servidor/configuracion.local.php`.

### 6.6. Consideraciones de ejecución

- Ejecutar el proyecto completo desde su raíz, conservando ambas carpetas principales.
- Abrir la aplicación mediante HTTP en el servidor PHP; `file://` no ejecuta PHP.
- Live Server por sí solo no procesa el login ni las páginas protegidas.
- Mantener el mismo host y puerto durante las pruebas: `localStorage` depende del origen utilizado.
- Realizar una recarga forzada cuando se actualicen CSS o JavaScript y el navegador conserve versiones anteriores.
- MariaDB debe estar disponible al ingresar y al abrir páginas protegidas. Las páginas públicas estáticas no requieren consultar la base.

### 6.7. Habilitar la lectura de Tienda Demo

1. Importar el único `scriptBD_compatible.sql`. Al final del archivo están las sentencias para crear `querybi_lector_demo` y otorgarle `SELECT` sobre las columnas requeridas. El administrador de MySQL o MariaDB ejecuta esas sentencias con una contraseña propia y el origen desde el que se conecta PHP.
2. Crear `servidor/lectura.local.php` en la instalación con los valores de la cuenta lectora. Restringir el acceso a este archivo al servicio PHP y a quien administra el servidor.

   ```php
   <?php
   if (!defined('QBI_SERVIDOR')) {
       http_response_code(403);
       exit;
   }

   return [
       'host' => '127.0.0.1',
       'puerto' => 3306,
       'base' => 'db_empresa_demo',
       'usuario' => 'querybi_lector_demo',
       'clave' => 'CONTRASEÑA_DE_LA_CUENTA_LECTORA'
   ];
   ```

3. Confirmar que los datos coincidan con los de la fuente Tienda Demo y su referencia `tienda_demo`. Si cambia el motor, host, puerto, base o usuario, actualizar los datos correspondientes y ejecutar la sentencia de enlace del SQL tras verificar la conexión. Al guardar cambios en esos datos, la aplicación desvincula la referencia anterior.
4. Ingresar con una cuenta de Tienda Demo y abrir **Ejemplos → Ejecutar en Tienda Demo**.

`lectura.local.php` queda excluido de Git. La plataforma conserva la referencia `tienda_demo` en su base, y PHP resuelve la contraseña en el archivo privado del servidor. Los ejemplos preparados están disponibles con la fuente habilitada mientras se prepara la cuenta lectora.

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

| Página | Archivo | Contenido |
|---|---|---|
| Inicio | `cliente/index.html` | Propuesta del producto, ejemplo interactivo, funciones, recorrido y casos de uso |
| Producto | `cliente/paginas/producto.html` | Fuentes, esquema, IA, SQL, visualizaciones, reportes y responsabilidades del equipo |
| Cómo funciona | `cliente/paginas/como-funciona.html` | Conectar, configurar, preguntar y explorar resultados |
| Nosotros | `cliente/paginas/nosotros.html` | Propósito de la marca, principios y enfoque de trabajo |
| Ayuda | `cliente/paginas/ayuda.html` | 20 preguntas en cinco categorías y búsqueda local |

Se utiliza una presentación de producto completo, según el enfoque del frontend solicitado para el curso. La descripción comercial de una función no acredita que su integración de servidor esté terminada en el primer hito; su estado real aparece en este README.

Las cinco páginas cargan `sitio-publico.css` y `sitio-publico.js`, sin depender de los estilos ni de los scripts de los paneles.

El ejemplo de Inicio alterna entre ventas mensuales, productos y ciudades. Utiliza datos y SQL preparados en el JavaScript público; no ejecuta consultas ni depende de la fuente habilitada en el panel. Es independiente de los ejemplos internos sujetos al catálogo empresarial.

Ayuda permite buscar en preguntas y respuestas sin distinguir mayúsculas ni tildes. Filtra las categorías, muestra las coincidencias, despliega las respuestas encontradas, informa cuando no hay resultados y permite limpiar la búsqueda. Este proceso se realiza en el navegador, sin modificar datos empresariales.

La navegación y las preguntas frecuentes se pueden consultar sin JavaScript; el buscador y los selectores interactivos se muestran al habilitar sus funciones.

El acceso y los paneles utilizan sus propias hojas de estilo, ajustadas a la misma identidad visual de la web pública. La actualización conserva la estructura funcional, los formularios y los avisos sobre funciones pendientes. El pie de marca compartido sustituye el crédito académico y mantiene las notas técnicas existentes.

### 8.2. Autenticación y sesiones

El ingreso se valida en PHP mediante PDO y consultas preparadas sobre MariaDB. Las cuentas iniciales son de demostración, pero su autenticación utiliza los registros de la base de datos.

Las páginas protegidas comprueban la sesión y el rol:

- Sin sesión, se redirige al formulario de ingreso.
- Con un rol no autorizado, se responde con acceso denegado.
- Cada solicitud protegida vuelve a comprobar la cuenta, su rol y el estado de su empresa.
- Si la base no está disponible, se responde con un mensaje controlado y código 503.
- El cierre de sesión se procesa mediante una solicitud POST y sigue disponible aunque falle la BD.
- Los formularios de ingreso y salida utilizan un token de protección CSRF.

La información disponible en JavaScript se utiliza como contexto de la interfaz. La autorización de las páginas se decide en el servidor.

### 8.3. Panel empresarial

Muestra:

- Cantidad de registros del historial.
- Cantidad de preguntas pendientes.
- Cantidad de reportes guardados.
- Actividad reciente.
- Accesos a preguntas y ejemplos.

El panel consulta los indicadores y la actividad reciente de la cuenta desde la base de datos.

### 8.4. Consultas escritas

La pantalla Consultas permite:

1. Seleccionar una fuente habilitada del catálogo de su empresa, obtenido desde MariaDB.
2. Escribir una pregunta de entre 5 y 1000 caracteres.
3. Pulsar **Enviar pregunta**.
4. Revisar el estado o las filas en **Detalle de consulta**.

Con **Tienda Demo** seleccionada, **Preguntas disponibles en Tienda Demo** muestra las cuatro preguntas que se pueden ejecutar y permite cargar una en el formulario. El servidor reconoce esas preguntas y sus variantes registradas, independientemente de las mayúsculas, las tildes y los espacios consecutivos. Por ejemplo, *Ventas mensuales del primer trimestre de 2025* ejecuta la consulta de importes mensuales.

La pregunta original y su resultado quedan asociados a la cuenta, la empresa y la fuente. La ejecución usa el catálogo predefinido de SQL y las mismas comprobaciones de permisos que **Ejemplos**. Un resultado con filas se puede guardar como reporte desde el detalle y descargar como CSV.

Las preguntas fuera del catálogo, las enviadas a otras fuentes y las consultas compatibles con la lectura de Tienda Demo por configurar quedan registradas como **Pendiente**. El servidor rechaza el registro con una fuente ajena o deshabilitada.

### 8.5. Ejemplos de consultas

**Ver ejemplo preparado** usa las preguntas, filas y SQL de referencia de `cliente/assets/datos/ejemplos.json`. **Ejecutar en Tienda Demo** ejecuta una de cuatro consultas predefinidas de lectura y muestra los datos obtenidos, el gráfico y el SQL que se ejecutó.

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

Guardar configura una fuente; no comprueba la conexión con la base empresarial,
no ejecuta SQL y no descubre automáticamente su esquema. La habilitación es
un estado del catálogo, no una prueba de conectividad.

El formulario de fuentes registra la configuración del catálogo. La contraseña de lectura y la referencia se habilitan según el procedimiento de la sección 6.7. El esquema registrado se revisa por separado.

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

### 8.12. Perfil y recuperación de acceso

El perfil muestra desde PHP el nombre, correo, rol y ámbito de la cuenta
autenticada.

Permite guardar un nombre de presentación para el saludo del panel.
Esta preferencia pertenece a la cuenta actual en el navegador y no
modifica sus credenciales ni permisos.

El nombre debe tener entre 2 y 80 caracteres. Si el almacenamiento falla,
se conserva la preferencia anterior y se muestra un mensaje de error.

El usuario puede restablecer sus datos locales después de confirmar
la operación. Se eliminan únicamente las claves correspondientes
a su cuenta; se conservan las de otras cuentas y otras aplicaciones.

El cambio de contraseña y la recuperación por correo están pendientes
de integración. La página de recuperación explica esta limitación
y permite volver al ingreso o consultar la ayuda.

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

Las restricciones de acceso a páginas se comprueban mediante la sesión PHP.

### Restablecer la demostración

Desde Mi perfil se pueden restablecer los datos locales de la cuenta actual.

La acción elimina sus registros locales y permite volver a cargar los valores iniciales.

No modifica las cuentas ni las fuentes de MariaDB, ni elimina los datos locales correspondientes a otras cuentas.

## 10. Pruebas y evidencias

### Pruebas ejecutables en Windows

Desde la raíz del repositorio, ejecutar en PowerShell con Python 3.9 o posterior. El ejemplo usa los binarios de XAMPP. Para probar MySQL, indicar la carpeta `bin` de esa instalación.

```powershell
py -3 .\pruebas\verificar.py --php 'C:\xampp\php\php.exe' --mysql-bin 'C:\xampp\mysql\bin' --resultado "$env:TEMP\querybi-resultados.json"
```

La suite usa los binarios de XAMPP para levantar una instancia de MariaDB y un servidor PHP temporales en `127.0.0.1`. Importa el SQL unificado, usa datos de demostración y elimina su entorno al terminar. La prueba manual en el navegador se hace con **Apache** y **MySQL** iniciados desde el panel de XAMPP. Python se utiliza solo para las pruebas automatizadas.

La verificación cubre la importación y reimportación del SQL, la aplicación publicada en una subcarpeta, el acceso por rol, la gestión de usuarios y fuentes por empresa, el registro de metadatos y los permisos de esquema, el envío de preguntas, las cuatro lecturas de Tienda Demo y los reportes con descarga CSV. `--resultado` guarda un JSON con la versión del motor y, por cada caso ejecutado, su código, requisito, entrada, resultado esperado, resultado obtenido y estado. `--sql-anterior` permite importar primero una copia del SQL del primer hito para verificar la actualización.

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
| Enviar una pregunta fuera del catálogo y abrir otra sesión con la misma cuenta | La pregunta pendiente aparece en el historial y en el panel |
| Enviar *Ventas mensuales del primer trimestre de 2025* a Tienda Demo desde Consultas | El detalle muestra las tres filas guardadas y permite guardar un reporte y descargar el CSV |
| Pedir el número de ventas, o cambiar el período de la pregunta mensual | La pregunta queda pendiente para preservar el significado y el período solicitados |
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

## 11. Cierre del primer hito y desarrollo posterior

### Para cerrar el primer hito

- Comprobar en XAMPP la navegación, los formularios y las restricciones reales por rol.
- Demostrar el registro y la consulta de una fuente persistida en MariaDB.
- Verificar el script inicial, sus tablas, relaciones y datos de prueba.
- Preparar las evidencias de navegación, validación y persistencia.
- Mantener el README y el repositorio actualizados.
- Completar el informe, ERD, diccionario de datos y propuesta de investigación
  con el alcance y los entregables exigidos por el curso.

La autenticación, las fuentes, los permisos del esquema, las cuentas, las empresas, el historial y los reportes están conectados a la base de datos.

### Desarrollo posterior según la priorización de hitos

El primer hito requiere al menos un flujo de registro y consulta persistente;
no exige completar todos los módulos. Las siguientes tareas describen evolución
pendiente del producto y no una lista de requisitos obligatorios del primer hito:

- Integrar el procesamiento de lenguaje natural, la generación y validación SQL
  y las consultas de lectura autorizadas en los hitos que exigen IA real.
- Desarrollar la gestión de contraseñas y recuperación conforme al alcance acordado.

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

Las cuentas incluidas en este proyecto son exclusivamente de demostración.

## 13. Publicación por FTP en el servidor del curso

La instalación del curso usa MySQL en Laragon. Confirmar la versión del servicio con `SELECT VERSION()` y comprobar que el servidor web procese PHP, permita sesiones y tenga habilitado `pdo_mysql`.

### Preparación de datos

1. Entregar `scriptBD_compatible.sql` al profesor para que lo importe en MySQL siguiendo la sección 6.2. Deben quedar disponibles `querybi_ai_pagina` y `db_empresa_demo`.
2. Confirmar el host, puerto y credenciales que usará PHP para acceder a la base de la plataforma.
3. Pedir que se cree la cuenta lectora de Tienda Demo con las sentencias comentadas al final del mismo SQL. La sección 6.7 detalla los permisos y la conexión de esa cuenta.

### Transferencia de la aplicación

1. Comprobar el funcionamiento local.
2. Subir por FTP `index.php`, `cliente/` y `servidor/` a la carpeta web asignada, conservando la estructura y los nombres exactos. En actualizaciones, conservar las copias de `servidor/configuracion.local.php` y `servidor/lectura.local.php` ya configuradas en el destino.
3. Configurar en el destino `servidor/configuracion.local.php` con los datos de la plataforma y `servidor/lectura.local.php` con los de Tienda Demo. Verificar que la fuente de demostración quede asociada a su referencia de lectura según la sección 6.7.
4. Entregar el README, el SQL y las pruebas junto con el repositorio o por el canal indicado por el profesor. Mantener fuera de la carpeta web esos archivos, `.git` y `prueba_conexion.php`.

### Verificación en el destino

- Abrir desde otro equipo la URL HTTP o HTTPS asignada por el profesor y comprobar que la raíz del proyecto redirija al inicio.
- Revisar las cinco páginas públicas y la carga de CSS, JavaScript e imágenes.
- Ingresar con las cuentas de demostración y comprobar los permisos por rol.
- Registrar y recuperar una fuente en la base del servidor.
- Ejecutar una consulta de Tienda Demo para comprobar el resultado y su historial. Guardar el resultado como reporte y descargar el CSV.
- Probar el cierre de sesión.
- Comprobar las funciones locales desde el navegador utilizado en la demostración.

La URL publicada tiene su propio almacenamiento local en cada navegador. Las preguntas, resultados y reportes persistidos se recuperan de MySQL al ingresar con la cuenta correspondiente.

GitHub almacena el código y su historial. GitHub Pages por sí solo no procesa PHP ni ejecuta el acceso y las operaciones de servidor de esta aplicación.

## 14. Problemas frecuentes

| Situación | Qué revisar |
|---|---|
| El login muestra servicio no disponible | Servicio MySQL o MariaDB iniciado, extensión `pdo_mysql`, credenciales y nombre de base en la configuración |
| La raíz no abre correctamente en XAMPP | Apache iniciado en el panel de XAMPP, puerto HTTP correcto y `index.php` en `C:/xampp/htdocs/querybi-ai/` |
| El navegador descarga PHP o muestra su código | El servidor utilizado no está procesando PHP |
| CSS, JavaScript o imágenes no aparecen | Estructura `cliente/assets/`, rutas relativas, nombres exactos y recarga forzada |
| Cambios de diseño no se reflejan | Caché del navegador; recargar con Ctrl + F5 |
| El SQL informa que el RUC debe tener 11 dígitos | Revisar y corregir los RUC pendientes con la consulta de la sección 6.2 |
| Una fuente nueva tiene el esquema vacío | Abrir Esquema y permisos y registrar sus tablas, campos y relaciones |
| No aparecen preguntas o reportes en otro equipo | Confirmar que se accedió a la misma instalación y con la misma cuenta |
| Una cuenta registrada no puede ingresar | Revisar que el correo, la contraseña y los estados de la cuenta y la empresa sean correctos |
| La recuperación no envía un correo | El envío y el cambio de contraseña todavía no están integrados |
| Abrir archivos compartidos o de configuración devuelve acceso denegado | Son archivos internos; se utilizan a través de las páginas de la aplicación |

## 15. Equipo

- Universidad: Universidad Nacional del Santa.
- Escuela profesional: Ingeniería de Sistemas e Informática.
- Curso: Aplicaciones Distribuidas I.
- Grupo: 04.
- Proyecto: QueryBI AI.
