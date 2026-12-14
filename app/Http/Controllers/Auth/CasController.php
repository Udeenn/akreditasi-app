<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Services\KohaService;

class CasController extends Controller
{
    /**
     * Redirect to CAS login page
     */
    public function login(Request $request)
    {
        if (Auth::check() && !$request->has('renew')) {
            return redirect()->route('dashboard');
        }

        $params = ['service' => $this->getServiceUrl()];
        if ($request->has('renew') || $request->has('force')) {
            $params['renew'] = 'true';
        }

        $casLoginUrl = $this->buildCasUrl('/login', $params);

        Log::info('CAS Login redirect', ['url' => $casLoginUrl, 'service' => $this->getServiceUrl()]);

        return redirect($casLoginUrl);
    }

    /**
     * Handle CAS callback with ticket validation
     */
    public function callback(Request $request)
    {
        $ticket = $request->get('ticket');

        if (!$ticket) {
            return redirect()->route('home')->with('error', 'Login gagal: tidak ada tiket CAS.');
        }

        Log::info('CAS callback received', ['ticket' => substr($ticket, 0, 20) . '...']);

        // Validate ticket with CAS server and get user data
        $casData = $this->validateTicket($ticket);

        if (!$casData || empty($casData['username'])) {
            return redirect()->route('home')->with('error', 'Login gagal: validasi tiket CAS gagal. Silakan coba lagi.');
        }

        Log::info('CAS user authenticated', ['username' => $casData['username']]);

        // Find or create user using the combined SSO and Koha data
        $user = $this->findOrCreateUser($casData);

        if (!$user) {
            return redirect()->route('home')->with('error', 'Akun Anda tidak ditemukan di sistem perpustakaan Koha. Hubungi pustakawan.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    /**
     * Logout and redirect to CAS logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Redirect ke CAS logout dengan service diarahkan kembali ke CAS login (dengan renew=true)
        $loginUrl = route('cas.login', ['renew' => 'true']);
        $logoutUrl = $this->buildCasUrl('/logout', [
            'service' => $loginUrl,
            'url'     => $loginUrl,
        ]);

        return redirect($logoutUrl);
    }

    /**
     * Dev-only: login as a test user (only in local environment)
     */
    public function devLogin(Request $request)
    {
        if (!app()->environment('local')) {
            abort(404);
        }

        $request->validate([
            'username' => 'required|string',
            'role' => 'required|in:patron,librarian',
        ]);

        $user = User::firstOrCreate(
            ['cas_username' => $request->username],
            [
                'name' => 'Dev ' . ucfirst($request->role) . ' (' . $request->username . ')',
                'email' => $request->username . '@dev.ums.ac.id',
                'role' => $request->role,
                'categorycode' => $request->role === 'librarian' ? 'LIBRARIAN' : 'S',
                'cardnumber' => 'DEV-' . strtoupper($request->username),
                'koha_patron_id' => rand(1000, 9999),
                'password' => bcrypt('dev-password'),
            ]
        );

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->with('login_success', true);
    }

    // ============================
    // Private helpers
    // ============================

    protected function getServiceUrl(): string
    {
        $url = config('cas.service_base_url', config('app.url'));
        
        // Cek apakah url dari .env sudah mengandung /cas/callback
        if (str_ends_with($url, '/cas/callback')) {
            return $url;
        }
        
        return rtrim($url, '/') . '/cas/callback';
    }

    protected function buildCasUrl(string $path, array $params = []): string
    {
        $host = config('cas.host');
        $port = config('cas.port');
        $context = config('cas.context');

        $scheme = ($port == 443) ? 'https' : 'http';
        $portStr = (($scheme === 'https' && $port == 443) || ($scheme === 'http' && $port == 80)) ? '' : ":{$port}";

        $url = "{$scheme}://{$host}{$portStr}{$context}{$path}";

        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        return $url;
    }

    protected function validateTicket(string $ticket): ?array
    {
        $validateUrl = $this->buildCasUrl('/serviceValidate', [
            'service' => $this->getServiceUrl(),
            'ticket' => $ticket,
        ]);

        Log::info('CAS validating ticket', ['url' => $validateUrl]);

        try {
            $response = Http::withOptions([
                'verify' => !config('cas.disable_ssl_validation'),
                'timeout' => 10,
            ])->get($validateUrl);

            Log::info('CAS validation response', [
                'status' => $response->status(),
            ]);

            if ($response->successful()) {
                $body = $response->body();
                
                $userData = [];
                
                if (preg_match('/<cas:user>(.*?)<\/cas:user>/s', $body, $matches)) {
                    $userData['username'] = trim($matches[1]);
                } else {
                    return null;
                }
                
                // Coba ambil nama dan email dari atribut CAS (format standar JASIG/Apereo/UMS)
                if (preg_match('/<cas:(?:nama|name|fullname|displayname|cn)>(.*?)<\/cas:/is', $body, $matches)) {
                    $userData['name'] = trim($matches[1]);
                }

                if (preg_match('/<cas:(?:email|mail)>(.*?)<\/cas:/is', $body, $matches)) {
                    $userData['email'] = trim($matches[1]);
                }

                return $userData;
            }
        } catch (\Exception $e) {
            Log::error('CAS validation exception', ['error' => $e->getMessage()]);
        }

        return null;
    }

    protected function findOrCreateUser(array $casData): ?User
    {
        $username = $casData['username'];
        $ssoName = $casData['name'] ?? null;
        $ssoEmail = $casData['email'] ?? null;

        // Fetch latest patron data from Koha to sync categorycode
        $patron = null;
        try {
            $kohaService = app(KohaService::class);
            // Kodes di KohaService sekarang memakai cardnumber dulu baru userid
            $patron = $kohaService->getPatronByUsername($username);
        } catch (\Exception $e) {
            Log::error("Error fetching patron from Koha", ['username' => $username, 'error' => $e->getMessage()]);
        }

        // Determine categorycode and role from Koha exactly as requested
        $categorycode = $patron['category_id'] ?? $patron['categorycode'] ?? 'S';
        
        // Memakai aturan yang kamu berikan:
        $role = (strtoupper($categorycode) === 'LIBRARIAN') ? 'librarian' : 'patron';

        $user = User::where('cas_username', $username)->first();
        $patronId = $patron['patron_id'] ?? $patron['borrowernumber'] ?? null;

        // Data prioritas: Koha -> SSO -> Default
        $kohaName = trim(($patron['firstname'] ?? '') . ' ' . ($patron['surname'] ?? ''));
        $finalName = (!empty($kohaName) ? $kohaName : ($ssoName ?: $username));
        $finalEmail = (!empty($patron['email']) ? $patron['email'] : ($ssoEmail ?: null));

        if ($user) {
            // Tolak user lama yang pernah dibuat tanpa verifikasi patron Koha (koha_patron_id NULL)
            if ($patron === null && empty($user->koha_patron_id)) {
                Log::warning("CAS login denied for unverified non-Koha user: {$username}");
                return null;
            }

            // Jangan downgrade role/categorycode/nama jika akun memang sudah terhubung koha_patron_id (mis. akun dinas)
            $updateData = [
                'name'  => ($patron !== null || !empty($ssoName)) ? $finalName : ($user->name ?: $finalName),
                'email' => $finalEmail ?? $user->email,
            ];

            if ($patron !== null) {
                $updateData['role'] = $role;
                $updateData['categorycode'] = $categorycode;
                $updateData['koha_patron_id'] = $patronId ?? $user->koha_patron_id;
                $updateData['cardnumber'] = $patron['cardnumber'] ?? $user->cardnumber;
            }

            $user->update($updateData);

            Log::info("User synced from Koha and SSO", [
                'username' => $username,
                'role' => $user->role,
                'categorycode' => $user->categorycode,
                'koha_synced' => $patron !== null,
            ]);
            return $user;
        }

        // Hanya izinkan pembuatan user baru jika terdaftar di Koha
        if ($patron) {
            return User::create([
                'cas_username'   => $username,
                'koha_patron_id' => $patronId,
                'name'           => $finalName,
                'email'          => $finalEmail,
                'categorycode'   => $categorycode,
                'role'           => $role,
                'cardnumber'     => $patron['cardnumber'] ?? null,
                'password'       => bcrypt(str()->random(32)),
            ]);
        }

        Log::warning("CAS user {$username} not found in Koha, login denied");
        return null;
    }
}
