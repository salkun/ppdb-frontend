<?php

namespace Tests\Feature;

use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReregistrationTest extends TestCase
{
    use DatabaseTransactions;

    private array $admin = ['admin_api_token' => 'admin-jwt-token-12345', 'is_admin' => true, 'admin_user' => ['username' => 'panitia']];

    private function makeStudent(string $name, ?string $status = 'lulus', array $form = []): PpdbRegistration
    {
        $account = PpdbAccount::create([
            'full_name' => $name,
            'email' => 'ulang.' . Str::uuid() . '@example.com',
            'password' => Hash::make('sandi-uji-1'),
        ]);

        return PpdbRegistration::create([
            'account_id' => $account->id,
            'payment_status' => 'paid',
            'registration_status' => 'pending',
            'graduation_status' => $status,
            'graduation_major' => $status === 'lulus' ? 'bahasa' : null,
            'form_data' => $form + ['full_name' => $name, 'major' => 'ict'],
        ]);
    }

    private function save(PpdbRegistration $registration, array $checks, array $was = [])
    {
        return $this->withSession($this->admin)->put(route('admin.ppdb.reregistration.save'), [
            'items' => [$registration->id => ['was' => implode(',', $was), 'checks' => array_fill_keys($checks, '1')]],
        ])->assertSessionHasNoErrors();
    }

    private function page(array $query = [])
    {
        return $this->withSession($this->admin)->get(route('admin.ppdb.reregistration', $query))->assertOk();
    }

    public function test_only_passed_students_are_listed_and_admin_only(): void
    {
        $this->makeStudent('Uji Daftar Lulus');
        $this->makeStudent('Uji Daftar Gagal', 'tidak_lulus');
        $this->makeStudent('Uji Daftar Menunggu', null);

        $this->get(route('admin.ppdb.reregistration'))->assertRedirect();

        $this->page(['search' => 'Uji Daftar'])
            ->assertSee('Uji Daftar Lulus')
            ->assertDontSee('Uji Daftar Gagal')
            ->assertDontSee('Uji Daftar Menunggu');
    }

    public function test_checklist_is_saved_with_admin_name_and_status_follows(): void
    {
        $registration = $this->makeStudent('Uji Ceklis Berkas');

        $this->save($registration, ['registrasi', 'kk', 'ikan_koi', 'ngawur']);
        $checks = $registration->fresh()->reregistration;
        $this->assertEqualsCanonicalizing(['registrasi', 'kk', 'ikan_koi'], array_keys($checks));
        $this->assertSame('panitia', $checks['kk']['by']);
        $this->page(['search' => 'Uji Ceklis', 'status' => 'kurang'])->assertSee('Uji Ceklis Berkas')->assertSee('(2/7)');
        $this->page(['search' => 'Uji Ceklis', 'missing' => 'kk'])->assertDontSee('Uji Ceklis Berkas');

        $all = ['registrasi', 'kk', 'akta', 'nisn', 'ktp_ortu', 'bukti_bayar', 'surat_pernyataan', 'ikan_koi'];
        $this->save($registration, $all, ['registrasi', 'kk', 'ikan_koi']);
        $this->page(['search' => 'Uji Ceklis', 'status' => 'lengkap'])->assertSee('Uji Ceklis Berkas');

        $this->save($registration, [], $all);
        $this->assertNull($registration->fresh()->reregistration);
    }

    public function test_stale_page_does_not_erase_another_admins_ticks(): void
    {
        $registration = $this->makeStudent('Uji Dua Admin');
        $this->save($registration, ['kk']);
        // Halaman lama dibuka sebelum KK dicentang.
        $this->save($registration, ['akta']);

        $this->assertEqualsCanonicalizing(['kk', 'akta'], array_keys($registration->fresh()->reregistration));
    }

    public function test_students_who_did_not_pass_cannot_be_ticked(): void
    {
        $registration = $this->makeStudent('Uji Tidak Lulus', 'tidak_lulus');
        $this->save($registration, ['registrasi']);

        $this->assertNull($registration->fresh()->reregistration);
    }

    public function test_charts_count_placement_gender_and_school(): void
    {
        $count = fn (string $chart, string $label) => collect($this->page()->viewData('charts')['lulus'][$chart])
            ->firstWhere(0, $label)[1] ?? 0;
        $before = [$count('major', 'Bahasa'), $count('gender', 'Perempuan')];

        $form = ['school_origin' => '  sdn   uji-grafik ', 'identity' => ['gender' => 'Perempuan']];
        $this->makeStudent('Uji Grafik Satu', 'lulus', $form);
        $this->makeStudent('Uji Grafik Dua', 'lulus', ['school_origin' => 'SDN Uji-Grafik'] + $form);

        $this->assertSame($before[0] + 2, $count('major', 'Bahasa'));
        $this->assertSame($before[1] + 2, $count('gender', 'Perempuan'));
        $this->assertSame(2, $count('school', 'SDN Uji-Grafik'));
    }
}
