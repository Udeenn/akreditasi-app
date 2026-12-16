<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::connection('satellite')->dropIfExists('visitorhistory');
    Schema::connection('satellite')->create('visitorhistory', function (Blueprint $table) {
        $table->id();
        $table->string('cardnumber')->nullable();
        $table->dateTime('visittime');
        $table->string('location')->nullable();
    });

    Schema::connection('satellite')->dropIfExists('visitorcorner');
    Schema::connection('satellite')->create('visitorcorner', function (Blueprint $table) {
        $table->id();
        $table->string('cardnumber')->nullable();
        $table->dateTime('visittime');
        $table->string('notes')->nullable();
    });

    Schema::connection('mysql2')->dropIfExists('statistics');
    Schema::connection('mysql2')->create('statistics', function (Blueprint $table) {
        $table->id();
        $table->dateTime('datetime');
        $table->string('type');
        $table->integer('borrowernumber')->nullable();
    });

    Cache::flush();
});

function actingMember(): User
{
    $user = new User([
        'cas_username' => 'tester_ums',
        'koha_patron_id' => 101,
        'name' => 'Tester UMS',
        'email' => 'tester@ums.ac.id',
        'role' => 'member',
        'password' => bcrypt('secret'),
    ]);
    $user->id = 10;
    $user->exists = true;

    return $user;
}

test('kunjungan keseluruhan handles empty lokasi and inverted years without errors', function () {
    DB::connection('satellite')->table('visitorhistory')->insert([
        ['cardnumber' => 'L100230001', 'visittime' => '2026-03-10 09:00:00', 'location' => 'pusat'],
        ['cardnumber' => 'L100230002', 'visittime' => '2026-03-11 10:00:00', 'location' => 'fk'],
        ['cardnumber' => 'L100230003', 'visittime' => '2025-11-05 11:00:00', 'location' => 'pusat'],
    ]);
    DB::connection('satellite')->table('visitorcorner')->insert([
        ['cardnumber' => 'L100230004', 'visittime' => '2026-03-12 08:30:00', 'notes' => 'pusat'],
    ]);

    $response = $this->actingAs(actingMember())
        ->get('/kunjungan/keseluruhan?filter_type=yearly&start_year=2026&end_year=2025&lokasi=');

    $response->assertOk()
        ->assertViewIs('pages.kunjungan.keseluruhan')
        ->assertViewHas('totalKunjungan', 4)
        ->assertDontSee('cdn.datatables.net')
        ->assertDontSee('code.jquery.com');

    $filtered = $this->actingAs(actingMember())
        ->get('/kunjungan/keseluruhan?filter_type=yearly&start_year=2026&end_year=2026&lokasi=fk');

    $filtered->assertOk()
        ->assertViewHas('totalKunjungan', 1);
});

test('peminjaman keseluruhan renders issue and renew breakdown without NaN legacy field', function () {
    DB::connection('mysql2')->table('statistics')->insert([
        ['datetime' => '2026-03-01 09:00:00', 'type' => 'issue', 'borrowernumber' => 101],
        ['datetime' => '2026-03-01 10:00:00', 'type' => 'renew', 'borrowernumber' => 101],
        ['datetime' => '2026-03-02 11:00:00', 'type' => 'return', 'borrowernumber' => 101],
    ]);

    $response = $this->actingAs(actingMember())
        ->get('/peminjaman/keseluruhan?filter_type=yearly&start_year=2026&end_year=2026');

    $response->assertOk()
        ->assertViewIs('pages.peminjaman.keseluruhan')
        ->assertViewHas('totalBooks', 2)
        ->assertViewHas('totalReturns', 1)
        ->assertSee('jumlah_issue')
        ->assertSee('jumlah_renew')
        ->assertDontSee('jumlah_peminjaman_buku')
        ->assertDontSee('cdn.jsdelivr.net')
        ->assertSee('app-pagination.js');
});

test('custom bootstrap-5 pagination renders floating pills, chevron icons, and Indonesian summary', function () {
    $items = collect(range(1, 25));
    $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
        $items->forPage(2, 10),
        $items->count(),
        10,
        2,
        ['path' => '/test-pagination']
    );

    $html = $paginator->links()->toHtml();

    expect($html)
        ->toContain('pagination-summary')
        ->toContain('Menampilkan')
        ->toContain('entri')
        ->toContain('Hal 2 / 3')
        ->toContain('pg-chevron-icon')
        ->toContain('aria-label="Sebelumnya"')
        ->toContain('aria-label="Selanjutnya"');
});
