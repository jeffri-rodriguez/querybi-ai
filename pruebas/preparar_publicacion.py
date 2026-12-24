"""Genera un paquete a partir de un commit de Git y de composer.lock, apto para FTP."""

import argparse
from pathlib import Path
import re
import shutil
import subprocess
import sys
import tempfile
import zipfile


PROYECTO = Path(__file__).resolve().parents[1]
COMPONENTES = ('index.php', '.htaccess', '.env.example', 'artisan', 'composer.json', 'composer.lock',
               'app', 'bootstrap', 'config', 'database/migrations', 'public', 'resources', 'routes', 'storage', 'vendor')


def ejecutar(argumentos, directorio):
    subprocess.run([str(argumento) for argumento in argumentos], cwd=directorio, check=True)


def archivos_aplicacion(codigo):
    for componente in COMPONENTES:
        ruta = codigo / componente
        if not ruta.exists():
            raise RuntimeError(f'Falta un componente del paquete: {componente}')
        archivos = [ruta] if ruta.is_file() else sorted(ruta.rglob('*'))
        for archivo in archivos:
            if not archivo.is_file():
                continue
            relativa = archivo.relative_to(codigo)
            # No se trasladan datos de ejecución ni cachés dependientes del entorno.
            if (relativa.parts[0] == 'storage' or relativa.parts[:2] == ('bootstrap', 'cache')) and archivo.name != '.gitignore':
                continue
            if '.git' in relativa.parts or (archivo.name.startswith('.env') and archivo.name != '.env.example'):
                continue
            yield archivo, relativa.as_posix()


def empaquetar(codigo, destino, revision):
    with zipfile.ZipFile(destino, 'x', compression=zipfile.ZIP_DEFLATED, compresslevel=6) as salida:
        for archivo, relativa in archivos_aplicacion(codigo):
            salida.write(archivo, 'aplicacion/' + relativa)
        salida.write(codigo / 'database/sql/scriptBD_compatible.sql', 'base-datos/scriptBD_compatible.sql')
        salida.write(codigo / 'README.md', 'README.md')
        salida.writestr('VERSION.txt', f'QueryBI AI\nCommit: {revision}\nDependencias instaladas desde composer.lock.\n')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--destino', required=True, type=Path, help='Ruta de un ZIP nuevo.')
    parser.add_argument('--revision', default='HEAD', help='Commit local de Git que se desea publicar.')
    parser.add_argument('--temporal', type=Path, help='Directorio existente para el entorno temporal.')
    parser.add_argument('--php', type=Path, help='PHP de XAMPP para ejecutar las pruebas de integración.')
    parser.add_argument('--mysql-bin', type=Path, help='Binarios de MySQL/MariaDB para ejecutar las pruebas.')
    parser.add_argument('--sql-anterior', type=Path, help='SQL de un avance anterior para probar la actualización y conservación de datos.')
    parser.add_argument('--resultado', type=Path, help='Archivo JSON de evidencia de las pruebas.')
    opciones = parser.parse_args()
    if bool(opciones.php) != bool(opciones.mysql_bin) or (opciones.resultado or opciones.sql_anterior) and not opciones.php:
        parser.error('Indica --php y --mysql-bin juntos para verificar la instalación limpia.')
    destino = opciones.destino.resolve()
    if destino.suffix.lower() != '.zip' or destino.exists():
        parser.error('El destino debe ser un ZIP que todavía no exista.')
    destino.parent.mkdir(parents=True, exist_ok=True)
    composer = shutil.which('composer')
    if not composer:
        parser.error('Composer debe estar disponible en PATH.')

    revision = subprocess.check_output(['git', 'rev-parse', '--verify', opciones.revision + '^{commit}'],
                                       cwd=PROYECTO, text=True).strip()
    if not re.fullmatch(r'[a-f0-9]{40,64}', revision):
        raise RuntimeError('Git no devolvió un identificador de commit válido.')
    print(f'Preparando el commit {revision[:12]} desde un árbol limpio.', flush=True)

    with tempfile.TemporaryDirectory(prefix='qbi-pub-', dir=opciones.temporal) as temporal:
        carpeta = Path(temporal)
        comprimido = carpeta / 'codigo.zip'
        codigo = carpeta / 'codigo'
        ejecutar(['git', 'archive', '--format=zip', f'--output={comprimido}', revision], PROYECTO)
        with zipfile.ZipFile(comprimido) as entrada:
            entrada.extractall(codigo)

        ejecutar([composer, 'install', '--no-dev', '--prefer-dist', '--optimize-autoloader', '--no-interaction'], codigo)
        ejecutar([composer, 'check-platform-reqs', '--no-dev'], codigo)
        if opciones.php:
            pruebas = [sys.executable, '-X', 'utf8', codigo / 'pruebas/verificar.py',
                       '--php', opciones.php.resolve(), '--mysql-bin', opciones.mysql_bin.resolve(), '--temporal', carpeta.parent]
            if opciones.sql_anterior:
                pruebas += ['--sql-anterior', opciones.sql_anterior.resolve()]
            if opciones.resultado:
                pruebas += ['--resultado', opciones.resultado.resolve()]
            ejecutar(pruebas, codigo)

        empaquetar(codigo, destino, revision)
    print(f'Paquete de publicación creado: {destino}', flush=True)


if __name__ == '__main__':
    main()
