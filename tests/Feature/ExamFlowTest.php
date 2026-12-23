<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use App\Services\ExamResultExportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class ExamFlowTest extends TestCase
{
    public function test_admin_can_configure_exam_and_import_docx_questions(): void
    {
        $exam = null;
        $docx = $this->makeDocx();
        $duplicateDocx = null;
        try {
            $this->withSession(['admin_api_token' => 'admin-token', 'is_admin' => true])
                ->get('/admin/ppdb/exams/template')
                ->assertOk()
                ->assertDownload('template-soal-ujian-ppdb.docx');

            $this->withSession(['admin_api_token' => 'admin-token', 'is_admin' => true])
                ->post('/admin/ppdb/exams', [
                    'type' => 'general',
                    'title' => 'Tes Umum',
                    'instructions' => 'Kerjakan dengan teliti.',
                    'duration_minutes' => 45,
                    'starts_at' => now()->subMinute()->format('Y-m-d H:i:s'),
                    'ends_at' => now()->addHour()->format('Y-m-d H:i:s'),
                    'published' => '1',
                    'shuffle_questions' => '1',
                    'shuffle_options' => '1',
                ])
                ->assertRedirect('/admin/ppdb/exams');

            $exam = Exam::where('type', 'general')->firstOrFail();
            $upload = new UploadedFile(
                $docx,
                'questions.docx',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                null,
                true
            );

            $this->withSession(['admin_api_token' => 'admin-token', 'is_admin' => true])
                ->post(route('admin.ppdb.exams.preview', $exam), ['questions_file' => $upload])
                ->assertRedirect('/admin/ppdb/exams');

            $previewKey = session('exam_import_preview_key');
            $this->assertNotEmpty($previewKey);
            $this->assertSame('Apa warna langit cerah?', session('exam_import_preview.questions.0.question'));

            $this->withSession(['admin_api_token' => 'admin-token', 'is_admin' => true])
                ->post(route('admin.ppdb.exams.import', $exam), ['preview_key' => $previewKey])
                ->assertRedirect('/admin/ppdb/exams')
                ->assertSessionHas('success');

            $this->assertSame(1, $exam->questions()->count());
            $this->assertSame('B', $exam->questions()->first()->correct_option);

            $duplicateDocx = $this->makeDocx([
                ['Nomor', 'Pertanyaan', 'A', 'B', 'C', 'D', 'Kunci'],
                ['1', 'Soal sama?', 'Satu', 'Dua', 'Tiga', 'Empat', 'A'],
                ['2', 'soal   SAMA?', 'Satu', 'Dua', 'Tiga', 'Empat', 'B'],
            ]);
            $invalidUpload = new UploadedFile(
                $duplicateDocx,
                'duplicate-questions.docx',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                null,
                true
            );
            $this->withSession(['admin_api_token' => 'admin-token', 'is_admin' => true])
                ->post(route('admin.ppdb.exams.preview', $exam), ['questions_file' => $invalidUpload])
                ->assertSessionHasErrors('questions_file');
            $this->assertSame(1, $exam->questions()->count());
        } finally {
            if ($exam) {
                $exam->delete();
            }
            if (File::exists($docx)) {
                File::delete($docx);
            }
            if ($duplicateDocx && File::exists($duplicateDocx)) {
                File::delete($duplicateDocx);
            }
        }
    }

    public function test_student_gets_only_major_specific_exams_after_meeting_requirements(): void
    {
        [$account, $registration] = $this->createEligibleStudent('bahasa');
        $exams = collect();
        try {
            foreach (['general' => 'Tes Umum', 'language' => 'Tes Bahasa', 'ict' => 'Tes ICT'] as $type => $title) {
                $exam = Exam::create([
                    'type' => $type,
                    'title' => $title,
                    'duration_minutes' => 30,
                    'published' => true,
                    'starts_at' => now()->subMinute(),
                    'ends_at' => now()->addHour(),
                    'shuffle_questions' => false,
                    'shuffle_options' => false,
                ]);
                $exam->questions()->create([
                    'position' => 1,
                    'question' => 'Contoh?',
                    'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'],
                    'correct_option' => 'A',
                ]);
                $exams->push($exam);
            }

            $response = $this->withSession([
                'api_token' => 'local_auth_' . $account->id,
                'account_id' => $account->id,
                'email' => $account->email,
            ])->get('/exams');

            $response->assertOk();
            $response->assertSee('Tes Bahasa');
            $response->assertDontSee('Tes Umum');
            $response->assertDontSee('Tes ICT');

            $this->withSession([
                'api_token' => 'local_auth_' . $account->id,
                'account_id' => $account->id,
                'email' => $account->email,
            ])->get('/dashboard')->assertRedirect('/exams');

            $formData = $registration->form_data;
            $formData['identity']['family_card_number'] = '';
            $registration->update(['form_data' => $formData]);
            $this->withSession([
                'api_token' => 'local_auth_' . $account->id,
                'account_id' => $account->id,
                'email' => $account->email,
            ])->post(route('exams.start', $exams->firstWhere('type', 'language')))
                ->assertRedirect(route('exams.index'));
            $this->assertDatabaseMissing('exam_attempts', [
                'exam_id' => $exams->firstWhere('type', 'language')->id,
                'account_id' => $account->id,
            ]);
        } finally {
            $exams->each->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_student_can_take_exam_with_only_the_form_filled_without_payment_or_documents(): void
    {
        [$account, $registration] = $this->createEligibleStudent('bahasa');
        $formData = $registration->form_data;
        unset($formData['documents']);
        $registration->update(['payment_status' => 'unpaid', 'form_data' => $formData]);

        $exam = Exam::create([
            'type' => 'language',
            'title' => 'Tes Bahasa Tanpa Syarat Bayar',
            'duration_minutes' => 30,
            'published' => true,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'shuffle_questions' => false,
            'shuffle_options' => false,
        ]);
        $exam->questions()->create([
            'position' => 1,
            'question' => 'Contoh?',
            'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'],
            'correct_option' => 'A',
        ]);

        try {
            $session = [
                'api_token' => 'local_auth_' . $account->id,
                'account_id' => $account->id,
                'email' => $account->email,
            ];

            $this->withSession($session)->get('/exams')
                ->assertOk()
                ->assertSee('Tes Bahasa Tanpa Syarat Bayar')
                ->assertDontSee('Pembayaran terverifikasi')
                ->assertDontSee('Kartu Keluarga');

            $this->withSession($session)->post(route('exams.start', $exam));
            $this->assertDatabaseHas('exam_attempts', [
                'exam_id' => $exam->id,
                'account_id' => $account->id,
            ]);
        } finally {
            $exam->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_admin_can_export_exam_results_to_excel(): void
    {
        [$account, $registration] = $this->createEligibleStudent('bahasa');
        $exam = Exam::create([
            'type' => 'language',
            'title' => 'Tes Bahasa',
            'duration_minutes' => 30,
            'published' => true,
            'shuffle_questions' => false,
            'shuffle_options' => false,
        ]);
        $exportPath = null;

        try {
            $account->update(['phone' => '081234567890']);
            ExamAttempt::create([
                'exam_id' => $exam->id,
                'account_id' => $account->id,
                'status' => 'submitted',
                'started_at' => now()->subMinutes(10),
                'ends_at' => now()->addMinutes(20),
                'completed_at' => now(),
                'violations' => 1,
                'question_order' => [],
                'option_orders' => [],
                'answers' => [],
                'score' => 85,
            ]);

            $this->withSession(['admin_api_token' => 'admin-token', 'is_admin' => true])
                ->get(route('admin.ppdb.exams.results.export', $exam))
                ->assertOk()
                ->assertDownload();

            $exportPath = app(ExamResultExportService::class)->generateXlsx($exam);
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($exportPath));
            $worksheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();

            $this->assertStringContainsString('Siswa Ujian', $worksheet);
            $this->assertStringContainsString($account->email, $worksheet);
            $this->assertStringContainsString('081234567890', $worksheet);
            $this->assertStringContainsString('Bahasa', $worksheet);
            $this->assertStringContainsString('Tes Bahasa', $worksheet);
            $this->assertStringContainsString('Selesai', $worksheet);
            $this->assertStringContainsString('85.00', $worksheet);
        } finally {
            if ($exportPath && File::exists($exportPath)) {
                File::delete($exportPath);
            }
            $exam->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_student_returns_to_normal_portal_after_submitting_all_required_exams(): void
    {
        [$account, $registration] = $this->createEligibleStudent('bahasa');
        $exams = collect();
        try {
            foreach (['general' => 'Tes Umum', 'language' => 'Tes Bahasa'] as $type => $title) {
                $exam = Exam::create([
                    'type' => $type,
                    'title' => $title,
                    'duration_minutes' => 30,
                    'published' => true,
                    'starts_at' => now()->subMinute(),
                    'ends_at' => now()->addHour(),
                    'shuffle_questions' => false,
                    'shuffle_options' => false,
                ]);
                $question = $exam->questions()->create([
                    'position' => 1,
                    'question' => 'Contoh?',
                    'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'],
                    'correct_option' => 'A',
                ]);
                ExamAttempt::create([
                    'exam_id' => $exam->id,
                    'account_id' => $account->id,
                    'status' => 'submitted',
                    'started_at' => now()->subMinutes(10),
                    'ends_at' => now()->addMinutes(20),
                    'completed_at' => now(),
                    'question_order' => [$question->id],
                    'option_orders' => [$question->id => ['A', 'B', 'C', 'D']],
                    'answers' => [$question->id => 'A'],
                    'score' => 100,
                ]);
                $exams->push($exam);
            }

            $this->withSession([
                'api_token' => 'local_auth_' . $account->id,
                'account_id' => $account->id,
                'email' => $account->email,
                'exam_mode' => true,
            ])->get('/dashboard')
                ->assertOk()
                ->assertSessionMissing('exam_mode');
        } finally {
            $exams->each->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_student_answers_are_saved_and_departure_suspends_then_terminates_after_fourth_violation(): void
    {
        [$account, $registration] = $this->createEligibleStudent('ict');
        $exam = null;
        try {
            $exam = Exam::create([
                'type' => 'general',
                'title' => 'Tes Umum',
                'duration_minutes' => 30,
                'published' => true,
                'starts_at' => now()->subMinute(),
                'ends_at' => now()->addHour(),
                'shuffle_questions' => false,
                'shuffle_options' => false,
            ]);
            $question = $exam->questions()->create([
                'position' => 1,
                'question' => 'Dua tambah dua?',
                'options' => ['A' => '3', 'B' => '4', 'C' => '5', 'D' => '6'],
                'correct_option' => 'B',
            ]);
            $session = [
                'api_token' => 'local_auth_' . $account->id,
                'account_id' => $account->id,
                'email' => $account->email,
                'full_name' => $account->full_name,
            ];

            $this->withSession($session)
                ->post(route('exams.start', $exam))
                ->assertRedirect(route('exams.take', $exam));
            $this->withSession($session)->get(route('exams.take', $exam))
                ->assertOk()
                ->assertSee('Dua tambah dua?')
                ->assertDontSee('correct_option');
            $this->withSession($session)->get('/dashboard')->assertRedirect(route('exams.take', $exam));

            $this->withSession($session)->postJson(route('exams.answers', $exam), [
                'answers' => [$question->id => 'B'],
            ])->assertOk()->assertJsonPath('saved', true);

            for ($violation = 1; $violation <= 4; $violation++) {
                $response = $this->withSession($session)->postJson(route('exams.violation', $exam));
                $expectedStatus = $violation > 3 ? 'terminated' : 'suspended';
                $response->assertOk()->assertJsonPath('status', $expectedStatus);

                if ($violation < 4) {
                    $this->withSession($session)->post(route('exams.resume', $exam))
                        ->assertRedirect(route('exams.take', $exam));
                    $attempt = ExamAttempt::where('exam_id', $exam->id)->firstOrFail();
                    $attempt->update(['last_violation_at' => now()->subSeconds(3)]);
                }
            }

            $attempt = ExamAttempt::where('exam_id', $exam->id)->firstOrFail();
            $this->assertSame('terminated', $attempt->status);
            $this->assertSame(4, $attempt->violations);
            $this->assertSame('B', $attempt->answers[(string) $question->id] ?? $attempt->answers[$question->id]);
            $this->assertSame(100.0, (float) $attempt->score);

            // Dihentikan sistem: tidak ada lagi yang bisa dikerjakan, portal terbuka.
            $this->withSession($session)->get('/dashboard')->assertOk();
            $this->withSession($session)->get('/exams')->assertDontSee('Nilai:');
            $this->withSession(['admin_api_token' => 'admin-token', 'is_admin' => true])
                ->get(route('admin.ppdb.exams'))
                ->assertOk()
                ->assertSee('Dua tambah dua?')
                ->assertSee('Jawaban peserta');

            $exam->update(['results_released' => true]);
            $this->withSession($session)->get('/exams')->assertSee('Nilai: 100.00');

            $this->withSession(['admin_api_token' => 'admin-token', 'is_admin' => true])
                ->post(route('admin.ppdb.exams.attempts.reopen', $attempt))
                ->assertRedirect('/admin/ppdb/exams')
                ->assertSessionHas('success');

            $attempt->refresh();
            $this->assertSame('in_progress', $attempt->status);
            $this->assertSame(0, $attempt->violations);
            $this->assertNull($attempt->score);
            $this->assertSame('B', $attempt->answers[(string) $question->id] ?? $attempt->answers[$question->id]);
            $violationLog = $attempt->violation_log;
            $this->assertSame('reopened_by_admin', $violationLog[count($violationLog) - 1]['event']);
            $this->assertTrue($attempt->ends_at->isFuture());
            // Dibuka kembali oleh admin: portal terkunci lagi.
            $this->withSession($session)->get('/dashboard')->assertRedirect(route('exams.take', $exam));
        } finally {
            if ($exam) {
                $exam->delete();
            }
            $registration->delete();
            $account->delete();
        }
    }

    public function test_answers_are_saved_in_one_batch_and_an_invalid_batch_changes_nothing(): void
    {
        [$account, $registration] = $this->createEligibleStudent('reguler');
        $exam = null;
        try {
            $exam = Exam::create([
                'type' => 'general',
                'title' => 'Tes Umum',
                'duration_minutes' => 30,
                'published' => true,
                'starts_at' => now()->subMinute(),
                'ends_at' => now()->addHour(),
                'shuffle_questions' => false,
                'shuffle_options' => false,
            ]);
            $ids = collect([1, 2])->map(fn ($position) => $exam->questions()->create([
                'position' => $position,
                'question' => "Soal {$position}?",
                'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'],
                'correct_option' => 'A',
            ])->id);
            $session = [
                'api_token' => 'local_auth_' . $account->id,
                'account_id' => $account->id,
                'email' => $account->email,
            ];
            $this->withSession($session)->post(route('exams.start', $exam));

            $this->withSession($session)->postJson(route('exams.answers', $exam), [
                'answers' => [$ids[0] => 'A', $ids[1] => 'B'],
            ])->assertOk();

            $this->withSession($session)->postJson(route('exams.answers', $exam), [
                'answers' => [$ids[0] => 'C', 999999 => 'A'],
            ])->assertStatus(422);

            $attempt = ExamAttempt::where('exam_id', $exam->id)->firstOrFail();
            $this->assertSame([$ids[0] => 'A', $ids[1] => 'B'], $attempt->answers);

            $this->withSession($session)->post(route('exams.submit', $exam));
            $this->assertSame(50.0, (float) $attempt->refresh()->score);
        } finally {
            $exam?->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_admin_view_closes_expired_attempts_and_fixing_a_key_rescores_them(): void
    {
        [$account, $registration] = $this->createEligibleStudent('reguler');
        $exam = null;
        try {
            $exam = Exam::create([
                'type' => 'general',
                'title' => 'Tes Umum',
                'duration_minutes' => 30,
                'published' => true,
            ]);
            $question = $exam->questions()->create([
                'position' => 1,
                'question' => 'Dua tambah dua?',
                'options' => ['A' => '3', 'B' => '4', 'C' => '5', 'D' => '6'],
                'correct_option' => 'A',
            ]);
            $attempt = ExamAttempt::create([
                'exam_id' => $exam->id,
                'account_id' => $account->id,
                'status' => 'suspended',
                'started_at' => now()->subHour(),
                'ends_at' => now()->subMinutes(30),
                'question_order' => [$question->id],
                'option_orders' => [],
                'answers' => [$question->id => 'B'],
            ]);
            $admin = ['admin_api_token' => 'admin-token', 'is_admin' => true];

            $this->withSession($admin)->get(route('admin.ppdb.exams'))->assertOk();

            $attempt->refresh();
            $this->assertSame('submitted', $attempt->status);
            $this->assertSame(0.0, (float) $attempt->score);
            $this->assertSame($attempt->ends_at->timestamp, $attempt->completed_at->timestamp);

            $this->withSession($admin)
                ->put(route('admin.ppdb.exams.answer-keys', $exam), ['keys' => [$question->id => 'B']])
                ->assertRedirect('/admin/ppdb/exams')
                ->assertSessionHas('success');

            $this->assertSame('B', $question->refresh()->correct_option);
            $this->assertSame(100.0, (float) $attempt->refresh()->score);
        } finally {
            $exam?->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_portal_is_locked_only_by_the_exam_of_the_chosen_class(): void
    {
        [$account, $registration] = $this->createEligibleStudent('bahasa');
        $exams = collect();
        try {
            foreach (['general', 'language'] as $type) {
                $exam = Exam::create([
                    'type' => $type,
                    'title' => $type,
                    'duration_minutes' => 30,
                    'published' => true,
                    'starts_at' => now()->subMinute(),
                    'ends_at' => now()->addHour(),
                ]);
                $exam->questions()->create([
                    'position' => 1,
                    'question' => 'Contoh?',
                    'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'],
                    'correct_option' => 'A',
                ]);
                $exams->push($exam);
            }
            $session = [
                'api_token' => 'local_auth_' . $account->id,
                'account_id' => $account->id,
                'email' => $account->email,
            ];

            $this->withSession($session)->get('/dashboard')->assertRedirect('/exams');

            // Paket Bahasa belum dibuka: paket lain yang terbuka tidak mengunci siswa Bahasa.
            $exams[1]->update(['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)]);
            $this->withSession($session)->get('/dashboard')->assertOk();
        } finally {
            $exams->each->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_word_import_keeps_images_formulas_and_formatting_and_rejects_the_rest(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $text = fn (string $value, string $properties = '') => "<w:r>{$properties}<w:t>{$value}</w:t></w:r>";
        $cell = fn (string ...$paragraphs) => '<w:tc>' . implode('', array_map(fn ($p) => "<w:p>{$p}</w:p>", $paragraphs)) . '</w:tc>';
        $fraction = '<m:oMath><m:f><m:num><m:r><m:t>1</m:t></m:r></m:num><m:den><m:r><m:t>2</m:t></m:r></m:den></m:f></m:oMath>';
        $picture = '<w:r><w:drawing><a:blip r:embed="rId5"/></w:drawing></w:r>';

        $build = function (string $questionCell) use ($png, $text, $cell, $fraction) {
            $header = implode('', array_map(fn ($v) => $cell($text($v)), ['Nomor', 'Pertanyaan', 'A', 'B', 'C', 'D', 'Kunci']));
            $row = $cell($text('1')) . $questionCell . $cell($fraction)
                . $cell($text('x') . $text('2', '<w:rPr><w:vertAlign w:val="superscript"/></w:rPr>'))
                . $cell($text('a &lt; b')) . $cell($text('&lt;script&gt;', '<w:rPr><w:b/></w:rPr>')) . $cell($text('A'));
            $path = tempnam(sys_get_temp_dir(), 'ppdb-exam-rich-');
            $zip = new ZipArchive();
            $zip->open($path, ZipArchive::OVERWRITE);
            $zip->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
                . 'xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math" '
                . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
                . 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
                . "<w:body><w:tbl><w:tr>{$header}</w:tr><w:tr>{$row}</w:tr></w:tbl></w:body></w:document>");
            $zip->addFromString('word/_rels/document.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId5" Type="image" Target="media/image1.png"/></Relationships>');
            $zip->addFromString('word/media/image1.png', $png);
            $zip->close();

            return $path;
        };

        $valid = $build($cell($text('Perhatikan gambar.'), $picture));
        $invalid = $build($cell('<w:r><w:object/></w:r>'));
        try {
            $reader = app(\App\Services\DocxQuestionReader::class);
            $question = $reader->read($valid)[0];

            $this->assertStringContainsString('Perhatikan gambar.<br><img src="data:image/png;base64,', $question['question']);
            $this->assertStringContainsString('<mfrac><mrow><mn>1</mn></mrow><mrow><mn>2</mn></mrow></mfrac>', $question['options']['A']);
            $this->assertSame('<!--rich-->x<sup>2</sup>', $question['options']['B']);
            // Teks biasa tetap teks biasa dan di-escape saat ditampilkan.
            $this->assertSame('a < b', $question['options']['C']);
            $this->assertSame('a &lt; b', \App\Support\ExamContent::html($question['options']['C']));
            $this->assertSame('<b>&lt;script&gt;</b>', \App\Support\ExamContent::html($question['options']['D']));

            $this->expectExceptionMessage('Baris 2: rumus Equation 3.0/MathType');
            $reader->read($invalid);
        } finally {
            File::delete([$valid, $invalid]);
        }
    }

    public function test_scores_are_split_per_subject_and_readiness_is_reported_separately(): void
    {
        [$account, $registration] = $this->createEligibleStudent('ict');
        $exam = null;
        $docx = [];
        $exportPath = null;
        try {
            $header = ['Nomor', 'Mapel', 'Pertanyaan', 'A', 'B', 'C', 'D', 'Kunci'];
            $scale = ['SS', 'S', 'TS', 'STS'];
            $docx[] = $valid = $this->makeDocx([
                $header,
                ['1', 'Matematika', 'Dua tambah dua?', '3', '4', '5', '6', 'B'],
                ['2', 'Matematika', 'Satu tambah satu?', '2', '3', '4', '5', 'A'],
                ['3', 'PAI', 'Rukun Islam ada?', '4', '5', '6', '7', 'B'],
                ['4', 'kesiapan:  Kemandirian', 'Saya mandiri.', ...$scale, '+'],
                ['5', 'Kesiapan: Kemandirian', 'Saya selalu menunggu.', ...$scale, '–'],
            ]);
            $docx[] = $wrongScale = $this->makeDocx([$header, ['1', 'Kesiapan: Kemandirian', 'Saya.', 'STS', 'TS', 'S', 'SS', '+']]);

            $questions = app(\App\Services\DocxQuestionReader::class)->read($valid);
            $this->assertSame('Kesiapan: Kemandirian', $questions[3]['subject']);
            $this->assertSame('-', $questions[4]['correct_option']);
            $this->assertSame(\App\Models\ExamQuestion::SCALE_LABELS, $questions[3]['options']);
            $docx[] = $fullWords = $this->makeDocx([$header, ['1', 'Kesiapan: Kemandirian', 'Saya.', ' sangat  sesuai', 'Sesuai', 'TIDAK SESUAI', 'Sangat Tidak Sesuai', '+']]);
            $this->assertSame(\App\Models\ExamQuestion::SCALE_LABELS, app(\App\Services\DocxQuestionReader::class)->read($fullWords)[0]['options']);
            try {
                app(\App\Services\DocxQuestionReader::class)->read($wrongScale);
                $this->fail('Urutan skala yang salah harus ditolak.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('Sangat Sesuai, Sesuai, Tidak Sesuai, Sangat Tidak Sesuai', $exception->getMessage());
            }

            $exam = Exam::create([
                'type' => 'general',
                'title' => 'Tes Umum',
                'duration_minutes' => 30,
                'published' => true,
                'starts_at' => now()->subMinute(),
                'ends_at' => now()->addHour(),
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'results_released' => true,
            ]);
            foreach ($questions as $index => $question) {
                $exam->questions()->create($question + ['position' => $index + 1]);
            }
            $ids = $exam->questions()->pluck('id')->all();
            $session = [
                'api_token' => 'local_auth_' . $account->id,
                'account_id' => $account->id,
                'email' => $account->email,
            ];
            $admin = ['admin_api_token' => 'admin-token', 'is_admin' => true];
            $this->withSession($session)->post(route('exams.start', $exam));

            $attempt = ExamAttempt::where('exam_id', $exam->id)->firstOrFail();
            // Kesiapan di akhir dan tidak diacak; mapel tetap berkelompok.
            $this->assertSame([$ids[3], $ids[4]], array_slice($attempt->question_order, 3));
            $this->assertEqualsCanonicalizing([$ids[0], $ids[1]], array_slice($attempt->question_order, 0, 2));
            $this->assertSame(['A', 'B', 'C', 'D'], $attempt->option_orders[$ids[3]]);

            $this->withSession($session)->get(route('exams.take', $exam))
                ->assertOk()
                ->assertSee('Matematika')
                ->assertDontSee('Sangat Tidak Sesuai');

            // Benar 1 dari 2 Matematika, 1 dari 1 PAI; SS positif = 4, STS negatif = 4.
            $this->withSession($session)->postJson(route('exams.answers', $exam), [
                'answers' => [$ids[0] => 'B', $ids[1] => 'D', $ids[2] => 'B'],
            ])->assertOk();
            $this->withSession($session)->post(route('exams.continue', $exam));
            $this->withSession($session)->get(route('exams.take', $exam))
                ->assertSee('Sangat Sesuai')
                ->assertSee('Sangat Tidak Sesuai')
                ->assertDontSee('STS')
                ->assertDontSee('Kemandirian');
            $this->withSession($session)->postJson(route('exams.answers', $exam), [
                'answers' => [$ids[3] => 'A', $ids[4] => 'D'],
            ])->assertOk();
            $this->withSession($session)->post(route('exams.submit', $exam));

            $attempt->refresh();
            $this->assertSame(66.67, (float) $attempt->score);
            $summary = app(\App\Services\ExamScoring::class)->summarize($exam->questions()->get(), $attempt);
            $this->assertSame(50.0, $summary['subjects']['Matematika']['score']);
            $this->assertSame(100.0, $summary['subjects']['PAI']['score']);
            $this->assertSame(8, $summary['readiness']['total']);
            $this->assertSame('Kesiapan tampak kuat', $summary['readiness']['category']);
            $this->assertNotEmpty($summary['readiness']['aspects']['Kemandirian']['narrative']);

            $this->withSession($session)->get('/exams')->assertSee('Matematika')->assertDontSee('Kesiapan tampak kuat');
            $this->withSession($admin)->get(route('admin.ppdb.exams'))->assertOk()->assertSee('Kesiapan tampak kuat');

            $exportPath = app(ExamResultExportService::class)->generateXlsx($exam);
            $zip = new ZipArchive();
            $zip->open($exportPath);
            $worksheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();
            foreach (['Nilai Matematika', 'Nilai PAI', '50.00', 'Kemandirian: Skor', 'Kesiapan tampak kuat'] as $expected) {
                $this->assertStringContainsString($expected, $worksheet);
            }

            // Kunci skala hanya +/-, dan membalik sifat pernyataan mengubah profil.
            $this->withSession($admin)->put(route('admin.ppdb.exams.answer-keys', $exam), ['keys' => [$ids[3] => 'A']])->assertStatus(422);
            $this->withSession($admin)->put(route('admin.ppdb.exams.answer-keys', $exam), ['keys' => [$ids[3] => '-']])->assertSessionHas('success');
            $summary = app(\App\Services\ExamScoring::class)->summarize($exam->questions()->get(), $attempt->refresh());
            $this->assertSame(5, $summary['readiness']['total']);

            // Belum lengkap: hasil keseluruhan tidak boleh muncul.
            $attempt->update(['answers' => [$ids[3] => 'A']]);
            $summary = app(\App\Services\ExamScoring::class)->summarize($exam->questions()->get(), $attempt);
            $this->assertNull($summary['readiness']['total']);
            $this->assertNull($summary['readiness']['category']);
        } finally {
            if ($exportPath) {
                File::delete($exportPath);
            }
            File::delete($docx);
            $exam?->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_admin_can_edit_and_delete_questions_and_scores_follow(): void
    {
        [$account, $registration] = $this->createEligibleStudent('reguler');
        $exam = null;
        try {
            $exam = Exam::create(['type' => 'general', 'title' => 'Tes Umum', 'duration_minutes' => 30, 'published' => true]);
            $options = ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'];
            $rich = '<!--rich--><img src="data:image/png;base64,AAAA">';
            $first = $exam->questions()->create(['position' => 1, 'subject' => 'Matematika', 'question' => $rich, 'options' => $options, 'correct_option' => 'A']);
            $second = $exam->questions()->create(['position' => 2, 'subject' => 'PAI', 'question' => '<!--rich-->Baris satu<br>a &lt; b', 'options' => $options, 'correct_option' => 'A']);
            $third = $exam->questions()->create(['position' => 3, 'subject' => 'PAI', 'question' => 'Soal tiga', 'options' => $options, 'correct_option' => 'A']);
            $attempt = ExamAttempt::create([
                'exam_id' => $exam->id,
                'account_id' => $account->id,
                'status' => 'in_progress',
                'started_at' => now(),
                'ends_at' => now()->addHour(),
                'question_order' => [$first->id, $second->id, $third->id],
                'option_orders' => [],
                'answers' => [$first->id => 'B', $second->id => 'A', $third->id => 'C'],
            ]);
            $admin = ['admin_api_token' => 'admin-token', 'is_admin' => true];

            $this->withSession($admin)->get(route('admin.ppdb.exams.questions', $exam))
                ->assertOk()
                ->assertSee('Soal tiga')
                ->assertSee("Baris satu\na &lt; b", false);

            // Masih ada yang mengerjakan: tidak boleh menghapus.
            $this->withSession($admin)->delete(route('admin.ppdb.exams.questions.destroy', [$exam, $third]))
                ->assertSessionHas('error');
            $this->assertSame(3, $exam->questions()->count());
            $attempt->update(['status' => 'submitted', 'score' => 33.33]);

            // Gambar tetap bila kolomnya kosong; kunci baru menghitung ulang nilai.
            $this->withSession($admin)->put(route('admin.ppdb.exams.questions.update', [$exam, $first]), [
                'subject' => 'matematika', 'question' => '', 'options' => $options, 'correct_option' => 'B',
            ])->assertSessionHas('success');
            $this->assertSame($rich, $first->refresh()->question);
            $this->assertSame('B', $first->correct_option);
            $this->assertSame(66.67, (float) $attempt->refresh()->score);

            $this->withSession($admin)->put(route('admin.ppdb.exams.questions.update', [$exam, $second]), [
                'subject' => 'PAI', 'question' => "Baru\r\n<b>aman</b>", 'options' => ['A' => 'Ya'] + $options, 'correct_option' => 'A',
            ])->assertSessionHas('success');
            $this->assertSame('<!--rich-->Baru<br>&lt;b&gt;aman&lt;/b&gt;', $second->refresh()->question);
            $this->assertSame('Ya', $second->options['A']);

            foreach ([
                ['question' => 'X', 'options' => ['A' => ''] + $options, 'correct_option' => 'A', 'subject' => 'PAI'],
                ['question' => 'X', 'options' => $options, 'correct_option' => '+', 'subject' => 'PAI'],
                ['question' => 'X', 'options' => $options, 'correct_option' => 'A', 'subject' => 'Kesiapan: Emosi'],
            ] as $invalid) {
                $this->withSession($admin)->put(route('admin.ppdb.exams.questions.update', [$exam, $third]), $invalid)
                    ->assertSessionHas('error');
            }
            $this->assertSame('Soal tiga', $third->refresh()->question);

            $this->withSession($admin)->delete(route('admin.ppdb.exams.questions.destroy', [$exam, $first]))
                ->assertSessionHas('success');
            $this->assertSame([1, 2], $exam->questions()->pluck('position')->all());
            // Tersisa: soal dua benar, soal tiga salah.
            $this->assertSame(50.0, (float) $attempt->refresh()->score);
        } finally {
            $exam?->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_admin_can_delete_a_finished_attempt_to_unlock_the_question_bank(): void
    {
        [$account, $registration] = $this->createEligibleStudent('bahasa');
        $exam = null;
        try {
            $exam = Exam::create(['type' => 'language', 'title' => 'Tes Bahasa', 'duration_minutes' => 30, 'published' => true]);
            $attempt = ExamAttempt::create([
                'exam_id' => $exam->id,
                'account_id' => $account->id,
                'status' => 'in_progress',
                'started_at' => now(),
                'ends_at' => now()->addHour(),
                'question_order' => [],
                'option_orders' => [],
                'answers' => [],
            ]);
            $admin = ['admin_api_token' => 'admin-token', 'is_admin' => true];
            $url = route('admin.ppdb.exams.attempts.destroy', $attempt);

            $this->withSession($admin)->delete($url)->assertSessionHas('error');
            $this->assertNotNull($attempt->fresh());
            $this->withSession($admin)->get(route('admin.ppdb.exams'))->assertOk()
                ->assertSee('Bank soal terkunci')->assertDontSee('Hapus Data');

            $attempt->update(['status' => 'submitted']);
            $this->withSession($admin)->get(route('admin.ppdb.exams'))->assertOk()->assertSee('Hapus Data');
            $this->withSession($admin)->delete($url)->assertSessionHas('success');
            $this->assertNull($attempt->fresh());
            $this->assertSame(0, $exam->attempts()->count());
        } finally {
            $exam?->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_academic_part_is_closed_before_the_non_academic_part_opens(): void
    {
        [$account, $registration] = $this->createEligibleStudent('reguler');
        $exam = Exam::create([
            'type' => 'general', 'title' => 'Dua Tahap', 'duration_minutes' => 30, 'published' => true,
            'starts_at' => now()->subMinute(), 'ends_at' => now()->addHour(),
            'shuffle_questions' => false, 'shuffle_options' => false,
        ]);
        try {
            $make = fn (int $position, string $subject) => $exam->questions()->create([
                'position' => $position, 'subject' => $subject, 'question' => "Soal {$subject}?",
                'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'], 'correct_option' => 'A',
            ]);
            $tpa = $make(1, 'TPA');
            $math = $make(2, 'Matematika');
            $session = ['account_id' => $account->id, 'email' => $account->email, 'api_token' => 'token'];

            $this->withSession($session)->post(route('exams.start', $exam))->assertRedirect(route('exams.take', $exam));
            $this->withSession($session)->get(route('exams.take', $exam))
                ->assertSee('Lanjut ke Tes Non Akademik')->assertSee('Soal Matematika?')->assertDontSee('Soal TPA?');
            $this->withSession($session)->postJson(route('exams.answers', $exam), ['answers' => [$tpa->id => 'A']])->assertStatus(422);
            $this->withSession($session)->postJson(route('exams.answers', $exam), ['answers' => [$math->id => 'A']])->assertOk();
            $this->withSession($session)->post(route('exams.submit', $exam))->assertRedirect(route('exams.take', $exam));

            $this->withSession($session)->post(route('exams.continue', $exam))->assertRedirect(route('exams.take', $exam));
            $this->withSession($session)->get(route('exams.take', $exam))
                ->assertSee('Soal TPA?')->assertDontSee('Soal Matematika?')->assertSee('Kirim & Akhiri Ujian', false);
            $this->withSession($session)->postJson(route('exams.answers', $exam), ['answers' => [$math->id => 'B']])->assertStatus(422);
            $this->withSession($session)->post(route('exams.submit', $exam))->assertRedirect(route('exams.index'));

            $attempt = ExamAttempt::where('exam_id', $exam->id)->where('account_id', $account->id)->firstOrFail();
            $this->assertSame('submitted', $attempt->status);
            $this->assertSame('A', $attempt->answers[$math->id]);
        } finally {
            $exam->delete();
            $registration->delete();
            $account->delete();
        }
    }

    public function test_exam_cannot_start_without_the_token_set_by_admin(): void
    {
        [$account, $registration] = $this->createEligibleStudent('reguler');
        $admin = ['admin_api_token' => 'admin-token', 'is_admin' => true];
        $session = ['account_id' => $account->id, 'email' => $account->email, 'api_token' => 'token'];
        $exam = null;
        try {
            $this->withSession($admin)->post('/admin/ppdb/exams', [
                'type' => 'general', 'title' => 'Bertoken', 'duration_minutes' => 30, 'published' => '1',
                'starts_at' => now()->subMinute()->format('Y-m-d H:i:s'),
                'ends_at' => now()->addHour()->format('Y-m-d H:i:s'), 'access_token' => 'abc123',
            ])->assertSessionHas('success');
            $exam = Exam::where('type', 'general')->firstOrFail();
            $this->assertSame('ABC123', $exam->access_token);
            $exam->questions()->create([
                'position' => 1, 'question' => 'Contoh?',
                'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'], 'correct_option' => 'A',
            ]);

            $this->withSession($session)->get('/exams')->assertSee('Token ujian dari pengawas')->assertDontSee('ABC123');
            foreach ([[], ['access_token' => 'SALAH1']] as $payload) {
                $this->withSession($session)->post(route('exams.start', $exam), $payload)->assertRedirect(route('exams.index'));
            }
            $this->assertSame(0, $exam->attempts()->count());

            $this->withSession($session)->post(route('exams.start', $exam), ['access_token' => ' abc123 '])
                ->assertRedirect(route('exams.take', $exam));
            $this->assertSame(1, $exam->attempts()->count());
        } finally {
            $exam?->delete();
            $registration->delete();
            $account->delete();
        }
    }

    private function createEligibleStudent(string $major): array
    {
        $email = 'exam.' . Str::uuid() . '@example.com';
        $account = PpdbAccount::create([
            'full_name' => 'Siswa Ujian',
            'email' => $email,
            'password' => Hash::make('secret123'),
        ]);
        $registration = PpdbRegistration::create([
            'account_id' => $account->id,
            'payment_status' => 'paid',
            'payment_amount' => 400000,
            'registration_status' => 'pending',
            'form_data' => [
                'full_name' => 'Siswa Ujian',
                'first_name' => 'Siswa',
                'last_name' => 'Ujian',
                'nik' => '3201012345678901',
                'nisn' => '1234567890',
                'major' => $major,
                'school_origin' => 'SMP Uji',
                'school_origin_address' => 'Jl. Sekolah 1',
                'identity' => [
                    'family_card_number' => '3201012345678901',
                    'gender' => 'Laki-laki',
                    'religion' => 'Islam',
                    'place_of_birth' => 'Bandung',
                    'date_of_birth' => '2008-05-01',
                    'birth_order' => 1,
                    'siblings_count' => 2,
                ],
                'address' => [
                    'street_address' => 'Jl. Ujian 1',
                    'rt' => '01',
                    'rw' => '02',
                    'village' => 'Desa Uji',
                    'district' => 'Kecamatan Uji',
                    'postal_code' => '12345',
                    'residence_type' => 'Rumah sendiri',
                    'transportation_mode' => 'Kendaraan pribadi',
                ],
                'contact' => [
                    'mobile_number' => '081234567890',
                    'whatsapp_number' => '081234567890',
                    'email' => $email,
                ],
                'student_parents' => [
                    [
                        'relationship_type' => 1,
                        'parent' => [
                            'status' => 'ada',
                            'full_name' => 'Ayah Uji',
                            'nik' => '3201012345678902',
                            'birth_year' => '1980',
                            'education_code' => 'SMA',
                            'occupation_code' => 'Karyawan',
                            'income_code' => 'Sedang',
                        ],
                    ],
                    [
                        'relationship_type' => 2,
                        'parent' => [
                            'status' => 'ada',
                            'full_name' => 'Ibu Uji',
                            'nik' => '3201012345678903',
                            'birth_year' => '1982',
                            'education_code' => 'SMA',
                            'occupation_code' => 'Wiraswasta',
                            'income_code' => 'Sedang',
                        ],
                    ],
                ],
                'documents' => [
                    'kk' => 'uploads/kk.pdf',
                    'akta' => 'uploads/akta.pdf',
                    'nisn' => 'uploads/nisn.pdf',
                    'foto' => 'uploads/foto.jpg',
                ],
            ],
        ]);

        return [$account, $registration];
    }

    private function makeDocx(?array $rows = null): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ppdb-exam-test-');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $rows ??= [
            ['Nomor', 'Pertanyaan', 'A', 'B', 'C', 'D', 'Kunci'],
            ['1', 'Apa warna langit cerah?', 'Merah', 'Biru', 'Hijau', 'Hitam', 'B'],
        ];
        $table = '';
        foreach ($rows as $row) {
            $cells = '';
            foreach ($row as $value) {
                $cells .= '<w:tc><w:p><w:r><w:t>' . htmlspecialchars($value, ENT_XML1, 'UTF-8') . '</w:t></w:r></w:p></w:tc>';
            }
            $table .= '<w:tr>' . $cells . '</w:tr>';
        }
        $document = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . '<w:tbl>' . $table . '</w:tbl><w:sectPr/></w:body></w:document>';
        $zip->addFromString('word/document.xml', $document);
        $zip->close();
        return $path;
    }
}
