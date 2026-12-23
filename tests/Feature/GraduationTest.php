<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use App\Services\PpdbExportService;
use App\Support\GraduationSetting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class GraduationTest extends TestCase
{
    use DatabaseTransactions;

    private array $admin = ['admin_api_token' => 'admin-jwt-token-12345', 'is_admin' => true];

    private ?string $savedSetting = null;

    protected function setUp(): void
    {
        parent::setUp();
        // Jangan menimpa jadwal dan pesan asli di storage.
        $this->savedSetting = File::exists(GraduationSetting::path()) ? File::get(GraduationSetting::path()) : null;
        File::delete(GraduationSetting::path());
    }

    protected function tearDown(): void
    {
        $this->savedSetting === null
            ? File::delete(GraduationSetting::path())
            : File::put(GraduationSetting::path(), $this->savedSetting);
        parent::tearDown();
    }

    private function makeStudent(bool $tested = true, string $major = 'ict'): array
    {
        $account = PpdbAccount::create([
            'full_name' => 'Rani Contoh',
            'email' => 'lulus.' . Str::uuid() . '@example.com',
            'password' => Hash::make('sandi-uji-1'),
        ]);
        $registration = PpdbRegistration::create([
            'account_id' => $account->id,
            'payment_status' => 'paid',
            'registration_status' => 'pending',
            'form_data' => ['full_name' => 'Rani Contoh', 'major' => $major],
        ]);
        if ($tested) {
            $exam = Exam::firstOrCreate(['type' => 'general'], ['title' => 'Tes Umum', 'duration_minutes' => 30]);
            ExamAttempt::create([
                'exam_id' => $exam->id,
                'account_id' => $account->id,
                'status' => 'submitted',
                'started_at' => now()->subHour(),
                'ends_at' => now()->subMinutes(30),
                'score' => 80,
                'question_order' => [],
                'option_orders' => [],
                'answers' => [],
            ]);
        }
        $session = ['api_token' => 'token-uji', 'account_id' => $account->id, 'email' => $account->email, 'full_name' => 'Rani Contoh'];

        return [$registration, $session];
    }

    private function decide(PpdbRegistration $registration, string $status, ?string $major, string $note = '')
    {
        return $this->withSession($this->admin)->put(route('admin.ppdb.graduation.decisions'), [
            'action' => 'save',
            'items' => [$registration->id => ['status' => $status, 'major' => $major, 'note' => $note]],
        ])->assertSessionHasNoErrors();
    }

    public function test_result_stays_hidden_until_the_scheduled_time(): void
    {
        [$registration, $session] = $this->makeStudent();
        $this->decide($registration, 'lulus', 'reguler', 'Catatan rahasia panitia');
        GraduationSetting::save(['release_at' => now()->addDay()->format('Y-m-d H:i')]);

        foreach (['graduation.index', 'dashboard'] as $route) {
            $this->withSession($session)->get(route($route))
                ->assertOk()
                ->assertDontSee('graduationPopup')
                ->assertDontSee('Catatan rahasia panitia')
                ->assertDontSee('Dinyatakan Lulus')
                ->assertDontSee('Penempatan Anda');
        }
        $this->withSession($session)->get(route('graduation.index'))->assertSee('grad-countdown', false);

        $this->withSession($session)->post(route('graduation.seen'))->assertNoContent();
        $this->assertNull($registration->fresh()->graduation_seen_at);
    }

    public function test_reassigned_student_sees_placement_and_custom_message_after_release(): void
    {
        [$registration, $session] = $this->makeStudent();
        $this->decide($registration, 'lulus', 'reguler', 'Bawa rapor asli');
        $this->withSession($this->admin)->put(route('admin.ppdb.graduation.messages'), [
            'message_alih' => '{nama} pindah dari {jurusan_pilihan} ke {jurusan_diterima}.',
        ]);
        GraduationSetting::save(['release_at' => now()->subMinute()->format('Y-m-d H:i')]);

        $this->withSession($session)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="graduationPopup"', false)
            ->assertSee('data-auto-open="1"', false)
            ->assertSee('Dinyatakan Lulus');

        $this->withSession($session)->get(route('graduation.index'))
            ->assertOk()
            ->assertSee('Penempatan Anda')
            ->assertSee('Rani Contoh pindah dari ICT (Teknologi) ke Reguler.')
            ->assertSee('Bawa rapor asli');

        $this->withSession($session)->post(route('graduation.seen'))->assertNoContent();
        $this->assertNotNull($registration->fresh()->graduation_seen_at);
        $this->assertFalse(session()->has('graduation_popup'), 'Cache pop-up harus dibuang setelah hasil dibuka.');
        $this->withSession($session)->get(route('dashboard'))->assertDontSee('id="graduationPopup"', false);

        // Keputusan berubah: pop-up muncul lagi. Cache 60 detik sudah kedaluwarsa pada saat itu.
        $this->decide($registration->fresh(), 'tidak_lulus', null);
        $this->assertNull($registration->fresh()->graduation_seen_at);
        $this->withSession($session)->get(route('graduation.index'))->assertSee('BELUM LULUS');

        $stale = session('graduation_popup');
        $stale['at'] = time() - 120;
        $this->withSession($session + ['graduation_popup' => $stale])->get(route('dashboard'))
            ->assertSee('data-auto-open="1"', false)
            ->assertSee('BELUM LULUS');
    }

    public function test_student_without_a_test_gets_no_announcement(): void
    {
        [$registration, $session] = $this->makeStudent(tested: false);
        GraduationSetting::save(['release_at' => now()->subMinute()->format('Y-m-d H:i')]);

        // Admin tidak bisa memutuskan siswa yang belum tes.
        $this->decide($registration, 'lulus', 'ict');
        $this->assertNull($registration->fresh()->graduation_status);

        $this->withSession($session)->get(route('graduation.index'))
            ->assertOk()
            ->assertSee('hanya untuk peserta yang sudah mengikuti tes')
            ->assertDontSee('graduationPopup');

        // Tes susulan ditandai manual.
        $this->withSession($this->admin)->put(route('admin.ppdb.graduation.test', $registration), ['taken' => 1]);
        $this->decide($registration->fresh(), 'lulus', 'ict');
        $this->withSession($session)->get(route('graduation.index'))->assertSee('Diterima di jurusan pilihan Anda');
    }

    public function test_bulk_pass_uses_chosen_major_and_admin_pages_render(): void
    {
        [$registration] = $this->makeStudent(major: 'bahasa');

        $this->withSession($this->admin)->put(route('admin.ppdb.graduation.decisions'), [
            'action' => 'pass_chosen',
            'items' => [$registration->id => ['status' => '', 'major' => 'ict', 'note' => '']],
            'selected' => [$registration->id],
        ])->assertSessionHasNoErrors();

        $registration->refresh();
        $this->assertSame('lulus', $registration->graduation_status);
        $this->assertSame('bahasa', $registration->graduation_major);
        $this->assertSame('accepted', $registration->registration_status);

        $email = $registration->account->email;
        $this->withSession($this->admin)->get(route('admin.ppdb.graduation', ['search' => $email]))
            ->assertOk()->assertSee('Rani Contoh')->assertSee('Pratinjau')->assertSee('Tes Umum');
        $this->withSession($this->admin)->get(route('admin.ppdb.graduation', ['test' => 'belum', 'search' => $email]))
            ->assertOk()->assertDontSee('Rani Contoh');
        $this->withSession($this->admin)->get(route('admin.ppdb.graduation.preview', $registration))
            ->assertOk()->assertSee('id="graduationPopup"', false);
        $this->withSession($this->admin)->get(route('admin.ppdb.show', $registration->id))
            ->assertOk()->assertSee('Atur Kelulusan');
    }

    public function test_pass_without_major_is_rejected_and_admin_routes_are_protected(): void
    {
        [$registration] = $this->makeStudent();

        $this->decide($registration, 'lulus', null)->assertSessionHas('error');
        $this->assertNull($registration->fresh()->graduation_status);

        $this->flushSession();
        $this->get(route('admin.ppdb.graduation'))->assertRedirect('/admin/login');
        $this->put(route('admin.ppdb.graduation.schedule'), ['release_at' => '2026-12-20 08:00'])->assertRedirect('/admin/login');
        $this->assertNull(GraduationSetting::releaseAt());
    }

    public function test_export_includes_graduation_columns(): void
    {
        $rows = app(PpdbExportService::class)->formatRegistrations([
            ['graduation_status' => 'lulus', 'graduation_major' => 'ict', 'form_data' => []],
        ]);
        $headers = app(PpdbExportService::class)->getHeaders();

        $this->assertSame(count($headers), count($rows[0]));
        $this->assertSame(['Lulus', 'ICT'], array_slice($rows[0], -2));
    }
}
