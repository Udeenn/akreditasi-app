<?php

use App\Models\CnclassRuleset;
use App\Models\Faculty;
use App\Models\M_Auv;
use App\Services\AiDataAssistantService;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ThrottleRequestsWithRedis;
use Tests\Support\KohaSchemaSeeder;

beforeEach(function () {
    KohaSchemaSeeder::bootAndSeed();
    $this->withoutMiddleware([ThrottleRequests::class, ThrottleRequestsWithRedis::class]);

    $this->whitelistPath = M_Auv::getWhitelistStoragePath();
    $this->hadWhitelistFile = is_file($this->whitelistPath);
    $this->whitelistBackup = $this->hadWhitelistFile ? file_get_contents($this->whitelistPath) : null;
});

afterEach(function () {
    if ($this->hadWhitelistFile) {
        file_put_contents($this->whitelistPath, $this->whitelistBackup);
    } elseif (is_file($this->whitelistPath)) {
        @unlink($this->whitelistPath);
    }
});

test('librarian can CRUD cnclass rulesets inside SQLite test database', function () {
    $librarian = KohaSchemaSeeder::makeUser('librarian');

    $this->actingAs($librarian)->get('/pengaturan/cnclass')->assertOk();

    $this->actingAs($librarian)->post('/pengaturan/cnclass', [
        'name' => 'Teknik Informatika Test',
        'rules' => "004\n005",
        'mappings' => 'L200, L201',
    ])->assertRedirect(route('cnclass.index'));

    $ruleset = CnclassRuleset::where('name', 'Teknik Informatika Test')->first();
    expect($ruleset)->not->toBeNull();
    expect($ruleset->mappings()->count())->toBe(2);

    $this->actingAs($librarian)->put("/pengaturan/cnclass/{$ruleset->id}", [
        'name' => 'Teknik Informatika Updated',
        'rules' => '004-006',
        'mappings' => 'L200',
    ])->assertRedirect(route('cnclass.index'));

    expect($ruleset->fresh()->name)->toBe('Teknik Informatika Updated');
    expect($ruleset->mappings()->count())->toBe(1);

    $this->actingAs($librarian)->delete("/pengaturan/cnclass/{$ruleset->id}")
        ->assertRedirect(route('cnclass.index'));

    expect(CnclassRuleset::find($ruleset->id))->toBeNull();
});

test('librarian can CRUD fakultas mappings inside SQLite test database', function () {
    $librarian = KohaSchemaSeeder::makeUser('librarian');

    $this->actingAs($librarian)->get('/pengaturan/fakultas')->assertOk();

    $this->actingAs($librarian)->post('/pengaturan/fakultas', [
        'name' => 'Fakultas Komunikasi dan Informatika',
        'mappings' => 'L200, L100',
    ])->assertRedirect(route('fakultas.index'));

    $faculty = Faculty::where('name', 'Fakultas Komunikasi dan Informatika')->first();
    expect($faculty)->not->toBeNull();
    expect($faculty->mappings()->count())->toBe(2);

    $this->actingAs($librarian)->put("/pengaturan/fakultas/{$faculty->id}", [
        'name' => 'FKI UMS',
        'mappings' => 'L200',
    ])->assertRedirect(route('fakultas.index'));

    expect($faculty->fresh()->name)->toBe('FKI UMS');

    $this->actingAs($librarian)->delete("/pengaturan/fakultas/{$faculty->id}")
        ->assertRedirect(route('fakultas.index'));

    expect(Faculty::find($faculty->id))->toBeNull();
});

test('librarian can view, update, and reset prodi whitelist without touching committed repo files', function () {
    $librarian = KohaSchemaSeeder::makeUser('librarian');

    $this->actingAs($librarian)->get('/pengaturan/prodi-whitelist')->assertOk();

    $this->actingAs($librarian)->post('/pengaturan/prodi-whitelist', [
        'codes' => ['L200'],
        'extra_codes' => 'A510',
    ])->assertRedirect();

    expect(M_Auv::getWhitelistedCodes())->toContain('L200', 'A510');

    $this->actingAs($librarian)->post('/pengaturan/prodi-whitelist/reset')->assertRedirect();
});

test('librarian can access activity log, export CSV, clear cache, and query AI assistant with mocked LLM', function () {
    $librarian = KohaSchemaSeeder::makeUser('librarian');

    $this->actingAs($librarian)->get('/admin/activity-log')->assertOk();
    $this->actingAs($librarian)->get('/admin/activity-log/export')->assertOk();
    $this->actingAs($librarian)->from('/admin/activity-log')->get('/clear-cache')
        ->assertRedirect('/admin/activity-log');

    $mockAssistant = Mockery::mock(AiDataAssistantService::class);
    $mockAssistant->shouldReceive('ask')
        ->once()
        ->with('Statistik kunjungan hari ini', [])
        ->andReturn([
            'answer' => 'Total kunjungan hari ini sebanyak 3 kunjungan.',
            'columns' => ['Tanggal', 'Total'],
            'rows' => [
                ['Tanggal' => date('Y-m-d'), 'Total' => 3],
            ],
            'total_count' => 1,
            'query_summary' => 'get_visit_stats',
            'contains_pii' => false,
            'cached' => false,
            'tokens_used' => 42,
            'calls' => [['name' => 'top_visitors', 'args' => []]],
        ]);
    $this->app->instance(AiDataAssistantService::class, $mockAssistant);

    $this->actingAs($librarian)->get('/admin/ai-assistant')->assertOk();

    $queryRes = $this->actingAs($librarian)->postJson('/admin/ai-assistant/query', [
        'question' => 'Statistik kunjungan hari ini',
    ]);

    $queryRes->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('total_count', 1);

    $exportUrl = $queryRes->json('export_url');
    $pageUrl = $queryRes->json('page_url');
    expect($exportUrl)->not->toBeNull();
    expect($pageUrl)->not->toBeNull();

    $this->actingAs($librarian)->get($pageUrl . '?page=1&per_page=25')->assertOk();
    $this->actingAs($librarian)->get($exportUrl)->assertOk();
});
