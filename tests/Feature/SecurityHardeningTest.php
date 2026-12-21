<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;

function makeTestUser(string $role = 'member'): User
{
    $user = new User([
        'cas_username' => $role === 'librarian' ? 'pustakawan_test' : 'mahasiswa_test',
        'koha_patron_id' => $role === 'librarian' ? 102 : 101,
        'name' => $role === 'librarian' ? 'Pustakawan Test' : 'Mahasiswa Test',
        'email' => $role . '@ums.ac.id',
        'role' => $role,
        'password' => bcrypt('secret'),
    ]);
    $user->id = $role === 'librarian' ? 1 : 2;
    $user->exists = true;

    return $user;
}

test('landing page emits security headers, secure cookies under HTTPS, and tightened CSP', function () {
    Config::set('session.secure', true);

    $response = $this->get('https://mam.ums.ac.id/');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $csp = $response->headers->get('Content-Security-Policy');
    expect($csp)
        ->toContain("default-src 'self'")
        ->toContain("connect-src 'self'")
        ->not->toContain('cdn.jsdelivr.net')
        ->not->toContain('cdnjs.cloudflare.com')
        ->not->toContain('code.jquery.com')
        ->not->toContain('cdn.datatables.net')
        ->not->toContain('fonts.googleapis.com');

    foreach ($response->headers->getCookies() as $cookie) {
        expect($cookie->isSecure())->toBeTrue("Expected cookie {$cookie->getName()} to have Secure flag");
    }
});

test('trustProxies ignores forwarded headers from untrusted public IPs and trusts private reverse proxies', function () {
    Route::get('/_test/client-ip', fn (Request $request) => response()->json(['ip' => $request->ip()]));

    $spoofed = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
        ->withHeaders(['X-Forwarded-For' => '10.99.99.99'])
        ->getJson('/_test/client-ip');

    $spoofed->assertOk()->assertJson(['ip' => '203.0.113.50']);

    $proxied = $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.42'])
        ->getJson('/_test/client-ip');

    $proxied->assertOk()->assertJson(['ip' => '198.51.100.42']);
});

test('guest users are redirected away from protected web, admin, and swagger endpoints', function () {
    $this->get('/dashboard')->assertRedirect(route('cas.login'));
    $this->get('/admin/activity-log')->assertRedirect(route('cas.login'));
    $this->get('/clear-cache')->assertRedirect(route('cas.login'));
    $this->get('/api/documentation')->assertUnauthorized();
    $this->get('/docs')->assertRedirect(route('cas.login'));
});

test('non-librarian users receive 403 on admin and swagger endpoints while librarians are allowed when enabled', function () {
    $member = makeTestUser('member');
    $librarian = makeTestUser('librarian');

    Config::set('l5-swagger.enabled', true);

    $this->actingAs($member)->get('/admin/activity-log')->assertForbidden();
    $this->actingAs($member)->get('/admin/ai-assistant')->assertForbidden();
    $this->actingAs($member)->get('/clear-cache')->assertForbidden();
    $this->actingAs($member)->get('/api/documentation')->assertForbidden();

    $this->actingAs($librarian)->get('/api/documentation')->assertOk();

    Config::set('l5-swagger.enabled', false);
    $this->actingAs($librarian)->get('/api/documentation')->assertNotFound();
});

test('api v1 requires valid non-placeholder API key', function () {
    Config::set('app.api_key', 'test_strong_random_api_key_at_least_32_chars');

    $this->getJson('/api/v1/dashboard')->assertUnauthorized();
    $this->withHeaders(['X-API-KEY' => 'wrong_key'])
        ->getJson('/api/v1/dashboard')
        ->assertUnauthorized();

    Route::middleware('api.key')->get('/_test/api-ping', fn () => response()->json(['ok' => true]));

    $this->withHeaders(['X-API-KEY' => 'test_strong_random_api_key_at_least_32_chars'])
        ->getJson('/_test/api-ping')
        ->assertOk()
        ->assertJson(['ok' => true]);

    app()->detectEnvironment(fn () => 'production');
    Config::set('app.api_key', 'akreditasi_secret_api_key_123');
    $this->withHeaders(['X-API-KEY' => 'akreditasi_secret_api_key_123'])
        ->getJson('/_test/api-ping')
        ->assertStatus(500);
});

