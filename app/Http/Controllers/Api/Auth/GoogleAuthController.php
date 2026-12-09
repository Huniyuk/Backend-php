<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Auth\UserResource;
use App\Services\Contracts\Auth\GoogleAuthServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(
        protected GoogleAuthServiceInterface $googleAuth
    ) {}

    public function redirect(Request $request): JsonResponse
    {
        if (!$this->googleAuth->isConfigured()) {
            return $this->errorResponse('Login Google belum dikonfigurasi pada server.', 503);
        }

        $mobileRedirectUri = $request->query('redirect_uri');

        return $this->successResponse(
            ['url' => $this->googleAuth->redirectUrl(is_string($mobileRedirectUri) ? $mobileRedirectUri : null)],
            'URL login Google berhasil dibuat.'
        );
    }

    public function callback(Request $request): RedirectResponse|Response
    {
        $state = $request->string('state')->toString();
        $frontendUrl = $this->googleAuth->resolveFrontendCallbackUrl($state !== '' ? $state : null);
        $isMobile = str_starts_with($frontendUrl, 'huniyuk://');

        if ($request->filled('error')) {
            $err = $request->string('error')->toString();
            return $isMobile
                ? $this->mobileHandoffResponse(http_build_query(['error' => $err]), $err)
                : redirect()->away($this->withError($frontendUrl, $err));
        }

        if (!$request->filled('code') || !$request->filled('state')) {
            return $isMobile
                ? $this->mobileHandoffResponse(http_build_query(['error' => 'missing_code']), 'missing_code')
                : redirect()->away($this->withError($frontendUrl, 'missing_code'));
        }

        try {
            $code = $this->googleAuth->handleCallback(
                $request->string('code')->toString(),
                $state
            );

            $query = http_build_query(['code' => $code]);
            return $isMobile
                ? $this->mobileHandoffResponse($query)
                : redirect()->away($frontendUrl . '?' . $query);
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback gagal.', [
                'message' => $e->getMessage(),
            ]);

            return $isMobile
                ? $this->mobileHandoffResponse(http_build_query(['error' => 'google_failed']), 'google_failed')
                : redirect()->away($this->withError($frontendUrl, 'google_failed'));
        }
    }

    public function exchange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255'],
        ]);

        $result = $this->googleAuth->exchangeCode($validated['code']);

        if (!empty($result['requires_2fa'])) {
            return $this->successResponse([
                'requires_2fa'       => true,
                'two_factor_token'   => $result['two_factor_token'],
                'expires_in_seconds' => $result['expires_in_seconds'],
            ], 'Verifikasi 2FA diperlukan untuk melanjutkan login.');
        }

        return $this->successResponse([
            'user'  => new UserResource($result['user']),
            'token' => $result['token'],
        ], 'Login Google berhasil.');
    }

    private function withError(string $url, string $error): string
    {
        return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query(['error' => $error]);
    }

    private function mobileHandoffResponse(string $queryString, ?string $error = null): Response
    {
        $schemeUrl = 'huniyuk://auth/google/callback?' . $queryString;
        $intentUrl = 'intent://auth/google/callback?' . $queryString . '#Intent;scheme=huniyuk;package=com.example.kos_kosan;end';

        $safeIntentHref = htmlspecialchars($intentUrl, ENT_QUOTES, 'UTF-8');
        $safeSchemeHref = htmlspecialchars($schemeUrl, ENT_QUOTES, 'UTF-8');
        $intentJs = json_encode($intentUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $schemeJs = json_encode($schemeUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $heading = $error !== null ? 'Autentikasi Google Dibatalkan' : 'Login Google Berhasil!';
        $subtitle = $error !== null
            ? 'Silakan kembali ke aplikasi HuniYuk untuk mencoba lagi.'
            : 'Mengalihkan kembali ke aplikasi HuniYuk...';

        $html = <<<HTML
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>HuniYuk — Kembali ke Aplikasi</title>
<style>
  body{margin:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#f8fafc;color:#0f172a;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:24px;}
  .card{background:#fff;border:1px solid #e2e8f0;border-radius:20px;padding:28px 22px;max-width:380px;width:100%;text-align:center;box-shadow:0 8px 24px rgba(15,23,42,.06);}
  .badge{display:inline-block;background:#e6f4f1;color:#045d56;font-weight:700;font-size:12px;padding:6px 12px;border-radius:999px;margin-bottom:14px;}
  h1{font-size:20px;margin:0 0 8px;}
  p{font-size:14px;color:#64748b;margin:0 0 22px;line-height:1.5;}
  .btn{display:block;background:#045d56;color:#fff;text-decoration:none;font-weight:700;font-size:15px;padding:15px 18px;border-radius:14px;margin-bottom:10px;}
  .btn-sec{display:block;background:#f1f5f9;color:#0f172a;text-decoration:none;font-weight:600;font-size:13px;padding:12px 16px;border-radius:12px;}
</style>
</head>
<body>
  <div class="card">
    <div class="badge">HuniYuk Mobile</div>
    <h1>{$heading}</h1>
    <p>{$subtitle}</p>
    <a class="btn" href="{$safeIntentHref}">Buka Aplikasi HuniYuk</a>
    <a class="btn-sec" href="{$safeSchemeHref}">Link Alternatif</a>
  </div>
  <script>
    (function(){
      var intentUrl = {$intentJs};
      var schemeUrl = {$schemeJs};
      window.location.replace(intentUrl);
      setTimeout(function(){ window.location.href = schemeUrl; }, 800);
    })();
  </script>
</body>
</html>
HTML;

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
