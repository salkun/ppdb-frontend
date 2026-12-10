@extends('layouts.app')

@section('title', $exam->title)

@push('styles')
<style>
    .exam-mode .db-viewport { width: 100%; min-height: 100vh; }
    .exam-shell { max-width: 1000px; margin: auto; padding: 1.25rem; }
    .exam-question { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.25rem; margin-bottom: 1rem; }
    .exam-content { min-width: 0; max-width: 100%; overflow-x: auto; overflow-y: hidden; padding-block: .35em; }
    .exam-content img { max-width: 100%; height: auto; vertical-align: middle; }
    .exam-content math { font-size: 1.15em; math-style: normal; }
    .exam-nav { display: grid; grid-template-columns: repeat(auto-fill, minmax(44px, 1fr)); gap: .4rem; max-height: 35vh; overflow-y: auto; margin-top: .75rem; }
    .exam-nav[hidden] { display: none; }
    .exam-nav-item { min-height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #334155; font-weight: 600; }
    .exam-nav-item.is-answered { border-color: #005ab4; background: #005ab4; color: #fff; }
    .exam-option { display: flex; gap: .75rem; align-items: flex-start; padding: .7rem; border: 1px solid #e2e8f0; border-radius: 10px; margin-top: .5rem; cursor: pointer; }
    .exam-option:has(input:checked) { border-color: #005ab4; background: #eff6ff; }
    .exam-status { position: sticky; top: 0; z-index: 4; background: #f8fafc; padding: .75rem 0; }
    .exam-suspend { position: fixed; inset: 0; z-index: 3000; display: none; place-items: center; padding: 1rem; background: rgba(15,23,42,.75); }
    .exam-suspend.is-open { display: grid; }
</style>
@endpush

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div id="examRuntimeConfig" hidden
     data-violation-url="{{ route('exams.violation', $exam) }}"
     data-answer-url="{{ route('exams.answers', $exam) }}"
     data-exam-index-url="{{ route('exams.index') }}"
     data-pending-storage-key="ppdb-exam-pending-{{ $attempt->id }}"
     data-attempt-active="{{ $attempt->status === 'in_progress' ? 'true' : 'false' }}"></div>
<div class="exam-shell">
    <div class="exam-status border-bottom mb-3">
        <div class="d-flex justify-content-between align-items-center gap-2">
            <div><h1 class="h4 fw-bold mb-1">{{ $exam->title }}</h1>@if($stage)<div class="small fw-bold text-primary">{{ $stage === 'academic' ? 'Tahap 1 dari 2: Tes Akademik' : 'Tahap 2 dari 2: Tes Non Akademik' }}</div>@endif<span id="saveStatus" class="small text-muted">Jawaban tersimpan otomatis</span></div>
            <div class="badge bg-primary fs-6" id="examTimer" data-ends-at="{{ $attempt->ends_at->toIso8601String() }}" data-server-now="{{ now()->toIso8601String() }}">--:--:--</div>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-2 mt-2">
            <span class="small fw-semibold" id="answeredCount" aria-live="polite"></span>
            <button type="button" class="btn btn-sm btn-outline-primary" id="toggleQuestionNav" aria-expanded="false" aria-controls="questionNav">Daftar soal</button>
        </div>
        <nav class="exam-nav" id="questionNav" aria-label="Nomor soal" hidden>
            @foreach($questions as $index => $question)
                <button type="button" class="exam-nav-item" data-target="question-{{ $question['id'] }}">{{ $index + 1 }}</button>
            @endforeach
        </nav>
    </div>

    @if($attempt->status === 'suspended')
        <div class="alert alert-warning">
            Ujian ditangguhkan karena halaman ujian ditinggalkan ({{ $attempt->violations }}/3). Jawaban tersimpan dan timer tetap berjalan.
            <form method="POST" action="{{ route('exams.resume', $exam) }}" class="mt-2">@csrf<button class="btn btn-warning" type="submit">Lanjutkan Ujian</button></form>
        </div>
    @endif
    @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
    <p class="text-secondary">{{ $exam->instructions }}</p>

    <form id="examForm" method="POST" action="{{ route($stage === 'academic' ? 'exams.continue' : 'exams.submit', $exam) }}" data-stage="{{ $stage }}">
        @csrf
        @foreach($questions as $index => $question)
            @if($question['section'] && $question['section'] !== ($questions[$index - 1]['section'] ?? null))
                <h2 class="h5 fw-bold mt-4 mb-2">{{ $question['section'] }}</h2>
                @if($question['scale'])
                    <p class="text-secondary">Tidak ada jawaban benar atau salah. Pilih yang paling menggambarkan kebiasaan atau keadaanmu selama ini.</p>
                @endif
            @endif
            <section class="exam-question" id="question-{{ $question['id'] }}">
                <div class="exam-content fw-bold mb-1">{{ $index + 1 }}. {!! \App\Support\ExamContent::html($question['question']) !!}</div>
                @foreach($question['options'] as $option)
                    <label class="exam-option">
                        <input type="radio" name="answer-{{ $question['id'] }}" value="{{ $option['key'] }}" data-question-id="{{ $question['id'] }}" @checked(($attempt->answers[$question['id']] ?? null) === $option['key']) @disabled($attempt->status !== 'in_progress')>
                        <span class="exam-content">@if($option['label'])<strong>{{ $option['label'] }}.</strong> @endif{!! \App\Support\ExamContent::html($option['text']) !!}</span>
                    </label>
                @endforeach
            </section>
        @endforeach

        @if($attempt->status === 'in_progress')
            <div class="text-end mb-5">
                @if($stage === 'academic')
                    <button type="submit" class="btn btn-primary btn-lg">Lanjut ke Tes Non Akademik</button>
                @else
                    <button type="submit" class="btn btn-success btn-lg">Kirim & Akhiri Ujian</button>
                @endif
            </div>
        @endif
    </form>
</div>

<div class="exam-suspend {{ $attempt->status === 'suspended' ? 'is-open' : '' }}" id="examSuspendOverlay">
    <div class="bg-white rounded-4 shadow p-4" style="max-width:480px;">
        <h2 class="h5 fw-bold">Ujian Ditangguhkan</h2>
        <p id="suspendMessage" class="text-secondary">Halaman ujian terdeteksi ditinggalkan. Jawaban Anda tersimpan. Pelanggaran: {{ $attempt->violations }}/3.</p>
        <form method="POST" action="{{ route('exams.resume', $exam) }}">@csrf<button class="btn btn-primary" id="resumeExamButton" type="submit">Lanjutkan Ujian</button></form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var timer = document.getElementById('examTimer');
    var form = document.getElementById('examForm');
    var status = document.getElementById('saveStatus');
    var overlay = document.getElementById('examSuspendOverlay');
    var config = document.getElementById('examRuntimeConfig');
    var deadline = new Date(timer.dataset.endsAt).getTime();
    var serverTimeOffset = new Date(timer.dataset.serverNow).getTime() - Date.now();
    var violationUrl = config.dataset.violationUrl;
    var answerUrl = config.dataset.answerUrl;
    var examIndexUrl = config.dataset.examIndexUrl;
    var pendingStorageKey = config.dataset.pendingStorageKey;
    var token = document.querySelector('meta[name="csrf-token"]').content;
    var violationPending = false;
    var unreportedDeparture = false;
    var pendingAnswers = {};
    var savingRequest = null;
    var submitting = false;
    var submitPending = false;
    var navigationInProgress = false;
    var automaticSubmit = false;
    var attemptActive = config.dataset.attemptActive === 'true';

    function persistPendingAnswers() {
        try {
            if (Object.keys(pendingAnswers).length) {
                localStorage.setItem(pendingStorageKey, JSON.stringify(pendingAnswers));
            } else {
                localStorage.removeItem(pendingStorageKey);
            }
        } catch (error) {
            status.textContent = 'Penyimpanan lokal browser tidak tersedia. Jawaban tetap dicoba simpan ke server.';
        }
    }

    try {
        pendingAnswers = JSON.parse(localStorage.getItem(pendingStorageKey) || '{}');
        if (!pendingAnswers || typeof pendingAnswers !== 'object' || Array.isArray(pendingAnswers)) {
            throw new Error('Data jawaban lokal tidak valid.');
        }
    } catch (error) {
        pendingAnswers = {};
        status.textContent = 'Jawaban lokal sebelumnya tidak dapat dipulihkan. Periksa jawaban sebelum melanjutkan.';
    }

    function tick() {
        var remaining = Math.max(0, deadline - (Date.now() + serverTimeOffset));
        var seconds = Math.floor(remaining / 1000);
        timer.textContent = [Math.floor(seconds / 3600), Math.floor((seconds % 3600) / 60), seconds % 60]
            .map(function (value) { return String(value).padStart(2, '0'); }).join(':');
        if (remaining <= 0 && attemptActive && !submitting) {
            automaticSubmit = true;
            form.requestSubmit();
        }
    }
    var timerInterval = setInterval(tick, 1000);
    tick();

    // Hanya satu request simpan yang berjalan; semua jawaban yang belum terkirim digabung di dalamnya.
    function flushPendingAnswers() {
        if (savingRequest) {
            return savingRequest.then(function (saved) {
                return saved ? flushPendingAnswers() : false;
            });
        }
        var batch = Object.assign({}, pendingAnswers);
        if (!Object.keys(batch).length) return Promise.resolve(true);
        status.textContent = 'Menyimpan...';
        savingRequest = fetch(answerUrl, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ answers: batch })
            }).then(function (response) {
                if (!response.ok) throw new Error('Jawaban belum tersimpan.');
                Object.keys(batch).forEach(function (questionId) {
                    if (pendingAnswers[questionId] === batch[questionId]) delete pendingAnswers[questionId];
                });
                persistPendingAnswers();
                status.textContent = 'Tersimpan ' + new Date().toLocaleTimeString();
                return true;
            }).catch(function () {
                status.textContent = 'Koneksi terganggu. Jawaban lokal akan dicoba simpan kembali saat tersambung.';
                return false;
            }).then(function (saved) {
                savingRequest = null;
                return saved && Object.keys(pendingAnswers).length ? flushPendingAnswers() : saved;
            });
        return savingRequest;
    }

    var restoredAnswers = {};
    form.querySelectorAll('input[type="radio"]').forEach(function (input) {
        if (pendingAnswers[input.dataset.questionId] === input.value) {
            restoredAnswers[input.dataset.questionId] = input.value;
            if (attemptActive) input.checked = true;
        }
    });
    pendingAnswers = restoredAnswers;
    persistPendingAnswers();

    var questionNav = document.getElementById('questionNav');
    var navToggle = document.getElementById('toggleQuestionNav');
    var navItems = Array.from(questionNav.querySelectorAll('.exam-nav-item'));

    // Perbarui hitungan dan warna nomor, lalu kembalikan nomor soal yang belum dijawab.
    function updateProgress() {
        var unanswered = [];
        navItems.forEach(function (item, index) {
            var answered = !!document.getElementById(item.dataset.target).querySelector('input:checked');
            item.classList.toggle('is-answered', answered);
            item.setAttribute('aria-label', 'Soal ' + (index + 1) + (answered ? ', sudah dijawab' : ', belum dijawab'));
            if (!answered) unanswered.push(index + 1);
        });
        document.getElementById('answeredCount').textContent =
            'Terjawab ' + (navItems.length - unanswered.length) + ' dari ' + navItems.length;
        return unanswered;
    }

    function showQuestionNav(visible) {
        questionNav.hidden = !visible;
        navToggle.setAttribute('aria-expanded', String(visible));
    }

    // Bar timer menempel tepat di bawah bar atas portal, agar tidak tertutup saat digulir.
    var statusBar = document.querySelector('.exam-status');
    var topbar = document.querySelector('.db-topbar');
    function topbarHeight() { return topbar ? topbar.offsetHeight : 0; }
    function placeStatusBar() { statusBar.style.top = topbarHeight() + 'px'; }
    window.addEventListener('resize', placeStatusBar);
    placeStatusBar();

    function goToQuestion(number) {
        showQuestionNav(false);
        var section = document.getElementById(navItems[number - 1].dataset.target);
        section.style.scrollMarginTop = (topbarHeight() + statusBar.offsetHeight + 8) + 'px';
        section.scrollIntoView({ block: 'start' });
    }

    navToggle.addEventListener('click', function () { showQuestionNav(questionNav.hidden); });
    navItems.forEach(function (item, index) {
        item.addEventListener('click', function () { goToQuestion(index + 1); });
    });
    updateProgress();

    form.querySelectorAll('input[type="radio"]').forEach(function (input) {
        input.addEventListener('change', function () {
            updateProgress();
            pendingAnswers[input.dataset.questionId] = input.value;
            persistPendingAnswers();
            flushPendingAnswers();
        });
    });
    document.querySelectorAll('form[action$="/resume"]').forEach(function (resumeForm) {
        resumeForm.addEventListener('submit', function () { navigationInProgress = true; });
    });
    // Coba ulang berkala; tidak mengirim apa pun bila semua jawaban sudah tersimpan.
    setInterval(flushPendingAnswers, 20000);
    if (attemptActive) flushPendingAnswers();

    form.addEventListener('submit', function (event) {
        if (submitting || submitPending) {
            event.preventDefault();
            return;
        }
        event.preventDefault();
        if (!automaticSubmit && Date.now() < deadline) {
            var unanswered = updateProgress();
            var closing = form.dataset.stage === 'academic'
                ? 'Lanjut ke tes non akademik? Jawaban akademik tidak bisa diubah lagi.'
                : 'Kirim jawaban dan akhiri ujian?';
            var message = unanswered.length
                ? unanswered.length + ' soal belum dijawab (nomor ' + unanswered.slice(0, 10).join(', ') + (unanswered.length > 10 ? ', ...' : '') + '). ' + closing
                : 'Semua soal sudah dijawab. ' + closing;
            if (!window.confirm(message)) {
                if (unanswered.length) goToQuestion(unanswered[0]);
                return;
            }
        }
        if (automaticSubmit) {
            submitting = true;
            clearInterval(timerInterval);
            form.submit();
            return;
        }
        submitPending = true;
        form.querySelectorAll('input[type="radio"]').forEach(function (input) { input.disabled = true; });
        flushPendingAnswers().then(function (saved) {
            if (!saved) {
                submitPending = false;
                form.querySelectorAll('input[type="radio"]').forEach(function (input) { input.disabled = false; });
                automaticSubmit = false;
                status.textContent = 'Jawaban belum tersinkron. Periksa koneksi sebelum mengakhiri ujian.';
                return;
            }
            submitting = true;
            clearInterval(timerInterval);
            form.submit();
        });
    });

    function reportLeaving() {
        if (violationPending || submitting || navigationInProgress) return;
        violationPending = true;
        fetch(violationUrl, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
        }).then(function (response) {
            if (!response.ok) throw new Error('Pelanggaran belum tercatat.');
            return response.json();
        }).then(function (result) {
            unreportedDeparture = false;
            if (result.status === 'terminated') {
                clearInterval(timerInterval);
                window.location.href = examIndexUrl;
                return;
            }
            if (result.status !== 'suspended') return;
            form.querySelectorAll('input[type="radio"]').forEach(function (input) { input.disabled = true; });
            overlay.classList.add('is-open');
            document.getElementById('suspendMessage').textContent =
                'Halaman ujian terdeteksi ditinggalkan. Jawaban Anda tersimpan. Pelanggaran: ' + result.violations + '/3.';
        }).catch(function () {
            unreportedDeparture = true;
            status.textContent = 'Tidak dapat memverifikasi sesi. Tetap di halaman sampai koneksi pulih.';
        }).finally(function () { violationPending = false; });
    }

    // Meninggalkan halaman baru dihitung pelanggaran bila lebih lama dari toleransi ini,
    // sehingga refresh atau notifikasi sekilas tidak ikut dihitung.
    var awayGraceMs = 5000;
    var awayStorageKey = pendingStorageKey + '-away';
    var awaySince = null;
    var awayTimer = null;

    function setAwaySince(value) {
        awaySince = value;
        try {
            if (value === null) localStorage.removeItem(awayStorageKey);
            else localStorage.setItem(awayStorageKey, String(value));
        } catch (error) {
            // Tanpa penyimpanan lokal, pelacakan tetap berjalan selama halaman terbuka.
        }
    }

    function handleReturn(returnedAt) {
        clearTimeout(awayTimer);
        if (awaySince === null) return;
        var awayFor = returnedAt - awaySince;
        setAwaySince(null);
        if (awayFor >= awayGraceMs) reportLeaving();
    }

    document.addEventListener('visibilitychange', function () {
        if (!attemptActive || submitting || navigationInProgress) return;
        if (!document.hidden) {
            handleReturn(Date.now());
            return;
        }
        if (awaySince === null) setAwaySince(Date.now());
        clearTimeout(awayTimer);
        awayTimer = setTimeout(function () {
            setAwaySince(null);
            reportLeaving();
        }, awayGraceMs);
    });

    // Halaman dimuat lagi setelah refresh atau ditutup: hitung sampai saat pemuatan dimulai,
    // supaya server atau internet yang lambat tidak dianggap meninggalkan ujian.
    try {
        awaySince = Number(localStorage.getItem(awayStorageKey)) || null;
    } catch (error) {
        awaySince = null;
    }
    if (attemptActive) handleReturn(performance.timeOrigin);
    else setAwaySince(null);

    window.addEventListener('online', function () {
        flushPendingAnswers();
        if (unreportedDeparture) reportLeaving();
    });
})();
</script>
@endpush
