<?php

namespace Tests\Feature;

use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminResetPasswordTest extends TestCase
{
    use DatabaseTransactions;

    private array $session = ['admin_api_token' => 'admin-jwt-token-12345', 'is_admin' => true];

    private function makeStudent(): array
    {
        $account = PpdbAccount::create([
            'full_name' => 'Siswa Lupa Sandi',
            'email' => 'lupa.' . Str::uuid() . '@example.com',
            'password' => Hash::make('sandi-lama-1'),
        ]);
        $registration = PpdbRegistration::create([
            'account_id' => $account->id,
            'payment_status' => 'unpaid',
            'registration_status' => 'pending',
            'form_data' => [],
        ]);

        return [$account, $registration];
    }

    public function test_admin_can_reset_one_student_password_to_default(): void
    {
        [$account, $registration] = $this->makeStudent();
        [$other] = $this->makeStudent();

        $this->withSession($this->session)
            ->post(route('admin.ppdb.users.reset-password', $registration->id))
            ->assertRedirect(route('admin.ppdb.users'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('fullday123', $account->fresh()->password));
        $this->assertTrue(Hash::check('sandi-lama-1', $other->fresh()->password));
    }

    public function test_reset_all_requires_confirmation_then_resets_every_student(): void
    {
        [$a] = $this->makeStudent();
        [$b] = $this->makeStudent();

        $this->withSession($this->session)
            ->post(route('admin.ppdb.users.reset-all-passwords'), ['confirm' => 'ya'])
            ->assertSessionHasErrors('confirm');
        $this->assertTrue(Hash::check('sandi-lama-1', $a->fresh()->password));

        $this->withSession($this->session)
            ->post(route('admin.ppdb.users.reset-all-passwords'), ['confirm' => 'RESET'])
            ->assertRedirect(route('admin.ppdb.users'))
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('fullday123', $a->fresh()->password));
        $this->assertTrue(Hash::check('fullday123', $b->fresh()->password));
    }

    public function test_reset_requires_admin_session(): void
    {
        [, $registration] = $this->makeStudent();

        $this->post(route('admin.ppdb.users.reset-password', $registration->id))->assertRedirect('/admin/login');
        $this->post(route('admin.ppdb.users.reset-all-passwords'), ['confirm' => 'RESET'])->assertRedirect('/admin/login');
    }

    public function test_users_page_shows_reset_controls(): void
    {
        $this->makeStudent();

        $this->withSession($this->session)->get(route('admin.ppdb.users'))
            ->assertOk()
            ->assertSee('Reset Semua Sandi')
            ->assertSee('Reset kata sandi ke bawaan');
    }
}
