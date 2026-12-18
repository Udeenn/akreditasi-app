<?php

namespace App\Http\Controllers\Api;

use App\Helpers\CnClassHelperr;
use App\Helpers\FacultyHelper;
use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\M_Auv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class PengaturanApiController extends Controller
{
    #[OA\Get(
        path: "/api/v1/pengaturan/cnclass",
        summary: "Get CN Class rulesets and Prodi mappings",
        security: [["ApiKeyAuth" => []]],
        tags: ["Pengaturan"]
    )]
    #[OA\Parameter(name: "prodi", in: "query", description: "Filter opsional berdasarkan kode prodi (misal: L200)", required: false, schema: new OA\Schema(type: "string"))]
    #[OA\Response(response: 200, description: "Successful operation")]
    #[OA\Response(response: 401, description: "Unauthorized")]
    public function cnclass(Request $request): JsonResponse
    {
        try {
            $filterProdi = strtoupper(trim((string) $request->query('prodi', '')));
            [$rulesetsMap, $aliases] = CnClassHelperr::getAllProdiData();

            $codesByRuleset = [];
            $prodiMap = [];

            foreach ($aliases as $code => $rulesetName) {
                $upperCode = strtoupper(trim((string) $code));
                if (!isset($rulesetsMap[$rulesetName])) {
                    continue;
                }
                $codesByRuleset[$rulesetName][] = $upperCode;
                $prodiMap[$upperCode] = [
                    'ruleset' => $rulesetName,
                    'rules'   => $rulesetsMap[$rulesetName],
                ];
            }

            // Sertakan ruleset yang namanya langsung dipakai sebagai kode prodi tanpa alias
            foreach ($rulesetsMap as $rulesetName => $rules) {
                if (!isset($codesByRuleset[$rulesetName]) && !isset($prodiMap[strtoupper($rulesetName)])) {
                    $codesByRuleset[$rulesetName] = [];
                }
            }

            $rulesets = [];
            foreach ($rulesetsMap as $rulesetName => $rules) {
                $codes = array_values(array_unique($codesByRuleset[$rulesetName] ?? []));
                sort($codes);
                $rulesets[] = [
                    'name'        => $rulesetName,
                    'rules'       => $rules,
                    'prodi_codes' => $codes,
                ];
            }

            ksort($prodiMap);

            $resolved = null;
            if ($filterProdi !== '') {
                $matchedEntry = $prodiMap[$filterProdi] ?? null;
                $matchedRules = $matchedEntry['rules'] ?? ($rulesetsMap[$filterProdi] ?? CnClassHelperr::getCnClassByProdi($filterProdi));
                $matchedName = $matchedEntry['ruleset'] ?? (isset($rulesetsMap[$filterProdi]) ? $filterProdi : null);

                $resolved = [
                    'prodi'   => $filterProdi,
                    'ruleset' => $matchedName,
                    'rules'   => $matchedRules,
                ];

                $rulesets = array_values(array_filter(
                    $rulesets,
                    fn (array $rs) => $rs['name'] === $matchedName || in_array($filterProdi, $rs['prodi_codes'], true)
                ));
                $prodiMap = $matchedEntry ? [$filterProdi => $matchedEntry] : [];
            }

            $data = [
                'rulesets'  => $rulesets,
                'prodi_map' => $prodiMap,
            ];
            if ($resolved !== null) {
                $data['resolved'] = $resolved;
            }

            return response()->json([
                'status' => 'success',
                'data'   => $data,
                'meta'   => [
                    'prodi'                => $filterProdi !== '' ? $filterProdi : null,
                    'total_rulesets'       => count($rulesets),
                    'total_prodi_mappings' => count($prodiMap),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('API Pengaturan CN Class Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to fetch cnclass settings',
            ], 500);
        }
    }

    #[OA\Get(
        path: "/api/v1/pengaturan/fakultas",
        summary: "Get Fakultas and Prodi prefix mappings",
        security: [["ApiKeyAuth" => []]],
        tags: ["Pengaturan"]
    )]
    #[OA\Parameter(name: "prodi", in: "query", description: "Filter & resolve opsional untuk kode prodi tertentu (misal: L200)", required: false, schema: new OA\Schema(type: "string"))]
    #[OA\Response(response: 200, description: "Successful operation")]
    #[OA\Response(response: 401, description: "Unauthorized")]
    public function fakultas(Request $request): JsonResponse
    {
        try {
            $filterProdi = strtoupper(trim((string) $request->query('prodi', '')));
            $mappings = FacultyHelper::getAllMappings();
            $source = !empty($mappings) ? 'database' : 'hardcoded_fallback';

            $codesByFaculty = [];
            $prodiToFaculty = [];

            if (!empty($mappings)) {
                try {
                    foreach (Faculty::orderBy('name', 'asc')->pluck('name') as $name) {
                        $codesByFaculty[$name] = [];
                    }
                } catch (\Throwable $e) {
                    // Tetap lanjut dari cache jika query daftar fakultas kosong gagal
                }

                foreach ($mappings as $item) {
                    $facultyName = $item['faculty_name'];
                    $code = strtoupper(trim((string) $item['prodi_code']));
                    $codesByFaculty[$facultyName][] = $code;
                    $prodiToFaculty[$code] = $facultyName;
                }
            } else {
                foreach (M_Auv::getDefaultWhitelistedCodes() as $defaultCode) {
                    $code = strtoupper(trim($defaultCode));
                    $facultyName = FacultyHelper::mapCodeToFaculty($code);
                    $codesByFaculty[$facultyName][] = $code;
                    $prodiToFaculty[$code] = $facultyName;
                }
            }

            ksort($codesByFaculty);
            ksort($prodiToFaculty);

            $faculties = [];
            foreach ($codesByFaculty as $facultyName => $codes) {
                $uniqueCodes = array_values(array_unique($codes));
                sort($uniqueCodes);
                $faculties[] = [
                    'name'        => $facultyName,
                    'prodi_codes' => $uniqueCodes,
                ];
            }

            $resolved = null;
            if ($filterProdi !== '') {
                $resolvedFaculty = FacultyHelper::mapCodeToFaculty($filterProdi);
                $resolved = [
                    'prodi'   => $filterProdi,
                    'faculty' => $resolvedFaculty,
                ];

                $faculties = array_values(array_filter(
                    $faculties,
                    fn (array $f) => $f['name'] === $resolvedFaculty
                ));
                $prodiToFaculty = [$filterProdi => $resolvedFaculty];
            }

            $data = [
                'faculties'        => $faculties,
                'prodi_to_faculty' => $prodiToFaculty,
            ];
            if ($resolved !== null) {
                $data['resolved'] = $resolved;
            }

            return response()->json([
                'status' => 'success',
                'data'   => $data,
                'meta'   => [
                    'prodi'           => $filterProdi !== '' ? $filterProdi : null,
                    'source'          => $source,
                    'total_faculties' => count($faculties),
                    'total_mappings'  => count($prodiToFaculty),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('API Pengaturan Fakultas Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to fetch fakultas settings',
            ], 500);
        }
    }

    #[OA\Get(
        path: "/api/v1/pengaturan/prodi-tampil",
        summary: "Get active Prodi tampil whitelist and Koha Prodi labels",
        security: [["ApiKeyAuth" => []]],
        tags: ["Pengaturan"]
    )]
    #[OA\Parameter(name: "prodi", in: "query", description: "Cek & filter opsional untuk kode prodi tertentu (misal: L200)", required: false, schema: new OA\Schema(type: "string"))]
    #[OA\Response(response: 200, description: "Successful operation")]
    #[OA\Response(response: 401, description: "Unauthorized")]
    public function prodiTampil(Request $request): JsonResponse
    {
        try {
            $filterProdi = strtoupper(trim((string) $request->query('prodi', '')));
            $whitelistedCodes = array_values(array_map(
                fn ($c) => strtoupper(trim((string) $c)),
                M_Auv::getWhitelistedCodes()
            ));
            sort($whitelistedCodes);

            $kohaSynced = true;
            $prodis = [];
            try {
                $prodis = M_Auv::getCachedProdiList()
                    ->map(fn ($item) => [
                        'kode' => strtoupper(trim((string) $item->authorised_value)),
                        'nama' => trim((string) $item->lib),
                    ])
                    ->values()
                    ->all();
            } catch (\Throwable $e) {
                $kohaSynced = false;
                Log::warning('API Pengaturan Prodi Tampil: Koha authorised_values unavailable', ['error' => $e->getMessage()]);
            }

            $resolved = null;
            if ($filterProdi !== '') {
                $isWhitelisted = in_array($filterProdi, $whitelistedCodes, true);
                $matchedProdi = collect($prodis)->firstWhere('kode', $filterProdi);

                $resolved = [
                    'prodi'          => $filterProdi,
                    'is_whitelisted' => $isWhitelisted,
                    'nama'           => $matchedProdi['nama'] ?? null,
                ];

                $whitelistedCodes = $isWhitelisted ? [$filterProdi] : [];
                $prodis = $matchedProdi ? [$matchedProdi] : [];
            }

            $data = [
                'whitelisted_codes' => $whitelistedCodes,
                'prodis'            => $prodis,
            ];
            if ($resolved !== null) {
                $data['resolved'] = $resolved;
            }

            return response()->json([
                'status' => 'success',
                'data'   => $data,
                'meta'   => [
                    'prodi'             => $filterProdi !== '' ? $filterProdi : null,
                    'is_custom'         => is_file(M_Auv::getWhitelistStoragePath()),
                    'koha_synced'       => $kohaSynced,
                    'total_whitelisted' => count($whitelistedCodes),
                    'total_koha_prodis' => count($prodis),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('API Pengaturan Prodi Tampil Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to fetch prodi whitelist settings',
            ], 500);
        }
    }
}
