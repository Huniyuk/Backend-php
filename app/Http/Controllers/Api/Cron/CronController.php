<?php

namespace App\Http\Controllers\Api\Cron;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

class CronController extends Controller
{
    public function reminderWa(Request $request): JsonResponse
    {
        if (!$this->authorizeCron($request)) {
            return $this->errorResponse('Akses ditolak.', 403);
        }

        return $this->runCommand('tagihan:kirim-reminder-wa', 'Perintah reminder WhatsApp dijalankan.');
    }

    public function generateTagihan(Request $request): JsonResponse
    {
        if (!$this->authorizeCron($request)) {
            return $this->errorResponse('Akses ditolak.', 403);
        }

        return $this->runCommand('tagihan:generate-berkala', 'Perintah generate tagihan berkala dijalankan.');
    }

    private function authorizeCron(Request $request): bool
    {
        $secret = (string) config('services.cron.secret', '');
        $header = (string) $request->header('Authorization', '');
        $token = str_starts_with($header, 'Bearer ') ? substr($header, 7) : '';

        return $secret !== '' && $token !== '' && hash_equals($secret, $token);
    }

    private function runCommand(string $command, string $message): JsonResponse
    {
        try {
            $exitCode = Artisan::call($command);
            $output = trim(Artisan::output());

            if ($exitCode !== 0) {
                return $this->errorResponse($output !== '' ? $output : 'Perintah gagal dijalankan.', 500);
            }

            return $this->successResponse(['output' => $output], $message);
        } catch (Throwable $e) {
            Log::error("Cron command {$command} gagal", ['error' => $e->getMessage()]);

            return $this->errorResponse('Perintah gagal dijalankan.', 500);
        }
    }
}
