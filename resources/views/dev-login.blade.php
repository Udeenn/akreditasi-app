<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dev Login | Library Data</title>
    <link href="{{ asset('vendor/bootstrap/5.3.3/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/inter/inter.css') }}">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100" style="font-family: 'Inter', sans-serif;">
    <div class="card border-0 shadow-sm p-4" style="max-width: 400px; width: 100%; border-radius: 14px;">
        <div class="text-center mb-4">
            <img src="{{ asset('img/logo4.png') }}" alt="Logo" height="44" class="mb-2">
            <h5 class="fw-bold mb-1">Dev Login (Local Only)</h5>
            <p class="text-muted small mb-0">Bypass CAS SSO untuk pengujian lokal</p>
        </div>
        @if ($errors->any())
            <div class="alert alert-danger py-2 small">
                {{ $errors->first() }}
            </div>
        @endif
        <form method="POST" action="{{ route('dev.login') }}">
            @csrf
            <div class="mb-3">
                <label for="username" class="form-label small fw-semibold">Username CAS</label>
                <input type="text" id="username" name="username" class="form-control" value="{{ old('username', 'admin_dev') }}" required>
            </div>
            <div class="mb-4">
                <label for="role" class="form-label small fw-semibold">Role</label>
                <select id="role" name="role" class="form-select" required>
                    <option value="librarian">Librarian (Admin)</option>
                    <option value="patron">Patron (Anggota)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold">Masuk</button>
        </form>
    </div>
</body>
</html>
