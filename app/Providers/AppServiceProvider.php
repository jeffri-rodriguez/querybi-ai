<?php

namespace App\Providers;

use App\Services\TokenApiService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::viaRequest('querybi-token', fn (Request $request) => $this->app->make(TokenApiService::class)->autenticar($request));
        RateLimiter::for('acceso-login', function (Request $request) {
            if (!$request->isMethod('post')) return Limit::none();
            $correo = $request->input('correo');
            $correo = is_string($correo) ? strtolower(substr(trim($correo), 0, 120)) : '';
            $fallido = fn (Response $respuesta) => $request->is('api/*')
                ? $respuesta->getStatusCode() >= 400 : $respuesta->getStatusCode() !== 303;
            return [Limit::perMinute(60)->by('ip:' . $request->ip()),
                Limit::perMinute(8)->by('cuenta:' . $request->ip() . '|' . hash('sha256', $correo))->after($fallido)];
        });
        RateLimiter::for('cuenta', fn (Request $request) => $request->isMethod('post')
            ? Limit::perMinute(12)->by($request->user()?->id ?? $request->ip()) : Limit::none());
        RateLimiter::for('recuperar', function (Request $request) {
            if (!$request->isMethod('post')) return Limit::none();
            $correo = $request->input('correo');
            $correo = is_string($correo) ? strtolower(trim(substr($correo, 0, 120))) : '';
            return [Limit::perMinute(20)->by($request->ip()), Limit::perMinute(5)->by(hash('sha256', $correo))];
        });
        RateLimiter::for('restablecer', fn (Request $request) => $request->isMethod('post')
            ? Limit::perMinute(15)->by($request->ip()) : Limit::none());
        RateLimiter::for('consultas-web', fn (Request $request) => $request->isMethod('post')
            ? Limit::perMinute(20)->by($request->user()?->id ?? $request->ip()) : Limit::none());
        RateLimiter::for('lecturas-web', fn (Request $request) => $request->isMethod('post')
            ? Limit::perMinute(30)->by($request->user()?->id ?? $request->ip()) : Limit::none());
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?? $request->ip()));
        RateLimiter::for('api-consultas', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?? $request->ip()));
    }
}
