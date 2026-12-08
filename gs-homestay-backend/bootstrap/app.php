<?php

use App\Http\Middleware\EnsureAkunAktif;
use App\Http\Middleware\PastikanPeran;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Autentikasi memakai Bearer Token Sanctum (tanpa cookie/CSRF), jadi statefulApi() TIDAK dipanggil.
        $middleware->alias([
            'akun.aktif' => EnsureAkunAktif::class,
            'role' => PastikanPeran::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua rute /api/* (atau request yang meminta JSON) selalu dijawab JSON {"message": "..."}.
        $apiRequest = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $json = fn (string $message, int $status, array $extra = [], array $headers = []) => response()->json(
            array_merge(['message' => $message], $extra),
            $status,
            $headers
        );

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e): bool => $apiRequest($request)
        );

        // 401
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($apiRequest, $json) {
            return $apiRequest($request) ? $json('Unauthenticated.', 401) : null;
        });

        // 422: {"message": "<pesan pertama>", "errors": {"field": ["pesan"]}}
        $exceptions->render(function (ValidationException $e, Request $request) use ($apiRequest, $json) {
            if (! $apiRequest($request)) {
                return null;
            }

            return $json(
                $e->validator->errors()->first() ?: 'Data yang dikirim tidak valid.',
                422,
                ['errors' => $e->errors()]
            );
        });

        // 404 (rute tidak ada maupun route-model-binding gagal)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($apiRequest, $json) {
            return $apiRequest($request) ? $json('Data tidak ditemukan.', 404) : null;
        });

        // Status HTTP lain (403, 405, 409, 413, 429, ...). Pesan kustom dari abort() dipakai
        // hanya untuk 400/401/403/409; selainnya memakai pesan baku berbahasa Indonesia.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($apiRequest, $json) {
            if (! $apiRequest($request)) {
                return null;
            }

            $status = $e->getStatusCode();
            $baku = [
                400 => 'Permintaan tidak valid.',
                401 => 'Unauthenticated.',
                403 => 'Anda tidak memiliki akses.',
                404 => 'Data tidak ditemukan.',
                405 => 'Metode permintaan tidak diizinkan.',
                409 => 'Terjadi konflik data.',
                413 => 'Ukuran berkas terlalu besar.',
                419 => 'Sesi telah berakhir.',
                422 => 'Data yang dikirim tidak valid.',
                429 => 'Terlalu banyak permintaan. Coba lagi beberapa saat lagi.',
                503 => 'Layanan sedang tidak tersedia.',
            ];

            $kustom = in_array($status, [400, 401, 403, 409], true) ? trim($e->getMessage()) : '';
            if (str_starts_with($kustom, 'This action is unauthorized')) {
                $kustom = '';
            }

            return $json(
                $kustom !== '' ? $kustom : ($baku[$status] ?? 'Terjadi kesalahan pada server.'),
                $status,
                [],
                $e->getHeaders()
            );
        });

        // 500: sembunyikan detail saat APP_DEBUG=false (saat debug, biarkan halaman galat JSON bawaan Laravel)
        $exceptions->render(function (Throwable $e, Request $request) use ($apiRequest, $json) {
            if (! $apiRequest($request) || config('app.debug')) {
                return null;
            }
            if ($e instanceof HttpExceptionInterface
                || $e instanceof ValidationException
                || $e instanceof AuthenticationException
                || $e instanceof HttpResponseException) {
                return null;
            }

            return $json('Terjadi kesalahan pada server.', 500);
        });
    })->create();
