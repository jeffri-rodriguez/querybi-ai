"""Pruebas de integración con un servidor PHP y una base temporal en localhost."""

import argparse
from contextlib import ExitStack
from datetime import datetime, timezone
from decimal import Decimal
from html.parser import HTMLParser
from http.cookiejar import CookieJar
from pathlib import Path
import base64
import csv
import io
import hashlib
import json
import re
import secrets
import shutil
import socket
import socketserver
import threading
from email import policy
from email.parser import BytesParser
import subprocess
import tempfile
import time
from urllib.error import HTTPError
from urllib.parse import parse_qs, quote, urlencode, urlsplit
from urllib.request import build_opener, HTTPRedirectHandler, HTTPCookieProcessor, ProxyHandler, Request


PROYECTO = Path(__file__).resolve().parents[1]
ARCHIVO_SQL = PROYECTO / "database" / "sql" / "scriptBD_compatible.sql"
PREFIJO_WEB = "/querybi-ai/"
APP = "presentacion/aplicacion/"
ADM = "presentacion/administracion/"
PLATAFORMA = "presentacion/plataforma/"
LOGIN = "presentacion/acceso/login.php"
CREAR = "?accion=nuevo"
SIN_VENTANA = getattr(subprocess, "CREATE_NO_WINDOW", 0)


def verificar(condicion, mensaje):
    if not condicion:
        raise AssertionError(mensaje)


def comando(args, entrada=None, cwd=None, segundos=45):
    proceso = subprocess.run(
        args, input=entrada, cwd=cwd, capture_output=True, timeout=segundos,
        creationflags=SIN_VENTANA,
    )
    if proceso.returncode:
        detalle = proceso.stderr.decode("utf-8", errors="replace").strip()
        if not detalle and list(map(str, args[1:3])) in (["artisan", "optimize"], ["artisan", "querybi:verificar"], ["artisan", "optimize:clear"]):
            detalle = proceso.stdout.decode("utf-8", errors="replace").strip()
        raise RuntimeError(detalle or f"Falló {Path(args[0]).name} ({proceso.returncode}).")
    return proceso.stdout.decode("utf-8", errors="replace").strip()


def puerto_libre():
    with socket.socket() as reserva:
        reserva.bind(("127.0.0.1", 0))
        return reserva.getsockname()[1]


def iniciar(args, cwd, registro, puerto, recursos):
    with registro.open("wb") as salida:
        proceso = subprocess.Popen(
            args, cwd=cwd, stdout=salida, stderr=subprocess.STDOUT, creationflags=SIN_VENTANA,
        )
    recursos.callback(detener, proceso)
    for _ in range(100):
        if proceso.poll() is not None:
            raise RuntimeError(registro.read_text(encoding="utf-8", errors="replace"))
        try:
            with socket.create_connection(("127.0.0.1", puerto), timeout=0.2):
                return
        except OSError:
            time.sleep(0.15)
    raise RuntimeError(f"El servicio de prueba no respondió en localhost:{puerto}.")


def detener(proceso):
    if proceso.poll() is not None:
        return
    proceso.terminate()
    try:
        proceso.wait(timeout=8)
    except subprocess.TimeoutExpired:
        proceso.kill()
        proceso.wait(timeout=5)


class SmtpPrueba(socketserver.StreamRequestHandler):
    def handle(self):
        self.wfile.write(b"220 localhost SMTP de pruebas\r\n")
        while linea := self.rfile.readline():
            orden = linea.upper()
            if orden.startswith((b"EHLO ", b"HELO ")):
                self.wfile.write(b"250 localhost\r\n")
            elif orden.startswith(b"MAIL FROM:"):
                self.wfile.write(b"250 OK\r\n")
            elif orden.startswith(b"RCPT TO:"):
                self.wfile.write(b"550 Destinatario rechazado por la prueba\r\n" if self.server.rechazar else b"250 OK\r\n")
            elif orden.startswith(b"DATA"):
                self.wfile.write(b"354 Fin con punto\r\n")
                contenido = []
                while dato := self.rfile.readline():
                    if dato == b".\r\n":
                        break
                    contenido.append(dato[1:] if dato.startswith(b"..") else dato)
                self.server.mensajes.append(BytesParser(policy=policy.default).parsebytes(b"".join(contenido)))
                self.wfile.write(b"250 Mensaje capturado\r\n")
            elif orden.startswith(b"QUIT"):
                self.wfile.write(b"221 Adios\r\n")
                return
            else:
                self.wfile.write(b"250 OK\r\n")


class BuzonPrueba(socketserver.ThreadingTCPServer):
    daemon_threads = True

    def __init__(self):
        super().__init__(("127.0.0.1", 0), SmtpPrueba)
        self.mensajes = []
        self.rechazar = False


class Entorno:
    def __init__(self, opciones, carpeta, recursos):
        self.carpeta = carpeta
        self.web = carpeta / "web"
        self.app = self.web / "querybi-ai"
        self.app.mkdir(parents=True)
        shutil.copy2(PROYECTO / "index.php", self.app / "index.php")
        shutil.copy2(PROYECTO / "artisan", self.app / "artisan")
        shutil.copy2(PROYECTO / "composer.json", self.app / "composer.json")
        shutil.copy2(PROYECTO / "composer.lock", self.app / "composer.lock")
        verificar((PROYECTO / "vendor" / "autoload.php").is_file(),
                  "Ejecuta composer install antes de las pruebas.")
        for nombre in ("app", "bootstrap", "config", "database", "public", "resources", "routes", "vendor"):
            shutil.copytree(PROYECTO / nombre, self.app / nombre,
                            ignore=shutil.ignore_patterns("packages.php", "services.php") if nombre == "bootstrap" else None)
        for nombre in ("app/private", "app/public", "framework/cache/data", "framework/sessions",
                       "framework/testing", "framework/views", "logs"):
            (self.app / "storage" / nombre).mkdir(parents=True, exist_ok=True)

        mysql_bin = opciones.mysql_bin.resolve(strict=True)
        mysqld = mysql_bin / "mysqld.exe"
        mysql = mysql_bin / "mysql.exe"
        datos = carpeta / "db"
        temporales = carpeta / "db-temporales"
        temporales.mkdir()
        self.puerto_db = puerto_libre()
        version = comando([mysqld, "--no-defaults", "--version"])
        maria = "mariadb" in version.lower()
        base = [mysqld, "--no-defaults", f"--datadir={datos}", f"--tmpdir={temporales}", "--console"]
        if maria:
            inicializar = next((mysql_bin / nombre for nombre in (
                "mysql_install_db.exe", "mariadb-install-db.exe",
            ) if (mysql_bin / nombre).is_file()), None)
            verificar(inicializar is not None, "Falta mysql_install_db.exe en la carpeta de MariaDB.")
            comando([inicializar, f"--datadir={datos}", f"--port={self.puerto_db}", "--silent"],
                    cwd=temporales, segundos=90)
        else:
            base.append(f"--basedir={mysql_bin.parent}")
            comando([*base, "--initialize-insecure"], cwd=temporales, segundos=90)
            base.extend(["--mysqlx=OFF", "--skip-log-bin", "--no-monitor"])
        iniciar([*base, "--bind-address=127.0.0.1", f"--port={self.puerto_db}"],
                temporales, carpeta / "mysql.log", self.puerto_db, recursos)
        self.mysql = [
            mysql, "--no-defaults", "--protocol=tcp", "--host=127.0.0.1",
            f"--port={self.puerto_db}", "--user=root", "--default-character-set=utf8mb4",
            "--batch", "--raw", "--skip-column-names",
        ]
        if not maria:
            self.mysql.append("--ssl-mode=DISABLED")
        version, ruta_datos = self.sql("SELECT VERSION(), @@datadir;").split("\t", 1)
        verificar(Path(ruta_datos).resolve() == datos.resolve(), "La conexión no pertenece a la base temporal.")
        self.version = version
        self.sesiones = carpeta / "sesiones-php"
        self.sesiones.mkdir()

        php = opciones.php.resolve(strict=True)
        php_cli = [php]
        if "pdo_mysql" not in comando([php, "-m"]).splitlines():
            dll = php.parent / "ext" / "php_pdo_mysql.dll"
            verificar(dll.is_file(), "Habilita pdo_mysql en el PHP que usará la prueba.")
            php_cli.extend(["-n", "-d", f"extension_dir={dll.parent}", "-d", "extension=pdo_mysql"])
        self.php_cli = php_cli
        self.buzon = BuzonPrueba()
        recursos.callback(self.buzon.server_close)
        hilo_buzon = threading.Thread(target=self.buzon.serve_forever, daemon=True)
        hilo_buzon.start()
        recursos.callback(self.buzon.shutdown)
        puerto = puerto_libre()
        verificar(puerto != self.puerto_db, "No se pudieron reservar puertos separados para PHP y la base.")
        self.url = f"http://127.0.0.1:{puerto}{PREFIJO_WEB}"
        clave_app = base64.b64encode(secrets.token_bytes(32)).decode("ascii")
        (self.app / ".env").write_text(
            f'APP_NAME="QueryBI AI"\nAPP_ENV=testing\nAPP_KEY=base64:{clave_app}\nAPP_DEBUG=false\n'
            f'DB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT={self.puerto_db}\n'
            'DB_DATABASE=rkhklybi_QueryBI\nDB_USERNAME=root\nDB_PASSWORD=\n'
            'SESSION_DRIVER=file\nCACHE_STORE=file\nAPP_LOCALE=es\nGEMINI_API_KEY=\n'
            f'APP_URL={self.url.rstrip("/")}\nMAIL_MAILER=smtp\nMAIL_SCHEME=smtp\nMAIL_HOST=127.0.0.1\nMAIL_PORT={self.buzon.server_address[1]}\n'
            'MAIL_FROM_ADDRESS=no-reply@querybi.test\nMAIL_FROM_NAME="QueryBI AI"\n', encoding="utf-8",
        )
        iniciar([*php_cli, "-d", f"session.save_path={self.sesiones}", "-d", "display_errors=0",
                 "-S", f"127.0.0.1:{puerto}", "-t", str(self.web), str(PROYECTO / "pruebas" / "router.php")],
                self.app, carpeta / "php.log", puerto, recursos)

    def sql(self, entrada):
        if isinstance(entrada, str):
            entrada = entrada.encode("utf-8")
        return comando(self.mysql, entrada, self.carpeta).replace("\r\n", "\n")

    def configurar_lector(self):
        clave = "Lector-Prueba-" + secrets.token_hex(16)
        self.clave_lector = clave
        lineas = ARCHIVO_SQL.read_text(encoding="utf-8").splitlines()
        sentencias = [linea[3:] for linea in lineas if linea.startswith(("-- CREATE USER ", "-- GRANT SELECT "))]
        verificar(len(sentencias) == 5, "El SQL debe incluir la creación del lector y los cuatro permisos.")
        self.sql("\n".join(sentencias).replace("REEMPLAZAR_CLAVE", clave))
        self.sql(f"UPDATE rkhklybi_QueryBI.fuentes_datos SET puerto={self.puerto_db} WHERE id=1;")
        with (self.app / ".env").open("a", encoding="utf-8") as entorno:
            entorno.write(f'TIENDA_DEMO_HOST=127.0.0.1\nTIENDA_DEMO_PORT={self.puerto_db}\n'
                          f'TIENDA_DEMO_DATABASE=rkhklybi_QueryBI_TiendaDemo\nTIENDA_DEMO_USERNAME=querybi_lector_demo\nTIENDA_DEMO_PASSWORD={clave}\n')


