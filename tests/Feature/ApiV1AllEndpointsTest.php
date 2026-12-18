<?php

use App\Helpers\CnClassHelperr;
use App\Helpers\FacultyHelper;
use App\Models\CnclassProdiMapping;
use App\Models\CnclassRuleset;
use App\Models\Faculty;
use App\Models\FacultyProdiMapping;
use App\Models\M_Auv;
use App\Services\CollectionStatisticsService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Support\Facades\Config;
use Tests\Support\KohaSchemaSeeder;

beforeEach(function () {
    KohaSchemaSeeder::bootAndSeed();
    CnClassHelperr::clearMemoryCache();
    FacultyHelper::clearMemoryCache();
    M_Auv::clearProdiCaches();
    $this->withoutMiddleware([ThrottleRequests::class, ThrottleRequestsWithRedis::class]);
    Config::set('app.api_key', 'test_strong_random_api_key_at_least_32_chars');
});

test('all 13 /api/v1 endpoints return 200 JSON payloads with valid X-API-KEY', function () {
    $year = date('Y');
    $headers = ['X-API-KEY' => 'test_strong_random_api_key_at_least_32_chars'];

    // CollectionStatisticsService::getCollectionData uses MySQL-specific GROUP_CONCAT(... SEPARATOR ...)
    // and REGEXP; mock only that method in SQLite while live smoke test hits real MySQL.
    $this->partialMock(CollectionStatisticsService::class, function ($mock) {
        $mock->shouldReceive('getCollectionData')
            ->once()
            ->andReturn([
                'processedData' => collect([(object) ['Judul_a' => 'Algoritma & Struktur Data', 'Eksemplar' => 1]]),
                'totalJudul' => 1,
                'totalEksemplar' => 1,
            ]);
    });

    $endpoints = [
        '/api/v1/dashboard',
        "/api/v1/kunjungan/harian?start_date={$year}-01-01&end_date={$year}-12-31",
        "/api/v1/kunjungan/fakultas?start_date={$year}-01-01&end_date={$year}-12-31",
        "/api/v1/kunjungan/prodi?start_date={$year}-01-01&end_date={$year}-12-31",
        '/api/v1/koleksi/statistik',
        '/api/v1/koleksi/fakultas',
        "/api/v1/peminjaman/keseluruhan?filter_type=yearly&start_year={$year}&end_year={$year}",
        '/api/v1/peminjaman/berlangsung',
        "/api/v1/reward/pemustaka?tahun={$year}",
        "/api/v1/reward/peminjam?tahun={$year}",
        '/api/v1/pengaturan/cnclass',
        '/api/v1/pengaturan/fakultas',
        '/api/v1/pengaturan/prodi-tampil',
    ];

    foreach ($endpoints as $uri) {
        $response = $this->withHeaders($headers)->getJson($uri);
        expect($response->status())->toBe(200, "Failed on API endpoint {$uri}: " . $response->getContent());
    }
});

test('pengaturan API endpoints require API key and resolve DB rulesets, fakultas wildcards, and prodi whitelist', function () {
    $this->getJson('/api/v1/pengaturan/cnclass')->assertUnauthorized();
    $this->getJson('/api/v1/pengaturan/fakultas')->assertUnauthorized();
    $this->getJson('/api/v1/pengaturan/prodi-tampil')->assertUnauthorized();

    $ruleset = CnclassRuleset::create(['name' => 'Teknik Informatika', 'rules' => ['004-006', '510*']]);
    CnclassProdiMapping::create(['ruleset_id' => $ruleset->id, 'prodi_code' => 'L200']);

    $faculty = Faculty::create(['name' => 'FKI - Fakultas Komunikasi dan Informatika']);
    FacultyProdiMapping::create(['faculty_id' => $faculty->id, 'prodi_code' => 'L*']);

    $headers = ['X-API-KEY' => 'test_strong_random_api_key_at_least_32_chars'];

    $this->withHeaders($headers)
        ->getJson('/api/v1/pengaturan/cnclass?prodi=l200')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('data.resolved.prodi', 'L200')
        ->assertJsonPath('data.resolved.ruleset', 'Teknik Informatika')
        ->assertJsonPath('data.resolved.rules', ['004-006', '510*']);

    $this->withHeaders($headers)
        ->getJson('/api/v1/pengaturan/fakultas?prodi=L200')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('data.resolved.prodi', 'L200')
        ->assertJsonPath('data.resolved.faculty', 'FKI - Fakultas Komunikasi dan Informatika');

    $this->withHeaders($headers)
        ->getJson('/api/v1/pengaturan/prodi-tampil?prodi=L200')
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('data.resolved.prodi', 'L200')
        ->assertJsonPath('data.resolved.is_whitelisted', true)
        ->assertJsonPath('data.resolved.nama', 'S1 - Teknik Informatika (L200)');
});
