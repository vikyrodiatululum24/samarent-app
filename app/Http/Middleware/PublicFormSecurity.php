<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keamanan untuk form publik (tanpa login): BASTK, reimbursement, pra-pengajuan.
 *
 * Lapisan yang diterapkan:
 *   1. Token wajib ada, panjang minimal, dan dibandingkan timing-safe.
 *   2. Rate limit per IP (real IP, bukan X-Forwarded-For yang bisa dipalsukan).
 *   3. Honeypot field untuk menyaring bot.
 *   4. Minimal durasi pengisian form (menolak submit instan).
 */
class PublicFormSecurity
{
    /**
     * Nama parameter yang memuat token publik.
     */
    private const TOKEN_KEYS = ['token'];

    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $mode = 'default'): Response
    {
        $token = $this->extractToken($request);

        if (!$this->isValidToken($token)) {
            Log::warning('Public form: rejected invalid token', [
                'path'    => $request->path(),
                'ip'      => $request->ip(),
                'has_tok' => $token !== null,
            ]);

            abort(403, 'Invalid access token');
        }

        // Rate limit berdasarkan IP asli
        $limit = $this->rateLimitFor($mode);

        if ($limit > 0) {
            $key = 'public-form:' . $mode . ':' . $request->ip();
            $executed = \Illuminate\Support\Facades\RateLimiter::attempt(
                $key,
                $limit,
                function () {
                    return true;
                },
                60
            );

            if (! $executed) {
                Log::warning('Public form: rate limit exceeded', [
                    'path' => $request->path(),
                    'ip'   => $request->ip(),
                    'mode' => $mode,
                    'limit' => $limit,
                ]);

                if ($this->wantsJson($request)) {
                    return response()->json([
                        'message' => 'Terlalu banyak permintaan. Silakan coba lagi beberapa saat lagi.',
                    ], 429);
                }

                return back()
                    ->withInput()
                    ->with('error', 'Terlalu banyak permintaan. Silakan coba lagi beberapa saat lagi.');
            }
        }

        // Honeypot: field ini tidak pernah dilihat manusia, bot biasanya mengisinya
        $honeypot = (string) config('app.public_form.honeypot_field', 'website_url');

        if ($request->filled($honeypot)) {
            Log::warning('Public form: honeypot triggered (bot)', [
                'path' => $request->path(),
                'ip'   => $request->ip(),
            ]);

            // Balas seolah sukses supaya bot tidak belajar, tapi jangan simpan data
            return $request->expectsJson()
                ? response()->json(['message' => 'OK'], 200)
                : redirect()
                    ->route('bastk.success', ['token' => $token])
                    ->with('success', 'Form berhasil dikirim.');
        }

        // Minimal durasi pengisian: bot biasanya POST instan
        if ($request->isMethod('post')) {
            $minSeconds = (int) config('app.public_form.min_fill_seconds', 3);

            if ($minSeconds > 0) {
                $startedAt = (float) $request->session()->get('public_form_started_at', 0);

                if ($startedAt > 0 && (microtime(true) - $startedAt) < $minSeconds) {
                    Log::warning('Public form: submitted too fast (bot)', [
                        'path' => $request->path(),
                        'ip'   => $request->ip(),
                        'elapsed' => microtime(true) - $startedAt,
                    ]);

                    return back()
                        ->withInput()
                        ->with('error', 'Form terkirim terlalu cepat. Silakan isi kembali dengan teliti.');
                }
            }
        }

        return $next($request);
    }

    /**
     * Ambil token dari query string atau body.
     */
    private function extractToken(Request $request): ?string
    {
        foreach (self::TOKEN_KEYS as $key) {
            $value = $request->query($key) ?? $request->input($key);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Validasi token: harus cocok dengan token yang dikonfigurasi dan
     * panjangnya minimal memenuhi ambang keamanan.
     */
    private function isValidToken(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        $expected = (string) config('app.bastk_token');

        if ($expected === '') {
            return false;
        }

        $minLength = (int) config('app.public_form.min_token_length', 24);

        // Token yang dikonfigurasi sendiri harus cukup kuat
        if (strlen($expected) < $minLength) {
            return false;
        }

        // Bandingkan timing-safe agar tidak bisa ditebak lewat timing
        return hash_equals($expected, $token);
    }

    /**
     * Rate limit per IP asli (tidak bisa dipalsukan lewat X-Forwarded-For).
     */
    private function rateLimitFor(string $mode): int
    {
        $limits = (array) config('app.public_form.rate_limits', []);

        return (int) ($limits[$mode] ?? $limits['default'] ?? 30);
    }

    /**
     * Tentukan apakah respons harus berupa JSON.
     *
     * Endpoint pencarian dipanggil via AJAX (Accept: application/json) sehingga
     * harus membalas JSON, bukan redirect HTML.
     */
    private function wantsJson(Request $request): bool
    {
        if ($request->expectsJson()) {
            return true;
        }

        if ($request->is('public/bastk/search/*')) {
            return true;
        }

        return $request->ajax();
    }
}
