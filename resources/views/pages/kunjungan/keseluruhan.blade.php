@extends('layouts.app')

@section('title', 'Statistik Kunjungan Perpustakaan')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    {{-- Shared styles loaded from unified-components.css --}}
@endpush

@section('content')
    <div class="container-fluid px-4 pt-2 pb-4">

        <x-breadcrumb title="Statistik Kunjungan Perpustakaan" icon="fas fa-clipboard-list">
            <x-slot name="subtitle">
                Rekapitulasi aktivitas kunjungan anggota di semua titik layanan.
            </x-slot>
        </x-breadcrumb>

        {{-- 2. FILTER SECTION --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="card unified-card border-0 shadow-sm filter-card mb-4">
                    <div class="card-header border-bottom-0 pt-4 pb-0 px-4">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-filter text-primary me-2"></i> Filter Data</h5>
                    </div>
                    <div class="card-body px-4 pb-4 pt-3">
                        <form method="GET" action="{{ route('kunjungan.keseluruhan') }}"
                            class="d-flex flex-wrap flex-xl-nowrap align-items-end gap-2">
                            {{-- Tipe Filter --}}
                            <div style="min-width: 120px; flex: 1 1 120px;">
                                <label for="filter_type" class="form-label small text-muted text-uppercase mb-1">Mode Tampilan</label>
                                <select name="filter_type" id="filter_type" class="form-select">
                                    <option value="yearly" {{ $filterType == 'yearly' ? 'selected' : '' }}>Bulanan
                                    </option>
                                    <option value="date_range" {{ $filterType == 'date_range' ? 'selected' : '' }}>Harian</option>
                                </select>
                            </div>

                            {{-- Filter Tahunan --}}
                            <div class="filter-input" id="yearlyFilter" style="min-width: 200px; flex: 2 1 200px; display: none;">
                                <label class="form-label small text-muted text-uppercase mb-1">Rentang Tahun</label>
                                <div class="input-group">
                                    <select name="start_year" class="form-select">
                                        @for ($y = date('Y'); $y >= date('Y') - 10; $y--)
                                            <option value="{{ $y }}" {{ $startYear == $y ? 'selected' : '' }}>
                                                {{ $y }}</option>
                                        @endfor
                                    </select>
                                    <span class="input-group-text text-muted">s/d</span>
                                    <select name="end_year" class="form-select">
                                        @for ($y = date('Y'); $y >= date('Y') - 10; $y--)
                                            <option value="{{ $y }}" {{ $endYear == $y ? 'selected' : '' }}>
                                                {{ $y }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>

                            {{-- Filter Harian --}}
                            <div class="filter-input" id="date_rangeFilter" style="min-width: 270px; flex: 2 1 270px; display: none;">
                                <label class="form-label small text-muted text-uppercase mb-1">Rentang Tanggal</label>
                                <div class="input-group">
                                    <input type="date" name="start_date" class="form-control"
                                        value="{{ $startDate }}">
                                    <span class="input-group-text text-muted">s/d</span>
                                    <input type="date" name="end_date" class="form-control"
                                        value="{{ $endDate }}">
                                </div>
                            </div>

                            {{-- Filter Lokasi --}}
                            <div style="min-width: 170px; flex: 1.5 1 170px;">
                                <label for="lokasi" class="form-label small text-muted text-uppercase mb-1">Lokasi</label>
                                <select name="lokasi" id="lokasi" class="form-select">
                                    <option value="">Semua Lokasi</option>
                                    @foreach ($lokasiMapping as $lokasi)
                                        <option value="{{ $lokasi }}"
                                            {{ $selectedLokasi == $lokasi ? 'selected' : '' }}>{{ $lokasi }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div style="flex: 0 0 auto;">
                                <button type="submit" class="btn btn-primary px-4 shadow-sm text-nowrap">
                                    <i class="fas fa-search me-1"></i> Tampilkan
                                </button>
                            </div>
                        </form>
                        
                        <form id="pdfExportForm" method="POST" action="{{ route('kunjungan.keseluruhan.export_pdf') }}" style="display:none;">
                            @csrf
                            <input type="hidden" name="filter_type" value="{{ $filterType ?? 'yearly' }}">
                            <input type="hidden" name="start_year" value="{{ $startYear ?? '' }}">
                            <input type="hidden" name="end_year" value="{{ $endYear ?? '' }}">
                            <input type="hidden" name="start_date" value="{{ $startDate ?? '' }}">
                            <input type="hidden" name="end_date" value="{{ $endDate ?? '' }}">
                            <input type="hidden" name="lokasi" value="{{ $selectedLokasi ?? '' }}">
                            <input type="hidden" name="chart_image_base64" id="chart_image_base64">
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @if (request()->has('filter_type'))
            @if (!$dataHasil->isEmpty())

                {{-- 3. STATISTIK CARDS --}}
                <div class="row g-4 mb-4">
                    {{-- Card Total --}}
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100 hover-lift">
                            <div class="card-body p-4 d-flex align-items-center">
                                <div class="icon-box bg-primary-soft me-3 rounded-circle"
                                    style="width: 60px; height: 60px;">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted text-uppercase small fw-bold mb-1">Total Kunjungan</h6>
                                    <h2 class="fw-bold mb-0">{{ number_format($totalKunjungan) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Card Rerata --}}
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100 hover-lift">
                            <div class="card-body p-4 d-flex align-items-center">
                                <div class="icon-box bg-success-soft me-3 rounded-circle"
                                    style="width: 60px; height: 60px;">
                                    <i class="fas fa-chart-line fa-2x"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted text-uppercase small fw-bold mb-1">Rerata /
                                        {{ $filterType == 'yearly' ? 'Bulan' : 'Hari' }}</h6>
                                    <h2 class="fw-bold mb-0">{{ number_format($rerataKunjungan, 1) }}</h2>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Card Top Lokasi --}}
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header pt-3 pb-2 border-0">
                                <h6 class="fw-bold small text-uppercase mb-0">
                                    <i class="fas fa-map-marker-alt me-1 text-danger"></i> Lokasi
                                </h6>
                            </div>
                            <div class="card-body pt-0">
                                <div class="d-flex flex-column gap-3 mt-2">
                                    @forelse ($topLokasi as $lokasi => $jumlah)
                                        @php
                                            $iconColor = $loop->first
                                                ? '#FFD700'
                                                : ($loop->iteration == 2
                                                    ? '#C0C0C0'
                                                    : '#CD7F32');
                                        @endphp
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-muted small fw-medium">
                                                @if ($loop->iteration <= 3)
                                                    <i class="fas fa-crown me-2" style="color: {{ $iconColor }}"></i>
                                                @else
                                                    <span class="me-4"></span>
                                                @endif
                                                {{ \Illuminate\Support\Str::limit($lokasiMapping[$lokasi] ?? $lokasi, 25) }}
                                            </span>
                                            <span
                                                class="badge border l text-body fw-normal px-3">{{ number_format($jumlah) }}</span>
                                        </div>
                                    @empty
                                        <span class="text-muted fst-italic small">Data lokasi tidak tersedia</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 4. GRAFIK SECTION --}}
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header border-0 pt-4 px-4">
                                <h5 class="fw-bold mb-0">Tren Kunjungan</h5>
                            </div>
                            <div class="card-body px-4 pb-4">
                                <div style="height: 350px; width: 100%;">
                                    <div id="kunjunganChart" style="min-height: 350px; width: 100%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 5. TABEL DATA SECTION --}}
                <div class="row mb-5">
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center bg-white border-bottom">
                                <h6 class="fw-bold m-0 text-primary">
                                    <i class="fas fa-table me-2"></i>Rincian Data
                                </h6>
                                <div>
                                    <button type="button" id="exportPdfBtn" class="btn btn-danger  fw-bold shadow-sm px-3 me-2"><i class="fas fa-file-pdf me-2"></i> Cetak PDF</button>
                                    <button id="exportCsvBtn" class="btn btn-success  fw-bold shadow-sm px-3"><i class="fas fa-file-csv me-2"></i> Export CSV
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <!-- Custom Control Bar -->
                                <div class="p-4 border-bottom">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <!-- Length Change -->
                                        <div class="d-flex align-items-center">
                                            <label class="me-2 text-muted text-uppercase small">Tampilkan</label>
                                            <select id="lengthMenu" class="form-select shadow-sm border-secondary-subtle" style="width: 80px; border-radius: 6px;">
                                                <option value="10">10</option>
                                                <option value="25">25</option>
                                                <option value="50">50</option>
                                                <option value="100">100</option>
                                                <option value="-1">Semua</option>
                                            </select>
                                            <label class="ms-2 text-muted text-uppercase small">Entri</label>
                                        </div>

                                        <!-- Search -->
                                        <div class="input-group" style="width: 300px;">
                                            <span class="input-group-text border-end-0 border-secondary-subtle"><i class="fas fa-search text-muted"></i></span>
                                            <input type="text" id="searchInput" class="form-control border-start-0 ps-0 border-secondary-subtle shadow-sm" placeholder="Cari data...">
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <!-- Table starts here -->
                                    <table id="myTable" class="table table-hover align-middle mb-0 unified-table">
                                        <thead class="">
                                            <tr>
                                                <th class="py-3 px-4 border-bottom-0" width="5%">No</th>
                                                <th class="py-3 px-4 border-bottom-0">
                                                    {{ $filterType == 'yearly' ? 'Bulan' : 'Tanggal' }}</th>
                                                <th class="py-3 px-4 border-bottom-0 text-center">Jumlah</th>
                                                <th class="py-3 px-4 border-bottom-0" width="40%">Visualisasi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php($max = $maxKunjungan > 0 ? $maxKunjungan : 1)
                                            @forelse ($dataHasil as $rekap)
                                                @php($persentase = ($rekap->jumlah / $max) * 100)
                                                <tr>
                                                    <td class="px-4 text-center text-muted fw-bold">
                                                        {{ $loop->iteration }}</td>
                                                    <td class="px-4 fw-medium text-body">
                                                        @if ($filterType == 'yearly')
                                                            {{ \Carbon\Carbon::parse($rekap->periode)->locale('id')->isoFormat('MMMM YYYY') }}
                                                        @else
                                                            {{ \Carbon\Carbon::parse($rekap->periode)->locale('id')->isoFormat('dddd, D MMMM YYYY') }}
                                                        @endif
                                                    </td>
                                                    <td class="px-4 text-center">
                                                        <span
                                                            class="badge bg-primary-soft text-primary px-3 py-2 l">{{ number_format($rekap->jumlah) }}</span>
                                                    </td>
                                                    <td class="px-4">
                                                        <div class="d-flex align-items-center">
                                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                                <div class="progress-bar bg-primary" role="progressbar"
                                                                    style="width: {{ $persentase }}%;"
                                                                    aria-valuenow="{{ $persentase }}" aria-valuemin="0"
                                                                    aria-valuemax="100">
                                                                </div>
                                                            </div>
                                                            <span class="ms-2 small text-muted fw-bold"
                                                                style="width: 40px; text-align: right;">{{ round($persentase) }}%</span>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="text-center py-5">
                                                        <img src="https://cdn-icons-png.flaticon.com/512/7486/7486744.png"
                                                            width="80" class="mb-3 opacity-50" alt="No Data">
                                                        <p class="text-muted mb-0">Tidak ada data kunjungan yang cocok.</p>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                        @if (!$dataHasil->isEmpty())
                                            <tfoot class="">
                                                <tr>
                                                    <td colspan="2" class="px-4 py-3 fw-bold text-end text-body">Total
                                                        Keseluruhan</td>
                                                    <td class="px-4 py-3 fw-bold text-center text-primary fs-5">
                                                        {{ number_format($dataHasil->sum('jumlah')) }}</td>
                                                    <td></td>
                                                </tr>
                                            </tfoot>
                                        @endif
                                    </table>
                                </div>
                            </div>
                            <!-- Pagination handled by DataTables -->
                        </div>
                    </div>
                </div>
            @else
                {{-- EMPTY STATE --}}
                <div class="row justify-content-center mt-5">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm text-center p-5 rounded-4">
                            <div class="card-body">
                                <div class="bg-secondary bg-opacity-10 rounded-circle d-inline-flex p-4 mb-3">
                                    <i class="fas fa-search fa-3x text-muted"></i>
                                </div>
                                <h5 class="fw-bold text-body">Data Tidak Ditemukan</h5>
                                <p class="text-muted mb-0">Coba sesuaikan filter tanggal atau lokasi Anda.</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        @else
            {{-- INITIAL STATE --}}
            <div class="row justify-content-center mt-5">
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm text-center p-5 rounded-4">
                        <div class="card-body">
                            <div class="bg-primary bg-opacity-10 rounded-circle d-inline-flex p-4 mb-3">
                                <i class="fas fa-chart-bar fa-3x text-primary"></i>
                            </div>
                            <h4 class="fw-bold text-body">Mulai Analisis Data</h4>
                            <p class="text-muted mb-0">Silakan pilih parameter filter di atas lalu klik tombol
                                <strong>"Tampilkan"</strong>.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <!-- jQuery & DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Moment.js & ApexCharts -->
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.1/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <script>
        $(document).ready(function() {
            // --- DATATABLES INIT ---
            if ($('#myTable').length) {
                var table = $('#myTable').DataTable({
                    "language": {
                        "url": "//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json",
                        "thousands": ".",
                        "decimal": ","
                    },
                    "paging": true,
                    "lengthChange": true,
                    "searching": true,
                    "ordering": true,
                    "info": true,
                    "autoWidth": false,
                    "responsive": true,
                "dom": 'rt<"d-flex justify-content-between align-items-center px-4 py-3"ip>', 
                "columnDefs": [{
                    "searchable": false,
                    "orderable": false,
                    "targets": 0
                }, {
                    "searchable": false,
                    "orderable": false,
                    "targets": 3
                }],
                "order": [], 
            });

            $('#searchInput').on('keyup', function() {
                table.search(this.value).draw();
            });

            $('#lengthMenu').on('change', function() {
                table.page.len(this.value).draw();
            });
        }

            // --- FILTER LOGIC ---
            const filterTypeSelect = document.getElementById('filter_type');
            const filterInputs = document.querySelectorAll('.filter-input');

            function handleFilterChange() {
                filterInputs.forEach(div => div.style.display = 'none');
                filterInputs.forEach(div => div.querySelectorAll('input, select').forEach(input => input.disabled = true));
                
                if(filterTypeSelect) {
                    const selectedFilterId = filterTypeSelect.value + 'Filter';
                    const activeFilterDiv = document.getElementById(selectedFilterId);
                    if (activeFilterDiv) {
                        activeFilterDiv.style.display = 'block';
                        activeFilterDiv.querySelectorAll('input, select').forEach(input => input.disabled = false);
                    }
                }
            }
            if (filterTypeSelect) {
                filterTypeSelect.addEventListener('change', handleFilterChange);
                handleFilterChange();
            }

            // --- CSV EXPORT LOGIC ---
            const exportCsvButton = document.getElementById('exportCsvBtn');
            if (exportCsvButton) {
                exportCsvButton.addEventListener('click', function() {
                    this.disabled = true;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengekspor...';
                    const currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.set('export', 'csv');
                    window.location.href = currentUrl.toString();

                    setTimeout(() => {
                        this.disabled = false;
                        this.innerHTML = '<i class="fas fa-file-csv me-2"></i>Export CSV';
                    }, 3000);
                });
            }

              // --- CHART LOGIC ---
              const chartData = @json($chartData ?? []);
              const filterType = '{{ $filterType }}';
              if (Object.keys(chartData).length > 0) {
                  const labels = Object.keys(chartData).map(periode => {
                      return filterType === 'yearly'
                          ? moment(periode, 'YYYY-MM').format('MMMM YYYY')
                          : moment(periode).format('D MMM YYYY');
                  });
                  const data = Object.values(chartData);

                  var options = {
                      series: [{
                          name: 'Total Kunjungan',
                          data: data
                      }],
                      chart: {
                          height: 350,
                          type: 'area',
                          fontFamily: 'Inter, Helvetica, Arial, sans-serif',
                          toolbar: { show: false },
                          zoom: { enabled: false },
                          selection: { enabled: false },
                          animations: {
                              enabled: true,
                              easing: 'easeinout',
                              speed: 800
                          }
                      },
                      colors: ['#0d6efd'],
                      dataLabels: { enabled: false },
                      stroke: {
                          curve: 'smooth',
                          width: 3
                      },
                      fill: {
                          type: 'gradient',
                          gradient: {
                              shadeIntensity: 1,
                              opacityFrom: 0.4,
                              opacityTo: 0.05,
                              stops: [0, 90, 100]
                          }
                      },
                      xaxis: {
                          categories: labels,
                          tooltip: { enabled: false },
                          labels: { style: { colors: '#6c757d', fontSize: '11px' } },
                          axisBorder: { show: false },
                          axisTicks: { show: false }
                      },
                      yaxis: {
                          labels: { 
                              style: { colors: '#6c757d', fontSize: '11px' },
                              formatter: function (val) { return Math.round(val); }
                          }
                      },
                      grid: {
                          borderColor: '#f0f2f5',
                          strokeDashArray: 4,
                          yaxis: { lines: { show: true } }
                      },
                      tooltip: {
                          theme: 'dark',
                          y: {
                              formatter: function (val) {
                                  return val + " Kunjungan";
                              }
                          }
                      }
                  };

                  window.kunjunganChartInstance = new ApexCharts(document.querySelector("#kunjunganChart"), options);
                  window.kunjunganChartInstance.render();
              }
              // --- EXPORT PDF LOGIC ---
              const exportPdfBtn = document.getElementById('exportPdfBtn');
              const pdfExportForm = document.getElementById('pdfExportForm');
              const chartImageInput = document.getElementById('chart_image_base64');
              
              if (exportPdfBtn) {
                  exportPdfBtn.addEventListener('click', async function() {
                      if (typeof window.kunjunganChartInstance !== 'undefined' && window.kunjunganChartInstance) {
                          const uri = await window.kunjunganChartInstance.dataURI();
                          chartImageInput.value = uri.imgURI;
                      }
                      pdfExportForm.submit();
                  });
              }
        });
    </script>
@endpush
