@extends('admin.layout')

@section('title', 'Edit Soal')
@section('header_title', 'Edit Soal Ujian')

@push('styles')
<style>
    .exam-content { min-width: 0; max-width: 100%; overflow-x: auto; overflow-y: hidden; padding-block: .2em; }
    .exam-content img { max-width: min(100%, 280px); height: auto; vertical-align: middle; }
    .exam-content math { font-size: 1.15em; math-style: normal; }
    .question-card { scroll-margin-top: 90px; }
</style>
@endpush

@section('content')
@php
    $editable = \App\Support\ExamContent::class;
@endphp

@if($errors->any())
    <div class="alert alert-danger" role="alert"><ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h2 class="h5 fw-bold mb-1">{{ $exam->title }}</h2>
        <div class="small text-muted">{{ $questions->count() }} soal · {{ $attemptCount }} peserta</div>
    </div>
    <a class="btn btn-outline-secondary" href="{{ route('admin.ppdb.exams') }}">Kembali ke Pengelolaan Ujian</a>
</div>

@if($activeCount)
    <div class="alert alert-warning small">{{ $activeCount }} peserta sedang mengerjakan. Soal belum bisa dihapus; perubahan teks baru terlihat setelah halaman mereka dimuat ulang.</div>
@elseif($attemptCount)
    <div class="alert alert-info small">Sudah ada peserta yang mengerjakan. Mengubah kunci atau menghapus soal akan menghitung ulang nilai mereka, termasuk nilai yang sudah dirilis.</div>
@endif

<datalist id="subjectList">
    @foreach($questions->pluck('subject')->filter()->unique() as $name)<option value="{{ $name }}"></option>@endforeach
</datalist>

@forelse($questions as $question)
    @php
        $editing = session('error') && (int) old('question_id') === $question->id;
        $questionText = $editable::editableText($question->question);
        $value = fn (string $field, ?string $current) => $editing ? old($field) : $current;
    @endphp
    <div class="card border-0 shadow-sm rounded-3 mb-3 question-card" id="soal-{{ $question->id }}">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="badge bg-primary-subtle text-primary">No. {{ $question->position }}{{ $question->subject ? ' · ' . $question->subject : '' }}</span>
                <form method="POST" action="{{ route('admin.ppdb.exams.questions.destroy', [$exam, $question]) }}" onsubmit="return confirm('Hapus soal nomor {{ $question->position }}? Soal yang dihapus tidak bisa dikembalikan.');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit" @disabled($activeCount)>Hapus</button>
                </form>
            </div>
            <div class="exam-content fw-semibold mb-2">{!! $editable::html($question->question) !!}</div>
            @if($question->isScale())
                <div class="small text-muted">Skala Sangat Sesuai / Sesuai / Tidak Sesuai / Sangat Tidak Sesuai · {{ $question->correct_option === '-' ? 'pernyataan negatif (skor dibalik)' : 'pernyataan positif' }}</div>
            @else
                @foreach($question->options as $key => $option)
                    <div class="d-flex gap-2 small {{ $question->correct_option === $key ? 'text-success fw-semibold' : '' }}">
                        <span>{{ $key }}.</span>
                        <div class="exam-content">{!! $editable::html($option) !!}</div>
                        @if($question->correct_option === $key)<span class="badge bg-success-subtle text-success align-self-center">Kunci</span>@endif
                    </div>
                @endforeach
            @endif

            <details class="mt-3" @if($editing) open @endif>
                <summary class="small text-primary fw-semibold" style="cursor:pointer;">Edit soal ini</summary>
                <form method="POST" action="{{ route('admin.ppdb.exams.questions.update', [$exam, $question]) }}" class="mt-3">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="question_id" value="{{ $question->id }}">

                    <label class="form-label small fw-semibold" for="subject-{{ $question->id }}">Mapel</label>
                    <input id="subject-{{ $question->id }}" name="subject" class="form-control mb-3" maxlength="100" list="subjectList" value="{{ $value('subject', $question->subject) }}">

                    <label class="form-label small fw-semibold" for="question-{{ $question->id }}">Pertanyaan</label>
                    <textarea id="question-{{ $question->id }}" name="question" class="form-control" rows="3">{{ $value('question', $questionText) }}</textarea>
                    @if($questionText === null)
                        <div class="form-text">Pertanyaan ini memuat gambar, rumus, atau format. Biarkan kosong agar tetap; mengetik di sini menggantinya dengan teks biasa.</div>
                    @endif

                    @if($question->isScale())
                        <label class="form-label small fw-semibold mt-3" for="key-{{ $question->id }}">Sifat pernyataan</label>
                        <select id="key-{{ $question->id }}" name="correct_option" class="form-select">
                            <option value="+" @selected($value('correct_option', $question->correct_option) === '+')>Positif (Sangat Sesuai = 4)</option>
                            <option value="-" @selected($value('correct_option', $question->correct_option) === '-')>Negatif (Sangat Sesuai = 1, skor dibalik)</option>
                        </select>
                    @else
                        <div class="small fw-semibold mt-3 mb-1">Pilihan jawaban (tandai kuncinya)</div>
                        @foreach($question->options as $key => $option)
                            @php($optionText = $editable::editableText($option))
                            <div class="input-group mb-2">
                                <label class="input-group-text gap-2">
                                    <input type="radio" name="correct_option" value="{{ $key }}" @checked($value('correct_option', $question->correct_option) === $key) required>
                                    {{ $key }}
                                </label>
                                <textarea name="options[{{ $key }}]" class="form-control" rows="1" aria-label="Pilihan {{ $key }}" placeholder="{{ $optionText === null ? 'Berisi gambar/rumus. Kosongkan agar tetap.' : '' }}">{{ $value("options.$key", $optionText) }}</textarea>
                            </div>
                        @endforeach
                    @endif

                    <button class="btn btn-primary btn-sm fw-semibold mt-3" type="submit">Simpan Perubahan</button>
                </form>
            </details>
        </div>
    </div>
@empty
    <div class="alert alert-info">Belum ada soal. Unggah dokumen Word dari halaman Pengelolaan Ujian.</div>
@endforelse
@endsection
