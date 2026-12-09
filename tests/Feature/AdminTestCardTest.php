<?php

namespace Tests\Feature;

use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminTestCardTest extends TestCase
{
    public function test_admin_prints_all_or_one_test_card_and_skips_ineligible_students(): void
    {
        Http::fake(['*' => Http::response([], 200)]);
        $paid = $this->student('Aisyah Kartu', 'paid', 'bahasa');
        $other = $this->student('Budi Kartu', 'paid', 'reguler');
        $unpaid = $this->student('Citra Belum Lunas', 'unpaid', 'reguler');
        $admin = ['admin_api_token' => 'admin-token', 'is_admin' => true];

        try {
            $this->withSession($admin)->get(route('admin.ppdb.test-cards', ['search' => 'kartu']))
                ->assertOk()
                ->assertSee('2 kartu tes siap dicetak')
                ->assertSee('2 kartu per lembar A4')
                ->assertSeeInOrder(['Aisyah Kartu', 'Budi Kartu'])
                ->assertSee($paid->id);

            $this->withSession($admin)->get(route('admin.ppdb.test-cards', ['major' => 'reguler', 'search' => 'kartu']))
                ->assertOk()
                ->assertSee('Budi Kartu')
                ->assertDontSee('Aisyah Kartu')
                ->assertSee('1 siswa dilewati');

            $this->withSession($admin)->get(route('admin.ppdb.test-cards', $other->id))
                ->assertOk()
                ->assertSee('1 kartu per lembar 10,5 × 16 cm')
                ->assertSee('Budi Kartu')
                ->assertDontSee('Aisyah Kartu');

            $this->withSession($admin)->get(route('admin.ppdb.test-cards', $unpaid->id))
                ->assertRedirect(route('admin.ppdb.students'))
                ->assertSessionHas('error');
            $this->withSession($admin)->get(route('admin.ppdb.test-cards', (string) Str::uuid()))->assertNotFound();

            $this->withSession($admin)->get(route('admin.ppdb.students', ['search' => 'kartu']))
                ->assertOk()
                ->assertSee('Cetak Semua Kartu Tes')
                ->assertSee(route('admin.ppdb.test-cards', $other->id));

            // Kartu milik siswa sendiri tetap tampil.
            $this->flushSession();
            $this->withSession([
                'api_token' => 'local_auth_' . $paid->account_id,
                'account_id' => $paid->account_id,
                'email' => $paid->account->email,
            ])->get(route('ppdb.test-card'))
                ->assertOk()
                ->assertSee('KARTU PESERTA TES SELEKSI')
                ->assertSee('Aisyah Kartu')
                ->assertSee('Bahasa &amp; Literasi', false);

            $this->flushSession();
            $this->get(route('admin.ppdb.test-cards'))->assertRedirect();
        } finally {
            foreach ([$paid, $other, $unpaid] as $registration) {
                $account = $registration->account;
                $registration->forceDelete();
                $account->forceDelete();
            }
        }
    }

    private function student(string $name, string $paymentStatus, string $major): PpdbRegistration
    {
        $account = PpdbAccount::create([
            'full_name' => $name,
            'email' => 'kartu.' . Str::uuid() . '@example.com',
            'password' => Hash::make(Str::random(16)),
        ]);

        return PpdbRegistration::create([
            'account_id' => $account->id,
            'payment_status' => $paymentStatus,
            'payment_amount' => 1,
            'registration_status' => 'pending',
            'form_data' => ['full_name' => $name, 'nik' => '3201012345678901', 'major' => $major],
        ]);
    }
}