test('csv exporters neutralize formula injection payloads in backend and shared JS helpers', function () {
    expect(\App\Traits\CsvExportable::sanitizeCsvCell('=1+1'))->toBe("'=1+1");
    expect(\App\Traits\CsvExportable::sanitizeCsvCell('+cmd|calc'))->toBe("'+cmd|calc");
    expect(\App\Traits\CsvExportable::sanitizeCsvCell('-cmd|calc'))->toBe("'-cmd|calc");
    expect(\App\Traits\CsvExportable::sanitizeCsvCell('@SUM(A1:A2)'))->toBe("'@SUM(A1:A2)");
    expect(\App\Traits\CsvExportable::sanitizeCsvCell("\t=1+1"))->toBe("'\t=1+1");
    expect(\App\Traits\CsvExportable::sanitizeCsvCell('-15'))->toBe('-15');
    expect(\App\Traits\CsvExportable::sanitizeCsvCell('-12.5%'))->toBe('-12.5%');

    $paginationJs = file_get_contents(public_path('js/app-pagination.js'));
    expect($paginationJs)
        ->toContain('window.sanitizeCsvCell')
        ->toContain('window.csvCell');
});

test('production php dockerfile and nginx configs enforce FastCGI and php.ini hardening', function () {
    $prodDockerfile = file_get_contents(base_path('.docker/php/Dockerfile.prod'));
    expect($prodDockerfile)
        ->not->toContain("sed -i 's/https/http/'")
        ->toContain('expose_php = Off')
        ->toContain('display_errors = Off')
        ->toContain('cgi.fix_pathinfo = 0')
        ->toContain('allow_url_include = Off')
        ->toContain('session.use_strict_mode = 1');

    foreach ([
        '.docker/nginx/datapustaka.conf',
        '.docker/nginx/local.conf',
        '.docker/nginx/mam-local.conf',
    ] as $confPath) {
        $conf = file_get_contents(base_path($confPath));
        expect($conf)
            ->toContain('try_files $uri =404;')
            ->toContain('location ~* ^/storage/.*\.php$')
            ->toContain('fastcgi_hide_header X-Powered-By;');
    }
});

test('google analytics 4 snippet and CSP origins are omitted when unconfigured or invalid and enabled only in production', function () {
    Config::set('services.google_analytics.measurement_id', 'G-TEST1234AB');
    Config::set('services.google_analytics.enabled_in_non_production', false);

    $nonProd = $this->get('/');
    $nonProd->assertOk()->assertDontSee('googletagmanager.com/gtag/js');
    expect($nonProd->headers->get('Content-Security-Policy'))->not->toContain('googletagmanager.com');

    app()->detectEnvironment(fn () => 'production');
    Config::set('services.google_analytics.measurement_id', 'INVALID<script>');

    $invalid = $this->get('https://mam.ums.ac.id/');
    $invalid->assertOk()->assertDontSee('INVALID<script>');
    expect($invalid->headers->get('Content-Security-Policy'))->not->toContain('googletagmanager.com');

    Config::set('services.google_analytics.measurement_id', 'G-TEST1234AB');

    $landing = $this->get('https://mam.ums.ac.id/');
    $landing->assertOk()
        ->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST1234AB', false)
        ->assertSee("gtag('config', \"G-TEST1234AB\")", false);

    $csp = $landing->headers->get('Content-Security-Policy');
    expect($csp)
        ->toContain("script-src 'self' 'unsafe-inline' 'unsafe-eval' https://www.googletagmanager.com")
        ->toContain('https://www.google-analytics.com')
        ->toContain('https://*.google-analytics.com');

    $member = makeTestUser('member');
    $authed = $this->actingAs($member)->get('https://mam.ums.ac.id/credit');
    $authed->assertOk()->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST1234AB', false);
});
