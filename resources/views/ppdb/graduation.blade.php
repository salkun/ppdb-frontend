@extends('layouts.app')

@section('title', 'Pengumuman')

@section('content')
<div class="db-content grad-page">
    @if(!$taken)
        <div class="grad-info">
            <span class="material-symbols-outlined">info</span>
            <h3>Belum ada pengumuman untuk Anda</h3>
            <p>Pengumuman kelulusan hanya untuk peserta yang sudah mengikuti tes.</p>
            <a href="{{ route('exams.index') }}" class="grad-btn">Lihat Ujian Seleksi</a>
        </div>
    @elseif(!$releaseAt)
        <div class="grad-info">
            <span class="material-symbols-outlined">event</span>
            <h3>Jadwal pengumuman belum ditentukan</h3>
            <p>Panitia akan menampilkan hitung mundur di halaman ini setelah jadwalnya ditetapkan.</p>
        </div>
    @elseif(!$released)
        <div class="grad-info">
            <span class="material-symbols-outlined">schedule</span>
            <h3>Hasil kelulusan diumumkan</h3>
            <p>{{ $releaseAt->locale('id')->translatedFormat('l, d F Y') }} pukul {{ $releaseAt->format('H:i') }} WIB</p>
            {{-- Sisa detik dari jam server, agar jam HP yang salah tidak berpengaruh. --}}
            <div class="grad-countdown" data-seconds="{{ max(0, $releaseAt->getTimestamp() - now()->getTimestamp()) }}" role="timer">
                @foreach(['hari', 'jam', 'menit', 'detik'] as $unit)
                    <div><b data-unit="{{ $unit }}">0</b><small>{{ $unit }}</small></div>
                @endforeach
            </div>
        </div>
    @elseif(!$result)
        <div class="grad-info">
            <span class="material-symbols-outlined">support_agent</span>
            <h3>Hasil Anda belum tersedia</h3>
            <p>Silakan hubungi panitia SPMB melalui WhatsApp 0878-2105-5283.</p>
        </div>
    @else
        <div class="grad-static">
            @include('ppdb.partials.graduation-card', ['result' => $result])
            <button type="button" class="grad-btn grad-btn-outline" data-grad-replay>Putar ulang animasi</button>
        </div>
    @endif
</div>
@endsection
