<?php

namespace App\Traits;

trait CsvExportable
{
    /**
     * Netralkan potensi CSV Formula Injection (CWE-1236) pada sel string.
     */
    public static function sanitizeCsvCell(mixed $value): mixed
    {
        if ($value === null || is_int($value) || is_float($value) || is_bool($value)) {
            return $value;
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        // Pertahankan angka negatif murni (mis. -15 atau -12.5%), netralkan ekspresi/formula lainnya.
        if (preg_match('/^-\d+(?:\.\d+)?%?$/', $str)) {
            return $str;
        }

        if (preg_match('/^(?:[\t\r]|[\x20]*[=+\-@])/', $str)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Sanitasi seluruh sel dalam satu baris CSV sebelum ditulis dengan fputcsv.
     */
    public static function sanitizeCsvRow(array $row): array
    {
        return array_map([self::class, 'sanitizeCsvCell'], $row);
    }

    /**
     * Helper sentral untuk mengekspor data ke file CSV.
     * Secara otomatis menangani BOM UTF-8 dan header standar.
     *
     * @param iterable|array $data Data yang akan di-loop
     * @param string $filename Nama file output
     * @param array $headers Array judul kolom tabel (misal: ['No', 'Nama', 'Kategori'])
     * @param callable $rowMapper Fungsi map untuk setiap baris data. Return array 1D atau array of arrays (jika 1 baris di data menghasilkan beberapa baris CSV).
     * @param array $titles Baris judul di atas tabel (opsional)
     * @param array $footerRow Baris total/footer di bawah tabel (opsional)
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    protected function streamCsvExport($data, $filename, $headers, $rowMapper, $titles = [], $footerRow = [])
    {
        $callback = function () use ($data, $headers, $rowMapper, $titles, $footerRow) {
            if (ob_get_level()) {
                ob_end_clean();
            }
            $file = fopen('php://output', 'w');

            // BOM untuk UTF-8 agar bisa dibaca Excel tanpa karakter aneh
            fputs($file, "\xEF\xBB\xBF");
            $delimiter = ';';

            // Judul opsional
            foreach ($titles as $title) {
                fputcsv($file, self::sanitizeCsvRow([$title]), $delimiter);
            }
            if (!empty($titles)) {
                fputcsv($file, [], $delimiter); // Baris kosong pemisah
            }

            // Header kolom tabel
            fputcsv($file, self::sanitizeCsvRow($headers), $delimiter);

            $index = 1;
            foreach ($data as $row) {
                $rowData = $rowMapper($row, $index);
                if (!empty($rowData)) {
                    // Cek apakah $rowData merupakan array 2 dimensi (mengembalikan multi-baris)
                    if (isset($rowData[0]) && is_array($rowData[0])) {
                        foreach ($rowData as $r) {
                            fputcsv($file, self::sanitizeCsvRow($r), $delimiter);
                        }
                    } else {
                        // Single row
                        fputcsv($file, self::sanitizeCsvRow($rowData), $delimiter);
                    }
                    $index++;
                }
            }

            // Footer opsional
            if (!empty($footerRow)) {
                fputcsv($file, [], $delimiter);
                fputcsv($file, self::sanitizeCsvRow($footerRow), $delimiter);
            }

            fclose($file);
        };

        $responseHeaders = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"{$filename}\"",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        return response()->stream($callback, 200, $responseHeaders);
    }
}
