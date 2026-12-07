<?php

use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Tests\Support\KohaSchemaSeeder;

beforeEach(function () {
    KohaSchemaSeeder::bootAndSeed();
    $this->withoutMiddleware([ThrottleRequests::class, ThrottleRequestsWithRedis::class]);
});

test('public landing, auth entrypoints, and local-only dev guards behave securely in testing env', function () {
    $this->get('/')->assertOk();
    // dev-login and preview-error are deliberately disabled outside 'local' environment
    $this->get('/dev-login')->assertNotFound();
    $this->get('/preview-error/403')->assertNotFound();
    $this->get('/login')->assertRedirect();
});

test('dashboard and credit pages render seeded library statistics cleanly', function () {
    $user = KohaSchemaSeeder::makeUser('member');

    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertViewIs('dashboard');

    $this->actingAs($user)->get('/credit')->assertOk()
        ->assertViewIs('credit');
});

test('penggunaan routes (keterpakaian koleksi, detail, pdf, cek histori buku, buku terlaris) work', function () {
    $user = KohaSchemaSeeder::makeUser('member');
    $year = date('Y');

    $this->actingAs($user)
        ->get("/penggunaan/keterpakaian-koleksi?filter_type=monthly&start_month={$year}-01&end_month={$year}-12")
        ->assertOk()
        ->assertViewIs('pages.penggunaan.keterpakaian-koleksi');

    $this->actingAs($user)
        ->get('/penggunaan/keterpakaian-koleksi?export=csv')
        ->assertOk();

    $this->actingAs($user)
        ->get("/penggunaan/keterpakaian-koleksi/detail?periode={$year}-03&filter_type=monthly&kategori=NONFIKSI")
        ->assertOk()
        ->assertJsonStructure(['data', 'links']);

    $this->actingAs($user)
        ->post("/penggunaan/keterpakaian-koleksi/export-pdf", [
            'filter_type' => 'monthly',
            'start_month' => "{$year}-01",
            'end_month' => "{$year}-12",
        ])
        ->assertOk();

    $this->actingAs($user)->get('/penggunaan/cek-histori-buku')->assertOk();
    $this->actingAs($user)->get('/penggunaan/cek-histori-buku?barcode=BC-BK-001')->assertOk()
        ->assertSee('Algoritma');
    $this->actingAs($user)->get('/penggunaan/cek-histori-buku?barcode=TIDAK-ADA')->assertOk();

    $this->actingAs($user)
        ->get("/penggunaan/buku-terlaris?start_date={$year}-01-01&end_date={$year}-12-31")
        ->assertOk()
        ->assertViewIs('pages.penggunaan.buku-terlaris');
});

test('reward pemustaka teraktif, peminjam teraktif, and CSV exports work', function () {
    $user = KohaSchemaSeeder::makeUser('member');
    $year = date('Y');

    $this->actingAs($user)
        ->get("/reward/pemustaka-teraktif?tahun={$year}")
        ->assertOk()
        ->assertViewIs('pages.reward.pemustaka-teraktif');

    $this->actingAs($user)
        ->get("/reward/pemustaka-teraktif/export-csv?tahun={$year}")
        ->assertOk();

    $this->actingAs($user)
        ->get('/reward/peminjam-teraktif')
        ->assertRedirect('/reward/pemustaka-teraktif');

    $this->actingAs($user)
        ->get("/reward/peminjam-teraktif/export-csv?start_date={$year}-01-01&end_date={$year}-12-31")
        ->assertOk();
});
