<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\TokenApi;
use App\Models\TokenRecuperacion;
use App\Models\Usuario;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CuentaService
{
    public static function errorNombreCorreo(string $nombre, string $correo): string
    {
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 80 || !preg_match('//u', $nombre) || str_contains($nombre, "\0")) {
            return 'El nombre debe tener entre 2 y 80 caracteres.';
        }
        if (strlen($correo) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return 'Escribe un correo válido de hasta 120 caracteres.';
        }
        return '';
    }

    public static function errorClaveNueva(#[\SensitiveParameter] string $clave): string
    {
        return mb_strlen($clave) < 8 || strlen($clave) > 72 || trim($clave) === '' || !preg_match('//u', $clave) || str_contains($clave, "\0")
            ? 'La contraseña debe tener al menos 8 caracteres y un máximo de 72 bytes.' : '';
    }

    public function validarClaveNueva(#[\SensitiveParameter] string $nueva, #[\SensitiveParameter] string $confirmacion): void
    {
        $error = self::errorClaveNueva($nueva);
        if ($error !== '') throw new DomainException($error, 422);
        if (!hash_equals($nueva, $confirmacion)) {
            throw new DomainException('La nueva contraseña y su confirmación deben coincidir.', 422);
        }
    }

    /** Utilizar dentro de una transacción, antes de cambiar una cuenta o sus credenciales. */
    public function bloquear(Usuario $usuario): Usuario
    {
        if ($usuario->empresa_id !== null) {
            $empresa = Empresa::query()->lockForUpdate()->find($usuario->empresa_id);
            if (!$empresa || $empresa->estado !== 'Activo') {
                throw new DomainException('La cuenta ya no está habilitada.', 409);
            }
        }
        $actual = Usuario::query()->lockForUpdate()->find($usuario->id);
        if (!$actual || $actual->empresa_id !== $usuario->empresa_id || !$actual->accesoHabilitado()
            || !hash_equals($actual->huellaSesion(), $usuario->huellaSesion())) {
            throw new DomainException('La cuenta cambió o ya no está habilitada. Vuelve a iniciar sesión.', 409);
        }
        return $actual;
    }

    public function actualizarPerfil(Usuario $usuario, string $nombre, string $correo,
        #[\SensitiveParameter] string $clave): Usuario
    {
        $nombre = trim($nombre);
        $correo = strtolower(trim($correo));
        $error = self::errorNombreCorreo($nombre, $correo);
        if ($error !== '') throw new DomainException($error, 422);

        return DB::transaction(function () use ($usuario, $nombre, $correo, $clave) {
            $actual = $this->bloquear($usuario);
            $cambiaCorreo = $actual->email !== $correo;
            if ($cambiaCorreo) {
                $this->comprobarClave($actual, $clave);
                if (Usuario::query()->where('email', $correo)->whereKeyNot($actual->id)->exists()) {
                    throw new DomainException('El correo ya está asociado a otra cuenta.', 422);
                }
            }
            $actual->fill(['nombre' => $nombre, 'email' => $correo])->save();
            if ($cambiaCorreo) {
                $this->revocarCredenciales($actual);
            }
            return $actual;
        });
    }

    public function cambiarClave(Usuario $usuario, #[\SensitiveParameter] string $actual,
        #[\SensitiveParameter] string $nueva, #[\SensitiveParameter] string $confirmacion): Usuario
    {
        $this->validarClaveNueva($nueva, $confirmacion);
        return DB::transaction(function () use ($usuario, $actual, $nueva) {
            $cuenta = $this->bloquear($usuario);
            $this->comprobarClave($cuenta, $actual);
            $this->guardarClave($cuenta, $nueva);
            return $cuenta;
        });
    }

    private function comprobarClave(Usuario $usuario, #[\SensitiveParameter] string $clave): void
    {
        if ($clave === '' || strlen($clave) > 72 || str_contains($clave, "\0") || !Hash::check($clave, $usuario->password)) {
            throw new DomainException('La contraseña actual no es correcta.', 422);
        }
    }

    /** Debe invocarse con la cuenta bloqueada y una contraseña nueva validada. */
    public function guardarClave(Usuario $usuario, #[\SensitiveParameter] string $nueva): void
    {
        if (Hash::check($nueva, $usuario->password)) {
            throw new DomainException('La nueva contraseña debe ser diferente de la actual.', 422);
        }
        $usuario->password = Hash::make($nueva);
        $usuario->save();
        $this->revocarCredenciales($usuario);
    }

    private function revocarCredenciales(Usuario $usuario): void
    {
        TokenApi::query()->where('usuario_id', $usuario->id)->delete();
        TokenRecuperacion::query()->whereKey($usuario->id)->delete();
    }
}
