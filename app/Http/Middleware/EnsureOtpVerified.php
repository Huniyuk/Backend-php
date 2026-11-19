<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EnsureOtpVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! Cache::has('otp_verified_user_' . $user->id)) {
            return response()->json([
                'message' => 'Verifikasi OTP diperlukan sebelum mengakses atau mengubah halaman ini.',
            ], 403);
        }

        return $next($request);
    }
}
