<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;
use Spatie\PdfToText\Pdf;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(Pdf::class, function () {
            $binary = config('services.pdftotext.binary');

            if (! is_string($binary) || trim($binary) === '') {
                throw new RuntimeException('Configura PDFTOTEXT_BINARY con la ruta absoluta al ejecutable pdftotext.');
            }

            if (! is_file($binary) || ! is_readable($binary) || ! is_executable($binary)) {
                throw new RuntimeException('El ejecutable configurado en PDFTOTEXT_BINARY no existe o no tiene permisos de lectura y ejecución.');
            }

            return new Pdf($binary);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (['login' => 30, 'password-reset-link' => 5, 'password-reset' => 10, 'password-sensitive' => 6, 'public-cv' => 5, 'cv-retry' => 10] as $name => $attempts) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($attempts)->by($request->user()?->id ?? $request->ip()));
        }
        Paginator::useBootstrapFive();
    }
}
