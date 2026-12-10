<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use App\Services\DocxQuestionReader;
use App\Services\ExamEligibilityService;
use App\Services\ExamResultExportService;
use App\Services\ExamScoring;
use App\Support\ExamContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use ZipArchive;

class ExamController extends Controller
{
    private const TYPES = [
        'general' => 'Tes Reguler, ICT & Tahfidz',
        'language' => 'Tes Kelas Bahasa',
        'ict' => 'Tes ICT (tidak dipakai)',
    ];

    public function adminIndex()
    {
        $this->closeExpiredAttempts();

        $exams = Exam::withCount('questions')->with('attempts.account', 'questions')->orderBy('id')->get();
        $types = self::TYPES;
        // Tes ICT lama hanya ditampilkan bila sudah ada datanya, agar hasilnya tetap bisa dibuka.
        if (!$exams->contains('type', 'ict')) {
            unset($types['ict']);
        }

        $scoring = app(ExamScoring::class);
        $summaries = [];
        foreach ($exams as $exam) {
            foreach ($exam->attempts->whereIn('status', ['submitted', 'terminated']) as $attempt) {
                $summaries[$attempt->id] = $scoring->summarize($exam->questions, $attempt);
            }
        }

        return view('admin.ppdb.exams', ['exams' => $exams, 'types' => $types, 'summaries' => $summaries]);
    }

    public function exportResults(Exam $exam, ExamResultExportService $exportService)
    {
        $this->closeExpiredAttempts();

        try {
            $path = $exportService->generateXlsx($exam);

            return response()->download($path, $exportService->filename($exam), [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'no-store, no-cache',
            ])->deleteFileAfterSend(true);
        } catch (\RuntimeException $exception) {
            Log::error('Exam results export failed.', [
                'exam_id' => $exam->id,
                'exception' => $exception,
            ]);

            return redirect()->route('admin.ppdb.exams')
                ->with('error', 'Gagal mengekspor laporan hasil ujian. Silakan coba kembali.');
        }
    }

