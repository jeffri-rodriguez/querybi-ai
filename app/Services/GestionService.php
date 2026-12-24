<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\TokenApi;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class GestionService
{
    public function registros(Usuario $actor, string $tipo, ?int $id, string $buscar, string $estado): array
    {
        if ($tipo === 'empresas') {
            $consulta = Empresa::query()->selectRaw("id, nombre_empresa AS nombre, correo_contacto AS correo, ruc, estado = 'Activo' AS activo");
            $nombre = 'nombre_empresa';
            $correo = 'correo_contacto';
            $columnaId = 'id';
        } else {
            $consulta = Usuario::query()->join('empresas as e', 'e.id', '=', 'usuarios.empresa_id')
                ->select('usuarios.id', 'usuarios.nombre', 'usuarios.email as correo', 'usuarios.activo',
                    'usuarios.empresa_id', 'e.nombre_empresa as empresa', 'e.estado as estado_empresa')
                ->where('usuarios.rol', $tipo === 'usuarios' ? 'usuario' : 'administrador');
            if ($tipo === 'usuarios') {
                $consulta->where('usuarios.empresa_id', $actor->empresa_id);
            }
            $nombre = 'usuarios.nombre';
            $correo = 'usuarios.email';
            $columnaId = 'usuarios.id';
        }
        if ($id !== null) {
            $consulta->where($columnaId, $id);
        }
        if ($buscar !== '') {
            $texto = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $buscar) . '%';
            $consulta->where(function ($q) use ($nombre, $correo, $texto, $tipo) {
                $q->whereRaw("$nombre LIKE ? ESCAPE '!'", [$texto])->orWhereRaw("$correo LIKE ? ESCAPE '!'", [$texto]);
                if ($tipo === 'empresas') {
                    $q->orWhereRaw("ruc LIKE ? ESCAPE '!'", [$texto]);
                }
            });
        }
        if ($estado !== 'todos') {
            if ($tipo === 'empresas') {
                $consulta->where('estado', $estado === 'activos' ? 'Activo' : 'Inactivo');
            } else {
                $consulta->where('usuarios.activo', $estado === 'activos');
            }
        }
        return $consulta->orderBy($nombre)->orderBy($columnaId)->get()
            ->map(fn ($modelo) => $modelo->getAttributes())->all();
    }

    public function indicadores(): array
    {
        return ['empresas' => Empresa::count(), 'empresas_activas' => Empresa::where('estado', 'Activo')->count(),
            'administradores' => Usuario::where('rol', 'administrador')->count()];
    }

    public function validar(string $tipo, array $datos, ?array $actual, string $clave, mixed $estadoEnviado): string
    {
        $largo = mb_strlen($datos['nombre']);
        if ($largo < 2 || $largo > 80) {
            return 'El nombre debe tener entre 2 y 80 caracteres.';
        }
        if (strlen($datos['correo']) > 120 || !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
            return 'Escribe un correo válido de hasta 120 caracteres.';
        }
        if ($estadoEnviado !== null && $estadoEnviado !== '1') {
            return 'Selecciona un estado válido.';
        }
        if ($tipo === 'empresas') {
            return preg_match('/\A[0-9]{11}\z/', $datos['ruc']) ? '' : 'El RUC debe contener exactamente 11 dígitos.';
        }
        if (filter_var($datos['empresa_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) === false) {
            return 'Selecciona una empresa válida.';
        }
        if ($actual === null && (mb_strlen($clave) < 8 || strlen($clave) > 72 || trim($clave) === '' || str_contains($clave, "\0"))) {
            return 'La contraseña debe tener al menos 8 caracteres y un máximo de 72 bytes.';
        }
        return '';
    }

    public function guardar(Usuario $actor, string $tipo, array $datos, ?array $actual, string $clave): int
    {
        $hash = $tipo !== 'empresas' && $actual === null ? Hash::make($clave) : null;
        return DB::transaction(fn () => $tipo === 'empresas'
            ? $this->guardarEmpresa($datos, $actual)
            : $this->guardarCuenta($actor, $tipo, $datos, $actual, $hash));
    }

    private function guardarEmpresa(array $datos, ?array $actual): int
    {
        $empresa = $actual === null ? new Empresa() : Empresa::query()->lockForUpdate()->find($actual['id']);
        if (!$empresa) {
            throw new DomainException('La empresa ya no está disponible.');
        }
        if ($empresa->exists && $empresa->estado === 'Activo' && !$datos['activo']
            && Usuario::query()->where('empresa_id', $empresa->id)->where('rol', 'administrador')
                ->where('activo', true)->lockForUpdate()->first(['id'])) {
            throw new DomainException('Desactiva primero las cuentas de administrador de esta empresa.');
        }
        $empresa->fill(['nombre_empresa' => $datos['nombre'], 'correo_contacto' => $datos['correo'],
            'ruc' => $datos['ruc'], 'estado' => $datos['activo'] ? 'Activo' : 'Inactivo']);
        $empresa->save();
        if ($empresa->estado === 'Inactivo') {
            TokenApi::query()->whereIn('usuario_id', Usuario::query()->where('empresa_id', $empresa->id)->select('id'))->delete();
        }
        return $empresa->id;
    }

    private function guardarCuenta(Usuario $actor, string $tipo, array $datos, ?array $actual, ?string $hash): int
    {
        $empresa = Empresa::query()->lockForUpdate()->find((int) $datos['empresa_id']);
        if (!$empresa) {
            throw new DomainException('La empresa seleccionada no está disponible.');
        }
        if ($tipo === 'usuarios' && ($empresa->estado !== 'Activo' || !Usuario::query()
            ->whereKey($actor->id)->where('empresa_id', $empresa->id)->where('rol', 'administrador')
            ->where('activo', true)->lockForUpdate()->first(['id']))) {
            throw new DomainException('Tu cuenta ya no está habilitada para gestionar usuarios.');
        }
        if ($datos['activo'] && $empresa->estado !== 'Activo') {
            throw new DomainException('Activa la empresa antes de habilitar esta cuenta.');
        }
        $rol = $tipo === 'usuarios' ? 'usuario' : 'administrador';
        $cuenta = $actual === null ? new Usuario(['empresa_id' => $empresa->id, 'rol' => $rol])
            : Usuario::query()->where('empresa_id', $empresa->id)->where('rol', $rol)->lockForUpdate()->find($actual['id']);
        if (!$cuenta) {
            throw new DomainException('La cuenta ya no está disponible.');
        }
        $cuenta->fill(['nombre' => $datos['nombre'], 'email' => $datos['correo'], 'activo' => $datos['activo']]);
        if ($hash !== null) {
            $cuenta->password = $hash;
        }
        $cuenta->save();
        if (!$cuenta->activo) {
            TokenApi::query()->where('usuario_id', $cuenta->id)->delete();
        }
        return $cuenta->id;
    }
}
