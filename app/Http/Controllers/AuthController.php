<?php

namespace App\Http\Controllers;

use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    /**
     * Show registration page.
     */
    public function showRegister()
    {
        if (session()->has('api_token') || session()->has('account_id')) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    /**
     * Process student registration: Save directly to MySQL local (Source of Truth).
     */
    public function register(Request $request)
    {
        $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal terdiri dari 6 karakter.',
        ]);

        try {
            // 1. Simpan ke database MySQL lokal (firstOrCreate or update)
            $account = PpdbAccount::where('email', $request->email)->first();
            if ($account) {
                $account->update([
                    'full_name' => $request->full_name,
                    'phone' => $request->phone,
                    'password' => Hash::make($request->password),
                ]);
            } else {
                $account = PpdbAccount::create([
                    'full_name' => $request->full_name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'password' => Hash::make($request->password),
                ]);
            }

            // 2. Buat entri registrasi lokal jika belum ada
            if (!$account->registration) {
                PpdbRegistration::create([
                    'account_id' => $account->id,
                    'payment_status' => 'unpaid',
                    'payment_amount' => 400000.0,
                    'registration_status' => 'pending',
                    'form_data' => [
                        'full_name' => $request->full_name,
                        'contact' => [
                            'email' => $request->email,
                            'mobile_number' => $request->phone,
                        ],
                    ],
                ]);
            }

            return redirect()->route('login')->with('success', 'Akun pendaftaran berhasil dibuat! Silakan masuk menggunakan email dan password Anda.');

        } catch (\Exception $e) {
            Log::error('PPDB Register Error: ' . $e->getMessage(), ['exception' => $e]);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('error', 'Terjadi kendala saat memproses pendaftaran. Silakan periksa data Anda atau coba beberapa saat lagi.');
        }
    }

    /**
     * Show login page.
     */
    public function showLogin()
    {
        if (session()->has('api_token') || session()->has('account_id')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Login calon siswa dari database lokal.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        try {
            // Validasi kredensial terhadap database lokal
            $localAccount = PpdbAccount::with('registration')
                ->where('email', $request->email)
                ->first();

            if ($localAccount && Hash::check($request->password, $localAccount->password)) {
                if (!$localAccount->registration) {
                    PpdbRegistration::create([
                        'account_id' => $localAccount->id,
                        'payment_status' => 'unpaid',
                        'payment_amount' => 400000.0,
                        'registration_status' => 'pending',
                    ]);
                    $localAccount->load('registration');
                }

                session([
                    'api_token' => 'local_auth_' . $localAccount->id,
                    'account_id' => $localAccount->id,
                    'full_name' => $localAccount->full_name,
                    'email' => $localAccount->email,
                    'nik' => $localAccount->nik,
                ]);

                return redirect()->route('dashboard')
                    ->with('success', 'Selamat datang kembali, ' . $localAccount->full_name . '!')
                    ->with('show_announcement_popup', true);
            }

            return back()->withInput($request->except('password'))->with('error', 'Kredensial salah atau akun tidak ditemukan di sistem.');

        } catch (\Exception $e) {
            Log::error('PPDB Login Error: ' . $e->getMessage(), ['exception' => $e]);
            return back()->withInput($request->except('password'))->with('error', 'Terjadi kendala saat memproses masuk. Silakan coba beberapa saat lagi.');
        }
    }

    /**
     * Logout and flush session.
     */
    public function logout(Request $request)
    {
        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'Anda telah berhasil keluar dari sesi pendaftaran.');
    }
}
