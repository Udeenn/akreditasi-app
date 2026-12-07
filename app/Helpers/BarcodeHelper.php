<?php

namespace App\Helpers;

/**
 * Pure-PHP ISO/IEC 15417 Code 128B barcode generator (PNG & SVG data URIs)
 * eliminating runtime dependency on external barcode HTTP APIs.
 */
class BarcodeHelper
{
    /**
     * ISO/IEC 15417 Code 128 bar/space module widths for values 0..106.
     */
    private const PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    /**
     * Encode text into Code 128B symbol indices (Start B + payload + check digit + Stop).
     *
     * @return int[]
     */
    public static function encodeCode128B(string $text): array
    {
        $codes = [104]; // Start Code B
        $checksum = 104;
        $position = 1;

        $length = strlen($text);
        for ($i = 0; $i < $length; $i++) {
            $ord = ord($text[$i]);
            if ($ord < 32 || $ord > 126) {
                // Clamp non-printable ASCII to space rather than failing PDF export
                $ord = 32;
            }
            $value = $ord - 32;
            $codes[] = $value;
            $checksum += $value * $position;
            $position++;
        }

        $codes[] = $checksum % 103;
        $codes[] = 106; // Stop

        return $codes;
    }

    /**
     * Generate a crisp Code 128B barcode as a PNG data URI (with SVG fallback if GD unavailable).
     */
    public static function code128DataUri(string $text, int $scale = 2, int $height = 50): ?string
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $codes = self::encodeCode128B($text);
        $quietZoneModules = 10;
        $totalModules = $quietZoneModules * 2;
        foreach ($codes as $code) {
            foreach (str_split(self::PATTERNS[$code]) as $width) {
                $totalModules += (int) $width;
            }
        }

        if (function_exists('imagecreate') && function_exists('imagepng')) {
            $imgWidth = $totalModules * $scale;
            $img = imagecreate($imgWidth, $height);
            if ($img !== false) {
                $white = imagecolorallocate($img, 255, 255, 255);
                $black = imagecolorallocate($img, 0, 0, 0);
                imagefill($img, 0, 0, $white);

                $x = $quietZoneModules * $scale;
                foreach ($codes as $code) {
                    $isBar = true;
                    foreach (str_split(self::PATTERNS[$code]) as $widthChar) {
                        $w = ((int) $widthChar) * $scale;
                        if ($isBar) {
                            imagefilledrectangle($img, $x, 0, $x + $w - 1, $height - 1, $black);
                        }
                        $x += $w;
                        $isBar = ! $isBar;
                    }
                }

                ob_start();
                imagepng($img);
                $png = ob_get_clean();
                imagedestroy($img);

                if ($png) {
                    return 'data:image/png;base64,' . base64_encode($png);
                }
            }
        }

        return self::code128SvgDataUri($codes, $totalModules, $quietZoneModules, $scale, $height);
    }

    private static function code128SvgDataUri(array $codes, int $totalModules, int $quietZoneModules, int $scale, int $height): string
    {
        $svgWidth = $totalModules * $scale;
        $rects = '';
        $x = $quietZoneModules * $scale;

        foreach ($codes as $code) {
            $isBar = true;
            foreach (str_split(self::PATTERNS[$code]) as $widthChar) {
                $w = ((int) $widthChar) * $scale;
                if ($isBar) {
                    $rects .= "<rect x=\"{$x}\" y=\"0\" width=\"{$w}\" height=\"{$height}\" fill=\"#000\"/>";
                }
                $x += $w;
                $isBar = ! $isBar;
            }
        }

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$svgWidth}\" height=\"{$height}\" viewBox=\"0 0 {$svgWidth} {$height}\">"
            . "<rect width=\"100%\" height=\"100%\" fill=\"#fff\"/>{$rects}</svg>";

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
