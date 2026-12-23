<?php

namespace App\Providers;

use App\Models\PpdbAccount;
use App\Services\GraduationService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pop-up kelulusan: muncul di portal siswa sampai hasilnya dibuka.
        View::composer('layouts.app', function ($view) {
            if (!session()->has('api_token') || session('exam_mode')) {
                return;
            }

            // Hasil disimpan di session selama 60 detik agar tiap halaman tidak mengulang
            // query registrasi dan pengecekan ujian. Halaman Pengumuman selalu mengambil data baru.
            $onResultPage = request()->routeIs('graduation.index');
            $owner = session('account_id') ?: session('email');
            $cached = session('graduation_popup');

            if (!$onResultPage
                && is_array($cached)
                && ($cached['owner'] ?? null) === $owner
                && ($cached['at'] ?? 0) > time() - 60) {
                $result = $cached['result'];
                $unseen = $cached['unseen'];
            } else {
                $registration = PpdbAccount::currentRegistration();
                $result = app(GraduationService::class)->resultFor($registration);
                $unseen = (bool) ($result && !$registration->graduation_seen_at);

                session(['graduation_popup' => [
                    'owner' => $owner,
                    'at' => time(),
                    'result' => $result,
                    'unseen' => $unseen,
                ]]);
            }

            if ($unseen || ($result && $onResultPage)) {
                $view->with(['graduationPopup' => $result, 'graduationAutoOpen' => $unseen]);
            }
        });
    }
}
