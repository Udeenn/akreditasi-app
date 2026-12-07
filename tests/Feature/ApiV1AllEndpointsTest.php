<?php

use App\Services\CollectionStatisticsService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Illuminate\Support\Facades\Config;
use Tests\Support\KohaSchemaSeeder;

beforeEach(function () {
    KohaSchemaSeeder::bootAndSeed();
    $this->withoutMiddleware([ThrottleRequests::class, ThrottleRequestsWithRedis::class]);
    Config::set('app.api_key', 'test_strong_random_api_key_at_least_32_chars');
});

test('all 10 /api/v1 endpoints return 200 JSON payloads with valid X-API-KEY', function () {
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
    ];

    foreach ($endpoints as $uri) {
        $response = $this->withHeaders($headers)->getJson($uri);
        expect($response->status())->toBe(200, "Failed on API endpoint {$uri}: " . $response->getContent());
    }
});
