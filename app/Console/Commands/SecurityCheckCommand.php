<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SecurityCheckCommand extends Command
{
    protected $signature = 'app:security-check {--strict : Exit non-zero if any warning is found}';

    protected $description = 'Audit runtime security configuration (cookies, proxy, CAS SSL, API key, Swagger)';

    private const KNOWN_PLACEHOLDER_KEYS = [
        'your_secret_api_key_here',
        'akreditasi_secret_api_key_123',
    ];

    public function handle(): int
    {
        $isProd = app()->environment('production');
        $warnings = 0;

        $this->info('Security Configuration Audit (' . app()->environment() . ')');

        $checks = [
            [
                'label' => 'SESSION_SECURE_COOKIE',
                'ok' => (bool) config('session.secure'),
                'detail' => config('session.secure') ? 'true' : 'false (cookie bisa terkirim via HTTP)',
            ],
            [
                'label' => 'APP_DEBUG',
                'ok' => ! $isProd || ! config('app.debug'),
                'detail' => config('app.debug') ? 'true' . ($isProd ? ' (BERBAHAYA di production!)' : ' (ok untuk local)') : 'false',
            ],
            [
                'label' => 'CAS_DISABLE_SSL_VALIDATION',
                'ok' => ! $isProd || ! config('cas.disable_ssl_validation'),
                'detail' => config('cas.disable_ssl_validation') ? 'true' . ($isProd ? ' (BERBAHAYA di production!)' : ' (dev local)') : 'false (SSL verified)',
            ],
            [
                'label' => 'APP_API_KEY',
                'ok' => is_string(config('app.api_key'))
                    && strlen((string) config('app.api_key')) >= 32
                    && ! in_array((string) config('app.api_key'), self::KNOWN_PLACEHOLDER_KEYS, true),
                'detail' => in_array((string) config('app.api_key'), self::KNOWN_PLACEHOLDER_KEYS, true)
                    ? 'placeholder key terdeteksi'
                    : (strlen((string) config('app.api_key')) >= 32 ? 'strong (>= 32 chars)' : 'terlalu pendek / kosong'),
            ],
            [
                'label' => 'TRUSTED_PROXIES',
                'ok' => env('TRUSTED_PROXIES') !== '*',
                'detail' => env('TRUSTED_PROXIES') ?: 'default private CIDRs (127.0.0.1, 10/8, 172.16/12, 192.168/16)',
            ],
            [
                'label' => 'L5_SWAGGER_ENABLED',
                'ok' => ! $isProd || ! config('l5-swagger.enabled'),
                'detail' => config('l5-swagger.enabled') ? 'enabled (protected by web+auth+admin)' : 'disabled',
            ],
        ];

        foreach ($checks as $check) {
            if ($check['ok']) {
                $this->line(" [OK]   {$check['label']}: {$check['detail']}");
            } else {
                $warnings++;
                $this->warn(" [WARN] {$check['label']}: {$check['detail']}");
            }
        }

        if ($this->option('strict') && $warnings > 0) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
