@extends('layouts.app')

@section('title', 'Kartu Tes Pendaftaran (A6)')

@section('content')
<div class="db-content">

    {{-- Screen Header (Hidden on Print) --}}
    <div class="db-page-header d-print-none">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:0.5rem;">
            <a href="{{ route('dashboard') }}" style="display:inline-flex;align-items:center;gap:4px;font-size:13px;font-weight:600;color:var(--lp-primary);text-decoration:none;">
                <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span> Dashboard
            </a>
            <span style="color:var(--lp-outline);font-size:13px;">/</span>
            <span style="font-size:13px;font-weight:600;color:var(--lp-on-surface);">Kartu Tes Peserta</span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div>
                <h1 class="db-page-title">Kartu Tes Pendaftaran Siswa Baru</h1>
                <p class="db-page-subtitle">Format cetak telah disesuaikan dengan ukuran <strong>10,5 × 16 cm</strong>. Cetak dan bawa saat tes seleksi.</p>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <button onclick="window.print()" class="db-form-btn-next" style="cursor:pointer;padding:10px 20px;">
                    <span class="material-symbols-outlined" style="font-size:18px;">print</span>
                    <span>Cetak Kartu</span>
                </button>
                <button type="button" onclick="downloadTestCards(this, this.dataset.filename)" data-filename="Kartu-Tes-{{ \Illuminate\Support\Str::slug($formData['full_name'] ?? 'siswa') }}.pdf" class="db-form-btn-prev" style="cursor:pointer;padding:10px 20px;">
                    <span class="material-symbols-outlined" style="font-size:18px;">download</span>
                    <span>Unduh PDF</span>
                </button>
                <a href="{{ route('dashboard') }}" class="db-form-btn-prev" style="padding:10px 16px;">
                    <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Info Banner Ukuran A6 (Hidden on Print) --}}
    <div class="d-print-none" style="max-width:500px;margin:0 auto 1.5rem;background:rgba(214,227,255,0.4);border:1px solid rgba(0,90,180,0.18);border-radius:12px;padding:0.75rem 1rem;display:flex;align-items:center;gap:10px;font-size:13px;color:var(--lp-primary);">
        <span class="material-symbols-outlined" style="font-size:20px;flex-shrink:0;">info</span>
        <span>Ukuran cetak otomatis diatur ke <strong>10,5 × 16 cm (portrait)</strong>. Gunakan opsi <em>"Save as PDF"</em> atau pilih ukuran kertas 10,5 × 16 cm saat mencetak.</span>
    </div>

    @php
        $regId = $registration['id'] ?? 'PPDB-2027-001';

        // Ambil berkas Pas Foto 3x4 calon siswa
        $photoPath = $formData['documents']['foto']
            ?? $formData['photo_path']
            ?? ($documents['foto'] ?? null)
            ?? ($registration['documents']['foto'] ?? null)
            ?? ($formData['foto'] ?? null);
    @endphp

    {{-- ======================================================== --}}
    {{-- A6 PRINTABLE TEST CARD CONTAINER                         --}}
    {{-- ======================================================== --}}
    <div class="test-card-a6-wrapper">
        @include('ppdb.partials.test-card', [
            'name' => $formData['full_name'] ?? session('full_name', '-'),
            'email' => $user['email'] ?? null,
        ])
    </div>

</div>
@endsection

@push('styles')
@include('ppdb.partials.test-card-styles')
@endpush

@push('scripts')
@include('ppdb.partials.test-card-download')
@if($autoPrint)
<script>
    window.addEventListener('load', function() {
        setTimeout(function() {
            window.print();
        }, 500);
    });
</script>
@endif
@endpush
