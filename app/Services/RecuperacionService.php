<?php

namespace App\Services;

use App\Models\TokenRecuperacion;
use App\Models\Usuario;
use DomainException;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RecuperacionService
{
    public const ENLACE_INVALIDO = 'Este enlace ya no es válido o ha caducado. Solicita uno nuevo.';
    private const MINUTOS_VIGENCIA = 30;

    public function __construct(private CuentaService $cuentas) {}

    public function disponible(): bool
    {
        $mailer = config('mail.default');
        $base = parse_url((string) config('app.url'));
        return config('mail.mailers.' . $mailer . '.transport') === 'smtp'
            && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false
            && is_array($base) && in_array($base['scheme'] ?? '', ['http', 'https'], true) && !empty($base['host'])
            && !isset($base['query']) && !isset($base['fragment']) && !isset($base['user']) && !isset($base['pass']);
    }

    public function solicitar(string $correo): void
    {
        if (!$this->disponible()) {
            throw new DomainException('El envío de correo de recuperación todavía no está configurado.', 503);
        }
        $usuario = Usuario::query()->where('email', $correo)->first();
        if (!$usuario || !$usuario->accesoHabilitado()) return;

        $token = bin2hex(random_bytes(32));
        $huella = hash('sha256', $token);
        try {
            $destino = DB::transaction(function () use ($usuario, $huella) {
                $cuenta = $this->cuentas->bloquear($usuario);
                $anterior = TokenRecuperacion::query()->find($cuenta->id);
                $ahora = now();
                if ($anterior && $anterior->creado_en->gt($ahora->copy()->subMinute())) return null;

                TokenRecuperacion::query()->updateOrCreate(['usuario_id' => $cuenta->id], [
                    'huella' => $huella, 'correo' => $cuenta->email,
                    'creado_en' => $ahora, 'expira_en' => $ahora->copy()->addMinutes(self::MINUTOS_VIGENCIA),
                ]);
                return $cuenta->email;
            });
        } catch (DomainException) {
            // Una modificación concurrente de la cuenta se trata igual que una cuenta no disponible.
            return;
        }
        if ($destino === null) return;

        // El origen del enlace procede de APP_URL y nunca de la cabecera Host de la solicitud.
        $enlace = rtrim((string) config('app.url'), '/') . route('acceso.restablecer', ['token' => $token], false);
        $texto = "Se solicitó restablecer la contraseña de tu cuenta de QueryBI AI.\n\n"
            . "Abre este enlace para elegir una nueva contraseña:\n" . $enlace
            . "\n\nEl enlace es de un solo uso y caduca en " . self::MINUTOS_VIGENCIA . " minutos. Si no solicitaste este cambio, puedes ignorar el mensaje.";
        try {
            Mail::raw($texto, fn (Message $mensaje) => $mensaje->to($destino)->subject('Recupera tu acceso a QueryBI AI'));
        } catch (Throwable $error) {
            TokenRecuperacion::query()->whereKey($usuario->id)->where('huella', $huella)->delete();
            Log::warning('No se pudo enviar un correo de recuperación.', ['tipo' => get_class($error)]);
        }
    }

    public function verificarEnlace(#[\SensitiveParameter] string $token): ?string
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) return null;
        $huella = hash('sha256', $token);
        return $this->vigente($huella) ? $huella : null;
    }

    public function vigente(#[\SensitiveParameter] string $huella): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $huella)) return false;
        $registro = TokenRecuperacion::query()->where('huella', $huella)->where('expira_en', '>', now())
            ->with('usuario.empresa')->first();
        return $registro !== null && $registro->usuario?->accesoHabilitado() && $registro->correo === $registro->usuario->email;
    }

    public function restablecer(#[\SensitiveParameter] string $huella, #[\SensitiveParameter] string $nueva,
        #[\SensitiveParameter] string $confirmacion): void
    {
        if (!$this->vigente($huella)) throw new DomainException(self::ENLACE_INVALIDO, 422);
        $this->cuentas->validarClaveNueva($nueva, $confirmacion);
        $registro = TokenRecuperacion::query()->where('huella', $huella)->with('usuario')->first();
        if (!$registro?->usuario) throw new DomainException(self::ENLACE_INVALIDO, 422);

        DB::transaction(function () use ($registro, $huella, $nueva) {
            try {
                $cuenta = $this->cuentas->bloquear($registro->usuario);
            } catch (DomainException) {
                throw new DomainException(self::ENLACE_INVALIDO, 422);
            }
            $actual = TokenRecuperacion::query()->lockForUpdate()->find($cuenta->id);
            if (!$actual || !hash_equals($actual->huella, $huella) || $actual->expira_en->lte(now())
                || $actual->correo !== $cuenta->email) {
                throw new DomainException(self::ENLACE_INVALIDO, 422);
            }
            // Cambiar la contraseña elimina el token de recuperación y los tokens API en la misma transacción.
            $this->cuentas->guardarClave($cuenta, $nueva);
        });
    }
}
