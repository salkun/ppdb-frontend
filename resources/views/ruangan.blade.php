@extends('layouts.app')

@section('title', 'Penempatan Ruangan Observasi — SMPS2 Al-Muhajirin')

@push('styles')
{{-- Halaman memuat nama siswa, jadi tidak diindeks mesin pencari --}}
<meta name="robots" content="noindex, nofollow">
<style>
.rg-page { background: var(--lp-surface); font-family: var(--font-landing); color: var(--lp-on-surface); padding: 2.5rem 0 4rem; }
.rg-page.is-guest { padding-top: calc(var(--lp-navbar-height) + 2.5rem); min-height: 100vh; }
.rg-head { text-align: center; max-width: 720px; margin: 0 auto 2rem; }
.rg-head .lp-section-desc { margin-left: auto; margin-right: auto; }

.rg-tools { display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.5rem; }
.rg-search { position: relative; max-width: 480px; width: 100%; margin: 0 auto; }
.rg-search .material-symbols-outlined { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--lp-on-surface-variant); pointer-events: none; }
.rg-search input { width: 100%; padding: 12px 16px 12px 46px; border-radius: 12px; border: 1px solid var(--lp-surface-container); background: #fff; font-size: 16px; color: var(--lp-on-surface); }
.rg-search input:focus { outline: 2px solid var(--lp-primary); outline-offset: 1px; }
.rg-tabs { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; }
.rg-tab { border: 1px solid var(--lp-surface-container); background: #fff; border-radius: 9999px; padding: 7px 16px; font-size: 13px; font-weight: 700; color: var(--lp-on-surface-variant); cursor: pointer; }
.rg-tab.active { background: var(--lp-primary); border-color: var(--lp-primary); color: var(--lp-on-primary); }

.rg-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.5rem; align-items: start; }
@media (min-width: 1100px) { .rg-grid:not(.is-single) { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.rg-card { background: #fff; border: 1px solid var(--lp-surface-container); border-radius: 18px; overflow: hidden; }
.rg-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 1rem 1.25rem; border-bottom: 1px solid var(--lp-surface-container); }
.rg-card-head h2 { font-size: 18px; font-weight: 800; margin: 0; }
.rg-card-head p { font-size: 12px; font-weight: 700; color: var(--lp-primary); margin: 0; }
.rg-count { font-size: 12px; font-weight: 700; background: var(--lp-primary-subtle); color: var(--lp-primary); padding: 4px 10px; border-radius: 9999px; white-space: nowrap; }
.rg-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.rg-table th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--lp-on-surface-variant); padding: 10px 12px; background: var(--lp-surface); }
.rg-table td { padding: 9px 12px; border-top: 1px solid var(--lp-surface-container); vertical-align: top; }
.rg-table th:first-child, .rg-table td:first-child { padding-left: 1.25rem; width: 48px; color: var(--lp-on-surface-variant); }
.rg-name { font-weight: 700; }
.rg-sub { display: none; font-size: 12px; color: var(--lp-on-surface-variant); font-weight: 500; }
@media (max-width: 575px) {
    .rg-table .rg-col-extra { display: none; }
    .rg-sub { display: block; }
}
.rg-empty { text-align: center; padding: 3rem 1rem; color: var(--lp-on-surface-variant); }
.rg-page [hidden] { display: none !important; }
@media print {
    .lp-navbar, .lp-footer, .rg-tools { display: none !important; }
    .rg-page, .rg-page.is-guest { padding: 0; background: #fff; }
    .rg-grid { display: block !important; }
    .rg-card { break-after: page; border: 0; }
}
</style>
@endpush

@section('content')
<div class="rg-page {{ session()->has('api_token') ? '' : 'is-guest' }}">
    <div class="lp-section">
        <div class="rg-head">
            <span class="lp-section-tag">Tahun Pelajaran {{ $data['tahun'] }}</span>
            <h1 class="lp-section-title">Penempatan Ruangan Siswa</h1>
            <p class="lp-section-desc">{{ $data['judul'] }}. Ketik nama siswa untuk menemukan ruangannya.</p>
        </div>

        <div class="rg-tools">
            <div class="rg-search">
                <span class="material-symbols-outlined">search</span>
                <input type="search" id="rgSearch" placeholder="Cari nama siswa atau asal sekolah" aria-label="Cari nama siswa atau asal sekolah" autocomplete="off">
            </div>
            <div class="rg-tabs" role="group" aria-label="Pilih ruangan">
                <button type="button" class="rg-tab active" data-room="" aria-pressed="true">Semua</button>
                @foreach($data['ruangan'] as $room)
                    <button type="button" class="rg-tab" data-room="{{ $room['ruang'] }}" aria-pressed="false">Ruang {{ $room['ruang'] }}</button>
                @endforeach
            </div>
        </div>

        <div class="rg-grid" id="rgGrid">
            @foreach($data['ruangan'] as $room)
                <section class="rg-card" data-room="{{ $room['ruang'] }}">
                    <div class="rg-card-head">
                        <div>
                            <h2>Ruang {{ $room['ruang'] }}</h2>
                            <p>Kelas {{ $room['program'] }}</p>
                        </div>
                        <span class="rg-count">{{ count($room['siswa']) }} siswa</span>
                    </div>
                    <table class="rg-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Siswa</th>
                                <th class="rg-col-extra">L/P</th>
                                <th class="rg-col-extra">Asal Sekolah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($room['siswa'] as $siswa)
                                <tr data-search="{{ mb_strtolower($siswa['nama'].' '.$siswa['asal']) }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="rg-name">{{ $siswa['nama'] }}</span>
                                        <span class="rg-sub">{{ $siswa['jk'] }} · {{ $siswa['asal'] }}</span>
                                    </td>
                                    <td class="rg-col-extra" title="{{ $siswa['jk'] }}">{{ mb_substr($siswa['jk'], 0, 1) }}</td>
                                    <td class="rg-col-extra">{{ $siswa['asal'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endforeach
        </div>

        <p class="rg-empty" id="rgEmpty" role="status" hidden>Nama tidak ditemukan. Periksa ejaan atau pilih "Semua" ruangan.</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const grid = document.getElementById('rgGrid');
    const input = document.getElementById('rgSearch');
    const empty = document.getElementById('rgEmpty');
    const tabs = document.querySelectorAll('.rg-tab');
    const normalize = (text) => text.toLowerCase().replace(/\s+/g, ' ').trim();
    let room = '';

    function apply() {
        const query = normalize(input.value);
        let visibleCards = 0;

        grid.querySelectorAll('.rg-card').forEach((card) => {
            let matches = 0;
            card.querySelectorAll('tbody tr').forEach((row) => {
                row.hidden = !row.dataset.search.includes(query);
                if (!row.hidden) matches++;
            });
            card.hidden = (room !== '' && card.dataset.room !== room) || matches === 0;
            if (!card.hidden) visibleCards++;
        });

        grid.classList.toggle('is-single', visibleCards === 1);
        empty.hidden = visibleCards > 0;
    }

    input.addEventListener('input', apply);
    tabs.forEach((tab) => tab.addEventListener('click', () => {
        room = tab.dataset.room;
        tabs.forEach((other) => {
            other.classList.toggle('active', other === tab);
            other.setAttribute('aria-pressed', other === tab);
        });
        apply();
    }));
})();
</script>
@endpush
