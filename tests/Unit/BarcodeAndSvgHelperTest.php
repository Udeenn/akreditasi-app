<?php

use App\Helpers\BarcodeHelper;
use App\Helpers\SvgHelper;
use Dompdf\Dompdf;

test('code 128 patterns match ISO 15417 structural invariants', function () {
    $ref = new ReflectionClass(BarcodeHelper::class);
    $patterns = $ref->getConstant('PATTERNS');

    expect($patterns)->toHaveCount(107);
    expect(array_unique($patterns))->toHaveCount(107);

    for ($i = 0; $i < 106; $i++) {
        $pattern = $patterns[$i];
        expect(strlen($pattern))->toBe(6);

        $digits = array_map('intval', str_split($pattern));
        expect(array_sum($digits))->toBe(11);
        expect(($digits[0] + $digits[2] + $digits[4]) % 2)->toBe(0);
    }

    expect($patterns[106])->toBe('2331112');
});

test('barcode helper encodes code128B checksum and renders valid png for dompdf', function () {
    $codes = BarcodeHelper::encodeCode128B('AB');
    // Start B (104), 'A' (33), 'B' (34), checksum = (104 + 33*1 + 34*2) % 103 = 205 % 103 = 102, Stop (106)
    expect($codes)->toBe([104, 33, 34, 102, 106]);

    expect(BarcodeHelper::code128DataUri('   '))->toBeNull();

    $uri = BarcodeHelper::code128DataUri('L100230001');
    expect($uri)->toStartWith('data:image/png;base64,');

    $png = base64_decode(substr($uri, strlen('data:image/png;base64,')));
    expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

    $dompdf = new Dompdf();
    $dompdf->loadHtml('<img src="' . $uri . '">');
    $dompdf->render();
    expect($dompdf->output())->toStartWith('%PDF-');
});

test('svg helper normalizes fontawesome and bootstrap icon class strings', function () {
    expect(SvgHelper::normalizeName('fas fa-chart-pie'))->toBe('chart-pie');
    expect(SvgHelper::normalizeName('far fa-clock'))->toBe('clock');
    expect(SvgHelper::normalizeName('bi bi-bar-chart-fill'))->toBe('bar-chart');
    expect(SvgHelper::normalizeName('fas fa-journal-whills'))->toBe('book');
    expect(SvgHelper::normalizeName('fas fa-sliders-h'))->toBe('sliders');

    $svg = SvgHelper::render('fas fa-github', 'me-1', 16);
    expect($svg)->toContain('<svg')->toContain('svg-icon-github');
});
