<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lapisan pengaman: token milik akun yang sudah Nonaktif dianggap tidak berlaku (401).
 * (Menonaktifkan akun juga sudah mencabut seluruh tokennya.)
 */
class EnsureAkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $akun = $request->user();

        if ($akun !== null && ! $akun->isAktif()) {
            return ApiResponse::error('Akun Anda tidak aktif.', 401);
        }

        return $next($request);
    }
}