class SinRedireccion(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


class FormularioEsquema(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.revision = ""
        self.permisos = {grupo: [] for grupo in ("tablas", "columnas", "relaciones")}
        self.feed(html)

    def handle_starttag(self, tag, atributos):
        if tag != "input":
            return
        valores = dict(atributos)
        if valores.get("name") == "revision":
            self.revision = valores["value"]
        if "data-permiso" in valores and "checked" in valores:
            self.permisos[valores["data-permiso"]].append(int(valores["value"]))


class Cliente:
    def __init__(self, url):
        self.url = url
        self.navegador = build_opener(ProxyHandler({}), SinRedireccion(), HTTPCookieProcessor(CookieJar()))

    def pedir(self, ruta, estado=200, datos=None, contiene=None, excluye=None):
        carga = None if datos is None else urlencode(datos, doseq=True).encode("ascii")
        try:
            respuesta = self.navegador.open(self.url + ruta, carga, timeout=15)
        except HTTPError as error:
            respuesta = error
        with respuesta:
            cuerpo = respuesta.read()
            texto = cuerpo.decode("utf-8", errors="replace")
            codigo = respuesta.getcode()
            verificar(codigo == estado, f"{ruta or '/'} respondió {codigo}; se esperaba {estado}.")
            if contiene is not None:
                verificar(contiene in texto, f"{ruta} no mostró «{contiene}».")
            if excluye is not None:
                verificar(excluye not in texto, f"{ruta} mostró texto fuera de su alcance.")
            return texto, respuesta.headers, cuerpo

    def token(self, ruta):
        texto, _, _ = self.pedir(ruta)
        campo = re.search(r'name="_token"\s+value="([A-Za-z0-9]{40})"', texto)
        verificar(campo is not None, f"No se encontró el token del formulario en {ruta}.")
        return campo[1]

    def enviar(self, ruta, datos, estado=303, contiene=None, token=None, formulario=None):
        token = self.token(formulario or ruta) if token is None else token
        _, cabeceras, _ = self.pedir(ruta, estado, {"_token": token, **datos}, contiene)
        ubicacion = cabeceras.get("Location")
        if ubicacion:
            ruta = urlsplit(ubicacion)
            return ruta.path + ("?" + ruta.query if ruta.query else "")
        return None

    def entrar(self, correo, clave, panel=APP + "panel.php"):
        destino = self.enviar(LOGIN, {"correo": correo, "clave": clave})
        verificar(destino == PREFIJO_WEB + panel, f"La sesión no abrió el panel esperado para {correo}.")


class ClienteApi:
    def __init__(self, url):
        self.url = url + "api/v1/"
        self.navegador = build_opener(ProxyHandler({}), SinRedireccion())
        self.token = None

    def pedir(self, ruta, estado=200, metodo="GET", datos=None, contenido=None, tipo="application/json"):
        cabeceras = {"Accept": "application/json"}
        if self.token:
            cabeceras["Authorization"] = "Bearer " + self.token
        if datos is not None:
            contenido = json.dumps(datos, ensure_ascii=False).encode("utf-8")
        if contenido is not None:
            cabeceras["Content-Type"] = tipo
        solicitud = Request(self.url + ruta, data=contenido, headers=cabeceras, method=metodo)
        try:
            respuesta = self.navegador.open(solicitud, timeout=40)
        except HTTPError as error:
            respuesta = error
        with respuesta:
            cuerpo = respuesta.read()
            verificar(respuesta.getcode() == estado, f"API {metodo} {ruta} respondió {respuesta.getcode()}, se esperaba {estado}.")
            verificar("no-store" in respuesta.headers.get("Cache-Control", ""), "La API no protege su respuesta de caché.")
            if estado == 204:
                verificar(not cuerpo, "La respuesta 204 debe estar vacía.")
                return None, respuesta.headers
            verificar(respuesta.headers.get_content_type() == "application/json", "La API respondió con un formato distinto de JSON.")
            return json.loads(cuerpo), respuesta.headers

    def entrar(self, correo, clave):
        cuerpo, _ = self.pedir("auth/login", metodo="POST", datos={"correo": correo, "clave": clave})
        self.token = cuerpo["datos"]["token"]
        verificar(re.fullmatch(r"[a-f0-9]{64}", self.token) is not None, "El token de acceso no tiene el formato esperado.")
        return cuerpo["datos"]


def id_redireccion(destino, campo):
    return int(parse_qs(urlsplit(destino).query)[campo][0])


def probar(entorno, opciones, casos):
    def caso(codigo, requisito, entrada, esperado, ejecutar):
        registro = {"id": codigo, "requisito": requisito, "entrada": entrada, "esperado": esperado}
        casos.append(registro)
        try:
            registro.update(obtenido=ejecutar(), estado="Aprobado")
        except Exception as error:
            registro.update(obtenido=str(error), estado="Falló")
            raise
        print(f"{codigo} | Aprobado | {registro['obtenido']}", flush=True)

    def instalar():
        capturas_anteriores = {}
        if opciones.sql_anterior:
            entorno.sql(opciones.sql_anterior.read_bytes())
            # Representa actividad real ya almacenada por la versión anterior.
            id_anterior = int(entorno.sql("INSERT INTO rkhklybi_QueryBI.historial_consultas "
                "(empresa_id,usuario_id,fuente_id,pregunta_usuario,tipo,estado,estado_validacion,sql_generado) "
                "VALUES (1,2,1,'Consulta conservada del avance anterior','pregunta','Completada','Valida','SELECT id FROM ventas'); SELECT LAST_INSERT_ID();"))
            entorno.sql("INSERT INTO rkhklybi_QueryBI.resultados_consulta (consulta_id,columnas,filas,filas_guardadas) "
                f"VALUES ({id_anterior},'[\"id\"]','[[1]]',1); "
                "INSERT INTO rkhklybi_QueryBI.reportes (consulta_id,titulo) "
                f"VALUES ({id_anterior},'Reporte conservado del avance anterior');")
            consultas_integridad = {
                "empresas": "SELECT id,nombre_empresa,correo_contacto,ruc,estado FROM rkhklybi_QueryBI.empresas ORDER BY id;",
                "usuarios": "SELECT id,nombre,email,SHA2(password,256),rol,activo FROM rkhklybi_QueryBI.usuarios ORDER BY id;",
                "fuentes": "SELECT id,empresa_id,host,puerto,nombre_bd,usuario_db,referencia_credencial,habilitada FROM rkhklybi_QueryBI.fuentes_datos ORDER BY id;",
                "metadatos": "SELECT id,fuente_id,nombre_columna,tipo_dato,habilitada FROM rkhklybi_QueryBI.esquema_columnas ORDER BY id;",
                "relaciones": "SELECT id,fuente_id,nombre_restriccion,posicion,columna_referenciada_id,columna_foranea_id,habilitada FROM rkhklybi_QueryBI.esquema_relaciones ORDER BY id;",
                "historial": f"SELECT id,pregunta_usuario,estado,sql_generado FROM rkhklybi_QueryBI.historial_consultas WHERE id={id_anterior};",
                "resultado": f"SELECT columnas,filas,filas_guardadas FROM rkhklybi_QueryBI.resultados_consulta WHERE consulta_id={id_anterior};",
                "reporte": f"SELECT consulta_id,titulo FROM rkhklybi_QueryBI.reportes WHERE consulta_id={id_anterior};",
                "ventas": "SELECT id,fecha_venta,total_importe FROM rkhklybi_QueryBI_TiendaDemo.ventas ORDER BY id;",
            }
            capturas_anteriores = {nombre: entorno.sql(consulta) for nombre, consulta in consultas_integridad.items()}
        entorno.sql(ARCHIVO_SQL.read_bytes())
        if opciones.sql_anterior:
            for nombre, consulta in consultas_integridad.items():
                verificar(entorno.sql(consulta) == capturas_anteriores[nombre], f"La actualización del avance anterior alteró {nombre}.")
        cantidad = entorno.sql(
            "SELECT COUNT(*) FROM information_schema.TABLES "
            "WHERE TABLE_SCHEMA IN ('rkhklybi_QueryBI','rkhklybi_QueryBI_TiendaDemo') AND TABLE_TYPE='BASE TABLE';"
        )
        verificar(cantidad == "20", "La importación no produjo las 20 tablas previstas.")
        verificar(entorno.sql(
            "SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='rkhklybi_QueryBI' "
            "AND TABLE_NAME='empresas' AND COLUMN_NAME='ruc';"
        ) == "NO", "La columna ruc permite valores vacíos en el esquema.")
        verificar(entorno.sql(
            "SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='rkhklybi_QueryBI' "
            "AND TABLE_NAME='fuentes_datos' AND COLUMN_NAME='credencial_cifrada';"
        ) == "text", "El instalador no creó la columna de credencial cifrada.")
        columnas_ia = ("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='rkhklybi_QueryBI' "
                      "AND TABLE_NAME='historial_consultas' AND COLUMN_NAME IN ('modelo_ia','metodo_ia','duracion_generacion_ms','sql_ejecutado');")
        verificar(entorno.sql(columnas_ia) == "4", "El script no creó los metadatos de IA y SQL ejecutado.")
        # Simular el esquema anterior y comprobar las migraciones de Laravel.
        entorno.sql("DROP TABLE rkhklybi_QueryBI.evaluaciones_ia; DROP TABLE rkhklybi_QueryBI.tokens_recuperacion; DROP TABLE rkhklybi_QueryBI.tokens_api; ALTER TABLE rkhklybi_QueryBI.fuentes_datos DROP COLUMN credencial_cifrada; "
                    "ALTER TABLE rkhklybi_QueryBI.historial_consultas DROP COLUMN modelo_ia, DROP COLUMN metodo_ia, DROP COLUMN duracion_generacion_ms, DROP COLUMN sql_ejecutado;")
        comando([*entorno.php_cli, "artisan", "migrate", "--force", "--no-ansi"], cwd=entorno.app)
        verificar(entorno.sql(
            "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='rkhklybi_QueryBI' "
            "AND TABLE_NAME='fuentes_datos' AND COLUMN_NAME='credencial_cifrada';"
        ) == "1", "La migración de Laravel no agregó la credencial cifrada.")
        verificar(entorno.sql(columnas_ia) == "4", "La migración de Laravel no agregó los metadatos de IA y SQL ejecutado.")
        verificar(entorno.sql("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='rkhklybi_QueryBI' AND TABLE_NAME='tokens_api';") == "1",
                  "La migración de Laravel no creó la tabla de tokens API.")
        verificar(entorno.sql("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='rkhklybi_QueryBI' AND TABLE_NAME='evaluaciones_ia';") == "1",
                  "La migración de Laravel no creó las evaluaciones de IA.")
        verificar(entorno.sql("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='rkhklybi_QueryBI' AND TABLE_NAME='tokens_recuperacion';") == "1",
                  "La migración de Laravel no creó los tokens de recuperación.")
        entorno.configurar_lector()
        modo = "Actualización del avance anterior con registros conservados" if opciones.sql_anterior else "Instalación nueva"
        return f"{modo}: 20 tablas, migraciones de credenciales, IA, API, evaluación y recuperación, RUC obligatorio y cuenta lectora lista en {entorno.version}."

    caso("BD-01", "Instalación de la base de datos", "Importar el SQL unificado y habilitar el lector",
         "Ambos esquemas, 20 tablas y RUC obligatorio.", instalar)
    visitante, superadmin, admin, usuario, nueva_sesion, otra_empresa = (
        Cliente(entorno.url) for _ in range(6)
    )

    def acceso():
        _, cabeceras, _ = visitante.pedir("", 302)
        verificar(urlsplit(cabeceras.get("Location")).path == PREFIJO_WEB + "presentacion/index.html", "La raíz no abre la portada de Laravel.")
        visitante.pedir("presentacion/index.html", contiene='href="acceso/login.php"')
        for pagina in ("producto", "como-funciona", "nosotros", "ayuda", "recuperar-contrasena"):
            visitante.pedir(f"presentacion/paginas/{pagina}.html", contiene='href="../acceso/login.php"')
        visitante.pedir("presentacion/assets/css/estilos.css")
        for ruta in ("database/sql/scriptBD_compatible.sql", "README.md", "pruebas/verificar.py", ".env",
                     "vendor/autoload.php", "resources/views/publico/inicio.blade.php"):
            visitante.pedir(ruta, 403)
        for interno in ("presentacion/compartido/sesion.php", "logica-negocio/consultas.php", "acceso-datos/base-datos.php",
                        "acceso-datos/configuracion.local.php", "acceso-datos/lectura.local.php"):
            visitante.pedir(interno, 404)
        visitante.pedir(APP + "historial.php", 303)
        superadmin.entrar("superadmin@querybi.test", "SuperDemo2026!", PLATAFORMA + "panel.php")
        admin.entrar("admin@tienda.test", "AdminDemo2026!")
        usuario.entrar("usuario@tienda.test", "UsuarioDemo2026!")
        nueva_sesion.entrar("usuario@tienda.test", "UsuarioDemo2026!")
        usuario.pedir(ADM + "usuarios.php", 403)
        superadmin.pedir(APP + "consultas.php", 403)
        sesion_cierre = Cliente(entorno.url)
        sesion_cierre.entrar("usuario@tienda.test", "UsuarioDemo2026!")
        destino = sesion_cierre.enviar("presentacion/acceso/salir.php", {}, formulario=APP + "panel.php")
        verificar(destino == PREFIJO_WEB + LOGIN, "El cierre de sesión no regresó al ingreso.")
        sesion_cierre.pedir(APP + "historial.php", 303)
        return "La portada MVC, los tres roles, el cierre de sesión y los accesos restringidos responden."

    caso("ACC-01", "Autenticación y autorización por roles",
         "Abrir la aplicación bajo /querybi-ai/ e ingresar con los tres roles",
         "Rutas, autenticación, separación de roles y archivos de entrega fuera del sitio.", acceso)

    fuente_creada = {}

    def empresa_fuente():
        empresas = PLATAFORMA + "empresas.php"
        datos = {"nombre": "Empresa Prueba", "correo": "contacto@empresa.test", "ruc": "12", "activo": "1"}
        superadmin.enviar(empresas + CREAR, datos, 422, "11 dígitos")
        datos["ruc"] = "00000000123"
        id_empresa = id_redireccion(superadmin.enviar(empresas + CREAR, datos), "id")
        datos["nombre"] = "Empresa duplicada"
        superadmin.enviar(empresas + CREAR, datos, 422, "nombre o RUC")
        admin_b = {"nombre": "Admin Prueba", "correo": "admin@empresa.test", "empresa_id": id_empresa,
                   "clave": "Cuenta-Prueba-2026!", "activo": "1"}
        superadmin.enviar(PLATAFORMA + "administradores.php" + CREAR, admin_b)
        otra_empresa.entrar(admin_b["correo"], admin_b["clave"])
        ruta = ADM + "configurar-fuente.php"
        fuente = {
            "nombre": "Fuente de otra empresa", "motor": "MariaDB" if "MariaDB" in entorno.version else "MySQL",
            "servidor": "127.0.0.1", "puerto": entorno.puerto_db, "base": "rkhklybi_QueryBI_TiendaDemo",
            "usuario": "querybi_lector_demo", "descripcion": "", "habilitada": "1",
        }
        id_fuente = id_redireccion(otra_empresa.enviar(ruta, fuente), "id")
        detalle = ADM + f"detalle-fuente.php?id={id_fuente}"
        editar = f"{ruta}?id={id_fuente}"
        otra_empresa.pedir(detalle, contiene=fuente["nombre"])
        admin.pedir(detalle, 404)
        admin.enviar(editar, fuente, 404, formulario=ruta)
        otra_empresa.pedir(ADM + "esquema.php?fuente=1", 404)
        fuente.update(nombre="Fuente editada en prueba")
        fuente.pop("habilitada")
        otra_empresa.enviar(editar, fuente)
        otra_empresa.pedir(ADM + "fuentes.php?estado=deshabilitadas", contiene=fuente["nombre"])
        otra_empresa.pedir(ADM + "fuentes.php?estado=habilitadas", excluye=fuente["nombre"])
        fuente_creada.update(id=id_fuente, datos=fuente)

        usuarios = ADM + "usuarios.php"
        cuenta = {"nombre": "Usuario Prueba", "correo": "usuario@empresa.test",
                  "clave": "Usuario-Prueba-2026!", "activo": "1"}
        destino = otra_empresa.enviar(usuarios + CREAR, cuenta).removeprefix(PREFIJO_WEB)
        otra_empresa.pedir(destino, contiene=cuenta["correo"])
        admin.pedir(destino, 404)
        Cliente(entorno.url).entrar(cuenta["correo"], cuenta["clave"])
        return "RUC validado, usuario creado y fuente editada y deshabilitada dentro de su empresa."

    caso("ORG-01", "Gestión de empresas, usuarios y fuentes de datos",
         "Crear empresa y cuentas; editar y deshabilitar la fuente con su administrador",
         "Validar el RUC y mantener los registros aislados entre empresas.", empresa_fuente)

    def conexion_fuente():
        configurar = ADM + "configurar-fuente.php"
        probar = ADM + "probar-fuente.php"
        demo = ADM + "detalle-fuente.php?id=1"
        admin.enviar(probar, {"id": 1}, formulario=demo)
        admin.pedir(demo, contiene="Conexión de lectura comprobada correctamente.")

        datos = {**fuente_creada["datos"], "nombre": "Fuente conectada de prueba", "habilitada": "1"}
        clave = entorno.clave_lector
        id_fuente = id_redireccion(otra_empresa.enviar(configurar, {**datos, "clave_conexion": clave}), "id")
        detalle = ADM + f"detalle-fuente.php?id={id_fuente}"
        editar = configurar + f"?id={id_fuente}"

        otra_empresa.pedir(detalle, contiene="Configurada", excluye=clave)
        otra_empresa.pedir(editar, excluye=clave)
        verificar(entorno.sql(
            "SELECT credencial_cifrada IS NOT NULL AND BINARY credencial_cifrada <> "
            f"'{clave}' AND referencia_credencial IS NULL FROM rkhklybi_QueryBI.fuentes_datos WHERE id={id_fuente};"
        ) == "1", "La contraseña no quedó cifrada y asociada con su fuente.")
        huella = entorno.sql(f"SELECT SHA2(credencial_cifrada,256) FROM rkhklybi_QueryBI.fuentes_datos WHERE id={id_fuente};")

        otra_empresa.enviar(probar, {"id": id_fuente}, formulario=detalle)
        otra_empresa.pedir(detalle, contiene="Conexión de lectura comprobada correctamente.", excluye=clave)
        admin.enviar(probar, {"id": id_fuente}, 404, formulario=demo)
        usuario.enviar(probar, {"id": id_fuente}, 403, formulario=APP + "panel.php")
        otra_empresa.enviar(probar, {"id": id_fuente}, 419, token="incorrecto")

        otra_empresa.enviar(editar, {**datos, "descripcion": "Descripción editada"})
        verificar(entorno.sql(f"SELECT SHA2(credencial_cifrada,256) FROM rkhklybi_QueryBI.fuentes_datos WHERE id={id_fuente};") == huella,
                  "La edición descriptiva alteró la credencial existente.")
        otra_empresa.enviar(editar, {**datos, "clave_conexion": "clave-equivocada"})
        otra_empresa.enviar(probar, {"id": id_fuente}, formulario=detalle)
        otra_empresa.pedir(detalle, contiene="No se pudo conectar.", excluye="clave-equivocada")

        otra_empresa.enviar(editar, {**datos, "base": "otra_base"})
        verificar(entorno.sql(f"SELECT credencial_cifrada IS NULL FROM rkhklybi_QueryBI.fuentes_datos WHERE id={id_fuente};") == "1",
                  "Cambiar la base conservó la contraseña de la conexión anterior.")
        otra_empresa.enviar(probar, {"id": id_fuente}, formulario=detalle)
        otra_empresa.pedir(detalle, contiene="Configura una credencial de conexión válida")

        otra_empresa.enviar(editar, {**datos, "clave_conexion": clave})
        sin_habilitar = {k: v for k, v in datos.items() if k != "habilitada"}
        otra_empresa.enviar(editar, sin_habilitar)
        otra_empresa.enviar(probar, {"id": id_fuente}, formulario=detalle)
        otra_empresa.pedir(detalle, contiene="Configura una credencial de conexión válida")
        otra_empresa.enviar(editar, datos)
        otra_empresa.enviar(probar, {"id": id_fuente}, formulario=detalle)
        otra_empresa.pedir(detalle, contiene="Conexión de lectura comprobada correctamente.")

        otra_empresa.enviar(editar, {**datos, "retirar_credencial": "1"})
        verificar(entorno.sql(f"SELECT credencial_cifrada IS NULL FROM rkhklybi_QueryBI.fuentes_datos WHERE id={id_fuente};") == "1",
                  "Retirar la credencial no limpió su valor.")
        otra_empresa.pedir(detalle, contiene="Sin configurar")
        entorno.sql("CREATE USER 'lector_sin_clave'@'localhost' IDENTIFIED BY ''; "
                    "GRANT SELECT (id) ON rkhklybi_QueryBI_TiendaDemo.ventas TO 'lector_sin_clave'@'localhost';")
        otra_empresa.enviar(editar, {**datos, "usuario": "lector_sin_clave", "sin_clave": "1"})
        otra_empresa.enviar(probar, {"id": id_fuente}, formulario=detalle)
        otra_empresa.pedir(detalle, contiene="Conexión de lectura comprobada correctamente.")
        verificar(entorno.sql(f"SELECT credencial_cifrada IS NOT NULL FROM rkhklybi_QueryBI.fuentes_datos WHERE id={id_fuente};") == "1",
                  "Una contraseña vacía debe distinguirse de una ausencia de credencial.")
        fuente_creada["id_conectada"] = id_fuente
        return "Credenciales cifradas, conexión válida, errores controlados, revocación, contraseña vacía y separación por empresa verificados."

    caso("FUE-01", "Conexión real y custodia de credenciales de fuentes",
         "Registrar, probar, editar y retirar credenciales de una fuente autorizada",
         "Conexión demostrada, secreto cifrado y errores controlados.", conexion_fuente)

    def catalogo_esquema():
        id_fuente = fuente_creada["id"]
        esquema = ADM + f"esquema.php?fuente={id_fuente}"
        catalogo = ADM + f"catalogo-esquema.php?fuente={id_fuente}"
        pagina_tabla = catalogo + "&tipo=tabla"
        otra_empresa.pedir(pagina_tabla, 409)
        admin.pedir(pagina_tabla, 404)
        usuario.pedir(pagina_tabla, 403)
        otra_empresa.enviar(ADM + f"configurar-fuente.php?id={id_fuente}",
                            {**fuente_creada["datos"], "habilitada": "1"})
        otra_empresa.pedir(esquema, contiene="Registrar tabla")

        def guardar(tipo, datos, id_registro=None, estado=303, contiene=None):
            ruta = catalogo + f"&tipo={tipo}"
            if id_registro is not None:
                ruta += f"&id={id_registro}"
            revision = FormularioEsquema(otra_empresa.pedir(ruta)[0]).revision
            return otra_empresa.enviar(ruta, {"revision": revision, **datos}, estado, contiene)

        revision_anterior = FormularioEsquema(otra_empresa.pedir(pagina_tabla)[0]).revision
        guardar("tabla", {"nombre": "clientes"})
        otra_empresa.enviar(pagina_tabla, {"nombre": "pedidos", "revision": revision_anterior}, 409)
        guardar("tabla", {"nombre": "pedidos"})
        guardar("tabla", {"nombre": "pedidos"}, estado=422, contiene="Ya existe")
        clientes, pedidos = map(int, entorno.sql(
            f"SELECT id FROM rkhklybi_QueryBI.esquema_tablas WHERE fuente_id={id_fuente} ORDER BY nombre_tabla;"
        ).splitlines())
        guardar("tabla", {"nombre": "clientes", "descripcion": "Clientes de prueba"}, clientes)
        guardar("campo", {"tabla_id": clientes, "nombre": "id", "tipo": "INT", "es_clave_primaria": "1"})
        guardar("campo", {"tabla_id": clientes, "nombre": "sucursal", "tipo": "INT"})
        guardar("campo", {"tabla_id": pedidos, "nombre": "cliente", "tipo": "INT"})
        guardar("campo", {"tabla_id": pedidos, "nombre": "sucursal", "tipo": "INT"})
        referencia, sucursal, foranea, sucursal_foranea = map(int, entorno.sql(
            f"SELECT id FROM rkhklybi_QueryBI.esquema_columnas WHERE fuente_id={id_fuente} ORDER BY id;"
        ).splitlines())
        ajeno = int(entorno.sql("SELECT MIN(id) FROM rkhklybi_QueryBI.esquema_columnas WHERE fuente_id=1;"))
        guardar("campo", {"tabla_id": pedidos, "nombre": "cliente_id", "tipo": "INT"}, foranea)
        relacion = {"nombre": "fk_cliente", "cardinalidad": "1:N",
                    "referencias[]": [referencia, sucursal], "foraneas[]": [foranea, sucursal_foranea]}
        guardar("relacion", {**relacion, "referencias[]": [ajeno, sucursal]}, estado=422,
                contiene="dos campos distintos de esta fuente")
        guardar("relacion", relacion)
        verificar(entorno.sql(
            f"SELECT COUNT(*) FROM rkhklybi_QueryBI.esquema_relaciones WHERE fuente_id={id_fuente} AND habilitada=0;"
        ) == "2", "No se guardaron las dos partes deshabilitadas de la relación compuesta.")
        id_relacion = int(entorno.sql(
            f"SELECT MIN(id) FROM rkhklybi_QueryBI.esquema_relaciones WHERE fuente_id={id_fuente};"
        ))
        guardar("relacion", {**relacion, "nombre": "fk_contacto", "referencias[]": [referencia], "foraneas[]": [foranea]})
        guardar("relacion", {**relacion, "nombre": "fk_contacto"}, id_relacion, 422, "Ya existe")
        verificar(entorno.sql(
            f"SELECT COUNT(*) FROM rkhklybi_QueryBI.esquema_relaciones WHERE fuente_id={id_fuente} "
            "AND nombre_restriccion='fk_cliente';"
        ) == "2", "Un nombre de relación duplicado alteró el registro previo.")
        guardar("relacion", {**relacion, "referencias[]": [referencia], "foraneas[]": [foranea]}, id_relacion)
        verificar(entorno.sql(
            "SELECT es_clave_foranea FROM rkhklybi_QueryBI.esquema_columnas "
            f"WHERE id IN ({foranea},{sucursal_foranea}) ORDER BY id;"
        ) == "1\n0", "La marca de clave foránea no se actualizó con la relación.")

        pagina, _, _ = otra_empresa.pedir(esquema, contiene="Catálogo actualizado")
        verificar("Clientes de prueba" in pagina and "pedidos.cliente_id" in pagina
                  and "0 tablas, 0 campos y" in pagina, "El catálogo no se mostró deshabilitado por defecto.")
        actual = FormularioEsquema(pagina)
        id_relacion = int(entorno.sql(
            f"SELECT MIN(id) FROM rkhklybi_QueryBI.esquema_relaciones WHERE fuente_id={id_fuente} "
            "AND nombre_restriccion='fk_cliente';"
        ))
        seleccion = {"tablas": [clientes, pedidos], "columnas": [referencia, foranea], "relaciones": [id_relacion]}
        otra_empresa.enviar(esquema, {"revision": actual.revision, "seleccion": json.dumps(seleccion)})
        comprobar = Cliente(entorno.url)
        comprobar.entrar("admin@empresa.test", "Cuenta-Prueba-2026!")
        comprobar.pedir(esquema, contiene="2 tablas, 2 campos y")
        return "Catálogo creado y editado, relación compuesta persistida, y permisos aplicados solo a la fuente propia."

    caso("CAT-01", "Registro de tablas, campos, relaciones y permisos de una fuente nueva",
         "Cargar un catálogo propio, corregirlo y autorizar una relación desde el editor",
         "Persistir los metadatos y rechazar registros duplicados, ajenos o de una revisión anterior.", catalogo_esquema)

    def contexto_esquema():
        codigo_php = r'''
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$usuario = App\Models\Usuario::query()->where('email', $argv[1])->firstOrFail();
echo json_encode($app->make(App\Services\EsquemaService::class)->contextoConsulta($usuario, (int) $argv[2]), JSON_THROW_ON_ERROR);
'''
        def obtener(correo, fuente):
            return json.loads(comando([*entorno.php_cli, '-r', codigo_php, correo, str(fuente)], cwd=entorno.app))

        id_fuente = fuente_creada["id"]
        correo = "admin@empresa.test"
        contexto = obtener(correo, id_fuente)
        verificar(set(contexto) == {"motor", "tablas", "relaciones"}, "El contexto expone metadatos ajenos al esquema.")
        tablas = {tabla["nombre"]: tabla for tabla in contexto["tablas"]}
        verificar(set(tablas) == {"clientes", "pedidos"}, "El contexto no contiene las tablas autorizadas.")
        verificar(tablas["clientes"]["descripcion"] == "Clientes de prueba", "Se perdió la descripción de la tabla.")
        verificar(tablas["clientes"]["columnas"] == [{"nombre": "id", "tipo": "INT", "descripcion": "",
                  "permite_nulos": False, "es_clave_primaria": True}], "El contexto de campos es incorrecto.")
        verificar([campo["nombre"] for campo in tablas["pedidos"]["columnas"]] == ["cliente_id"],
                  "Se incluyeron campos deshabilitados.")
        verificar(contexto["relaciones"] == [{"nombre": "fk_cliente", "cardinalidad": "1:N", "pares": [
            {"referencia": {"tabla": "clientes", "columna": "id"}, "foranea": {"tabla": "pedidos", "columna": "cliente_id"}}]}],
                  "El contexto incluye relaciones no autorizadas o pierde sus extremos.")
        verificar(obtener("usuario@tienda.test", id_fuente) is None and obtener(correo, 1) is None,
                  "El contexto permitió acceder al esquema de otra empresa.")
        verificar(obtener("usuario@tienda.test", 1) == obtener("admin@tienda.test", 1),
                  "Los roles empresariales deben consultar el mismo esquema autorizado.")
        verificar(obtener(correo, fuente_creada["id_conectada"])["tablas"] == [],
                  "Una fuente sin catálogo debe producir un contexto sin tablas.")

        esquema = ADM + f"esquema.php?fuente={id_fuente}"
        catalogo = ADM + f"catalogo-esquema.php?fuente={id_fuente}&tipo=relacion"
        ids = dict(linea.split("\t") for linea in entorno.sql(
            "SELECT CONCAT(t.nombre_tabla,'.',c.nombre_columna),c.id FROM rkhklybi_QueryBI.esquema_columnas c "
            "JOIN rkhklybi_QueryBI.esquema_tablas t ON t.id=c.tabla_id "
            f"WHERE c.fuente_id={id_fuente};").splitlines())
        revision = FormularioEsquema(otra_empresa.pedir(catalogo)[0]).revision
        otra_empresa.enviar(catalogo, {"revision": revision, "nombre": "fk_contexto_compuesta", "cardinalidad": "1:N",
            "referencias[]": [ids["clientes.id"], ids["clientes.sucursal"]],
            "foraneas[]": [ids["pedidos.cliente_id"], ids["pedidos.sucursal"]]})
        id_relacion = int(entorno.sql("SELECT MIN(id) FROM rkhklybi_QueryBI.esquema_relaciones "
            f"WHERE fuente_id={id_fuente} AND nombre_restriccion='fk_contexto_compuesta';"))
        original = FormularioEsquema(otra_empresa.pedir(esquema)[0])
        seleccion = {grupo: valores.copy() for grupo, valores in original.permisos.items()}
        seleccion["relaciones"].append(id_relacion)
        seleccion["columnas"].extend([int(ids["clientes.sucursal"]), int(ids["pedidos.sucursal"])])
        otra_empresa.enviar(esquema, {"revision": original.revision, "seleccion": json.dumps(seleccion)})
        compuesta = next(r for r in obtener(correo, id_fuente)["relaciones"] if r["nombre"] == "fk_contexto_compuesta")
        verificar(compuesta["pares"] == [
            {"referencia": {"tabla": "clientes", "columna": "id"}, "foranea": {"tabla": "pedidos", "columna": "cliente_id"}},
            {"referencia": {"tabla": "clientes", "columna": "sucursal"}, "foranea": {"tabla": "pedidos", "columna": "sucursal"}},
        ], "La relación compuesta no conserva todos los pares en el orden del catálogo.")
        actual = FormularioEsquema(otra_empresa.pedir(esquema)[0])
        seleccion["columnas"].remove(int(ids["pedidos.sucursal"]))
        otra_empresa.enviar(esquema, {"revision": actual.revision, "seleccion": json.dumps(seleccion)})
        verificar(all(r["nombre"] != "fk_contexto_compuesta" for r in obtener(correo, id_fuente)["relaciones"]),
                  "Una relación compuesta incompleta apareció en el contexto.")

        actual = FormularioEsquema(otra_empresa.pedir(esquema)[0])
        otra_empresa.enviar(esquema, {"revision": actual.revision, "seleccion": json.dumps(original.permisos)})
        verificar(obtener(correo, id_fuente) == contexto, "El contexto no refleja los cambios en los permisos.")
        editar = ADM + f"configurar-fuente.php?id={id_fuente}"
        otra_empresa.enviar(editar, fuente_creada["datos"])
        verificar(obtener(correo, id_fuente) is None, "Una fuente deshabilitada produjo contexto.")
        otra_empresa.enviar(editar, {**fuente_creada["datos"], "habilitada": "1"})
        return "Contexto por empresa y fuente, metadatos autorizados y relaciones compuestas verificados."

    caso("CTX-01", "Contexto de esquema para consultas",
         "Construir el contexto con campos y relaciones autorizados y cambiar permisos y estado de la fuente",
         "Excluir datos no autorizados y fuentes ajenas o deshabilitadas, conservar relaciones completas.", contexto_esquema)


    consulta_creada = {}

    def pregunta():
        ruta = APP + "consultas.php"
        datos = {"fuente": 1, "pregunta": "¿Qué pasó con el 5% de las ventas?"}
        usuario.enviar(ruta, datos, 419, token="token-invalido")
        destino = usuario.enviar(ruta, datos)
        consulta_creada["id"] = id_redireccion(destino, "consulta")
        nueva_sesion.pedir(APP + "historial.php?estado=Pendiente", contiene=datos["pregunta"])
        for cliente in (admin, otra_empresa):
            cliente.pedir(destino.removeprefix(PREFIJO_WEB), 404)
        return "La pregunta pendiente aparece en otra sesión propia. Las demás cuentas reciben 404."

    caso("CON-01", "Persistencia y acceso al historial",
         "Guardar una pregunta con la cuenta Usuario y reabrirla en dos sesiones",
         "Persistir la pregunta y rechazar accesos de otras cuentas.", pregunta)

    lectura_guardada = {}

    def ejecutar(ejemplo):
        destino = usuario.enviar(APP + "ejemplos.php", {"ejemplo": ejemplo, "accion": "ejecutar"})
        return id_redireccion(destino, "consulta")

    def validar_esquema():
        ruta = ADM + "esquema.php?fuente=1"
        original = FormularioEsquema(admin.pedir(ruta)[0])
        id_columna = int(entorno.sql(
            "SELECT c.id FROM rkhklybi_QueryBI.esquema_columnas c "
            "JOIN rkhklybi_QueryBI.esquema_tablas t ON t.id=c.tabla_id "
            "WHERE t.fuente_id=1 AND t.nombre_tabla='ventas' AND c.nombre_columna='total_importe';"
        ))
        reducidos = {grupo: ids.copy() for grupo, ids in original.permisos.items()}
        reducidos["columnas"].remove(id_columna)
        admin.enviar(ruta, {"revision": original.revision, "seleccion": json.dumps(reducidos)})
        id_consulta = ejecutar("mensual")
        resultado = entorno.sql(
            "SELECT estado, estado_validacion FROM rkhklybi_QueryBI.historial_consultas "
            f"WHERE id={id_consulta};"
        )
        verificar(resultado == "Rechazada\tRechazada", "La lectura con una columna deshabilitada no fue rechazada.")
        destino = usuario.enviar(APP + "consultas.php", {"fuente": 1, "pregunta": "Ventas mensuales del primer trimestre de 2025"})
        usuario.pedir(destino.removeprefix(PREFIJO_WEB), contiene="El esquema no autoriza", excluye="Guardar reporte")
        admin.enviar(ruta, {"revision": original.revision, "seleccion": json.dumps(original.permisos)}, 409)
        actual = FormularioEsquema(admin.pedir(ruta)[0])
        admin.enviar(ruta, {"revision": actual.revision, "seleccion": json.dumps(original.permisos)})
        return "Rechazo persistente por falta de permisos y prevención de cambios desde un formulario anterior."

    caso("ESQ-01", "Configuración de permisos del esquema",
         "Deshabilitar total_importe e intentar ejecutar el escenario mensual",
         "Rechazar la consulta y evitar sobrescribir permisos con una revisión desactualizada.", validar_esquema)

    def consulta_con_resultado():
        ruta = APP + "consultas.php"
        reportes = APP + "reportes.php"
        usuario.pedir(ruta + "?ejemplo=mensual", contiene="¿Cuál fue el total vendido por mes entre enero y marzo de 2025?")
        pregunta = "¿CUÁNTO   VENDIMOS POR MES EN EL PRIMER TRIMESTRE DE 2025?"
        destino = usuario.enviar(ruta, {"fuente": 1, "pregunta": pregunta}).removeprefix(PREFIJO_WEB)
        id_consulta = id_redireccion(destino, "consulta")
        html, _, _ = nueva_sesion.pedir(destino, contiene=pregunta)
        verificar(all(valor in html for valor in ("Guardar reporte", "SUM(total_importe)", "2025-03", "1214")),
                  "La pregunta compatible no mostró las filas y el SQL de la lectura.")
        estado = entorno.sql("SELECT tipo,estado,estado_validacion,fecha_finalizacion IS NOT NULL "
                              f"FROM rkhklybi_QueryBI.historial_consultas WHERE id={id_consulta};")
        verificar(estado == "pregunta\tCompletada\tValida\t1", "La ejecución no quedó registrada como pregunta propia.")
        nueva_sesion.pedir(APP + "historial.php?estado=Completada", contiene=pregunta)
        admin.pedir(destino, 404)
        otra_empresa.pedir(destino, 404)

        reporte = usuario.enviar(reportes, {"accion": "guardar", "consulta": id_consulta}, formulario=destino)
        id_reporte = id_redireccion(reporte, "reporte")
        _, _, csv_reporte = usuario.pedir(f"{reportes}?descargar={id_reporte}")
        filas = list(csv.reader(io.StringIO(csv_reporte.decode("utf-8-sig"))))
        verificar(filas[0] == ["Mes", "Ventas (S/)"] and [Decimal(fila[1]) for fila in filas[1:]] == [347, 844, 1214],
                  "El CSV de la pregunta propia no contiene los tres importes guardados.")
        for texto, esperado in (("Cinco productos más vendidos del primer trimestre de 2025", "Lapicero"),
                                ("Ventas por ciudad del primer trimestre de 2025", "Arequipa")):
            lectura = usuario.enviar(ruta, {"fuente": 1, "pregunta": texto}).removeprefix(PREFIJO_WEB)
            usuario.pedir(lectura, contiene=esperado)

        distintas = (
            "¿Cuántas ventas hubo por mes en el primer trimestre de 2025?",
            "¿Cuánto vendimos por mes en el primer trimestre de 2026?",
            "¿Cuáles son los diez productos más vendidos en el primer trimestre de 2025?",
        )
        for texto in distintas:
            pendiente = usuario.enviar(ruta, {"fuente": 1, "pregunta": texto}).removeprefix(PREFIJO_WEB)
            usuario.pedir(pendiente, contiene="Pregunta registrada como pendiente", excluye="Guardar reporte")
        ajena = {"fuente": fuente_creada["id"], "pregunta": pregunta}
        usuario.enviar(ruta, ajena, 422, "fuente habilitada de tu empresa")
        propia = otra_empresa.enviar(ruta, ajena).removeprefix(PREFIJO_WEB)
        otra_empresa.pedir(propia, contiene="Pregunta registrada como pendiente", excluye="Guardar reporte")
        vacio = usuario.enviar(ruta, {"fuente": 1, "pregunta": "Total vendido en 2024"}).removeprefix(PREFIJO_WEB)
        usuario.pedir(vacio, contiene="La consulta se ejecutó y no devolvió filas", excluye="Guardar reporte")

        archivo_entorno = entorno.app / ".env"
        respaldo_lector = archivo_entorno.read_text(encoding="utf-8")
        try:
            archivo_entorno.write_text(re.sub(r"^TIENDA_DEMO_PASSWORD=.*$", "TIENDA_DEMO_PASSWORD=", respaldo_lector, flags=re.M), encoding="utf-8")
            pendiente = usuario.enviar(ruta, {"fuente": 1, "pregunta": pregunta}).removeprefix(PREFIJO_WEB)
            usuario.pedir(pendiente, contiene="Habilita la conexión de lectura de Tienda Demo", excluye="Guardar reporte")
        finally:
            archivo_entorno.write_text(respaldo_lector, encoding="utf-8")
        return "Pregunta compatible completada con CSV. Otras formulaciones, fuentes o falta de lector mantienen el registro pendiente."

    caso("CON-02", "Preguntas compatibles, lectura y reporte",
         "Enviar una pregunta con mayúsculas y espacios extra, guardar su reporte y probar consultas sin lectura",
         "Mostrar las filas reales en el detalle y el CSV; mantener los permisos y el estado pendiente cuando corresponda.",
         consulta_con_resultado)

    def lectura():
        esperados = {
            "mensual": [("2025-01", 347), ("2025-02", 844), ("2025-03", 1214)],
            "productos": [("Lapicero", 87), ("Cuaderno", 73), ("Agenda", 62),
                          ("Carpeta", 60), ("Resaltador", 54)],
            "ciudades": [("Arequipa", 839), ("Lima", 819), ("Trujillo", 747)],
            "vacio": [],
        }
        for ejemplo, esperado in esperados.items():
            id_consulta = ejecutar(ejemplo)
            filas = json.loads(entorno.sql(
                f"SELECT filas FROM rkhklybi_QueryBI.resultados_consulta WHERE consulta_id={id_consulta};"
            ))
            verificar([(etiqueta, Decimal(valor)) for etiqueta, valor in filas] == esperado,
                      f"Las filas de {ejemplo} difieren del conjunto sintético.")
            if ejemplo == "mensual":
                lectura_guardada["id"] = id_consulta
                nueva_sesion.pedir(APP + f"ejemplos.php?consulta={id_consulta}", contiene='"ejecutado":true')
        return "Tres meses con S/ 347, 844 y 1214, cinco productos, tres ciudades y cero filas en 2024."

    caso("LEC-01", "Ejecución y persistencia de consultas de solo lectura",
         "Ejecutar los cuatro ejemplos de Tienda Demo con la cuenta lectora",
         "Guardar los totales por mes y ciudad, el ranking de productos y el resultado vacío.", lectura)

    def reporte():
        ruta = APP + "reportes.php"
        datos = {"accion": "guardar", "consulta": lectura_guardada["id"]}
        id_reporte = id_redireccion(usuario.enviar(ruta, datos), "reporte")
        verificar(id_redireccion(nueva_sesion.enviar(ruta, datos), "reporte") == id_reporte,
                  "El segundo guardado duplicó el reporte.")
        uri = f"{ruta}?descargar={id_reporte}"
        _, cabeceras, cuerpo = nueva_sesion.pedir(uri)
        verificar(cabeceras.get_content_type() == "text/csv" and cuerpo.startswith(b"\xef\xbb\xbf"),
                  "La descarga no tiene el formato UTF-8 esperado.")
        filas = list(csv.reader(io.StringIO(cuerpo.decode("utf-8-sig"))))
        verificar(filas[0] == ["Mes", "Ventas (S/)"] and Decimal(filas[1][1]) == 347,
                  "La descarga no coincide con las filas guardadas.")
        admin.pedir(uri, 404)
        otra_empresa.pedir(uri, 404)
        usuario.enviar(ruta, {"accion": "editar", "reporte": id_reporte, "titulo": "Reporte de prueba",
                              "descripcion": "Evidencia de la ejecución mensual."})
        pagina = nueva_sesion.pedir(f"{ruta}?reporte={id_reporte}", contiene="Reporte de prueba")[0]
        verificar('id="visualizacion-reporte-datos"' in pagina and 'visualizaciones.js' in pagina,
                  "El reporte de Tienda Demo no dispone de visualizaciones dinámicas.")
        usuario.enviar(ruta, {"accion": "eliminar", "reporte": id_reporte})
        nueva_sesion.pedir(uri, 404)
        verificar(entorno.sql(
            f"SELECT filas_guardadas FROM rkhklybi_QueryBI.resultados_consulta WHERE consulta_id={lectura_guardada['id']};"
        ) == "3", "Eliminar el reporte alteró su resultado.")
        return "Un solo reporte por consulta, CSV restringido al propietario y resultado conservado al eliminar."

    caso("REP-01", "Gestión de reportes y exportación CSV", "Guardar, editar, descargar y eliminar un reporte",
         "Conservar las filas originales durante toda la gestión del reporte.", reporte)

    def validador_sql():
        resultado = comando([*entorno.php_cli, str(PROYECTO / 'pruebas' / 'verificar_sql.php')], cwd=entorno.app)
        verificar("VAL-01 | Aprobado" in resultado, "Fallaron los casos de validación de SQL.")
        return resultado.split(" | ", 2)[-1]

    caso("VAL-01", "Analizador y permisos de SQL de lectura",
         "Comprobar consultas de negocio y construcciones SQL no autorizadas",
         "Aceptar el subconjunto de lectura con esquema permitido y rechazar el resto.", validador_sql)

    consultas_ia = {}

    def generacion_ia():
        prueba = comando([*entorno.php_cli, str(PROYECTO / 'pruebas' / 'verificar_gemini.php')], cwd=entorno.app)
        verificar("IA-01 | Aprobado" in prueba, "Falló el conector de Gemini con respuestas HTTP simuladas.")
        # Metadato inexistente y tabla temporal con suficientes filas para comprobar el límite de ejecución.
        entorno.sql("INSERT INTO rkhklybi_QueryBI.esquema_columnas (fuente_id,tabla_id,nombre_columna,tipo_dato) "
                    "SELECT 1,id,'campo_inexistente','INT' FROM rkhklybi_QueryBI.esquema_tablas WHERE fuente_id=1 AND nombre_tabla='ventas';")
        valores = ','.join(f"({i}," + ("NULL)" if i == 1 else ("'</script><b>X</b>')" if i == 2 else f"'fila{i}')")) for i in range(1, 126))
        entorno.sql("CREATE TABLE rkhklybi_QueryBI_TiendaDemo.prueba_filas_ia (id INT PRIMARY KEY, etiqueta VARCHAR(20) NULL); "
            f"INSERT INTO rkhklybi_QueryBI_TiendaDemo.prueba_filas_ia VALUES {valores}; "
            "GRANT SELECT ON rkhklybi_QueryBI_TiendaDemo.prueba_filas_ia TO 'querybi_lector_demo'@'localhost'; "
            "INSERT INTO rkhklybi_QueryBI.esquema_tablas (fuente_id,nombre_tabla) VALUES (1,'prueba_filas_ia'); "
            "INSERT INTO rkhklybi_QueryBI.esquema_columnas (fuente_id,tabla_id,nombre_columna,tipo_dato) "
            "SELECT 1,id,'id','INT' FROM rkhklybi_QueryBI.esquema_tablas WHERE fuente_id=1 AND nombre_tabla='prueba_filas_ia'; "
            "INSERT INTO rkhklybi_QueryBI.esquema_columnas (fuente_id,tabla_id,nombre_columna,tipo_dato,permite_nulos) "
            "SELECT 1,id,'etiqueta','VARCHAR(20)',1 FROM rkhklybi_QueryBI.esquema_tablas WHERE fuente_id=1 AND nombre_tabla='prueba_filas_ia';")
        ids = json.loads(comando([*entorno.php_cli, str(PROYECTO / 'pruebas' / 'verificar_generacion_consulta.php'),
            str(fuente_creada["id"]), str(fuente_creada["id_conectada"])], cwd=entorno.app))
        verificar(len(ids) == 13 and all(isinstance(i, int) and i > 0 for i in ids), "Faltan consultas generadas en el historial.")
        registros = entorno.sql("SELECT estado,estado_validacion,COALESCE(modelo_ia,''),metodo_ia,"
            "duracion_generacion_ms IS NOT NULL,fecha_finalizacion IS NOT NULL,sql_ejecutado IS NOT NULL,duracion_ms IS NOT NULL "
            "FROM rkhklybi_QueryBI.historial_consultas "
            f"WHERE id IN ({','.join(map(str, ids))}) ORDER BY id;").splitlines()
        completada = "Completada\tValida\tgemini-modelo-prueba-123\tcontexto_esquema\t1\t1\t1\t1"
        rechazada = "Rechazada\tRechazada\tgemini-modelo-prueba-123\tcontexto_esquema\t1\t1\t0\t0"
        verificar(registros == [
            completada,
            "Rechazada\tNo aplica\tgemini-modelo-prueba-123\tcontexto_esquema\t1\t1\t0\t0",
            rechazada,
            "Error\tNo aplica\tgemini-modelo-prueba\tcontexto_esquema\t1\t1\t0\t0",
            completada, completada, rechazada, rechazada,
            "Sin resultados\tValida\tgemini-modelo-prueba-123\tcontexto_esquema\t1\t1\t1\t1",
            completada, completada, completada,
            "Rechazada\tNo aplica\t\tcontexto_esquema\t0\t1\t0\t0",
        ], f"Los estados o los metadatos de ejecución no se guardaron correctamente: {registros}")

        def resultado(i):
            columnas, filas, cantidad, truncado = entorno.sql("SELECT columnas,filas,filas_guardadas,truncado FROM "
                f"rkhklybi_QueryBI.resultados_consulta WHERE consulta_id={ids[i]};").split("\t")
            return json.loads(columnas), json.loads(filas), int(cantidad), bool(int(truncado))

        columnas, filas, cantidad, truncado = resultado(0)
        verificar(columnas == ["total"] and Decimal(str(filas[0][0])) == Decimal("2405") and cantidad == 1 and not truncado,
                  "La consulta de importes no conservó los resultados reales.")
        verificar(int(resultado(4)[1][0][0]) == 12, "COUNT(*) no recuperó las ventas reales.")
        verificar(resultado(5)[2] == 3 and sum(Decimal(str(fila[1])) for fila in resultado(5)[1]) == Decimal("2405"),
                  "La agrupación autorizada por ciudad produjo resultados incorrectos.")
        verificar(resultado(8) == (["id"], [], 0, False), "La lectura sin filas no conservó las columnas y su estado.")
        columnas, filas, cantidad, truncado = resultado(9)
        verificar(columnas == ["id", "etiqueta"] and cantidad == 100 and truncado and filas[0][1] is None
                  and [int(fila[0]) for fila in filas] == list(range(1, 101)), "No se preservaron el límite de filas, el orden o el valor NULL.")
        verificar([int(f[0]) for f in resultado(10)[1]] == list(range(11, 16)) and not resultado(10)[3],
                  "El límite explícito de cinco filas o su desplazamiento cambió.")
        verificar([int(f[0]) for f in resultado(11)[1]] == list(range(3, 103)) and resultado(11)[3],
                  "El límite grande no conservó el desplazamiento y la indicación de truncado.")
        verificar(entorno.sql(f"SELECT sql_ejecutado FROM rkhklybi_QueryBI.historial_consultas WHERE id={ids[11]};").endswith("LIMIT 101 OFFSET 2"),
                  "No se guardó el SQL limitado exacto.")
        detalle = APP + f"detalle-consulta.php?consulta={ids[0]}"
        pagina = nueva_sesion.pedir(detalle, contiene="SQL generado por IA")[0]
        verificar(all(fragmento in pagina for fragmento in ("SELECT SUM(total_importe) AS total FROM ventas", "gemini-modelo-prueba-123", "Resultado de la consulta", "Guardar reporte", "2405")),
                  "El detalle no muestra el SQL, el modelo, el resultado y la opción de reporte.")
        admin.pedir(detalle, 404)
        otra_empresa.pedir(detalle, 404)
        usuario.pedir(APP + f"detalle-consulta.php?consulta={ids[1]}", contiene="Faltan los costos autorizados.")
        usuario.pedir(APP + f"detalle-consulta.php?consulta={ids[2]}", contiene="Solo se permiten consultas SELECT de lectura", excluye="Guardar reporte")
        usuario.pedir(APP + f"detalle-consulta.php?consulta={ids[3]}", contiene="límite de solicitudes", excluye="clave-exclusiva-de-prueba")
        usuario.pedir(APP + f"detalle-consulta.php?consulta={ids[5]}", contiene="Guardar reporte")
        obsoleta = usuario.pedir(APP + f"detalle-consulta.php?consulta={ids[6]}", excluye="Guardar reporte")[0]
        verificar("no existe en la base de datos" in obsoleta or "no tiene permiso de lectura" in obsoleta,
                  "El metadato obsoleto no mostró el rechazo de la base de datos.")
        usuario.pedir(APP + f"detalle-consulta.php?consulta={ids[7]}", contiene="no tiene permiso de lectura", excluye="Guardar reporte")
        usuario.pedir(APP + f"detalle-consulta.php?consulta={ids[8]}", contiene="La consulta se ejecutó y no devolvió filas", excluye="Guardar reporte")
        usuario.pedir(APP + f"detalle-consulta.php?consulta={ids[9]}", contiene="hasta el límite de la consulta")
        otra_empresa.pedir(APP + f"detalle-consulta.php?consulta={ids[12]}", contiene="no tiene tablas y campos autorizados")
        verificar(entorno.sql(f"SELECT COUNT(*) FROM rkhklybi_QueryBI.resultados_consulta WHERE consulta_id IN ({','.join(map(str, ids))});") == "7",
                  "Se guardaron resultados de consultas rechazadas o faltan resultados autorizados.")
        reporte = id_redireccion(usuario.enviar(APP + "reportes.php", {"accion": "guardar", "consulta": ids[0]}, formulario=detalle), "reporte")
        _, _, csv_reporte = usuario.pedir(APP + f"reportes.php?descargar={reporte}")
        filas_csv = list(csv.reader(io.StringIO(csv_reporte.decode("utf-8-sig"))))
        verificar(filas_csv[0] == ["total"] and Decimal(filas_csv[1][0]) == Decimal("2405"), "El CSV no contiene el resultado de IA persistente.")
        otra_empresa.pedir(APP + f"reportes.php?descargar={reporte}", 404)
        verificar(entorno.sql("SELECT COUNT(*) FROM rkhklybi_QueryBI_TiendaDemo.ventas;") == "12", "Una consulta generada modificó los datos de demostración.")
        consultas_ia.update(ids=ids, reporte=reporte)
        return "Gemini simulado: consultas validadas y ejecutadas, resultados reales, NULL, sin filas, límite, CSV y rechazo de escrituras comprobados."

    caso("IA-02", "Generación, validación y ejecución de SQL con persistencia",
         "Simular respuestas de Gemini desde el controlador, incluyendo lecturas, sentencias inseguras y errores",
         "Ejecutar solo SQL autorizado, guardar resultados acotados y rechazar operaciones inseguras.", generacion_ia)

    def visualizaciones_guardadas():
        def datos_visualizacion(pagina, identificador):
            encontrado = re.search(r'<script type="application/json" id="' + identificador + r'-datos">(.*?)</script>', pagina, re.S)
            verificar(encontrado is not None, f"Falta el conjunto de datos de {identificador}.")
            verificar('visualizaciones.js' in pagina, "Falta el componente de visualización.")
            verificar('<script' not in encontrado[1].lower(), "Los datos contienen marcado ejecutable.")
            return json.loads(encontrado[1])

        ruta = APP + "detalle-consulta.php?consulta="
        ids = consultas_ia["ids"]
        for posicion in (0, 5, 9):
            consulta = ids[posicion]
            pagina = usuario.pedir(ruta + str(consulta), contiene='id="visualizacion-consulta"')[0]
            datos = datos_visualizacion(pagina, "visualizacion-consulta")
            columnas, filas, truncado = entorno.sql("SELECT columnas,filas,truncado FROM rkhklybi_QueryBI.resultados_consulta "
                f"WHERE consulta_id={consulta};").split("\t")
            verificar(datos == {"columnas": json.loads(columnas), "filas": json.loads(filas), "truncado": bool(int(truncado))},
                      "La gráfica no conserva exactamente los datos guardados.")
        pagina_especial = usuario.pedir(ruta + str(ids[9]))[0]
        verificar('</script><b>X</b>' not in pagina_especial and datos_visualizacion(pagina_especial, "visualizacion-consulta")["filas"][1][1] == '</script><b>X</b>',
                  "El resultado con caracteres HTML no se escapó de forma segura.")
        # Una fila sintética con un entero BIGINT se conserva también al transferirla a JavaScript.
        consulta_bigint = int(entorno.sql("INSERT INTO rkhklybi_QueryBI.historial_consultas "
            "(empresa_id,usuario_id,fuente_id,pregunta_usuario,tipo,sql_generado,estado,estado_validacion,fecha_finalizacion) "
            "VALUES (1,3,1,'Importe grande de prueba','pregunta','SELECT 1','Completada','Valida',CURRENT_TIMESTAMP); SELECT LAST_INSERT_ID();"))
        entorno.sql("INSERT INTO rkhklybi_QueryBI.resultados_consulta (consulta_id,columnas,filas,filas_guardadas) "
                    f"VALUES ({consulta_bigint},'[\"importe\"]','[[9007199254740993]]',1);")
        datos_bigint = datos_visualizacion(usuario.pedir(ruta + str(consulta_bigint))[0], "visualizacion-consulta")
        verificar(datos_bigint["filas"] == [["9007199254740993"]], "La visualización perdió la precisión de un entero grande.")
        usuario.pedir(ruta + str(ids[8]), excluye='id="visualizacion-consulta"')
        usuario.pedir(ruta + str(ids[2]), excluye='id="visualizacion-consulta"')
        otra_empresa.pedir(ruta + str(ids[5]), 404, excluye='id="visualizacion-consulta-datos"')

        reporte = consultas_ia["reporte"]
        pagina = nueva_sesion.pedir(APP + f"reportes.php?reporte={reporte}", contiene='id="visualizacion-reporte"')[0]
        consulta = usuario.pedir(ruta + str(ids[0]))[0]
        verificar(datos_visualizacion(pagina, "visualizacion-reporte") == datos_visualizacion(consulta, "visualizacion-consulta"),
                  "El reporte presenta datos diferentes de la consulta original.")
        admin.pedir(APP + f"reportes.php?reporte={reporte}", 404, excluye='id="visualizacion-reporte-datos"')
        otra_empresa.pedir(APP + f"reportes.php?reporte={reporte}", 404, excluye='id="visualizacion-reporte-datos"')
        pagina = usuario.pedir(APP + "reportes.php?accion=editar&reporte=" + str(reporte))[0]
        verificar('visualizacion-reporte-datos' not in pagina, "El formulario de edición cargó la vista de resultados.")
        return "Datos guardados idénticos en consulta y reporte, sin gráficos para errores o resultados vacíos y acceso restringido."

    caso("VIS-02", "Visualizaciones en consulta y reporte",
         "Consultar resultados guardados de IA y abrir un reporte desde otra sesión autorizada",
         "Usar las filas persistidas y respetar la autorización de acceso.", visualizaciones_guardadas)

    def reintentar_validacion():
        consulta_id = int(entorno.sql("INSERT INTO rkhklybi_QueryBI.historial_consultas "
            "(empresa_id,usuario_id,fuente_id,pregunta_usuario,tipo,sql_generado,modelo_ia,metodo_ia) "
            "VALUES (1,3,1,'¿Cuántas ventas se registraron?','pregunta','SELECT COUNT(id) FROM ventas','gemini-modelo-prueba','contexto_esquema'); "
            "SELECT LAST_INSERT_ID();"))
        detalle = APP + f"detalle-consulta.php?consulta={consulta_id}"
        ruta = APP + "validar-consulta.php"
        datos = {"consulta": consulta_id}
        usuario.pedir(detalle, contiene="Validar SQL")
        admin.enviar(ruta, datos, 404, formulario=APP + "panel.php")
        otra_empresa.enviar(ruta, datos, 404, formulario=APP + "panel.php")
        usuario.enviar(ruta, datos, 419, token="invalido")
        archivo_entorno = entorno.app / ".env"
        respaldo = archivo_entorno.read_text(encoding="utf-8")
        try:
            archivo_entorno.write_text(re.sub(r"^TIENDA_DEMO_PASSWORD=.*$", "TIENDA_DEMO_PASSWORD=", respaldo, flags=re.M), encoding="utf-8")
            usuario.enviar(ruta, datos, formulario=detalle)
            usuario.pedir(detalle, contiene="Configura la conexión de lectura")
            verificar(entorno.sql(f"SELECT estado_validacion FROM rkhklybi_QueryBI.historial_consultas WHERE id={consulta_id};") == "Pendiente",
                      "Una fuente sin credencial confirmó indebidamente la validación física.")
        finally:
            archivo_entorno.write_text(respaldo, encoding="utf-8")
        usuario.enviar(ruta, datos, formulario=detalle)
        usuario.pedir(detalle, contiene="SQL validado y guardado", excluye="Guardar reporte")
        usuario.enviar(ruta, datos, 409, formulario=APP + "panel.php")
        verificar(entorno.sql(f"SELECT estado,estado_validacion FROM rkhklybi_QueryBI.historial_consultas WHERE id={consulta_id};") == "Pendiente\tValida",
                  "El reintento no dejó la consulta validada y pendiente de ejecución.")
        verificar(entorno.sql(f"SELECT COUNT(*) FROM rkhklybi_QueryBI.resultados_consulta WHERE consulta_id={consulta_id};") == "0",
                  "La validación manual ejecutó el SQL.")
        return "Reintento de consultas anteriores, CSRF, aislamiento por cuenta y conexión requerida comprobados."

    caso("VAL-02", "Validación de consultas pendientes",
         "Validar un SQL anterior sin lector y repetir la validación con la conexión disponible",
         "Conservar el estado pendiente hasta comprobar la fuente y rechazar accesos ajenos.", reintentar_validacion)

    def ejecucion_manual():
        def registrar(sql):
            return int(entorno.sql("INSERT INTO rkhklybi_QueryBI.historial_consultas "
                "(empresa_id,usuario_id,fuente_id,pregunta_usuario,tipo,sql_generado,modelo_ia,metodo_ia,estado_validacion) "
                f"VALUES (1,3,1,'Consulta validada anteriormente','pregunta','{sql}','gemini-modelo-prueba','contexto_esquema','Valida'); "
                "SELECT LAST_INSERT_ID();"))

        consulta_id = registrar("SELECT COUNT(id) AS total FROM ventas")
        ruta = APP + "ejecutar-consulta.php"
        detalle = APP + f"detalle-consulta.php?consulta={consulta_id}"
        datos = {"consulta": consulta_id}
        usuario.pedir(detalle, contiene="Ejecutar consulta")
        admin.enviar(ruta, datos, 404, formulario=APP + "panel.php")
        otra_empresa.enviar(ruta, datos, 404, formulario=APP + "panel.php")
        usuario.enviar(ruta, datos, 419, token="invalido")
        usuario.enviar(ruta, datos, formulario=detalle)
        usuario.pedir(detalle, contiene="Resultado guardado")
        antes = entorno.sql(f"SELECT filas FROM rkhklybi_QueryBI.resultados_consulta WHERE consulta_id={consulta_id};")
        verificar(int(json.loads(antes)[0][0]) == 12, "La ejecución manual no devolvió el total real.")
        usuario.enviar(ruta, datos, formulario=APP + "panel.php")
        verificar(entorno.sql(f"SELECT filas FROM rkhklybi_QueryBI.resultados_consulta WHERE consulta_id={consulta_id};") == antes,
                  "Una segunda ejecución cambió el resultado guardado.")

        revocada = registrar("SELECT total_importe FROM ventas")
        campo = int(entorno.sql("SELECT c.id FROM rkhklybi_QueryBI.esquema_columnas c "
            "JOIN rkhklybi_QueryBI.esquema_tablas t ON t.id=c.tabla_id WHERE t.fuente_id=1 "
            "AND t.nombre_tabla='ventas' AND c.nombre_columna='total_importe';"))
        try:
            entorno.sql(f"UPDATE rkhklybi_QueryBI.esquema_columnas SET habilitada=0 WHERE id={campo};")
            detalle_revocada = APP + f"detalle-consulta.php?consulta={revocada}"
            usuario.enviar(ruta, {"consulta": revocada}, formulario=detalle_revocada)
            usuario.pedir(detalle_revocada, contiene="no está autorizado", excluye="Guardar reporte")
            verificar(entorno.sql(f"SELECT estado,estado_validacion FROM rkhklybi_QueryBI.historial_consultas WHERE id={revocada};") == "Rechazada\tRechazada",
                      "Se ejecutó una consulta con permisos revocados después de la validación.")
            verificar(entorno.sql(f"SELECT COUNT(*) FROM rkhklybi_QueryBI.resultados_consulta WHERE consulta_id={revocada};") == "0",
                      "Se guardaron resultados de una consulta revocada.")
        finally:
            entorno.sql(f"UPDATE rkhklybi_QueryBI.esquema_columnas SET habilitada=1 WHERE id={campo};")

        sin_lector = registrar("SELECT COUNT(id) FROM ventas")
        detalle_sin_lector = APP + f"detalle-consulta.php?consulta={sin_lector}"
        archivo_entorno = entorno.app / ".env"
        respaldo = archivo_entorno.read_text(encoding="utf-8")
        try:
            archivo_entorno.write_text(re.sub(r"^TIENDA_DEMO_PASSWORD=.*$", "TIENDA_DEMO_PASSWORD=", respaldo, flags=re.M), encoding="utf-8")
            usuario.enviar(ruta, {"consulta": sin_lector}, formulario=detalle_sin_lector)
            usuario.pedir(detalle_sin_lector, contiene="vuelve a validar la consulta", excluye="Guardar reporte")
            verificar(entorno.sql(f"SELECT estado,estado_validacion FROM rkhklybi_QueryBI.historial_consultas WHERE id={sin_lector};") == "Pendiente\tPendiente",
                      "La ejecución sin lector no requirió validar nuevamente.")
        finally:
            archivo_entorno.write_text(respaldo, encoding="utf-8")
        usuario.enviar(APP + "validar-consulta.php", {"consulta": sin_lector}, formulario=detalle_sin_lector)
        usuario.enviar(ruta, {"consulta": sin_lector}, formulario=detalle_sin_lector)
        usuario.pedir(detalle_sin_lector, contiene="Resultado guardado")
        return "Ejecución anterior, idempotencia, CSRF, aislamiento, permisos revocados y recuperación de conexión comprobados."

    caso("EJE-01", "Ejecución controlada de consultas validadas",
         "Ejecutar una consulta previa, repetirla y comprobar cambios de permisos y conexión",
         "Conservar un solo resultado, volver a validar permisos y rechazar accesos indebidos.", ejecucion_manual)

    def acceso_api():
        externo = ClienteApi(entorno.url)
        cliente = ClienteApi(entorno.url)
        paralelo = ClienteApi(entorno.url)
        externo.pedir("auth/perfil", 401)
        externo.pedir("ruta-inexistente", 404)
        externo.pedir("auth/login", 405)
        externo.pedir("auth/login", 400, metodo="POST", contenido=b"{malformado")
        externo.pedir("auth/login", 415, metodo="POST", contenido=b"correo=demo", tipo="application/x-www-form-urlencoded")
        externo.pedir("auth/login", 422, metodo="POST", datos={"correo": "invalid", "clave": []})
        externo.pedir("auth/login", 401, metodo="POST", datos={"correo": "usuario@tienda.test", "clave": "incorrecta"})
        datos = cliente.entrar("usuario@tienda.test", "UsuarioDemo2026!")
        verificar(datos["tipo"] == "Bearer" and datos["usuario"]["rol"] == "usuario" and datos["expira_en"], "El login no devolvió el token y rol correctos.")
        perfil, _ = cliente.pedir("auth/perfil")
        verificar(perfil["datos"] == datos["usuario"] and "password" not in perfil["datos"], "El perfil de la API devolvió datos incorrectos o sensibles.")
        huella = hashlib.sha256(cliente.token.encode()).hexdigest()
        verificar(entorno.sql(f"SELECT COUNT(*) FROM rkhklybi_QueryBI.tokens_api WHERE huella='{huella}' AND usuario_id=3;") == "1",
                  "El token no quedó almacenado como SHA-256.")
        verificar(entorno.sql(f"SELECT COUNT(*) FROM rkhklybi_QueryBI.tokens_api WHERE huella='{cliente.token}';") == "0",
                  "El token quedó almacenado en texto plano.")
        paralelo.entrar("usuario@tienda.test", "UsuarioDemo2026!")
        verificar(cliente.token != paralelo.token, "Dos sesiones obtuvieron el mismo token.")
        externo.pedir("auth/perfil?token=" + cliente.token, 401)
        cliente.pedir("auth/logout", 204, metodo="POST")
        cliente.pedir("auth/perfil", 401)
        paralelo.pedir("auth/perfil")
        entorno.sql(f"UPDATE rkhklybi_QueryBI.tokens_api SET expira_en='2000-01-01' WHERE huella='{hashlib.sha256(paralelo.token.encode()).hexdigest()}';")
        paralelo.pedir("auth/perfil", 401)
        externo.pedir("auth/perfil", 401)
        cuenta = ClienteApi(entorno.url)
        cuenta.entrar("usuario@tienda.test", "UsuarioDemo2026!")
        entorno.sql("UPDATE rkhklybi_QueryBI.usuarios SET activo=0 WHERE id=3;")
        try:
            cuenta.pedir("auth/perfil", 401)
        finally:
            entorno.sql("UPDATE rkhklybi_QueryBI.usuarios SET activo=1 WHERE id=3;")
        cuenta.pedir("auth/logout", 204, metodo="POST")
        for _ in range(8):
            externo.pedir("auth/login", 401, metodo="POST", datos={"correo": "rate-limit@demo.test", "clave": "incorrecta"})
        externo.pedir("auth/login", 429, metodo="POST", datos={"correo": "rate-limit@demo.test", "clave": "incorrecta"})
        return "Tokens aleatorios con huella SHA-256, expiración, revocación, JSON, control de cuenta y límite de intentos verificados."

    caso("API-01", "Autenticación REST y ciclo de vida de tokens",
         "Solicitar tokens, acceder al perfil, revocar, expirar y superar el límite de intentos",
         "Autenticar con Bearer y responder JSON sin mostrar credenciales ni permitir tokens inválidos.", acceso_api)

    def recursos_api():
        # La cookie de una sesión web no concede acceso en la API sin Bearer.
        usuario.pedir("api/v1/auth/perfil", 401, contiene="token de acceso")
        consumidor, administrador, externo, plataforma = (ClienteApi(entorno.url) for _ in range(4))
        consumidor.entrar("usuario@tienda.test", "UsuarioDemo2026!")
        administrador.entrar("admin@tienda.test", "AdminDemo2026!")
        externo.entrar("admin@empresa.test", "Cuenta-Prueba-2026!")
        plataforma.entrar("superadmin@querybi.test", "SuperDemo2026!")
        fuentes, _ = consumidor.pedir("fuentes")
        verificar(fuentes["datos"] == [{"id": 1, "nombre": "Tienda Demo", "habilitada": True}], "La API expuso fuentes de otra empresa o datos de conexión.")
        consumidor.pedir("fuentes/1/esquema", 403)
        esquema, _ = administrador.pedir("fuentes/1/esquema")
        verificar(set(esquema["datos"]) == {"motor", "tablas", "relaciones"} and esquema["datos"]["tablas"],
                  "El administrador no recibió el esquema autorizado.")
        externo.pedir("fuentes/1/esquema", 404)
        otra_lista, _ = externo.pedir("fuentes")
        verificar(all(f["id"] != 1 for f in otra_lista["datos"]), "El catálogo REST mezcló empresas.")
        plataforma.pedir("fuentes", 403)
        plataforma.pedir("consultas", 403)
        plataforma.pedir("plataforma/indicadores")
        consumidor.pedir("plataforma/indicadores", 403)
        consumidor.pedir("panel")

        consumidor.pedir("consultas", 422, metodo="POST", datos={"fuente_id": 1, "pregunta": "x"})
        consumidor.pedir("consultas", 422, metodo="POST", datos={"fuente_id": fuente_creada["id"], "pregunta": "¿Cuántas ventas hubo?"})
        pregunta = "Ventas mensuales del primer trimestre de 2025"
        consulta, cabeceras = consumidor.pedir("consultas", 201, metodo="POST", datos={"fuente_id": 1, "pregunta": pregunta,
            "sql_generado": "DROP TABLE ventas", "usuario_id": 1, "empresa_id": 999})
        detalle = consulta["datos"]
        id_consulta = detalle["id"]
        verificar(cabeceras.get("Location", "").endswith(f"/api/v1/consultas/{id_consulta}"), "El registro REST no devolvió su ubicación.")
        verificar(detalle["estado"] == "Completada" and detalle["usuario_id"] == 3 and detalle["empresa_id"] == 1,
                  "La API no reutilizó el flujo de lectura o aceptó un propietario enviado por el cliente.")
        verificar(detalle["resultado"]["columnas"] == ["Mes", "Ventas (S/)"] and [Decimal(str(f[1])) for f in detalle["resultado"]["filas"]] == [347, 844, 1214],
                  "La API no devolvió las filas persistentes.")
        verificar("DROP TABLE" not in detalle["sql_generado"], "La API aceptó SQL arbitrario del cliente.")
        consumidor.pedir(f"consultas/{id_consulta}")
        resultado, _ = consumidor.pedir(f"consultas/{id_consulta}/resultado")
        verificar(resultado["datos"] == detalle["resultado"], "El endpoint de resultados cambió las filas.")
        for cliente in (administrador, externo):
            cliente.pedir(f"consultas/{id_consulta}", 404)
            cliente.pedir(f"consultas/{id_consulta}/resultado", 404)
            cliente.pedir(f"consultas/{id_consulta}/ejecutar", 404, metodo="POST")
        consumidor.pedir("consultas?estado=desconocido", 422)
        historial, _ = consumidor.pedir("consultas?estado=Completada&buscar=" + quote(pregunta))
        verificar(any(c["id"] == id_consulta for c in historial["datos"]["consultas"]), "La consulta REST no aparece en el historial filtrado.")
        usuario.pedir(APP + f"detalle-consulta.php?consulta={id_consulta}", contiene="Guardar reporte")
        consumidor.pedir(f"consultas/{id_consulta}/validar", 409, metodo="POST")

        reporte, _ = consumidor.pedir("reportes", metodo="POST", datos={"consulta_id": id_consulta})
        id_reporte = reporte["datos"]["id"]
        duplicado, _ = consumidor.pedir("reportes", metodo="POST", datos={"consulta_id": id_consulta})
        verificar(duplicado["datos"]["id"] == id_reporte, "La creación REST duplicó un reporte.")
        consumidor.pedir("reportes")
        consumidor.pedir(f"reportes/{id_reporte}")
        consumidor.pedir(f"reportes/{id_reporte}", 422, metodo="PATCH", datos={"titulo": "x"})
        consumidor.pedir(f"reportes/{id_reporte}", metodo="PATCH", datos={"descripcion": "Prueba REST"})
        editado, _ = consumidor.pedir(f"reportes/{id_reporte}", metodo="PATCH", datos={"titulo": "Reporte REST"})
        verificar(editado["datos"]["titulo"] == "Reporte REST" and editado["datos"]["descripcion"] == "Prueba REST", "PATCH no conservó el campo no modificado.")
        usuario.pedir(APP + f"reportes.php?reporte={id_reporte}", contiene="Reporte REST")
        externo.pedir(f"reportes/{id_reporte}", 404)
        externo.pedir(f"reportes/{id_reporte}", 404, metodo="DELETE")
        administrador.pedir("reportes", 404, metodo="POST", datos={"consulta_id": id_consulta})
        consumidor.pedir(f"reportes/{id_reporte}", 204, metodo="DELETE")
        consumidor.pedir(f"reportes/{id_reporte}", 404)
        consumidor.pedir(f"consultas/{id_consulta}/resultado")

        # Una consulta de IA anterior puede validarse y ejecutarse a través de los mismos servicios.
        pendiente = int(entorno.sql("INSERT INTO rkhklybi_QueryBI.historial_consultas "
            "(empresa_id,usuario_id,fuente_id,pregunta_usuario,tipo,sql_generado,modelo_ia,metodo_ia) "
            "VALUES (1,3,1,'Conteo para API','pregunta','SELECT COUNT(*) AS total FROM ventas','modelo-prueba','contexto_esquema'); SELECT LAST_INSERT_ID();"))
        consumidor.pedir(f"consultas/{pendiente}/ejecutar", 409, metodo="POST")
        validada, _ = consumidor.pedir(f"consultas/{pendiente}/validar", metodo="POST")
        verificar(validada["datos"]["estado_validacion"] == "Valida", "La validación REST no reutilizó el esquema autorizado.")
        ejecutada, _ = consumidor.pedir(f"consultas/{pendiente}/ejecutar", metodo="POST")
        verificar(ejecutada["datos"]["estado"] == "Completada" and int(ejecutada["datos"]["resultado"]["filas"][0][0]) == 12,
                  "La ejecución REST no devolvió la lectura validada.")
        verificar(entorno.sql("SELECT COUNT(*) FROM rkhklybi_QueryBI_TiendaDemo.ventas;") == "12", "La API permitió modificar los datos de demostración.")
        editar_usuario = ADM + "usuarios.php?accion=editar&id=3"
        cuenta = {"nombre": "Usuario Demo", "correo": "usuario@tienda.test"}
        admin.enviar(editar_usuario, cuenta)
        try:
            consumidor.pedir("auth/perfil", 401)
        finally:
            admin.enviar(editar_usuario, {**cuenta, "activo": "1"})
        consumidor.pedir("auth/perfil", 401)
        for cliente in (administrador, externo, plataforma):
            cliente.pedir("auth/logout", 204, metodo="POST")
        return "Fuentes por empresa, roles, consultas, validación, ejecución, reportes CRUD, persistencia compartida y rechazo de accesos comprobados."

    caso("API-02", "API REST de consultas y reportes",
         "Consultar fuentes, enviar preguntas, gestionar reportes y reanudar una consulta validada con tokens de los tres roles",
         "Aplicar los permisos y reutilizar la persistencia de la aplicación web.", recursos_api)

    def evaluacion_ia():
        ruta = ADM + "evaluacion-ia.php"
        admin.pedir(ruta, contiene="Evaluación de IA")
        usuario.pedir(ruta, 403)
        superadmin.pedir(ruta, 403)
        otra_empresa.pedir(ruta, contiene="requiere la fuente sintética Tienda Demo")
        ids = json.loads(comando([*entorno.php_cli, str(PROYECTO / 'pruebas' / 'verificar_evaluacion_ia.php')], cwd=entorno.app))
        verificar(len(ids) == 14, "Faltan evaluaciones almacenadas.")
        pagina = admin.pedir(ruta + f"?evaluacion={ids[0]}&caso=cantidad_trimestre", contiene="Detalle de la prueba")[0]
        verificar(all(texto in pagina for texto in ("Zero-shot", "Few-shot", "Contexto de esquema", "Resultado esperado", "Descargar traza JSON", "100.0%")),
                  "La interfaz no muestra métricas, estrategias y evidencia reproducible.")
        _, cabeceras, cuerpo = admin.pedir(ruta + f"?descargar={ids[0]}")
        traza = json.loads(cuerpo)
        verificar('attachment' in cabeceras.get('Content-Disposition', '') and traza['sql_valido'] and traza['exactitud']
                  and traza['traza']['solicitud']['payload']['generationConfig']['temperature'] == 0,
                  "La descarga no contiene la traza y las métricas de la prueba.")
        otra_empresa.pedir(ruta + f"?evaluacion={ids[0]}", 404)
        otra_empresa.pedir(ruta + f"?descargar={ids[0]}", 404)
        usuario.pedir(ruta + f"?descargar={ids[0]}", 403)
        return "Ocho casos de referencia y las tres estrategias; validez, exactitud, errores, orden, persistencia, resumen y alcance comprobados con Gemini simulado."

    caso("EXP-01", "Evaluación experimental de estrategias SQL", "Comparar resultados con referencias ejecutadas en Tienda Demo",
         "Conservar métricas y trazas descargables con acceso empresarial restringido.", evaluacion_ia)

    def perfil_cuenta():
        ruta = APP + "perfil.php"
        visitante.pedir(ruta, 303)
        for cliente in (superadmin, admin, usuario):
            cliente.pedir(ruta, contiene="Cambiar contraseña")

        correo_anterior = "usuario@empresa.test"
        correo_nuevo = "cuenta-editada@empresa.test"
        clave_anterior = "Usuario-Prueba-2026!"
        clave_nueva = "  Clave-Nueva-2026!  "
        persona, otra_sesion = Cliente(entorno.url), Cliente(entorno.url)
        persona.entrar(correo_anterior, clave_anterior)
        otra_sesion.entrar(correo_anterior, clave_anterior)
        api = ClienteApi(entorno.url)
        api.entrar(correo_anterior, clave_anterior)
        datos = {"accion": "perfil", "nombre": "Nombre Persistente", "correo": correo_anterior, "rol": "superadministrador", "empresa_id": "1"}
        persona.enviar(ruta, datos, 419, token="incorrecto")
        persona.enviar(ruta, datos)
        otra_sesion.pedir(ruta, contiene=datos["nombre"])
        verificar(api.pedir("auth/perfil")[0]["datos"]["nombre"] == datos["nombre"], "El nombre no se persistió en la cuenta.")
        verificar(entorno.sql("SELECT rol, empresa_id FROM rkhklybi_QueryBI.usuarios WHERE email='usuario@empresa.test';").startswith("usuario\t"),
                  "El perfil alteró el rol de la cuenta.")
        datos["correo"] = correo_nuevo
        persona.enviar(ruta, datos, 422, "contraseña actual no es correcta")
        datos["clave_actual"] = clave_anterior
        persona.enviar(ruta, {**datos, "correo": "admin@tienda.test"}, 422, "asociado a otra cuenta")
        persona.enviar(ruta, datos)
        persona.pedir(ruta, contiene=correo_nuevo, excluye=clave_anterior)
        otra_sesion.pedir(ruta, 303)
        api.pedir("auth/perfil", 401)
        Cliente(entorno.url).enviar(LOGIN, {"correo": correo_anterior, "clave": clave_anterior}, 200, "No se pudo iniciar sesión")
        otra_sesion.entrar(correo_nuevo, clave_anterior)
        api.entrar(correo_nuevo, clave_anterior)
        datos_clave = {"accion": "clave", "clave_actual": "incorrecta", "clave_nueva": clave_nueva, "clave_confirmacion": clave_nueva}
        persona.enviar(ruta, datos_clave, 422, "contraseña actual no es correcta")
        datos_clave["clave_actual"] = clave_anterior
        persona.enviar(ruta, {**datos_clave, "clave_confirmacion": "diferente"}, 422, "confirmación deben coincidir")
        persona.enviar(ruta, {**datos_clave, "clave_nueva": "é" * 37, "clave_confirmacion": "é" * 37}, 422, "72 bytes")
        persona.enviar(ruta, {**datos_clave, "clave_nueva": clave_anterior, "clave_confirmacion": clave_anterior}, 422, "diferente de la actual")
        persona.enviar(ruta, datos_clave)
        persona.pedir(ruta, contiene="Contraseña actualizada", excluye=clave_nueva)
        otra_sesion.pedir(ruta, 303)
        api.pedir("auth/perfil", 401)
        Cliente(entorno.url).enviar(LOGIN, {"correo": correo_nuevo, "clave": clave_anterior}, 200, "No se pudo iniciar sesión")
        Cliente(entorno.url).entrar(correo_nuevo, clave_nueva)
        verificar(entorno.sql("SELECT password LIKE '$2y$%' FROM rkhklybi_QueryBI.usuarios WHERE email='cuenta-editada@empresa.test';") == "1",
                  "La nueva contraseña no quedó almacenada como hash bcrypt.")
        return "Perfil persistente, unicidad de correo, contraseña actual y confirmación, CSRF, bcrypt y revocación de sesiones y tokens API comprobados."

    caso("PER-01", "Gestión de la cuenta autenticada", "Editar identidad y cambiar contraseña sin modificar el rol",
         "Persistencia y revocación de credenciales anteriores con validación de identidad.", perfil_cuenta)

    def recuperacion_cuenta():
        solicitar = "presentacion/paginas/recuperar-contrasena.html"
        restablecer = "presentacion/paginas/restablecer-contrasena.html"
        correo = "cuenta-editada@empresa.test"
        clave_anterior = "  Clave-Nueva-2026!  "
        clave_nueva = "Cuenta-Recuperada-2026!"
        mensaje_generico = "Si la cuenta está registrada y habilitada, recibirás un enlace"
        solicitante = Cliente(entorno.url)
        buzon = entorno.buzon
        verificar(not buzon.mensajes, "El correo de prueba no comenzó vacío.")
        solicitante.pedir(solicitar, contiene="Enviar enlace de recuperación")
        solicitante.enviar(solicitar, {"correo": correo}, 419, token="incorrecto")
        solicitante.enviar(solicitar, {"correo": "desconocido@empresa.test"})
        solicitante.pedir(solicitar, contiene=mensaje_generico)
        entorno.sql(f"UPDATE rkhklybi_QueryBI.usuarios SET activo=0 WHERE email='{correo}';")
        solicitante.enviar(solicitar, {"correo": correo})
        solicitante.pedir(solicitar, contiene=mensaje_generico)
        verificar(not buzon.mensajes, "La recuperación envió correo a una cuenta inexistente o inactiva.")
        entorno.sql(f"UPDATE rkhklybi_QueryBI.usuarios SET activo=1 WHERE email='{correo}';")
        sesion = Cliente(entorno.url)
        api = ClienteApi(entorno.url)
        sesion.entrar(correo, clave_anterior)
        api.entrar(correo, clave_anterior)

        def ultimo_enlace(destino):
            recibido = buzon.mensajes[-1]
            verificar(str(recibido['To']) == destino and str(recibido['Subject']) == 'Recupera tu acceso a QueryBI AI', "El mensaje no se dirigió a la cuenta solicitada.")
            encontrado = re.search(re.escape(entorno.url + restablecer) + r"\?token=([a-f0-9]{64})", recibido.get_content())
            verificar(encontrado is not None, "El correo no contiene un enlace basado en APP_URL.")
            return encontrado[0].removeprefix(entorno.url), encontrado[1]

        solicitante.enviar(solicitar, {"correo": correo})
        solicitante.pedir(solicitar, contiene=mensaje_generico)
        verificar(len(buzon.mensajes) == 1, "No se recibió el correo SMTP en el buzón local.")
        enlace, token = ultimo_enlace(correo)
        huella = hashlib.sha256(token.encode()).hexdigest()
        verificar(entorno.sql(f"SELECT huella='{huella}', huella<>'{token}', TIMESTAMPDIFF(MINUTE, creado_en, expira_en) FROM rkhklybi_QueryBI.tokens_recuperacion WHERE correo='{correo}';") == "1\t1\t30",
                  "El token no quedó almacenado como huella con caducidad de 30 minutos.")
        solicitante.enviar(solicitar, {"correo": correo})
        verificar(len(buzon.mensajes) == 1, "Se envió un segundo correo dentro del intervalo de espera.")
        entorno.sql(f"UPDATE rkhklybi_QueryBI.tokens_recuperacion SET creado_en=DATE_SUB(NOW(), INTERVAL 2 MINUTE) WHERE correo='{correo}';")
        solicitante.enviar(solicitar, {"correo": correo})
        enlace_expirable, token_expirable = ultimo_enlace(correo)
        verificar(len(buzon.mensajes) == 2 and token_expirable != token, "Un reenvío no reemplazó el token anterior.")
        solicitante.pedir(enlace, 303)
        solicitante.pedir(restablecer, contiene="Este enlace ya no es válido", excluye='name="clave_nueva"')
        entorno.sql(f"UPDATE rkhklybi_QueryBI.tokens_recuperacion SET creado_en='2000-01-01', expira_en='2000-01-01 00:30:00' WHERE correo='{correo}';")
        solicitante.pedir(enlace_expirable, 303)
        solicitante.pedir(restablecer, contiene="Este enlace ya no es válido", excluye='name="clave_nueva"')
        solicitante.enviar(solicitar, {"correo": correo})
        enlace_final, token_final = ultimo_enlace(correo)
        verificar(len(buzon.mensajes) == 3 and token_final != token_expirable, "No se generó un nuevo enlace después del vencimiento.")
        segundo = Cliente(entorno.url)
        for cliente in (solicitante, segundo):
            _, cabeceras, _ = cliente.pedir(enlace_final, 303)
            verificar(urlsplit(cabeceras['Location']).path == PREFIJO_WEB + restablecer and not urlsplit(cabeceras['Location']).query
                      and cabeceras['Referrer-Policy'] == 'no-referrer', "El enlace no redirigió a un formulario sin token en la URL.")
            cliente.pedir(restablecer, contiene='name="clave_nueva"', excluye=token_final)
        datos = {"clave_nueva": clave_nueva, "clave_confirmacion": clave_nueva}
        solicitante.enviar(restablecer, {**datos, "clave_confirmacion": "incorrecta"}, 422, "confirmación deben coincidir")
        solicitante.enviar(restablecer, datos)
        solicitante.pedir(LOGIN, contiene="Tu contraseña se restableció")
        verificar(entorno.sql(f"SELECT COUNT(*) FROM rkhklybi_QueryBI.tokens_recuperacion WHERE correo='{correo}';") == "0", "El enlace utilizado quedó activo.")
        segundo.enviar(restablecer, datos, 422, "Este enlace ya no es válido", formulario=solicitar)
        solicitante.pedir(enlace_final, 303)
        solicitante.pedir(restablecer, contiene="Este enlace ya no es válido")
        sesion.pedir(APP + "perfil.php", 303)
        api.pedir("auth/perfil", 401)
        Cliente(entorno.url).enviar(LOGIN, {"correo": correo, "clave": clave_anterior}, 200, "No se pudo iniciar sesión")
        Cliente(entorno.url).entrar(correo, clave_nueva)

        # Un fallo del transporte no debe exponer la cuenta ni dejar un enlace que el usuario no recibió.
        correo_temporal = "recuperacion-prueba@empresa.test"
        otra_empresa.enviar(ADM + "usuarios.php" + CREAR, {"nombre": "Prueba Recuperación", "correo": correo_temporal, "clave": "OtraCuenta-2026!", "activo": "1"})
        buzon.rechazar = True
        try:
            solicitante.enviar(solicitar, {"correo": correo_temporal})
            solicitante.pedir(solicitar, contiene=mensaje_generico)
        finally:
            buzon.rechazar = False
        verificar(len(buzon.mensajes) == 3 and entorno.sql(f"SELECT COUNT(*) FROM rkhklybi_QueryBI.tokens_recuperacion WHERE correo='{correo_temporal}';") == "0",
                  "Un error SMTP dejó un token activo o cambió la respuesta pública.")
        solicitante.enviar(solicitar, {"correo": correo_temporal})
        enlace_temporal, _ = ultimo_enlace(correo_temporal)
        temporal = Cliente(entorno.url)
        temporal.entrar(correo_temporal, "OtraCuenta-2026!")
        temporal.enviar(APP + "perfil.php", {"accion": "clave", "clave_actual": "OtraCuenta-2026!", "clave_nueva": "OtraNueva-2026!", "clave_confirmacion": "OtraNueva-2026!"})
        solicitante.pedir(enlace_temporal, 303)
        solicitante.pedir(restablecer, contiene="Este enlace ya no es válido")
        return "SMTP local, respuesta genérica, huella SHA-256, caducidad, reenvío, uso único, rechazo del transporte y revocación de sesiones y enlaces anteriores comprobados."

    caso("REC-01", "Recuperación de contraseña por correo SMTP", "Solicitar y consumir un enlace usando un buzón SMTP de prueba local",
         "Restablecer la contraseña con enlace temporal, revocar credenciales y tratar errores sin revelar cuentas.", recuperacion_cuenta)

    def seguridad_final():
        ruta = ADM + "configurar-fuente.php"
        datos = {**fuente_creada["datos"], "nombre": "Base reservada prueba", "habilitada": "1"}
        for base in ("rkhklybi_QueryBI", "MYSQL", "information_schema", "sys", "performance_schema"):
            otra_empresa.enviar(ruta, {**datos, "base": base}, 422, "bases del sistema están reservadas")
        id_conectada = fuente_creada["id_conectada"]
        id_legacy = int(entorno.sql("INSERT INTO rkhklybi_QueryBI.fuentes_datos (empresa_id,nombre_conexion,motor,host,puerto,nombre_bd,usuario_db,credencial_cifrada,habilitada) "
            "SELECT empresa_id,'Fuente interna antigua',motor,host,puerto,'rkhklybi_QueryBI',usuario_db,credencial_cifrada,1 "
            f"FROM rkhklybi_QueryBI.fuentes_datos WHERE id={id_conectada}; SELECT LAST_INSERT_ID();"))
        detalle = ADM + f"detalle-fuente.php?id={id_legacy}"
        otra_empresa.pedir(detalle, contiene="Esta base está reservada", excluye="Probar conexión</button>")
        otra_empresa.enviar(ADM + "probar-fuente.php", {"id": id_legacy}, formulario=detalle)
        otra_empresa.pedir(detalle, contiene="bases del sistema están reservadas")
        otra_empresa.pedir(ADM + "fuentes.php?estado=deshabilitadas", contiene="Fuente interna antigua")
        otra_empresa.pedir(ADM + "fuentes.php?estado=habilitadas", excluye="Fuente interna antigua")
        otra_empresa.pedir(APP + "consultas.php", excluye="Fuente interna antigua")
        otra_empresa.enviar(APP + "consultas.php", {"fuente": id_legacy, "pregunta": "¿Cuántos usuarios hay?"}, 422)
        api = ClienteApi(entorno.url)
        api.entrar("admin@empresa.test", "Cuenta-Prueba-2026!")
        verificar(all(f['id'] != id_legacy for f in api.pedir("fuentes")[0]['datos']), "Una fuente reservada apareció en la API.")
        api.pedir(f"fuentes/{id_legacy}/esquema", 404)
        api.pedir("consultas", 422, metodo="POST", datos={"fuente_id": id_legacy, "pregunta": "¿Cuántos usuarios hay?"})

        # Verificar que un valor de usuario no puede cerrar el bloque de datos JSON ni ejecutar código.
        nombre = 'Prueba </script><img src=x>'
        correo = "seguridad@empresa.test"
        clave = "z" * 72
        otra_empresa.enviar(ADM + "usuarios.php" + CREAR, {"nombre": nombre, "correo": correo, "clave": clave, "activo": "1"})
        persona = Cliente(entorno.url)
        persona.enviar(LOGIN, {"correo": correo, "clave": clave + "x"}, 200, "No se pudo iniciar sesión")
        persona.entrar(correo, clave)
        pagina, cabeceras, _ = persona.pedir(APP + "panel.php", excluye='</script><img src=x>')
        datos_sesion = re.search(r'<script type="application/json" id="qbi-sesion">(.*?)</script>', pagina, re.S)
        verificar(datos_sesion is not None and json.loads(datos_sesion[1])['nombre'] == nombre, "Los datos de sesión no preservaron el texto de forma segura.")
        verificar("script-src 'self'" in cabeceras.get('Content-Security-Policy', '') and 'unsafe-inline' not in cabeceras.get('Content-Security-Policy', '')
                  and cabeceras.get('X-Frame-Options') == 'DENY' and cabeceras.get('X-Content-Type-Options') == 'nosniff'
                  and 'no-store' in cabeceras.get('Cache-Control', ''), "Faltan cabeceras de seguridad del panel.")

        # El límite de acceso comparte los intentos fallidos web y API, incluso con correo inexistente.
        fallo = Cliente(entorno.url)
        intento = {"correo": "limite-compartido@empresa.test", "clave": "incorrecta"}
        for _ in range(4):
            fallo.enviar(LOGIN, intento, 200, "No se pudo iniciar sesión")
            ClienteApi(entorno.url).pedir("auth/login", 401, metodo="POST", datos=intento)
        token_csrf = fallo.token(LOGIN)
        _, cabeceras, _ = fallo.pedir(LOGIN, 429, {"_token": token_csrf, **intento}, contiene="Demasiadas solicitudes")
        verificar(cabeceras.get('Retry-After') is not None, "El límite compartido no informa cuándo reintentar.")
        ClienteApi(entorno.url).pedir("auth/login", 429, metodo="POST", datos=intento)
        fallo.pedir(LOGIN)
        token_csrf = persona.token(APP + "consultas.php")
        for _ in range(20):
            persona.enviar(APP + "consultas.php", {"fuente": id_legacy, "pregunta": "Consulta bloqueada de prueba"}, 422, token=token_csrf)
        persona.enviar(APP + "consultas.php", {"fuente": id_legacy, "pregunta": "Consulta bloqueada de prueba"}, 429, token=token_csrf)
        return "Bases reservadas bloqueadas en registro, conexión, catálogo, consultas y API; bcrypt sin truncamiento, JSON seguro, CSP, no-store y límites web/API comprobados."

    caso("SEG-01", "Seguridad de cuentas, fuentes y respuestas web", "Comprobar restricciones y cabeceras en flujos reales",
         "Bloquear bases internas y del sistema, intentos abusivos y ejecución de scripts no autorizados.", seguridad_final)

    def experiencia_usuario():
        ruta = APP + "consultas.php"
        usuario.pedir(ruta, contiene='data-procesar="Consultando datos…"')
        admin.pedir(ADM + "evaluacion-ia.php", contiene="Configura Gemini para iniciar nuevas pruebas")
        admin.pedir(ADM + "detalle-fuente.php?id=1", contiene='data-procesar="Comprobando conexión…"')
        visitante.pedir("presentacion/paginas/no-existe.html", 404, contiene="Página no encontrada")
        usuario.pedir(ADM + "fuentes.php", 403, contiene="Acceso restringido")
        usuario.enviar(ruta, {"fuente": 1, "pregunta": "Prueba CSRF"}, 419, contiene="La sesión del formulario caducó", token="incorrecto")
        _, cabeceras, _ = visitante.pedir("presentacion/paginas/no-existe.html", 404)
        verificar(cabeceras.get('Content-Security-Policy') is not None and cabeceras.get('X-Content-Type-Options') == 'nosniff',
                  "Las páginas de error no conservan las cabeceras de seguridad.")
        return "Mensajes de error en español con estados HTTP conservados, cabeceras seguras y formularios con indicador de procesamiento."

    caso("UX-01", "Mensajes, navegación y estado de las operaciones", "Abrir formularios y provocar errores de acceso, ruta, CSRF y frecuencia",
         "Conservar códigos HTTP, ofrecer acciones de retorno y mostrar estado visual coherente.", experiencia_usuario)

    def publicacion_produccion():
        entorno_local = entorno.app / ".env"
        configuracion = entorno_local.read_text(encoding="utf-8")
        puerto = puerto_libre()
        url = f"http://127.0.0.1:{puerto}/"
        configuracion_prod = re.sub(r"(?m)^APP_ENV=.*$", "APP_ENV=production", configuracion)
        configuracion_prod = re.sub(r"(?m)^APP_URL=.*$", "APP_URL=" + url.rstrip("/"), configuracion_prod)
        entorno_local.write_text(configuracion_prod, encoding="utf-8")
        try:
            comando([*entorno.php_cli, "artisan", "optimize", "--no-ansi"], cwd=entorno.app)
            verificacion = comando([*entorno.php_cli, "artisan", "querybi:verificar", "--demo", "--smtp", "--no-ansi"], cwd=entorno.app)
            verificar("Conexión MySQL/MariaDB de la plataforma" in verificacion
                      and "OK | Consulta de solo lectura sobre Tienda Demo" in verificacion,
                      "La comprobación CLI no verificó el entorno de publicación.")
            with ExitStack() as recursos_publicacion:
                router = entorno.app / "vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
                iniciar([*entorno.php_cli, "-d", "display_errors=0", "-S", f"127.0.0.1:{puerto}", "-t", str(entorno.app / "public"), str(router)],
                        entorno.app / "public", entorno.carpeta / "php-publicacion.log", puerto, recursos_publicacion)
                cliente = Cliente(url)
                _, cabeceras, _ = cliente.pedir("", 302)
                verificar(urlsplit(cabeceras['Location']).path == "/presentacion/index.html", "La raíz pública no abre la portada.")
                cliente.pedir("up")
                cliente.pedir("presentacion/index.html", contiene="QueryBI AI")
                cliente.pedir("presentacion/assets/css/estilos.css")
                cliente.pedir(".env", 404)
                cliente.pedir("vendor/autoload.php", 404)
                verificar(cliente.enviar(LOGIN, {"correo": "admin@tienda.test", "clave": "AdminDemo2026!"}) == "/" + APP + "panel.php",
                          "El ingreso en producción no abrió el panel.")
                cliente.pedir(APP + "consultas.php")
                cliente.pedir(ADM + "evaluacion-ia.php", contiene="Evaluación de IA")
                destino = cliente.enviar(APP + "ejemplos.php", {"ejemplo": "mensual", "accion": "ejecutar"})
                consulta = id_redireccion(destino, "consulta")
                detalle = cliente.pedir(APP + f"detalle-consulta.php?consulta={consulta}", contiene="Resultado de la consulta")[0]
                verificar("visualizacion-consulta" in detalle, "El resultado de producción no contiene su visualización.")
        finally:
            entorno_local.write_text(configuracion, encoding="utf-8")
            comando([*entorno.php_cli, "artisan", "optimize:clear", "--no-ansi"], cwd=entorno.app)
        return "Modo producción con cachés Laravel, comprobación CLI, raíz pública, privacidad de .env, autenticación, lectura, resultados y visualización comprobados."

    caso("PUB-01", "Instalación optimizada de producción", "Comprobar instalación con document root público y configuración cacheada",
         "Abrir páginas y ejecutar una lectura en modo producción, conservando archivos internos fuera de la raíz web.", publicacion_produccion)

    def reimportar():
        consulta_id = consulta_creada["id"]
        anterior = entorno.sql(f"SELECT pregunta_usuario FROM rkhklybi_QueryBI.historial_consultas WHERE id={consulta_id};")
        id_fuente = fuente_creada["id_conectada"]
        huella = entorno.sql(f"SELECT SHA2(credencial_cifrada,256) FROM rkhklybi_QueryBI.fuentes_datos WHERE id={id_fuente};")
        # La reimportación no debe reactivar una referencia que el administrador retiró.
        entorno.sql("UPDATE rkhklybi_QueryBI.fuentes_datos SET referencia_credencial=NULL, puerto=3306 WHERE id=1;")
        entorno.sql(ARCHIVO_SQL.read_bytes())
        verificar(entorno.sql(
            f"SELECT pregunta_usuario FROM rkhklybi_QueryBI.historial_consultas WHERE id={consulta_id};"
        ) == anterior, "La reimportación alteró la pregunta guardada.")
        verificar(entorno.sql("SELECT COUNT(*) FROM rkhklybi_QueryBI_TiendaDemo.ventas;") == "12", "Se duplicaron las ventas de prueba.")
        verificar(entorno.sql(f"SELECT SHA2(credencial_cifrada,256) FROM rkhklybi_QueryBI.fuentes_datos WHERE id={id_fuente};") == huella,
                  "La reimportación alteró la credencial cifrada.")
        verificar(entorno.sql("SELECT referencia_credencial IS NULL FROM rkhklybi_QueryBI.fuentes_datos WHERE id=1;") == "1",
                  "La reimportación reactivó una referencia que se había retirado.")
        return "La pregunta y la credencial guardadas permanecen, y Tienda Demo conserva sus 12 ventas."

    caso("BD-02", "Actualización de la base sin pérdida ni duplicación de datos",
         "Reimportar el SQL con consultas registradas",
         "Aplicar cambios de esquema sin eliminar ni duplicar registros.", reimportar)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--php", required=True, type=Path, help="Ruta a php.exe.")
    parser.add_argument("--mysql-bin", required=True, type=Path, help="Carpeta bin de MySQL o MariaDB.")
    parser.add_argument("--temporal", type=Path, help="Carpeta existente para las instancias temporales.")
    parser.add_argument("--sql-anterior", type=Path, help="Versión previa del SQL con los nombres actuales de ambas bases para verificar la actualización.")
    parser.add_argument("--resultado", type=Path, help="Ruta del JSON con los resultados de esta ejecución.")
    opciones = parser.parse_args()
    evidencia = {"fecha_utc": datetime.now(timezone.utc).isoformat(), "motor": None, "casos": []}
    try:
        with tempfile.TemporaryDirectory(prefix="querybi-prueba-", dir=opciones.temporal) as temporal, ExitStack() as recursos:
            entorno = Entorno(opciones, Path(temporal).resolve(), recursos)
            evidencia["motor"] = entorno.version
            probar(entorno, opciones, evidencia["casos"])
        return 0
    except (AssertionError, OSError, RuntimeError, subprocess.TimeoutExpired, ValueError) as error:
        evidencia["error"] = str(error)
        print(f"Falló la verificación: {error}", flush=True)
        return 1
    finally:
        if opciones.resultado:
            opciones.resultado.write_text(json.dumps(evidencia, ensure_ascii=False, indent=2) + "\n",
                                          encoding="utf-8")


if __name__ == "__main__":
    raise SystemExit(main())
