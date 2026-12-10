<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Symfony\Component\HttpFoundation\Request;

class TrustProxies extends Middleware
{
    /**
     * Trusted proxies untuk aplikasi.
     *
     * PENTING: jangan pernah pakai '*' di produksi. Nilai '*' membuat
     * Laravel mempercayai header X-Forwarded-For dari request mana pun,
     * sehingga penyerang bisa memalsukan IP dan melewati rate limiter.
     *
     * Contoh benar:
     *   - Di belakang reverse proxy (nginx/Caddy/Cloudflare): isi dengan IP proxy.
     *   - Tanpa proxy (app expose langsung): kosongkan, jangan percaya header apa pun.
     */
    protected $proxies;

    /**
     * Header yang dipercaya. X-Forwarded-Host sengaja TIDAK dipercaya
     * untuk mencegah host header injection.
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO;

    public function __construct()
    {
        $this->proxies = $this->resolveTrustedProxies();
    }

    /**
     * Resolve daftar proxy yang dipercaya.
     *
     * '*' atau kosong berarti tidak ada proxy yang dipercaya, sehingga
     * X-Forwarded-For dari penyerang diabaikan (anti spoofing).
     */
    private function resolveTrustedProxies(): array|string
    {
        $trustedProxies = (string) env('TRUSTED_PROXIES', '');

        if ($trustedProxies === '*' || $trustedProxies === '') {
            // Tidak ada proxy tepercaya -> jangan set header proxy sama sekali
            return [];
        }

        $list = array_values(array_filter(array_map('trim', explode(',', $trustedProxies))));

        return $list === [] ? [] : $list;
    }

    /**
     * Override: hanya set trusted proxy bila memang ada yang dikonfigurasi.
     * Dengan begitu X-Forwarded-For mentah tetap dipakai sebagai fallback
     * REMOTE_ADDR sehingga tidak bisa dipalsukan.
     */
    protected function setTrustedProxyIpAddresses(Request $request)
    {
        if ($this->proxies === []) {
            return;
        }

        parent::setTrustedProxyIpAddresses($request);
    }
}
