<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Kartu Tes ({{ count($cards) }}) — SPMB SMPS2 Al-Muhajirin</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Chivo:wght@700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/ppdb-theme.css') }}?v={{ @filemtime(public_path('css/ppdb-theme.css')) ?: '2.1' }}">
    @include('ppdb.partials.test-card-styles')
    <style>
        body { background: #eef2f7; }
        .card-sheet { display: flex; flex-wrap: wrap; justify-content: center; gap: 16px; padding: 16px; }
        .card-slot { width: 100%; max-width: 440px; }

        @media print {
            html, body { background: #fff !important; }
            .card-sheet { display: block; padding: 0; }
            .card-slot { max-width: none; }
        }
    </style>
    @if($layout === 'a4')
        <style>
            @media print {
                /* Dua kartu 10,5 x 16 cm pada satu lembar A4. */
                @page { size: A4 portrait; margin: 0; }
                html, body { width: 210mm !important; height: auto !important; }
                .card-sheet { display: grid; grid-template-columns: repeat(2, 105mm); gap: 0; }
                .card-slot {
                    width: 105mm; height: 160mm; padding: 4mm; box-sizing: border-box;
                    border-right: 1px dashed #bbb; border-bottom: 1px dashed #bbb;
                    break-inside: avoid; overflow: hidden;
                }
            }
        </style>
    @else
        <style>
            @media print {
                html, body { height: auto !important; }
                .card-slot { break-after: page; }
                .card-slot:last-child { break-after: auto; }
            }
        </style>
    @endif
</head>
<body>
    <div class="d-print-none bg-white border-bottom p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="h5 fw-bold mb-1">{{ count($cards) }} kartu tes siap dicetak</h1>
            <div class="small text-muted">
                {{ $layout === 'a4' ? '2 kartu per lembar A4 (potong mengikuti garis putus-putus).' : '1 kartu per lembar 10,5 × 16 cm.' }}
                Di dialog cetak, pilih skala 100% dan aktifkan "Grafik latar belakang".
            </div>
            @if($skipped)
                <div class="small text-warning-emphasis mt-1">
                    {{ count($skipped) }} siswa dilewati karena pembayaran belum lunas atau NIK/jurusan belum diisi:
                    {{ implode(', ', array_slice($skipped, 0, 15)) }}{{ count($skipped) > 15 ? ', ...' : '' }}
                </div>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('admin.ppdb.students') }}">Kembali</a>
            <a class="btn btn-outline-primary" href="{{ request()->fullUrlWithQuery(['layout' => $layout === 'a4' ? 'a6' : 'a4']) }}">
                {{ $layout === 'a4' ? 'Ubah ke 1 kartu per lembar' : 'Ubah ke 2 kartu per A4' }}
            </a>
            <button type="button" class="btn btn-outline-success fw-semibold" onclick="downloadTestCards(this, this.dataset.filename)" data-filename="kartu-tes-{{ count($cards) }}-siswa.pdf">Unduh PDF</button>
            <button type="button" class="btn btn-primary fw-semibold" onclick="window.print()">Cetak</button>
        </div>
    </div>

    <main class="card-sheet">
        @foreach($cards as $card)
            <div class="card-slot">
                @include('ppdb.partials.test-card', $card)
            </div>
        @endforeach
    </main>
    @include('ppdb.partials.test-card-download')
</body>
</html>
