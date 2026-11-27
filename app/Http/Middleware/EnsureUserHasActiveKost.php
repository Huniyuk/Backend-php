<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use App\Models\KostUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasActiveKost
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak terautentikasi. Silakan login terlebih dahulu.',
            ], 401);
        }

        if ($user->hasRole(RoleName::PENGHUNI_KOS->value)) {
            $hasActiveKost = KostUser::query()
                ->where('user_id', $user->id)
                ->where('status', 'disetujui')
                ->exists();

            if (! $hasActiveKost) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda belum memiliki atau menempati kos aktif, sehingga tidak dapat mengakses fitur laporan kerusakan.',
                ], 403);
            }
        }

        return $next($request);
    }
}
