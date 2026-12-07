<nav class="navbar navbar-expand-lg navbar-dark bg-dark px-4">
    <a class="navbar-brand d-flex align-items-center" href="{{ route('dashboard') }}">
        <img src="{{ asset('img/logo.png') }}" alt="Logo" style="height: 40px;" class="me-2">
        <span>Dashboard</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
        <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNavbar">
        <ul class="navbar-nav ms-auto">
            {{-- Data SDM --}}
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="sdmDropdown" role="button"
                    data-bs-toggle="dropdown">
                    <x-icon name="users" class="me-1" /> Data SDM
                </a>
                <ul class="dropdown-menu dropdown-menu-dark">
                    <li><a class="dropdown-item" href="{{ route('staff.index') }}"><x-icon name="id-card" class="me-2" />Master Data Staff</a></li>
                    <li><a class="dropdown-item" href="{{ route('ijazah.index') }}"><x-icon name="graduation-cap" class="me-2" />Data Ijazah</a></li>
                    <li><a class="dropdown-item" href="{{ route('transkrip.index') }}"><x-icon name="file-alt" class="me-2" />Data Transkrip</a></li>
                    <li><a class="dropdown-item" href="{{ route('pelatihan.index') }}"><x-icon name="chalkboard-teacher" class="me-2" />Data Pelatihan</a></li>
                    <li><a class="dropdown-item" href="{{ route('skp.index') }}"><x-icon name="tasks" class="me-2" />Data SKP</a></li>
                    <li><a class="dropdown-item" href="{{ route('sertifikasi.index') }}"><x-icon name="certificate" class="me-2" />Data Sertifikasi</a></li>
                    <li><a class="dropdown-item" href="{{ route('mou.index') }}"><x-icon name="handshake" class="me-2" />Data MoU</a></li>
                </ul>
            </li>

            {{-- Daftar Koleksi --}}
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="koleksiDropdown" role="button"
                    data-bs-toggle="dropdown">
                    <x-icon name="book" class="me-1" /> Daftar Koleksi
                </a>
                <ul class="dropdown-menu dropdown-menu-dark">
                    <li class="dropdown-header">Statistik Koleksi</li>
                    <li><a class="dropdown-item" href="{{ route('koleksi.prodi') }}"><x-icon name="chart-pie" class="me-2" />Per Prodi</a></li>
                    <li>
                        <hr class="dropdown-divider">
                    </li>
                    <li class="dropdown-header">Jenis Koleksi</li>
                    <li><a class="dropdown-item" href="{{ route('koleksi.jurnal') }}"><x-icon name="journal-whills" class="me-2" />Journal</a></li>
                    <li><a class="dropdown-item" href="{{ route('koleksi.ebook') }}"><x-icon name="tablet-alt" class="me-2" />E-Book</a></li>
                    <li><a class="dropdown-item" href="{{ route('koleksi.textbook') }}"><x-icon name="book" class="me-2" />Text Book</a></li>
                    <li><a class="dropdown-item" href="{{ route('koleksi.prosiding') }}"><x-icon name="newspaper" class="me-2" />Prosiding</a></li>
                    <li><a class="dropdown-item" href="{{ route('koleksi.periodikal') }}"><x-icon name="calendar-week" class="me-2" />Periodical</a></li>
                    <li><a class="dropdown-item" href="{{ route('koleksi.referensi') }}"><x-icon name="book-open" class="me-2" />References</a></li>
                </ul>
            </li>

            {{-- Kunjungan --}}
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="kunjunganDropdown" role="button"
                    data-bs-toggle="dropdown">
                    <x-icon name="users" class="me-1" /> Data Kunjungan
                </a>
                <ul class="dropdown-menu dropdown-menu-dark">
                    <li><a class="dropdown-item" href="{{ route('kunjungan.prodi') }}"><x-icon name="table" class="me-2" />Per Prodi</a></li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