    public function saveExam(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:general,language,ict'],
            'title' => ['required', 'string', 'max:150'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'access_token' => ['nullable', 'alpha_num', 'min:4', 'max:20'],
            'starts_at' => ['required_if:published,1', 'nullable', 'date'],
            'ends_at' => ['required_if:published,1', 'nullable', 'date', 'after:starts_at'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'published' => ['nullable', 'boolean'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'results_released' => ['nullable', 'boolean'],
        ]);

        Exam::updateOrCreate(
            ['type' => $data['type']],
            [
                'title' => $data['title'],
                'instructions' => $data['instructions'] ?? '',
                'access_token' => isset($data['access_token']) ? Str::upper($data['access_token']) : null,
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'duration_minutes' => $data['duration_minutes'],
                'published' => $request->boolean('published'),
                'shuffle_questions' => $request->boolean('shuffle_questions'),
                'shuffle_options' => $request->boolean('shuffle_options'),
                'results_released' => $request->boolean('results_released'),
            ]
        );

        return redirect()->route('admin.ppdb.exams')->with('success', 'Pengaturan ujian berhasil disimpan.');
    }

    public function questionTemplate()
    {
        $path = tempnam(sys_get_temp_dir(), 'ppdb-exam-template-');
        if ($path === false) {
            abort(500, 'Gagal menyiapkan template Word.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            abort(500, 'Gagal membuat template Word.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>');
        $zip->addFromString('word/document.xml', $this->templateDocumentXml());
        $zip->close();

        return response()->download($path, 'template-soal-ujian-ppdb.docx')->deleteFileAfterSend(true);
    }

    public function previewImport(Request $request, Exam $exam)
    {
        $request->validate([
            'questions_file' => ['required', 'file', 'extensions:docx', 'max:10240'],
        ]);

        try {
            $questions = app(DocxQuestionReader::class)->read($request->file('questions_file')->getRealPath());
        } catch (\RuntimeException $exception) {
            return back()->withInput()->withErrors(['questions_file' => $exception->getMessage()]);
        }

        if (count($questions) > 500) {
            return back()->withErrors(['questions_file' => 'Maksimal 500 soal per ujian.']);
        }

        $key = (string) Str::uuid();
        session()->put('exam_import_preview', [
            'key' => $key,
            'exam_id' => $exam->id,
            'questions' => $questions,
        ]);

        return redirect()->route('admin.ppdb.exams')
            ->with('exam_import_preview_key', $key)
            ->with('success', count($questions) . ' soal berhasil dibaca. Periksa pratinjau sebelum mengganti bank soal.');
    }

    public function confirmImport(Request $request, Exam $exam)
    {
        $request->validate(['preview_key' => ['required', 'string', 'uuid']]);
        $preview = session('exam_import_preview');

        if (!is_array($preview)
            || !hash_equals((string) ($preview['key'] ?? ''), $request->input('preview_key'))
            || (int) ($preview['exam_id'] ?? 0) !== $exam->id
            || empty($preview['questions'])) {
            return redirect()->route('admin.ppdb.exams')->with('error', 'Pratinjau impor tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang.');
        }

        if ($exam->attempts()->exists()) {
            return redirect()->route('admin.ppdb.exams')->with('error', 'Bank soal tidak dapat diganti setelah peserta mulai mengerjakan ujian.');
        }

        DB::transaction(function () use ($exam, $preview) {
            $exam->questions()->delete();
            foreach ($preview['questions'] as $index => $question) {
                $exam->questions()->create([
                    'position' => $index + 1,
                    'subject' => $question['subject'] ?? null,
                    'question' => $question['question'],
                    'options' => $question['options'],
                    'correct_option' => $question['correct_option'],
                ]);
            }
        });

        session()->forget('exam_import_preview');

        return redirect()->route('admin.ppdb.exams')->with('success', count($preview['questions']) . ' soal berhasil diimpor.');
    }

    public function updateAnswerKeys(Request $request, Exam $exam)
    {
        $data = $request->validate([
            'keys' => ['required', 'array', 'max:500'],
            'keys.*' => ['required', 'in:A,B,C,D,+,-'],
        ]);
        $this->closeExpiredAttempts();

        [$changes, $rescored] = DB::transaction(function () use ($exam, $data) {
            $changes = [];
            foreach ($exam->questions()->whereIn('id', array_keys($data['keys']))->get() as $question) {
                $key = $data['keys'][$question->id];
                // Pernyataan skala hanya menerima +/-, soal biasa hanya A-D.
                abort_if(in_array($key, ['+', '-'], true) !== $question->isScale(), 422);
                if ($question->correct_option !== $key) {
                    $changes[$question->id] = $question->correct_option . ' -> ' . $key;
                    $question->update(['correct_option' => $key]);
                }
            }

            // Selalu hitung ulang, sehingga menyimpan lagi juga memperbaiki nilai yang tertinggal.
            return [$changes, $this->rescore($exam)];
        });

        if ($changes) {
            Log::info('Exam answer keys changed.', [
                'exam_id' => $exam->id,
                'admin' => session('admin_user.username', 'Administrator'),
                'changes' => $changes,
            ]);
        }

        return redirect()->route('admin.ppdb.exams')
            ->with('success', count($changes) . " kunci jawaban diubah, {$rescored} nilai peserta dihitung ulang.");
    }

    public function questions(Exam $exam)
    {
        $this->closeExpiredAttempts();

        return view('admin.ppdb.exam-questions', [
            'exam' => $exam,
            'questions' => $exam->questions()->get(),
            'attemptCount' => $exam->attempts()->count(),
            'activeCount' => $exam->attempts()->whereIn('status', ['in_progress', 'suspended'])->count(),
        ]);
    }

    public function updateQuestion(Request $request, Exam $exam, ExamQuestion $question)
    {
        abort_unless($question->exam_id === $exam->id, 404);
        $back = redirect()->to(route('admin.ppdb.exams.questions', $exam) . '#soal-' . $question->id);
        $fail = fn (string $message) => $back->withInput()->with('error', $message);

        $data = $request->validate([
            'subject' => ['nullable', 'string', 'max:100'],
            'question' => ['nullable', 'string', 'max:10000'],
            'options' => ['nullable', 'array'],
            'options.*' => ['nullable', 'string', 'max:5000'],
            'correct_option' => ['required', 'in:A,B,C,D,+,-'],
        ]);

        $scale = $question->isScale();
        $subject = trim(preg_replace('/\s+/u', ' ', $data['subject'] ?? ''));
        // Samakan penulisan dengan mapel yang sudah ada, agar tidak terpecah karena huruf besar/kecil.
        $subject = $exam->questions()->whereKeyNot($question->id)->pluck('subject')->filter()
            ->first(fn ($known) => Str::lower($known) === Str::lower($subject)) ?? $subject;
        if ($subject === '' && $question->subject !== null) {
            return $fail('Mapel wajib diisi.');
        }
        if (ExamQuestion::isScaleSubject($subject) !== $scale) {
            return $fail('Mapel pernyataan kesiapan harus diawali "Kesiapan: ", dan soal biasa tidak boleh memakai awalan itu.');
        }
        if (in_array($data['correct_option'], ['+', '-'], true) !== $scale) {
            return $fail('Kunci tidak sesuai dengan jenis soal.');
        }

        // Isi bergambar/berumus dipertahankan bila kolomnya dibiarkan kosong.
        $content = function (string $current, ?string $input): ?string {
            $input = trim(str_replace(["\r\n", "\r"], "\n", (string) $input));
            $editable = ExamContent::editableText($current);
            if ($input === '') {
                return $editable === null ? $current : null;
            }

            return $input === $editable ? $current : ExamContent::fromText($input);
        };

        $text = $content($question->question, $data['question'] ?? null);
        $options = $question->options;
        if (!$scale) {
            foreach ($options as $key => $current) {
                $options[$key] = $content($current, $data['options'][$key] ?? null);
            }
        }
        if ($text === null || in_array(null, $options, true)) {
            return $fail('Pertanyaan dan keempat pilihan tidak boleh kosong.');
        }

        $this->closeExpiredAttempts();
        $rescored = DB::transaction(function () use ($exam, $question, $subject, $text, $options, $data) {
            $question->update([
                'subject' => $subject === '' ? null : $subject,
                'question' => $text,
                'options' => $options,
                'correct_option' => $data['correct_option'],
            ]);

            return $this->rescore($exam);
        });
        $this->logQuestionChange('Exam question updated.', $exam, $question->id);

        return $back->with('success', "Soal nomor {$question->position} disimpan." . ($rescored ? " {$rescored} nilai peserta dihitung ulang." : ''));
    }

    public function destroyQuestion(Exam $exam, ExamQuestion $question)
    {
        abort_unless($question->exam_id === $exam->id, 404);
        $back = redirect()->route('admin.ppdb.exams.questions', $exam);

        $this->closeExpiredAttempts();
        // Menghapus saat ada yang mengerjakan akan mengubah soal di tengah ujian.
        if ($exam->attempts()->whereIn('status', ['in_progress', 'suspended'])->exists()) {
            return $back->with('error', 'Soal tidak dapat dihapus selama masih ada peserta yang mengerjakan ujian ini.');
        }

        $number = $question->position;
        $id = $question->id;
        $rescored = DB::transaction(function () use ($exam, $question) {
            $question->delete();
            // Rapatkan nomor; urut naik agar tidak menabrak nomor yang masih terpakai.
            foreach ($exam->questions()->get(['id', 'position']) as $index => $remaining) {
                if ($remaining->position !== $index + 1) {
                    ExamQuestion::whereKey($remaining->id)->update(['position' => $index + 1]);
                }
            }

            return $this->rescore($exam);
        });
        $this->logQuestionChange('Exam question deleted.', $exam, $id);

        return $back->with('success', "Soal nomor {$number} dihapus." . ($rescored ? " {$rescored} nilai peserta dihitung ulang." : ''));
    }

    /** Hitung ulang nilai semua sesi yang sudah berakhir; mengembalikan jumlahnya. */
    private function rescore(Exam $exam): int
    {
        $finished = $exam->attempts()->whereIn('status', ['submitted', 'terminated'])->get();
        $finished->each(fn (ExamAttempt $attempt) => $this->calculateScore($attempt));

        return $finished->count();
    }

    private function logQuestionChange(string $message, Exam $exam, int $questionId): void
    {
        Log::info($message, [
            'exam_id' => $exam->id,
            'question_id' => $questionId,
            'admin' => session('admin_user.username', 'Administrator'),
        ]);
    }

    public function reopenAttempt(ExamAttempt $attempt)
    {
        if ($attempt->status !== 'terminated') {
            return back()->with('error', 'Hanya ujian yang dihentikan sistem yang dapat dibuka kembali.');
        }

        $history = $attempt->violation_log ?? [];
        $history[] = [
            'event' => 'reopened_by_admin',
            'occurred_at' => now()->toIso8601String(),
            'admin' => session('admin_user.username', 'Administrator'),
        ];
        $attempt->update([
            'status' => 'in_progress',
            'started_at' => now(),
            'ends_at' => now()->addMinutes($attempt->exam->duration_minutes),
            'completed_at' => null,
            'violations' => 0,
            'last_violation_at' => null,
            'violation_log' => $history,
            'score' => null,
        ]);

        return redirect()->route('admin.ppdb.exams')->with('success', 'Ujian dibuka kembali dengan durasi penuh. Jawaban sebelumnya tetap tersimpan.');
    }

    public function destroyAttempt(ExamAttempt $attempt)
    {
        $this->closeExpiredAttempts();
        $attempt->refresh();
        if (in_array($attempt->status, ['in_progress', 'suspended'], true)) {
            return redirect()->route('admin.ppdb.exams')->with('error', 'Data peserta yang masih mengerjakan tidak dapat dihapus.');
        }

        $name = $attempt->account?->full_name ?? $attempt->account_id;
        // Catat isinya sebelum hilang, agar penghapusan masih bisa ditelusuri.
        Log::warning('Exam attempt deleted.', [
            'exam_id' => $attempt->exam_id,
            'account_id' => $attempt->account_id,
            'status' => $attempt->status,
            'score' => $attempt->score,
            'answers' => $attempt->answers,
            'admin' => session('admin_user.username', 'Administrator'),
        ]);
        $attempt->delete();

        return redirect()->route('admin.ppdb.exams')->with('success', "Data ujian {$name} dihapus. Peserta dapat mengikuti ujian ini lagi dari awal.");
    }

    public function studentIndex(ExamEligibilityService $eligibility, ExamScoring $scoring)
    {
        [$account, $registration] = $this->studentRecords();
        $missing = $eligibility->missingRequirements($registration);
        $allowedTypes = Exam::typesForMajor($registration?->form_data['major'] ?? null);

        $exams = Exam::withCount('questions')
            ->whereIn('type', $allowedTypes)
            ->orderBy('id')
            ->get()
            ->map(function (Exam $exam) use ($account, $scoring) {
                $exam->attempt = $account
                    ? $exam->attempts()->where('account_id', $account->id)->first()
                    : null;
                $exam->subjectScores = $exam->results_released && $exam->attempt?->score !== null
                    ? $scoring->summarize($exam->questions()->get(['id', 'position', 'subject', 'correct_option']), $exam->attempt)['subjects']
                    : [];
                return $exam;
            });

        return response()->view('ppdb.exams', [
            'exams' => $exams,
            'missingRequirements' => $missing,
            'types' => self::TYPES,
            'eligible' => empty($missing),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function start(Request $request, Exam $exam, ExamEligibilityService $eligibility)
    {
        [$account, $registration] = $this->studentRecords();
        abort_unless($account && $registration, 403);
        abort_unless(in_array($exam->type, $this->allowedTypes($registration), true), 403);

        $missing = $eligibility->missingRequirements($registration);
        if ($missing) {
            return redirect()->route('exams.index')->with('warning', 'Selesaikan semua persyaratan PPDB sebelum memulai ujian.');
        }
        if (!$exam->published || !$exam->questions()->exists()) {
            return redirect()->route('exams.index')->with('warning', 'Ujian belum tersedia.');
        }
        if (!$exam->starts_at || !$exam->ends_at || now()->lt($exam->starts_at) || now()->gt($exam->ends_at)) {
            return redirect()->route('exams.index')->with('warning', 'Ujian hanya dapat dimulai pada jadwal yang ditentukan.');
        }

        // Token hanya diminta saat memulai; masuk kembali ke sesi yang sudah ada tidak memerlukannya.
        if ($exam->access_token && !$exam->attempts()->where('account_id', $account->id)->exists()) {
            // Dibatasi per akun, bukan per IP: satu sekolah bisa berbagi IP yang sama.
            $limiterKey = "exam-token:{$exam->id}:{$account->id}";
            if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
                return redirect()->route('exams.index')->with('warning', 'Terlalu banyak percobaan token. Coba lagi dalam ' . RateLimiter::availableIn($limiterKey) . ' detik.');
            }
            $input = $request->input('access_token');
            if (!is_string($input) || !hash_equals($exam->access_token, Str::upper(trim($input)))) {
                RateLimiter::hit($limiterKey, 60);
                return redirect()->route('exams.index')->with('warning', 'Token ujian salah. Minta token kepada pengawas.');
            }
            RateLimiter::clear($limiterKey);
        }

        $attempt = ExamAttempt::firstOrCreate(
            ['exam_id' => $exam->id, 'account_id' => $account->id],
            $this->newAttemptData($exam)
        );

        if ($attempt->ends_at->isPast() && in_array($attempt->status, ['in_progress', 'suspended'], true)) {
            $this->finishAttempt($attempt, 'submitted');
        }
        if (in_array($attempt->status, ['submitted', 'terminated'], true)) {
            return redirect()->route('exams.index')->with('info', 'Ujian ini sudah selesai.');
        }

        session(['exam_mode' => true]);
        return redirect()->route('exams.take', $exam);
    }

    public function take(Exam $exam, ExamEligibilityService $eligibility)
    {
        [$account, $registration] = $this->studentRecords();
        abort_unless($account && $registration, 403);
        abort_unless(in_array($exam->type, $this->allowedTypes($registration), true), 403);

        $missing = $eligibility->missingRequirements($registration);
        if ($missing) {
            return redirect()->route('exams.index')->with('warning', 'Persyaratan ujian belum lengkap.');
        }

        $attempt = ExamAttempt::where('exam_id', $exam->id)->where('account_id', $account->id)->firstOrFail();
        if ($attempt->ends_at->isPast() && in_array($attempt->status, ['in_progress', 'suspended'], true)) {
            $this->finishAttempt($attempt, 'submitted');
            $attempt->refresh();
        }

        if ($attempt->status === 'submitted' || $attempt->status === 'terminated') {
            return redirect()->route('exams.index')->with('info', 'Ujian ini sudah berakhir.');
        }

        session(['exam_mode' => true]);
        $questionsById = $exam->questions()->whereIn('id', $attempt->question_order ?? [])->get()->keyBy('id');
        $stage = $this->stage($attempt, $questionsById);
        $questions = collect($this->stageQuestionIds($attempt, $questionsById))
            ->map(function ($id) use ($questionsById, $attempt) {
                $question = $questionsById->get($id);
                if (!$question) {
                    return null;
                }
                $scale = $question->isScale();
                $scaleTexts = ExamQuestion::SCALE_LABELS;
                $options = [];
                foreach ($attempt->option_orders[$question->id] ?? array_keys($question->options) as $index => $optionKey) {
                    if (isset($question->options[$optionKey])) {
                        $options[] = [
                            'key' => $optionKey,
                            'label' => $scale ? null : chr(65 + $index),
                            'text' => $scale ? $scaleTexts[$optionKey] : $question->options[$optionKey],
                        ];
                    }
                }
                return [
                    'id' => $question->id,
                    // Nama aspek tidak diperlihatkan ke siswa.
                    'section' => $scale ? 'Kesiapan Sekolah' : $question->subject,
                    'scale' => $scale,
                    'question' => $question->question,
                    'options' => $options,
                ];
            })
            ->filter()
            ->values();

        return response()->view('ppdb.exam-take', [
            'exam' => $exam,
            'attempt' => $attempt,
            'questions' => $questions,
            'stage' => $stage,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function saveAnswer(Request $request, Exam $exam)
    {
        $data = $request->validate([
            'answers' => ['required', 'array', 'max:500'],
            'answers.*' => ['nullable', 'in:A,B,C,D'],
        ]);
        $attemptId = $this->ownedAttempt($exam)->id;

        return DB::transaction(function () use ($exam, $attemptId, $data) {
            // Semua jawaban ada di satu kolom: kunci baris agar request bersamaan tidak saling menimpa.
            $attempt = ExamAttempt::lockForUpdate()->findOrFail($attemptId);
            if (!$this->ensureActive($attempt)) {
                return response()->json(['message' => 'Sesi ujian tidak aktif atau waktu telah habis.'], 409);
            }

            // Hanya soal tahap yang sedang dibuka; tes akademik terkunci setelah lanjut.
            $allowedIds = array_map('strval', $this->stageQuestionIds($attempt, $exam->questions()->get(['id', 'subject'])->keyBy('id')));
            $questions = ExamQuestion::where('exam_id', $exam->id)
                ->whereIn('id', array_keys($data['answers']))
                ->get()
                ->keyBy('id');
            $answers = $attempt->answers ?? [];

            foreach ($data['answers'] as $questionId => $answer) {
                $question = $questions->get($questionId);
                abort_unless($question && in_array((string) $questionId, $allowedIds, true), 422);
                abort_if($answer !== null && !array_key_exists($answer, $question->options), 422);

                if ($answer === null) {
                    unset($answers[$questionId]);
                } else {
                    $answers[$questionId] = $answer;
                }
            }
            $attempt->update(['answers' => $answers]);

            return response()->json(['saved' => true, 'saved_at' => now()->toIso8601String()]);
        });
    }

    public function violation(Exam $exam)
    {
        $attempt = $this->ownedAttempt($exam);
        if (!$this->ensureActive($attempt)) {
            return response()->json(['status' => $attempt->status], 409);
        }
        if ($attempt->last_violation_at && $attempt->last_violation_at->diffInSeconds(now()) < 2) {
            return response()->json(['status' => $attempt->status, 'violations' => $attempt->violations]);
        }

        $violations = $attempt->violations + 1;
        $status = $violations > 3 ? 'terminated' : 'suspended';
        $violationLog = $attempt->violation_log ?? [];
        $violationLog[] = [
            'event' => 'visibility_hidden',
            'occurred_at' => now()->toIso8601String(),
            'violation' => $violations,
        ];
        $attempt->update([
            'violations' => $violations,
            'last_violation_at' => now(),
            'violation_log' => $violationLog,
            'status' => $status,
            'completed_at' => $status === 'terminated' ? now() : null,
        ]);
        if ($status === 'terminated') {
            $this->calculateScore($attempt);
            session()->forget('exam_mode');
        }

        return response()->json(['status' => $status, 'violations' => $violations]);
    }

    public function resume(Exam $exam)
    {
        $attempt = $this->ownedAttempt($exam);
        if ($attempt->status !== 'suspended' || $attempt->violations > 3 || $attempt->ends_at->isPast()) {
            return redirect()->route('exams.index')->with('warning', 'Sesi ujian tidak dapat dilanjutkan.');
        }
        $attempt->update(['status' => 'in_progress']);
        session(['exam_mode' => true]);

        return redirect()->route('exams.take', $exam);
    }

    public function submit(Exam $exam)
    {
        $attempt = $this->ownedAttempt($exam);
        if (in_array($attempt->status, ['in_progress', 'suspended'], true) && $attempt->ends_at->isPast()) {
            $this->finishAttempt($attempt, 'submitted');
            session()->forget('exam_mode');
            return redirect()->route('exams.index')->with('success', 'Waktu ujian berakhir. Jawaban yang tersimpan telah dikirim.');
        }
        if (!$this->ensureActive($attempt)) {
            return redirect()->route('exams.index')->with('warning', 'Sesi ujian sudah tidak aktif.');
        }
        if ($this->stage($attempt, $exam->questions()->get(['id', 'subject'])->keyBy('id')) === 'academic') {
            return redirect()->route('exams.take', $exam)->with('warning', 'Lanjutkan ke tes non akademik terlebih dahulu.');
        }
        $this->finishAttempt($attempt, 'submitted');
        session()->forget('exam_mode');

        return redirect()->route('exams.index')->with('success', 'Jawaban ujian berhasil dikirim.');
    }

    public function continueToNonAcademic(Exam $exam)
    {
        $attempt = $this->ownedAttempt($exam);
        if (!$this->ensureActive($attempt)) {
            if ($attempt->status === 'submitted') {
                session()->forget('exam_mode');
                return redirect()->route('exams.index')->with('success', 'Waktu ujian berakhir. Jawaban yang tersimpan telah dikirim.');
            }
            return redirect()->route('exams.index')->with('warning', 'Sesi ujian sudah tidak aktif.');
        }
        if (!$attempt->academic_finished_at) {
            $attempt->update(['academic_finished_at' => now()]);
        }

        return redirect()->route('exams.take', $exam);
    }

    /** 'academic' atau 'non_academic'; null bila paket hanya berisi satu kelompok. */
    private function stage(ExamAttempt $attempt, $questionsById): ?string
    {
        [$nonAcademic, $academic] = $questionsById->partition(fn (ExamQuestion $question) => $question->isNonAcademic());
        if ($nonAcademic->isEmpty() || $academic->isEmpty()) {
            return null;
        }

        return $attempt->academic_finished_at ? 'non_academic' : 'academic';
    }

    private function stageQuestionIds(ExamAttempt $attempt, $questionsById): array
    {
        $ids = $attempt->question_order ?? [];
        $stage = $this->stage($attempt, $questionsById);
        if ($stage === null) {
            return $ids;
        }

        return array_values(array_filter($ids, fn ($id) => $questionsById->has($id)
            && $questionsById->get($id)->isNonAcademic() === ($stage === 'non_academic')));
    }

    private function studentRecords(): array
    {
        $accountId = session('account_id');
        $email = session('email');
        $account = $accountId
            ? PpdbAccount::with('registration')->where('id', $accountId)->orWhere('remote_id', $accountId)->first()
            : PpdbAccount::with('registration')->where('email', $email)->first();

        return [$account, $account?->registration];
    }

    private function allowedTypes(PpdbRegistration $registration): array
    {
        return Exam::typesForMajor($registration->form_data['major'] ?? null);
    }

    private function newAttemptData(Exam $exam): array
    {
        // Soal tetap berkelompok per mapel (diacak di dalam kelompoknya). Pernyataan
        // kesiapan selalu di akhir, mengikuti urutan dokumen.
        [$scale, $academic] = $exam->questions()->get()->partition(fn (ExamQuestion $question) => $question->isScale());
        $questions = $academic
            ->groupBy(fn (ExamQuestion $question) => (string) $question->subject)
            // Mapel akademik dulu, baru TPA (non akademik).
            ->sortBy(fn ($group) => (int) $group->first()->isNonAcademic())
            ->flatMap(fn ($group) => $exam->shuffle_questions ? $group->shuffle() : $group)
            ->concat($scale)
            ->values();
        $optionOrders = [];
        foreach ($questions as $question) {
            $keys = array_keys($question->options);
            if ($exam->shuffle_options && !$question->isScale()) {
                shuffle($keys);
            }
            $optionOrders[$question->id] = $keys;
        }
        $startedAt = now();
        $endsAt = $startedAt->copy()->addMinutes($exam->duration_minutes);
        if ($exam->ends_at && $exam->ends_at->lt($endsAt)) {
            $endsAt = $exam->ends_at;
        }

        return [
            'status' => 'in_progress',
            'started_at' => $startedAt,
            'ends_at' => $endsAt,
            'question_order' => $questions->pluck('id')->all(),
            'option_orders' => $optionOrders,
            'answers' => [],
        ];
    }

    private function ownedAttempt(Exam $exam): ExamAttempt
    {
        $accountId = session('account_id');
        abort_unless($accountId, 403);

        return ExamAttempt::where('exam_id', $exam->id)
            ->where('account_id', $accountId)
            ->firstOrFail();
    }

    private function ensureActive(ExamAttempt $attempt): bool
    {
        if ($attempt->status !== 'in_progress') {
            return false;
        }
        if ($attempt->ends_at->isPast()) {
            $this->finishAttempt($attempt, 'submitted');
            return false;
        }
        return true;
    }

    /**
     * Tutup sesi yang waktunya habis tetapi pesertanya tidak kembali, agar nilainya muncul.
     * Dijalankan saat admin membuka data hasil, jadi tidak memerlukan cron di hosting.
     */
    private function closeExpiredAttempts(): void
    {
        ExamAttempt::whereIn('status', ['in_progress', 'suspended'])
            ->where('ends_at', '<=', now())
            ->get()
            ->each(fn (ExamAttempt $attempt) => $this->finishAttempt($attempt, 'submitted'));
    }

    private function finishAttempt(ExamAttempt $attempt, string $status): void
    {
        // Bila waktu sudah habis, catat batas waktunya, bukan saat sistem menutup sesi.
        $completedAt = $attempt->ends_at->isPast() ? $attempt->ends_at : now();
        $attempt->update(['status' => $status, 'completed_at' => $completedAt]);
        $this->calculateScore($attempt);
    }

    private function calculateScore(ExamAttempt $attempt): void
    {
        // Tanpa isi soal: soal bergambar berukuran besar dan tidak diperlukan untuk menilai.
        $questions = ExamQuestion::where('exam_id', $attempt->exam_id)
            ->get(['id', 'position', 'subject', 'correct_option']);
        // Baca ulang: jawaban bisa tersimpan setelah $attempt dimuat (misalnya tepat saat dikirim).
        $summary = app(ExamScoring::class)->summarize($questions, $attempt->fresh());
        // Nilai akhir hanya dari soal akademik; kesiapan sekolah dilaporkan terpisah.
        $attempt->update(['score' => $summary['score']]);
    }

    private function templateDocumentXml(): string
    {
        $escape = fn ($value) => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $rows = [
            ['Nomor', 'Mapel', 'Pertanyaan', 'A', 'B', 'C', 'D', 'Kunci'],
            ['1', 'Matematika', 'Tulis pertanyaan di sini', 'Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D', 'A'],
            ['2', 'Kesiapan: Kemandirian', 'Tulis pernyataan positif di sini', ...array_values(ExamQuestion::SCALE_LABELS), '+'],
            ['3', 'Kesiapan: Kemandirian', 'Tulis pernyataan negatif di sini', ...array_values(ExamQuestion::SCALE_LABELS), '-'],
        ];
        $tableRows = '';
        foreach ($rows as $row) {
            $cells = '';
            foreach ($row as $value) {
                $cells .= '<w:tc><w:tcPr><w:tcW w:w="1800" w:type="dxa"/></w:tcPr><w:p><w:r><w:t xml:space="preserve">' . $escape($value) . '</w:t></w:r></w:p></w:tc>';
            }
            $tableRows .= '<w:tr>' . $cells . '</w:tr>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . '<w:p><w:r><w:t>Template Import Soal Ujian PPDB</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Isi satu baris untuk setiap soal. Jangan mengubah urutan atau nama kolom. Pilihan wajib A-D dan kunci berisi A, B, C, atau D.</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Mapel: nilai dihitung terpisah untuk setiap nama, jadi tulis sama persis antarbaris.</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Skala kesiapan: Mapel diawali "Kesiapan: " lalu nama aspek, pilihan Sangat Sesuai, Sesuai, Tidak Sesuai, Sangat Tidak Sesuai, kunci + (positif) atau - (negatif, skor dibalik).</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Gambar (PNG/JPG/GIF, maks. 1 MB) dan rumus (Insert &gt; Equation) boleh diletakkan di sel Pertanyaan atau pilihan.</w:t></w:r></w:p>'
            . '<w:tbl><w:tblPr><w:tblStyle w:val="TableGrid"/></w:tblPr>' . $tableRows . '</w:tbl>'
            . '<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/><w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720"/></w:sectPr>'
            . '</w:body></w:document>';
    }
}
