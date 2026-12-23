@extends('admin.layout')

@section('title', 'Kelulusan')
@section('header_title', 'Pengumuman Kelulusan')

@section('content')
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

{{-- Ringkasan --}}
<div class="row g-2 g-md-3 mb-4">
    @php
        $tiles = ['Peserta tes' => $stats['participants'], 'Belum diputuskan' => $stats['undecided']];
        foreach ($majors as $key => $label) { $tiles['Lulus ' . $label] = $stats['placements'][$key] ?? 0; }
        $tiles['Tidak lulus'] = $stats['failed'];
    @endphp
    @foreach($tiles as $label => $value)
        <div class="col-6 col-md-3 col-xl">
            <div class="card border-0 shadow-sm rounded-3 h-100 p-3">
                <div class="text-muted small">{{ $label }}</div>
                <div class="fs-4 fw-bold text-dark">{{ $value }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    {{-- Jadwal --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-3 h-100 p-3 p-md-4">
            <h5 class="fw-bold text-dark fs-6 mb-2">Jadwal pengumuman</h5>
            @if(!$releaseAt)
                <p class="small text-muted">Belum dijadwalkan. Siswa belum bisa melihat hasil apa pun.</p>
            @elseif($released)
                <div class="alert alert-success small py-2">Sudah diumumkan sejak {{ $releaseAt->locale('id')->translatedFormat('d F Y, H:i') }} WIB.</div>
            @else
                <div class="alert alert-warning small py-2">Akan diumumkan {{ $releaseAt->locale('id')->translatedFormat('d F Y, H:i') }} WIB.</div>
            @endif
            <form method="POST" action="{{ route('admin.ppdb.graduation.schedule') }}" class="d-flex flex-wrap gap-2">
                @csrf @method('PUT')
                <input type="datetime-local" name="release_at" class="form-control w-auto flex-grow-1" required aria-label="Tanggal dan jam pengumuman" value="{{ $releaseAt?->format('Y-m-d\TH:i') }}">
                <button class="btn btn-primary fw-semibold">Simpan jadwal</button>
            </form>
            @if($releaseAt)
                <form method="POST" action="{{ route('admin.ppdb.graduation.schedule.cancel') }}" class="mt-2" onsubmit="return confirm('Batalkan jadwal? Hasil akan disembunyikan dari siswa.');">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Batalkan jadwal</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Pesan --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-3 h-100 p-3 p-md-4">
            <h5 class="fw-bold text-dark fs-6 mb-2">Pesan di bagian bawah hasil</h5>
            <p class="small text-muted mb-2">Isian otomatis: <code>{nama}</code>, <code>{jurusan_pilihan}</code>, <code>{jurusan_diterima}</code>.</p>
            <details @if($errors->hasAny(['message_sesuai', 'message_alih', 'message_tidak'])) open @endif>
                <summary class="fw-semibold text-primary" style="cursor:pointer;">Ubah tiga pesan</summary>
                <form method="POST" action="{{ route('admin.ppdb.graduation.messages') }}" class="mt-3">
                    @csrf @method('PUT')
                    @foreach(['message_sesuai' => 'Lulus sesuai pilihan', 'message_alih' => 'Lulus, dialihkan ke jurusan lain', 'message_tidak' => 'Tidak lulus'] as $name => $label)
                        <label class="form-label fw-semibold small" for="{{ $name }}">{{ $label }}</label>
                        <textarea class="form-control mb-3" id="{{ $name }}" name="{{ $name }}" rows="4" maxlength="2000">{{ old($name, $setting[$name]) }}</textarea>
                    @endforeach
                    <button class="btn btn-primary fw-semibold">Simpan pesan</button>
                </form>
            </details>
        </div>
    </div>
</div>

{{-- Filter --}}
<form method="GET" action="{{ route('admin.ppdb.graduation') }}" class="card border-0 shadow-sm rounded-3 p-3 mb-3">
    <div class="row g-2">
        <div class="col-12 col-md">
            <input type="search" class="form-control" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama, email, atau NIK" aria-label="Cari siswa">
        </div>
        <div class="col-6 col-md-auto" style="min-width:185px;">
            <select class="form-select" name="test" aria-label="Keikutsertaan tes">
                <option value="sudah" @selected($filters['test'] === 'sudah')>Sudah tes</option>
                <option value="belum" @selected($filters['test'] === 'belum')>Belum tes</option>
            </select>
        </div>
        <div class="col-6 col-md-auto" style="min-width:185px;">
            <select class="form-select" name="major" aria-label="Jurusan pilihan">
                <option value="">Semua jurusan</option>
                @foreach($majors as $key => $label)
                    <option value="{{ $key }}" @selected($filters['major'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-auto" style="min-width:185px;">
            <select class="form-select" name="decision" aria-label="Keputusan">
                <option value="">Semua keputusan</option>
                @foreach(['belum' => 'Belum diputuskan', 'lulus' => 'Lulus', 'tidak_lulus' => 'Tidak lulus'] as $key => $label)
                    <option value="{{ $key }}" @selected($filters['decision'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-auto"><button class="btn btn-primary w-100 fw-semibold">Filter</button></div>
    </div>
</form>

@if($filters['test'] === 'belum')
    <p class="small text-muted">Siswa di daftar ini tidak menerima pengumuman. Tandai "sudah tes" hanya untuk yang ikut tes susulan di luar sistem.</p>
    @forelse($students as $student)
        <div class="card border-0 shadow-sm rounded-3 p-3 mb-2 d-flex flex-row flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="fw-bold text-dark">{{ $student->account?->full_name ?? '-' }}</div>
                <div class="small text-muted">Pilihan: {{ $majors[$student->major] ?? 'belum memilih' }}</div>
            </div>
            <form method="POST" action="{{ route('admin.ppdb.graduation.test', $student) }}" onsubmit="return confirm('Tandai siswa ini sudah mengikuti tes?');">
                @csrf @method('PUT')
                <input type="hidden" name="taken" value="1">
                <button class="btn btn-sm btn-outline-primary">Tandai sudah tes</button>
            </form>
        </div>
    @empty
        <div class="card border-0 shadow-sm rounded-3 p-4 text-center text-muted">Tidak ada siswa yang cocok.</div>
    @endforelse
@else
    <form method="POST" action="{{ route('admin.ppdb.graduation.decisions') }}">
        @csrf @method('PUT')

        @if($students->isNotEmpty())
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <label class="form-check mb-0 me-auto">
                    <input type="checkbox" class="form-check-input" id="selectAll">
                    <span class="form-check-label">Pilih semua di halaman ini</span>
                </label>
                <button type="submit" name="action" value="save" class="btn btn-primary btn-sm fw-semibold">Simpan perubahan</button>
                <button type="submit" name="action" value="pass_chosen" class="btn btn-outline-success btn-sm fw-semibold" onclick="return confirm('Luluskan siswa yang dicentang sesuai jurusan pilihannya?');">Luluskan yang dicentang sesuai pilihan</button>
            </div>
        @endif

        @forelse($students as $student)
            @php $id = $student->id; @endphp
            <div class="card border-0 shadow-sm rounded-3 p-3 mb-2">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-xl-4 d-flex gap-2">
                        <input type="checkbox" class="form-check-input mt-1 flex-shrink-0 row-check" name="selected[]" value="{{ $id }}" aria-label="Pilih {{ $student->account?->full_name }}">
                        <div>
                            <div class="fw-bold text-dark">{{ $student->account?->full_name ?? '-' }}</div>
                            <div class="small text-muted">Pilihan: <strong>{{ $majors[$student->graduation_chosen_major ?: $student->major] ?? '-' }}</strong></div>
                            <div class="small text-muted">
                                @forelse($scores[$student->account_id] ?? [] as $attempt)
                                    <span class="me-2">{{ $attempt->exam?->title ?? 'Tes' }}: <strong>{{ $attempt->score + 0 }}</strong></span>
                                @empty
                                    <span>Belum ada nilai</span>
                                @endforelse
                            </div>
                            @if($student->payment_status !== 'paid')
                                <span class="badge bg-warning-subtle text-warning-emphasis">Belum lunas</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-6 col-xl-2">
                        <select class="form-select" name="items[{{ $id }}][status]" aria-label="Keputusan">
                            <option value="">Belum diputuskan</option>
                            <option value="lulus" @selected($student->graduation_status === 'lulus')>Lulus</option>
                            <option value="tidak_lulus" @selected($student->graduation_status === 'tidak_lulus')>Tidak lulus</option>
                        </select>
                    </div>
                    <div class="col-6 col-xl-2">
                        <select class="form-select" name="items[{{ $id }}][major]" aria-label="Jurusan penempatan">
                            <option value="">Penempatan</option>
                            @foreach($majors as $key => $label)
                                <option value="{{ $key }}" @selected(($student->graduation_major ?: $student->major) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-xl">
                        <input type="text" class="form-control" name="items[{{ $id }}][note]" maxlength="500" value="{{ $student->graduation_note }}" placeholder="Catatan khusus (opsional)" aria-label="Catatan khusus">
                    </div>
                    @if($student->graduation_status || $student->graduation_test_override)
                        <div class="col-12 col-xl-auto d-flex flex-wrap gap-2">
                            @if($student->graduation_status)
                                <a href="{{ route('admin.ppdb.graduation.preview', $student) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Pratinjau</a>
                            @endif
                            @if($student->graduation_test_override)
                                <button type="submit" form="untest-{{ $id }}" class="btn btn-sm btn-outline-danger">Batal susulan</button>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm rounded-3 p-4 text-center text-muted">Belum ada peserta tes yang cocok.</div>
        @endforelse

        @if($students->isNotEmpty())
            <div class="d-grid d-md-flex justify-content-md-end mt-3">
                <button type="submit" name="action" value="save" class="btn btn-primary fw-semibold">Simpan perubahan</button>
            </div>
        @endif
    </form>

    @foreach($students as $student)
        @if($student->graduation_test_override)
            <form id="untest-{{ $student->id }}" method="POST" action="{{ route('admin.ppdb.graduation.test', $student) }}" onsubmit="return confirm('Batalkan tanda tes susulan siswa ini?');">
                @csrf @method('PUT')
                <input type="hidden" name="taken" value="0">
            </form>
        @endif
    @endforeach
@endif

<div class="mt-3">{{ $students->links('pagination::bootstrap-5') }}</div>
@endsection

@push('scripts')
<script>
    document.getElementById('selectAll')?.addEventListener('change', function () {
        document.querySelectorAll('.row-check').forEach(box => box.checked = this.checked);
    });
</script>
@endpush
