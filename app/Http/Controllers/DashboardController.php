<?php

namespace App\Http\Controllers;

use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use App\Services\GraduationService;
use App\Support\AnnouncementSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    /**
     * Show applicant dashboard with registration and payment status.
     */
    public function index(Request $request)
    {
        $announcement = AnnouncementSetting::get();

        try {
            $accountId = session('account_id');
            $email = session('email');

            // Ambil dari database lokal
            $localAccount = null;
            if ($accountId) {
                $localAccount = PpdbAccount::with('registration')
                    ->where('id', $accountId)
                    ->orWhere('remote_id', $accountId)
                    ->first();
            }
            if (!$localAccount && $email && !$accountId) {
                $localAccount = PpdbAccount::with('registration')->where('email', $email)->first();
            }

            if ($localAccount && $localAccount->registration) {
                $reg = $localAccount->registration;
                $graduation = app(GraduationService::class)->resultFor($reg);
                $registration = [
                    'id' => $reg->remote_id ?: $reg->id,
                    'account_id' => $reg->account_id,
                    'payment_status' => $reg->payment_status,
                    'payment_method' => $reg->payment_method ?? 'transfer',
                    'payment_amount' => (float) $reg->payment_amount,
                    'payment_proof_path' => $reg->payment_proof_path,
                    'payment_verified_at' => $reg->payment_verified_at ? $reg->payment_verified_at->toIso8601String() : null,
                    'payment_verified_by' => $reg->payment_verified_by,
                    // Siswa tidak membaca kolom registration_status, agar hasil tidak bocor sebelum jadwal.
                    'registration_status' => $graduation ? ($graduation['passed'] ? 'accepted' : 'rejected') : 'pending',
                    'form_data' => is_array($reg->form_data) ? $reg->form_data : (json_decode($reg->form_data ?? '', true) ?: []),
                    'student_id' => $reg->student_id,
                    'created_at' => $reg->created_at ? $reg->created_at->toIso8601String() : now()->toIso8601String(),
                    'updated_at' => $reg->updated_at ? $reg->updated_at->toIso8601String() : now()->toIso8601String(),
                ];

                return view('ppdb.dashboard', [
                    'registration' => $registration,
                    'user' => [
                        'account_id' => $localAccount->id,
                        'full_name' => $localAccount->full_name,
                        'email' => $localAccount->email,
                    ],
                    'announcement' => $announcement,
                    'graduation' => $graduation,
                    'graduationUnseen' => $graduation && !$reg->graduation_seen_at,
                ]);
            }

            // Jika belum ada data registrasi sama sekali
            return view('ppdb.dashboard', [
                'registration' => null,
                'user' => [
                    'account_id' => session('account_id'),
                    'full_name' => session('full_name'),
                    'email' => session('email'),
                ],
                'announcement' => $announcement,
            ]);

        } catch (\Exception $e) {
            Log::error('PPDB Dashboard Error: ' . $e->getMessage(), ['exception' => $e]);
            return view('ppdb.dashboard', [
                'registration' => null,
                'error' => 'Gagal memuat status pendaftaran. Silakan muat ulang halaman atau hubungi panitia PPDB.',
                'user' => [
                    'account_id' => session('account_id'),
                    'full_name' => session('full_name'),
                    'email' => session('email'),
                ],
                'announcement' => $announcement,
            ]);
        }
    }
}
