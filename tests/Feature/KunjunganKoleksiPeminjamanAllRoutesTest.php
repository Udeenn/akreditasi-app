<?php

use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Tests\Support\KohaSchemaSeeder;

beforeEach(function () {
    KohaSchemaSeeder::bootAndSeed();
    $this->withoutMiddleware([ThrottleRequests::class, ThrottleRequestsWithRedis::class]);
});

test('kunjungan routes, JSON endpoints, detail modals, CSV and PDF exports work', function () {
    $user = KohaSchemaSeeder::makeUser('member');
    $year = date('Y');

    $this->actingAs($user)->get('/kunjungan/prodi')->assertOk();
    $this->actingAs($user)->get("/kunjungan/prodi?filter_type=yearly&start_year={$year}&end_year={$year}")->assertOk();

    $this->actingAs($user)->get("/kunjungan/harian?filter_type=yearly&start_year={$year}&end_year={$year}")->assertOk();
    $this->actingAs($user)->get("/kunjungan/fakultas?filter_type=yearly&start_year={$year}&end_year={$year}")->assertOk();
    $this->actingAs($user)->get("/kunjungan/fakultas/export?filter_type=yearly&start_year={$year}&end_year={$year}")->assertOk();

    $this->actingAs($user)->get('/kunjungan/cek-kehadiran')->assertOk();
    $this->actingAs($user)->get("/kunjungan/cek-kehadiran?cardnumber=L200230001&tahun={$year}")->assertOk();
    $this->actingAs($user)->get("/kunjungan/get-detail-pengunjung?tanggal={$year}-03-10&kode_identifikasi=L200")->assertOk();
    $this->actingAs($user)->get("/kunjungan/get-detail-pengunjung-harian?tanggal={$year}-03-10")->assertOk();
    $this->actingAs($user)->get("/kunjungan/get-lokasi-detail?cardnumber=L200230001&tahun_bulan={$year}-03")->assertOk();
    $this->actingAs($user)->get("/kunjungan/export-pdf?cardnumber=L200230001&tahun={$year}")->assertOk();

    $this->actingAs($user)->post('/kunjungan/keseluruhan/export-pdf', [
        'filter_type' => 'yearly',
        'start_year' => $year,
        'end_year' => $year,
    ])->assertOk();
});

test('koleksi category pages, prodi breakdown, detail, rekap fakultas, and tren pertambahan work', function () {
    $librarian = KohaSchemaSeeder::makeUser('librarian');
    $member = KohaSchemaSeeder::makeUser('member');
    $year = date('Y');

    foreach (['prosiding', 'jurnal', 'ejurnal', 'ebook', 'textbook', 'periodikal', 'referensi', 'prodi'] as $slug) {
        $this->actingAs($member)->get("/koleksi/{$slug}")->assertOk();
    }

    $this->actingAs($member)->get('/koleksi/detail?type=textbook&prodi=L200')->assertOk();
    $this->actingAs($member)->get('/koleksi/rekap-fakultas')->assertOk();

    $this->actingAs($member)->get('/koleksi/tren-pertambahan')->assertForbidden();
    $this->actingAs($librarian)->get("/koleksi/tren-pertambahan?view=yearly&start_year={$year}&end_year={$year}")->assertOk();
    $this->actingAs($librarian)->get("/koleksi/tren-pertambahan-detail?year={$year}&granularity=yearly")->assertOk();
    $this->actingAs($librarian)->post('/koleksi/tren-pertambahan/export-pdf', [
        'view' => 'yearly',
        'start_year' => $year,
        'end_year' => $year,
    ])->assertOk();
});

test('peminjaman pages, ongoing datatables, cek pinjaman, modal details, and exports work', function () {
    $user = KohaSchemaSeeder::makeUser('member');
    $year = date('Y');

    $this->actingAs($user)->get("/peminjaman/prodi?filter_type=yearly&start_year={$year}&end_year={$year}")->assertOk();
    $this->actingAs($user)->get("/peminjaman/fakultas?filter_type=yearly&start_year={$year}&end_year={$year}")->assertOk();
    $this->actingAs($user)->get("/peminjaman/export-fakultas?filter_type=yearly&start_year={$year}&end_year={$year}")->assertOk();

    $this->actingAs($user)->get("/peminjaman/buku-terlaris-prodi?selected_prodi=DOSEN&start_date={$year}-01-01&end_date={$year}-12-31")->assertOk();
    $this->actingAs($user)->get("/peminjaman/peminjam-buku-detail?biblionumber=1&start_date={$year}-01-01&end_date={$year}-12-31")->assertOk();
    $this->actingAs($user)->get("/peminjaman/export-buku-terlaris-prodi?selected_prodi=DOSEN&start_date={$year}-01-01&end_date={$year}-12-31")->assertOk();
    $this->actingAs($user)->post('/peminjaman/export-buku-terlaris-prodi-pdf', [
        'start_date' => "{$year}-01-01",
        'end_date' => "{$year}-12-31",
        'selected_prodi' => 'DOSEN',
    ])->assertOk();

    $this->actingAs($user)->get('/peminjaman/cek-pinjaman')->assertOk();
    $this->actingAs($user)->get('/peminjaman/cek-pinjaman?identifier=L200230001')->assertOk();

    $this->actingAs($user)->get('/peminjaman/berlangsung')->assertOk();
    $this->actingAs($user)->get('/peminjaman/berlangsung-data')->assertOk();
    $this->actingAs($user)->get('/peminjaman/export-berlangsung-full-data')->assertOk();

    $this->actingAs($user)->get("/peminjaman/detail?periode={$year}-03&filter_type=yearly")->assertOk();
    $this->actingAs($user)->post('/peminjaman/keseluruhan/export-pdf', [
        'filter_type' => 'yearly',
        'start_year' => $year,
        'end_year' => $year,
    ])->assertOk();
});
