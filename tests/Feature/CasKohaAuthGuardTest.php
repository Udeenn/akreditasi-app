<?php

use App\Models\User;
use App\Services\KohaService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\Support\KohaSchemaSeeder;

beforeEach(function () {
    KohaSchemaSeeder::bootAndSeed();
    Config::set('cas.host', 'auth.ums.ac.id');
    Config::set('cas.port', 443);
    Config::set('cas.context', '/cas');
    Cache::flush();
});

test('CAS callback denies login and creates no user when username is not registered in Koha', function () {
    Http::fake([
        'https://auth.ums.ac.id/cas/serviceValidate*' => Http::response(
            '<cas:serviceResponse xmlns:cas="http://www.yale.edu/tp/cas"><cas:authenticationSuccess><cas:user>kka90264</cas:user></cas:authenticationSuccess></cas:serviceResponse>',
            200
        ),
    ]);

    $mockKoha = Mockery::mock(KohaService::class);
    $mockKoha->shouldReceive('getPatronByUsername')->once()->with('kka90264')->andReturn(null);
    $this->app->instance(KohaService::class, $mockKoha);

    $response = $this->get('/cas/callback?ticket=ST-FAKE-123');

    $response->assertRedirect(route('home'))
        ->assertSessionHas('error', 'Akun Anda tidak ditemukan di sistem perpustakaan Koha. Hubungi pustakawan.');
    $this->assertGuest();
    expect(User::where('cas_username', 'kka90264')->exists())->toBeFalse();
});

test('CAS callback denies re-login for existing unverified user with null koha_patron_id', function () {
    User::create([
        'cas_username' => 'kka90264',
        'koha_patron_id' => null,
        'name' => 'kka90264',
        'role' => 'patron',
        'categorycode' => 'S',
        'password' => bcrypt('secret'),
    ]);

    Http::fake([
        'https://auth.ums.ac.id/cas/serviceValidate*' => Http::response(
            '<cas:serviceResponse xmlns:cas="http://www.yale.edu/tp/cas"><cas:authenticationSuccess><cas:user>kka90264</cas:user></cas:authenticationSuccess></cas:serviceResponse>',
            200
        ),
    ]);

    $mockKoha = Mockery::mock(KohaService::class);
    $mockKoha->shouldReceive('getPatronByUsername')->once()->with('kka90264')->andReturn(null);
    $this->app->instance(KohaService::class, $mockKoha);

    $response = $this->get('/cas/callback?ticket=ST-FAKE-456');

    $response->assertRedirect(route('home'))
        ->assertSessionHas('error', 'Akun Anda tidak ditemukan di sistem perpustakaan Koha. Hubungi pustakawan.');
    $this->assertGuest();
});

test('active session belonging to unverified non-Koha user is terminated on web requests', function () {
    $legacyUser = User::create([
        'cas_username' => 'kka90264',
        'koha_patron_id' => null,
        'name' => 'kka90264',
        'role' => 'patron',
        'categorycode' => 'S',
        'password' => bcrypt('secret'),
    ]);

    $response = $this->actingAs($legacyUser)->get('/dashboard');

    $response->assertRedirect(route('home'))
        ->assertSessionHas('error');
    $this->assertGuest();
});

test('CAS callback allows existing linked service account like perpustakaan with valid koha_patron_id', function () {
    User::create([
        'cas_username' => 'perpustakaan',
        'koha_patron_id' => 126149,
        'name' => 'Duta Perpus - Sirkulasi',
        'email' => 'duta@ums.ac.id',
        'role' => 'librarian',
        'categorycode' => 'LIBRARIAN',
        'cardnumber' => 'Duta Perpustakaan UMS 24',
        'password' => bcrypt('secret'),
    ]);

    Http::fake([
        'https://auth.ums.ac.id/cas/serviceValidate*' => Http::response(
            '<cas:serviceResponse xmlns:cas="http://www.yale.edu/tp/cas"><cas:authenticationSuccess><cas:user>perpustakaan</cas:user></cas:authenticationSuccess></cas:serviceResponse>',
            200
        ),
    ]);

    $mockKoha = Mockery::mock(KohaService::class);
    $mockKoha->shouldReceive('getPatronByUsername')->once()->with('perpustakaan')->andReturn(null);
    $this->app->instance(KohaService::class, $mockKoha);

    $response = $this->get('/cas/callback?ticket=ST-FAKE-789');

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
    expect(auth()->user()->role)->toBe('librarian');
    expect(auth()->user()->koha_patron_id)->toBe(126149);
    expect(auth()->user()->name)->toBe('Duta Perpus - Sirkulasi');
});

test('KohaService falls back to DB patron_id without caching null lookups', function () {
    Http::fake([
        '*/patrons*' => Http::response([], 401),
        '*/oauth/token' => Http::response([], 401),
    ]);

    $service = app(KohaService::class);

    // Unknown user returns null and must NOT be cached
    expect($service->getPatronByUsername('nonexistent_user'))->toBeNull();
    expect(Cache::has('koha_patron_nonexistent_user'))->toBeFalse();

    // Known Koha borrower resolves borrowernumber -> patron_id via DB fallback and is cached
    $found = $service->getPatronByUsername('L200230001');
    expect($found)->not->toBeNull();
    expect((int) $found['patron_id'])->toBe(101);
    expect($found['category_id'])->toBe('STD1');
    expect(Cache::has('koha_patron_L200230001'))->toBeTrue();
});
