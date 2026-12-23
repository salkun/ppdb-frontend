@extends('admin.layout')

@section('title', 'Daftar Ulang')
@section('header_title', 'Daftar Ulang Siswa Lulus')

@section('content')
{{-- Ringkasan --}}
<div class="row g-2 g-md-3 mb-4">
    @foreach(['Dinyatakan lulus' => $stats['passed'], 'Sudah registrasi' => $stats['registered'], 'Berkas lengkap' => $stats['complete'], 'Berkas kurang' => $stats['incomplete']] as $label => $value)
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 p-3">
                <div class="text-muted small">{{ $label }}</div>
                <div class="fs-4 fw-bold text-dark">{{ $value }}</div>
            </div>
        </div>
    @endforeach
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item" role="presentation">
        <button type="button" class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabChecklist" role="tab" aria-controls="tabChecklist" aria-selected="true">Ceklis</button>
    </li>
    <li class="nav-item" role="presentation">
        <button type="button" class="nav-link fw-semibold" id="chartsTab" data-bs-toggle="tab" data-bs-target="#tabCharts" role="tab" aria-controls="tabCharts" aria-selected="false">Grafik</button>
    </li>
</ul>

<div class="tab-content">
<div class="tab-pane active" id="tabChecklist" role="tabpanel">
{{-- Filter --}}
<form method="GET" action="{{ route('admin.ppdb.reregistration') }}" class="card border-0 shadow-sm rounded-3 p-3 mb-3">
    <div class="row g-2">
        <div class="col-12 col-xl">
            <input type="search" class="form-control" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama, NIK, atau asal sekolah" aria-label="Cari siswa">
        </div>
        @foreach(['major' => ['Semua jurusan', $majors], 'status' => ['Semua status', $statuses], 'missing' => ['Semua berkas', array_map(fn ($label) => 'Belum ' . $label, $documents)]] as $name => [$all, $options])
            <div class="col-6 col-md-auto" style="min-width:185px;">
                <select class="form-select" name="{{ $name }}" aria-label="{{ $all }}">
                    <option value="">{{ $all }}</option>
                    @foreach($options as $key => $label)
                        <option value="{{ $key }}" @selected($filters[$name] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="col-6 col-md-auto"><button class="btn btn-primary w-100 fw-semibold">Filter</button></div>
    </div>
</form>

<form method="POST" action="{{ route('admin.ppdb.reregistration.save') }}" id="checklistForm">
    @csrf @method('PUT')

    @forelse($students as $student)
        @php
            $registration = $student['registration'];
            $id = $registration->id;
            $checks = $student['checks'];
            $files = ppdb_get_student_documents($registration)['items'];
            $badge = ['belum' => 'bg-secondary-subtle text-secondary-emphasis', 'kurang' => 'bg-warning-subtle text-warning-emphasis', 'lengkap' => 'bg-success-subtle text-success-emphasis'][$student['status']];
        @endphp
        <div class="card border-0 shadow-sm rounded-3 p-3 mb-2">
            <input type="hidden" name="items[{{ $id }}][was]" value="{{ implode(',', array_keys($checks)) }}">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <a href="{{ route('admin.ppdb.show', $id) }}" class="fw-bold text-dark text-decoration-none">{{ $student['name'] }}</a>
                    <div class="small text-muted">NIK {{ $student['nik'] ?: '-' }} · {{ $student['school'] ?? 'Sekolah belum diisi' }} · <strong>{{ $majors[$student['major']] ?? '-' }}</strong></div>
                </div>
                <span class="badge {{ $badge }}">{{ $statuses[$student['status']] }}@if($student['status'] === 'kurang') ({{ \App\Support\Reregistration::documentCount($checks) }}/{{ count($documents) }})@endif</span>
            </div>

            <label class="form-check mb-2" @isset($checks['registrasi']) title="Dicentang {{ $checks['registrasi']['by'] }}, {{ $checks['registrasi']['at'] }}" @endisset>
                <input type="checkbox" class="form-check-input" name="items[{{ $id }}][checks][registrasi]" value="1" @checked(isset($checks['registrasi']))>
                <span class="form-check-label fw-semibold">Sudah registrasi</span>
            </label>

            <div class="row g-2 border-top pt-2">
                @foreach($documents as $key => $label)
                    <div class="col-6 col-md-3 col-xl">
                        <label class="form-check mb-0" @isset($checks[$key]) title="Dicentang {{ $checks[$key]['by'] }}, {{ $checks[$key]['at'] }}" @endisset>
                            <input type="checkbox" class="form-check-input" name="items[{{ $id }}][checks][{{ $key }}]" value="1" @checked(isset($checks[$key]))>
                            <span class="form-check-label small">{{ $label }}</span>
                        </label>
                        @if($files[$key]['physically_exists'] ?? false)
                            <a href="{{ $files[$key]['url'] }}" target="_blank" class="small ms-4" aria-label="Lihat {{ $label }} {{ $student['name'] }}">lihat</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-3 p-4 text-center text-muted">Belum ada siswa lulus yang cocok.</div>
    @endforelse

    @if($students->isNotEmpty())
        <div class="position-sticky bottom-0 py-2 d-grid d-md-flex justify-content-md-end" style="background:#f8fafc;">
            <button class="btn btn-primary fw-semibold">Simpan ceklis</button>
        </div>
    @endif
</form>

<div class="mt-3">{{ $students->links('pagination::bootstrap-5') }}</div>
</div>

<div class="tab-pane" id="tabCharts" role="tabpanel">
{{-- Grafik --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <h2 class="fw-bold text-dark fs-6 mb-0">Grafik siswa lulus</h2>
    <select class="form-select form-select-sm w-auto" id="chartScope" style="min-width:210px;" aria-label="Data grafik">
        <option value="lulus">Semua yang lulus</option>
        <option value="registrasi">Sudah registrasi</option>
    </select>
</div>
<div class="row g-3 mb-4">
    @foreach(['major' => ['Jurusan penempatan', 'col-lg-7', 'bar'], 'gender' => ['Jenis kelamin', 'col-lg-5', 'doughnut'], 'school' => ['Asal sekolah (10 terbanyak)', 'col-12', 'bar']] as $key => [$title, $column, $default])
        <div class="{{ $column }}">
            <div class="card border-0 shadow-sm rounded-3 h-100 p-3" data-chart="{{ $key }}" data-type="{{ $default }}">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <h6 class="fw-bold text-dark mb-0">{{ $title }}</h6>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Jenis grafik {{ $title }}">
                        <button type="button" class="btn btn-outline-primary {{ $default === 'bar' ? 'active' : '' }}" data-type="bar">Batang</button>
                        <button type="button" class="btn btn-outline-primary {{ $default === 'doughnut' ? 'active' : '' }}" data-type="doughnut">Donat</button>
                    </div>
                </div>
                <div class="chart-box" style="position:relative;height:220px;"><canvas></canvas></div>
                <p class="chart-empty text-muted small text-center my-4" hidden>Belum ada data.</p>
                @if($key === 'school')
                    <details class="mt-2">
                        <summary class="small fw-semibold text-primary" style="cursor:pointer;">Daftar semua sekolah</summary>
                        <ul class="list-group list-group-flush small mt-2" id="schoolList"></ul>
                    </details>
                @endif
            </div>
        </div>
    @endforeach
</div>
</div>
</div>
@endsection

@push('scripts')
<script type="application/json" id="reregistrationCharts">@json($charts)</script>
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script src="{{ asset('js/daftar-ulang.js') }}?v={{ filemtime(public_path('js/daftar-ulang.js')) }}"></script>
@endpush
