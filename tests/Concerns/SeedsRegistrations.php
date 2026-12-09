<?php

namespace Tests\Concerns;

use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait SeedsRegistrations
{
    /** Buat akun dan pendaftaran di database lokal; kunci 'account' berisi data akunnya. */
    protected function seedRegistration(array $data, string $defaultAccountId = 'mock-uuid-1234'): PpdbRegistration
    {
        $accountData = $data['account'] ?? [];
        $accountId = $data['account_id'] ?? ($accountData ? (string) Str::uuid() : $defaultAccountId);

        (new PpdbAccount())->forceFill($accountData + [
            'id' => $accountId,
            'full_name' => $data['form_data']['full_name'] ?? 'Calon Siswa',
            'email' => 'uji-' . Str::random(12) . '@example.test',
            'password' => Hash::make(Str::random(20)),
        ])->save();

        $registration = (new PpdbRegistration())->forceFill(array_filter(Arr::except($data, ['account', 'account_id']), fn ($value) => $value !== null) + [
            'id' => (string) Str::uuid(),
            'account_id' => $accountId,
            'payment_status' => 'unpaid',
            'payment_amount' => 400000,
            'registration_status' => 'pending',
        ]);
        $registration->save();

        return $registration;
    }
}
