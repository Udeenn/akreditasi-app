<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KohaService
{
    protected string $baseUrl;
    protected string $clientId;
    protected string $clientSecret;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('koha.base_url'), '/');
        $this->clientId = config('koha.client_id');
        $this->clientSecret = config('koha.client_secret');
    }

    /**
     * Get OAuth2 access token (cached for its lifetime)
     */
    protected function getAccessToken(): ?string
    {
        if (empty($this->clientId) || empty($this->clientSecret)) {
            return null;
        }

        return Cache::remember('koha_oauth_token', 3500, function () {
            // Koha OAuth2 token endpoint — base URL without /api/v1
            $tokenUrl = preg_replace('#/api/v1$#', '', $this->baseUrl) . '/api/v1/oauth/token';

            Log::info('Koha: Requesting OAuth2 token', ['url' => $tokenUrl]);

            $response = Http::withOptions(['verify' => !config('koha.disable_ssl_validation', false), 'timeout' => 10])
                ->asForm()
                ->post($tokenUrl, [
                    'grant_type'    => 'client_credentials',
                    'client_id'     => $this->clientId,
                    'client_secret' => $this->clientSecret,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Koha: OAuth2 token obtained', ['expires_in' => $data['expires_in'] ?? 'unknown']);
                return $data['access_token'] ?? null;
            }

            Log::error('Koha: OAuth2 token request failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return null;
        });
    }

    /**
     * Create an authenticated HTTP client
     */
    public function client()
    {
        $http = Http::baseUrl($this->baseUrl)
            ->withOptions(['verify' => !config('koha.disable_ssl_validation', false), 'timeout' => 15])
            ->acceptJson();

        // Try OAuth2 first
        $token = $this->getAccessToken();
        if ($token) {
            return $http->withToken($token);
        }

        $user = config('koha.api_user');
        $pass = config('koha.api_password');
        
        if ($user && $pass) {
            Log::info('Koha: Using Basic Auth fallback');
            return $http->withBasicAuth($user, $pass);
        }

        Log::warning('Koha: No authentication configured');
        return $http;
    }

    /**
     * Get patron by CAS username (userid in Koha)
     */
    public function getPatronByUsername(string $username): ?array
    {
        $cacheKey = "koha_patron_{$username}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        $patron = null;
        try {
            // Prioritas utama: cari berdasarkan cardnumber via API
            $response = $this->client()->get('/patrons', [
                'cardnumber' => $username,
            ]);

            if ($response->successful()) {
                $patrons = $response->json();
                if (!empty($patrons)) {
                    $patron = $patrons[0];
                }
            }

            // Fallback: coba cari berdasarkan userid via API
            if ($patron === null) {
                $response2 = $this->client()->get('/patrons', [
                    'userid' => $username,
                ]);

                if ($response2->successful()) {
                    $patrons = $response2->json();
                    if (!empty($patrons)) {
                        $patron = $patrons[0];
                    }
                }
            }

            // Fallback terakhir: Ambil langsung dari Database (mysql2) jika API Koha gagal/kosong
            if ($patron === null) {
                $patronDb = \Illuminate\Support\Facades\DB::connection('mysql2')->table('borrowers')
                    ->where('cardnumber', $username)
                    ->orWhere('userid', $username)
                    ->first();

                if ($patronDb) {
                    Log::info('Koha: getPatronByUsername fetched from DB fallback', ['username' => $username]);
                    $patron = (array) $patronDb;
                } else {
                    Log::warning('Koha: getPatronByUsername failed (not found by userid or cardnumber, and not via DB)', [
                        'username' => $username,
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Koha: getPatronByUsername exception', ['error' => $e->getMessage()]);
        }

        if ($patron !== null) {
            $patron['patron_id'] = $patron['patron_id'] ?? $patron['borrowernumber'] ?? null;
            $patron['category_id'] = $patron['category_id'] ?? $patron['categorycode'] ?? null;
            Cache::put($cacheKey, $patron, 3600);
        }

        return $patron;
    }

    /**
     * Search bibliographic records
     */
    public function searchBiblios(string $query, int $page = 1, int $perPage = 20): array
    {
        $cacheKey = "koha_search_" . md5("{$query}_{$page}_{$perPage}");
        
        // Cache search results for 15 minutes
        return Cache::remember($cacheKey, 900, function () use ($query, $page, $perPage) {
            try {
                // Split query into words for order-independent search
                // e.g. "tere liye" should match "LIYE, Tere" (author format in Koha)
                $words = array_filter(explode(' ', trim($query)));

                if (count($words) > 1) {
                    // Build per-word conditions for each field
                    $titleConditions = [];
                    $authorConditions = [];
                    foreach ($words as $word) {
                        $titleConditions[]  = ['title'  => ['like' => "%{$word}%"]];
                        $authorConditions[] = ['author' => ['like' => "%{$word}%"]];
                    }

                    // Match ALL words in title OR ALL words in author
                    $searchFilter = json_encode([
                        '-or' => [
                            ['-and' => $titleConditions],
                            ['-and' => $authorConditions],
                        ]
                    ]);
                } else {
                    // Single word: simple search in title or author
                    $searchFilter = json_encode([
                        '-or' => [
                            ['title'  => ['like' => "%{$query}%"]],
                            ['author' => ['like' => "%{$query}%"]],
                        ]
                    ]);
                }

                $response = $this->client()->get('/biblios', [
                    'q'         => $searchFilter,
                    '_page'     => $page,
                    '_per_page' => $perPage,
                ]);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::warning('Koha: searchBiblios failed', [
                    'query'  => $query,
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
            } catch (\Exception $e) {
                Log::error('Koha: searchBiblios exception', ['error' => $e->getMessage()]);
            }

            return [];
        });
    }

    /**
     * Get latest bibliographic records sorted by acquisition date (newest first).
     * Filters out records that do not have any physical items.
     */
    public function getLatestBiblios(int $targetCount = 20): array
    {
        $cacheKey = "koha_latest_with_items_{$targetCount}";

        // Cache for 10 minutes to balance performance and freshness
        return Cache::remember($cacheKey, 600, function () use ($targetCount) {
            try {
                $validBiblios = [];
                $page = 1;
                $perPage = 50; // Fetch an initial batch larger than target to account for itemless biblios

                // Keep fetching pages until we have the desired number of valid books
                while (count($validBiblios) < $targetCount) {
                    $response = $this->client()->get('/biblios', [
                        '_order_by' => '-biblio_id',
                        '_per_page' => $perPage,
                        '_page'     => $page,
                    ]);

                    if (!$response->successful()) {
                        Log::warning('Koha: getLatestBiblios failed in batch', [
                            'status' => $response->status(),
                            'body'   => $response->body(),
                        ]);
                        break; // Stop trying if API fails
                    }

                    $batch = $response->json();
                    
                    if (empty($batch)) {
                        break; // No more books to fetch at all
                    }

                    // For each biblio in the batch, check if it has items
                    foreach ($batch as $biblio) {
                        try {
                            $itemsResponse = $this->client()->get("/biblios/{$biblio['biblio_id']}/items");
                            
                            if ($itemsResponse->successful()) {
                                $items = $itemsResponse->json();
                                if (is_array($items) && count($items) > 0) {
                                    $hasAvailableItem = false;
                                    foreach ($items as $i) {
                                        $withdrawn = (int) ($i['withdrawn'] ?? 0);
                                        $lost = (int) ($i['lost_status'] ?? 0);
                                        $nfl = ((int) ($i['not_for_loan_status'] ?? 0) > 0) || ((int) ($i['effective_not_for_loan_status'] ?? 0) > 0) || ((int) ($i['notforloan'] ?? 0) > 0);
                                        $homeLib = $i['home_library_id'] ?? '';
                                        
                                        if ($withdrawn === 0 && $lost === 0 && !$nfl && $homeLib === 'PUSAT') {
                                            $hasAvailableItem = true;
                                            break;
                                        }
                                    }

                                    if ($hasAvailableItem) {
                                        $validBiblios[] = $biblio;
                                        
                                        // Stop if we reached the requested count mid-batch
                                        if (count($validBiblios) >= $targetCount) {
                                            break;
                                        }
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            Log::warning("Koha: failed checking items for biblio {$biblio['biblio_id']}", ['err' => $e->getMessage()]);
                            continue;
                        }
                    }
                    
                    $page++;
                    
                    // Failsafe: Don't check more than 5 pages (max 250 records) to avoid API rate limits/timeouts
                    if ($page > 5) {
                        break;
                    }
                }

                return $validBiblios;
            } catch (\Exception $e) {
                Log::error('Koha: getLatestBiblios exception', ['error' => $e->getMessage()]);
            }

            return [];
        });
    }

    /**
     * Get items for a specific biblio
     */
    public function getBiblioItems(int $biblioId): array
    {
        try {
            $response = $this->client()->get("/biblios/{$biblioId}/items");

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::error('Koha: getBiblioItems exception', ['error' => $e->getMessage()]);
        }

        return [];
    }

    /**
     * Get a single biblio record
     */
    public function getBiblio(int $biblioId): ?array
    {
        $cacheKey = "koha_biblio_{$biblioId}";
        
        // Cache individual book data for 60 minutes
        return Cache::remember($cacheKey, 3600, function () use ($biblioId) {
            try {
                $response = $this->client()->get("/biblios/{$biblioId}");

                if ($response->successful()) {
                    return $response->json();
                }
            } catch (\Exception $e) {
                Log::error('Koha: getBiblio exception', ['error' => $e->getMessage()]);
            }

            return null;
        });
    }

    /**
     * Check if the service is configured and reachable
     */
    public function isConfigured(): bool
    {
        return !empty($this->clientId) && !empty($this->clientSecret);
    }
}
