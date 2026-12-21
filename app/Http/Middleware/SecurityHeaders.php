<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SecurityHeaders Middleware
 *
 * Menambahkan HTTP security headers untuk hardening keamanan web.
 * Melengkapi header yang sudah ada di Nginx (X-Frame-Options, X-Content-Type-Options, X-XSS-Protection).
 */
class SecurityHeaders
{
    /**
     * Semua aset CSS/JS/font dilayani lokal dari public/vendor/.
     * Sesuaikan jika menambahkan sumber eksternal baru.
     */
    protected array $allowedScriptSources = [
        "'self'",
        "'unsafe-inline'",      // Diperlukan oleh inline script pada Blade views
        "'unsafe-eval'",        // Diperlukan oleh library chart/export
    ];

    protected array $allowedStyleSources = [
        "'self'",
        "'unsafe-inline'",      // Diperlukan oleh inline <style> dan ApexCharts/Select2
    ];

    protected array $allowedFontSources = [
        "'self'",
        'data:',                // Inline SVG/font data: URI
    ];

    protected array $allowedImgSources = [
        "'self'",
        'data:',                // Inline base64 images & PDF charts
        'blob:',
        'https://api.dicebear.com',
    ];

    protected array $allowedConnectSources = [
        "'self'",
    ];

    protected array $allowedFrameSources = [
        "'none'",
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // ── Skip untuk binary responses (file download, stream) ──
        $contentType = $response->headers->get('Content-Type', '');
        if ($this->isBinaryResponse($contentType)) {
            return $response;
        }

        // ── 1. HSTS (HTTP Strict Transport Security) ──────────────────
        // Hanya aktif di HTTPS (production). Di local/HTTP diabaikan browser.
        if ($request->isSecure() || config('app.env') === 'production') {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains; preload'
            );
        }

        // ── 2. Content Security Policy ────────────────────────────────
        $csp = $this->buildCsp();
        $response->headers->set('Content-Security-Policy', $csp);

        // ── 3. Referrer Policy ────────────────────────────────────────
        // strict-origin-when-cross-origin: kirim origin saja ke cross-origin
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // ── 4. Permissions Policy ─────────────────────────────────────
        // Matikan fitur browser yang tidak dipakai aplikasi ini
        $response->headers->set('Permissions-Policy', implode(', ', [
            'camera=()',
            'microphone=()',
            'geolocation=()',
            'payment=()',
            'usb=()',
            'accelerometer=()',
            'gyroscope=()',
            'magnetometer=()',
        ]));

        // ── 5. X-Content-Type-Options (backup dari Nginx) ─────────────
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // ── 6. X-Frame-Options (backup dari Nginx) ────────────────────
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // ── 7. X-Permitted-Cross-Domain-Policies ─────────────────────
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        // ── 8. Hapus header yang membocorkan info server ──────────────
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        return $response;
    }

    // ── Helpers ───────────────────────────────────────────────────────

    /**
     * Kembalikan Measurement ID GA4 yang valid jika tracking aktif pada environment saat ini.
     */
    public static function activeGaMeasurementId(): ?string
    {
        $id = trim((string) config('services.google_analytics.measurement_id', ''));
        if ($id === '' || ! preg_match('/^G-[A-Z0-9]+$/i', $id)) {
            return null;
        }

        if (! app()->environment('production') && ! config('services.google_analytics.enabled_in_non_production', false)) {
            return null;
        }

        return $id;
    }

    private function buildCsp(): string
    {
        $scriptSources = $this->allowedScriptSources;
        $imgSources = $this->allowedImgSources;
        $connectSources = $this->allowedConnectSources;

        if (self::activeGaMeasurementId() !== null) {
            $scriptSources[] = 'https://www.googletagmanager.com';
            $imgSources = array_merge($imgSources, [
                'https://www.googletagmanager.com',
                'https://www.google-analytics.com',
                'https://*.google-analytics.com',
            ]);
            $connectSources = array_merge($connectSources, [
                'https://www.google-analytics.com',
                'https://*.google-analytics.com',
                'https://*.analytics.google.com',
                'https://*.googletagmanager.com',
            ]);
        }

        $directives = [
            "default-src 'self'",
            "script-src " . implode(' ', $scriptSources),
            "style-src "  . implode(' ', $this->allowedStyleSources),
            "font-src "   . implode(' ', $this->allowedFontSources),
            "img-src "    . implode(' ', $imgSources),
            "connect-src " . implode(' ', $connectSources),
            "frame-src "  . implode(' ', $this->allowedFrameSources),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self' " . config('app.url') . " https://" . config('cas.host'),
            "upgrade-insecure-requests",
        ];

        return implode('; ', $directives);
    }

    private function isBinaryResponse(string $contentType): bool
    {
        $binaryTypes = [
            'application/pdf',
            'application/octet-stream',
            'application/vnd.',
            'image/',
            'video/',
            'audio/',
        ];

        foreach ($binaryTypes as $type) {
            if (str_contains($contentType, $type)) {
                return true;
            }
        }

        return false;
    }
}
