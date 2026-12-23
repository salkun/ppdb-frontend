<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PpdbController;
use App\Http\Controllers\AdminPasswordController;
use App\Http\Controllers\AdminPpdbController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\GraduationController;
use App\Http\Controllers\ReregistrationController;

/*
|--------------------------------------------------------------------------
| Web Routes - PPDB Frontend Consumer
|--------------------------------------------------------------------------
|
|
*/

// ==========================================
// 1. Publik / Beranda & Portal Siswa
// ==========================================
Route::get('/', function () {
    return view('welcome', ['announcement' => \App\Support\AnnouncementSetting::get('landing')]);
})->name('home');

// Penempatan ruangan observasi (data statis dari resources/data/ruangan.json)
Route::get('/ruangan', function () {
    return view('ruangan', ['data' => json_decode(file_get_contents(resource_path('data/ruangan.json')), true)]);
})->name('ruangan');

// File Server Fallback (Melayani berkas unggahan jika web server Apache/LiteSpeed melempar ke Laravel pada shared hosting)
Route::get('/uploads/{folder}/{filename}', [PpdbController::class, 'serveUpload'])
    ->where('folder', 'ppdb_payments|ppdb_documents')
    ->name('uploads.serve');

// Autentikasi Calon Siswa (Publik)
Route::controller(AuthController::class)->group(function () {
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->name('register.submit')->middleware('throttle:10,1');
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->name('login.submit')->middleware('throttle:20,1');
});

// Rute Terproteksi Calon Siswa (check.api.token)
Route::middleware(['check.api.token', 'exam.mode'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/ppdb/payment-status', function () {
        $accountId = session('account_id');
        $email = session('email');
        $account = \App\Models\PpdbAccount::with('registration')
            ->where(function ($q) use ($accountId, $email) {
                if ($accountId) {
                    $q->where('id', $accountId)->orWhere('remote_id', $accountId);
                } elseif ($email) {
                    $q->where('email', $email);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })->first();

        return response()->json(['payment_status' => $account?->registration?->payment_status ?? 'unpaid'])
            ->header('Cache-Control', 'no-store');
    })->name('ppdb.payment-status');
    Route::post('/ppdb/upload-payment', [PpdbController::class, 'uploadPayment'])->name('ppdb.upload-payment');
    Route::get('/ppdb/form', [PpdbController::class, 'showForm'])->name('ppdb.form');
    Route::post('/ppdb/form', [PpdbController::class, 'submitForm'])->name('ppdb.form.submit');
    Route::get('/ppdb/test-card', [PpdbController::class, 'showTestCard'])->name('ppdb.test-card');
    Route::get('/ppdb/upload-berkas', [PpdbController::class, 'showUpload'])->name('ppdb.upload');
    Route::post('/ppdb/upload-berkas', [PpdbController::class, 'submitUpload'])->name('ppdb.upload.submit');
    Route::get('/pengumuman', [GraduationController::class, 'studentIndex'])->name('graduation.index');
    Route::post('/pengumuman/dibuka', [GraduationController::class, 'markSeen'])->name('graduation.seen');
    Route::get('/exams', [ExamController::class, 'studentIndex'])->name('exams.index');
    Route::post('/exams/{exam}/start', [ExamController::class, 'start'])->name('exams.start');
    Route::get('/exams/{exam}', [ExamController::class, 'take'])->name('exams.take');
    Route::post('/exams/{exam}/answers', [ExamController::class, 'saveAnswer'])->name('exams.answers');
    Route::post('/exams/{exam}/violation', [ExamController::class, 'violation'])->name('exams.violation');
    Route::post('/exams/{exam}/resume', [ExamController::class, 'resume'])->name('exams.resume');
    Route::post('/exams/{exam}/submit', [ExamController::class, 'submit'])->name('exams.submit');
    Route::post('/exams/{exam}/continue', [ExamController::class, 'continueToNonAcademic'])->name('exams.continue');
});

// ==========================================
// 2. Modul Admin PPDB (SIAKAD Staff)
// ==========================================
Route::prefix('admin')->group(function () {
    // Admin Auth (Publik)
    Route::get('/login', [AdminPpdbController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminPpdbController::class, 'login'])->name('admin.login.submit')->middleware('throttle:5,1');

    // Admin Protected Routes (check.admin.token)
    Route::middleware(['check.admin.token'])->group(function () {
        Route::post('/logout', [AdminPpdbController::class, 'logout'])->name('admin.logout');
        
        // Dashboard Utama
        Route::get('/ppdb', [AdminPpdbController::class, 'index'])->name('admin.ppdb.index');
        Route::get('/ppdb/dashboard', [AdminPpdbController::class, 'index'])->name('admin.ppdb.dashboard');
        
        // Modul Data Siswa
        Route::get('/ppdb/students', [AdminPpdbController::class, 'students'])->name('admin.ppdb.students');
        
        // Modul Data User Akun
        Route::get('/ppdb/users', [AdminPpdbController::class, 'users'])->name('admin.ppdb.users');
        Route::post('/ppdb/users', [AdminPpdbController::class, 'storeUser'])->name('admin.ppdb.users.store');
        Route::get('/ppdb/users/template', [AdminPpdbController::class, 'downloadUserTemplate'])->name('admin.ppdb.users.template');
        Route::post('/ppdb/users/import', [AdminPpdbController::class, 'importUsers'])->name('admin.ppdb.users.import');
        Route::post('/ppdb/users/reset-all-passwords', [AdminPpdbController::class, 'resetAllUserPasswords'])->name('admin.ppdb.users.reset-all-passwords');
        Route::post('/ppdb/users/{id}/reset-password', [AdminPpdbController::class, 'resetUserPassword'])->name('admin.ppdb.users.reset-password');
        Route::put('/ppdb/users/{id}',[AdminPpdbController::class, 'updateUser'])->name('admin.ppdb.users.update');
        Route::delete('/ppdb/users/{id}', [AdminPpdbController::class, 'destroyUser'])->name('admin.ppdb.users.destroy');
        
        // Modul Data Berkas
        Route::get('/ppdb/documents', [AdminPpdbController::class, 'documents'])->name('admin.ppdb.documents');
        Route::delete('/ppdb/registrations/{id}/documents/{documentType}', [AdminPpdbController::class, 'deleteDocument'])->name('admin.ppdb.documents.delete');
        
        // Modul Verifikasi Pembayaran
        Route::get('/ppdb/test-cards/{id?}', [AdminPpdbController::class, 'testCards'])->name('admin.ppdb.test-cards');
        Route::get('/ppdb/payments', [AdminPpdbController::class, 'payments'])->name('admin.ppdb.payments');
        Route::get('/ppdb/announcement', [AdminPpdbController::class, 'announcement'])->name('admin.ppdb.announcement');
        Route::put('/ppdb/announcement', [AdminPpdbController::class, 'saveAnnouncement'])->name('admin.ppdb.announcement.save');
        Route::controller(GraduationController::class)->prefix('ppdb/graduation')->name('admin.ppdb.graduation')->group(function () {
            Route::get('/', 'adminIndex');
            Route::put('/schedule', 'saveSchedule')->name('.schedule');
            Route::delete('/schedule', 'cancelSchedule')->name('.schedule.cancel');
            Route::put('/messages', 'saveMessages')->name('.messages');
            Route::put('/decisions', 'saveDecisions')->name('.decisions');
            Route::put('/{registration}/test', 'setTestOverride')->name('.test');
            Route::get('/{registration}/preview', 'preview')->name('.preview');
        });
        Route::get('/ppdb/daftar-ulang', [ReregistrationController::class, 'index'])->name('admin.ppdb.reregistration');
        Route::put('/ppdb/daftar-ulang', [ReregistrationController::class, 'save'])->name('admin.ppdb.reregistration.save');
        Route::get('/ppdb/exams', [ExamController::class, 'adminIndex'])->name('admin.ppdb.exams');
        Route::post('/ppdb/exams', [ExamController::class, 'saveExam'])->name('admin.ppdb.exams.save');
        Route::get('/ppdb/exams/template', [ExamController::class, 'questionTemplate'])->name('admin.ppdb.exams.template');
        Route::get('/ppdb/exams/{exam}/results/export', [ExamController::class, 'exportResults'])->name('admin.ppdb.exams.results.export');
        Route::post('/ppdb/exams/{exam}/questions/preview', [ExamController::class, 'previewImport'])->name('admin.ppdb.exams.preview');
        Route::post('/ppdb/exams/{exam}/questions/import', [ExamController::class, 'confirmImport'])->name('admin.ppdb.exams.import');
        Route::put('/ppdb/exams/{exam}/answer-keys', [ExamController::class, 'updateAnswerKeys'])->name('admin.ppdb.exams.answer-keys');
        Route::get('/ppdb/exams/{exam}/questions', [ExamController::class, 'questions'])->name('admin.ppdb.exams.questions');
        Route::put('/ppdb/exams/{exam}/questions/{question}', [ExamController::class, 'updateQuestion'])->name('admin.ppdb.exams.questions.update');
        Route::delete('/ppdb/exams/{exam}/questions/{question}', [ExamController::class, 'destroyQuestion'])->name('admin.ppdb.exams.questions.destroy');
        Route::post('/ppdb/exams/attempts/{attempt}/reopen', [ExamController::class, 'reopenAttempt'])->name('admin.ppdb.exams.attempts.reopen');
        Route::delete('/ppdb/exams/attempts/{attempt}', [ExamController::class, 'destroyAttempt'])->name('admin.ppdb.exams.attempts.destroy');
        Route::post('/ppdb/bank-setting', function (\Illuminate\Http\Request $request) {
            $data = $request->validate([
                'bank_name' => 'required|string|max:100',
                'account_number' => 'required|string|max:50',
                'account_holder' => 'required|string|max:150',
            ]);
            \App\Support\BankSetting::save($data);
            return back()->with('bank_saved', 'Rekening pembayaran berhasil disimpan.');
        })->name('admin.ppdb.bank-setting');
        
        // Ekspor & Dossier
        Route::get('/ppdb/export', [AdminPpdbController::class, 'export'])->name('admin.ppdb.export');
        Route::get('/ppdb/registrations/{id}', [AdminPpdbController::class, 'show'])->name('admin.ppdb.show');
        
        // Form Edit & Update Data Pendaftar
        Route::get('/ppdb/registrations/{id}/edit', [AdminPpdbController::class, 'edit'])->name('admin.ppdb.edit');
        Route::put('/ppdb/registrations/{id}', [AdminPpdbController::class, 'update'])->name('admin.ppdb.update');

        // Hapus Data Pendaftar
        Route::delete('/ppdb/registrations/{id}', [AdminPpdbController::class, 'destroy'])->name('admin.ppdb.destroy');
        
        // Verifikasi Pembayaran (Accept / Reject)
        Route::post('/ppdb/registrations/{id}/verify-payment', [AdminPpdbController::class, 'verifyPayment'])->name('admin.ppdb.verify-payment');
        
        // Penerimaan Calon Siswa & Migrasi Data Otomatis ke SIAKAD
        Route::post('/ppdb/registrations/{id}/accept', [AdminPpdbController::class, 'acceptStudent'])->name('admin.ppdb.accept');
        
        // Modul Pencadangan Cloud (Google Drive 4 TB)
        Route::get('/password', [AdminPasswordController::class, 'edit'])->name('admin.password.edit');
        Route::put('/password', [AdminPasswordController::class, 'update'])->name('admin.password.update')->middleware('throttle:5,1');
        Route::get('/ppdb/backup', [AdminPpdbController::class, 'backup'])->name('admin.ppdb.backup');
        Route::post('/ppdb/backup/run', [AdminPpdbController::class, 'runBackup'])->name('admin.ppdb.backup.run');
        Route::post('/ppdb/backup/save-code', [AdminPpdbController::class, 'saveBackupAuthCode'])->name('admin.ppdb.backup.save-code');
    });
});

// ============================================================
// 3. Helper Rute Deployment cPanel / Production
// ============================================================

// 1. Generate Application Key (php artisan key:generate --force)
Route::get('/generate-key', function () {
    try {
        Artisan::call('key:generate', ['--force' => true]);
        $output = Artisan::output();

        return response("
        <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:700px;margin:50px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,0.3);'>
            <div style='display:flex;align-items:center;gap:10px;margin-bottom:15px;'>
                <span style='background:#10b981;color:#fff;padding:4px 10px;border-radius:9999px;font-size:12px;font-weight:bold;'>SUCCESS</span>
                <h2 style='margin:0;font-size:20px;color:#38bdf8;'>Ã¢Å“â€œ Application Key Berhasil Di-generate</h2>
            </div>
            <p style='color:#94a3b8;font-size:14px;margin-bottom:12px;'>Kunci enkripsi aplikasi telah diperbarui di file <code>.env</code> server cPanel Anda.</p>
            <pre style='background:#1e293b;padding:15px;border-radius:10px;color:#34d399;font-size:13px;overflow-x:auto;border:1px solid #334155;'>" . htmlspecialchars($output ?: 'Application key set successfully.') . "</pre>
            <div style='margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;'>
                <a href='" . url('/migrate') . "' style='padding:8px 16px;background:#0284c7;color:#fff;text-decoration:none;border-radius:8px;font-size:13px;font-weight:600;'>Lanjut: Jalankan Migrate &rarr;</a>
                <a href='" . url('/') . "' style='padding:8px 16px;background:#334155;color:#f1f5f9;text-decoration:none;border-radius:8px;font-size:13px;'>&larr; Beranda</a>
            </div>
        </div>");
    } catch (\Throwable $e) {
        return response("
        <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:700px;margin:50px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;'>
            <h2 style='margin:0 0 15px 0;font-size:20px;color:#ef4444;'>Ã¢Å“â€” Gagal Generate Key</h2>
            <pre style='background:#1e293b;padding:15px;border-radius:10px;color:#fca5a5;font-size:13px;overflow-x:auto;'>" . htmlspecialchars($e->getMessage()) . "</pre>
        </div>", 500);
    }
});

// 2. Database Migration (php artisan migrate --force)
Route::get('/migrate', function () {
    try {
        Artisan::call('migrate', ['--force' => true]);
        $output = Artisan::output();

        return response("
        <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:700px;margin:50px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,0.3);'>
            <div style='display:flex;align-items:center;gap:10px;margin-bottom:15px;'>
                <span style='background:#10b981;color:#fff;padding:4px 10px;border-radius:9999px;font-size:12px;font-weight:bold;'>SUCCESS</span>
                <h2 style='margin:0;font-size:20px;color:#38bdf8;'>Ã¢Å“â€œ Database Migration Berhasil Dijalankan</h2>
            </div>
            <p style='color:#94a3b8;font-size:14px;margin-bottom:12px;'>Seluruh tabel database PPDB telah dibuat / dimigrasikan ke MySQL cPanel.</p>
            <pre style='background:#1e293b;padding:15px;border-radius:10px;color:#34d399;font-size:13px;overflow-x:auto;border:1px solid #334155;'>" . htmlspecialchars($output ?: 'Nothing to migrate.') . "</pre>
            <div style='margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;'>
                <a href='" . url('/migrate-seed') . "' style='padding:8px 16px;background:#f59e0b;color:#1e293b;text-decoration:none;border-radius:8px;font-size:13px;font-weight:700;'>Jalankan Seeder (AdminSeeder) &rarr;</a>
                <a href='" . url('/storage-link') . "' style='padding:8px 16px;background:#0284c7;color:#fff;text-decoration:none;border-radius:8px;font-size:13px;font-weight:600;'>Storage Link &rarr;</a>
                <a href='" . url('/clear-cache') . "' style='padding:8px 16px;background:#334155;color:#f1f5f9;text-decoration:none;border-radius:8px;font-size:13px;'>Clear Cache &rarr;</a>
                <a href='" . url('/') . "' style='padding:8px 16px;background:#334155;color:#f1f5f9;text-decoration:none;border-radius:8px;font-size:13px;'>&larr; Beranda</a>
            </div>
        </div>");
    } catch (\Throwable $e) {
        return response("
        <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:700px;margin:50px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;'>
            <h2 style='margin:0 0 15px 0;font-size:20px;color:#ef4444;'>Ã¢Å“â€” Database Migration Gagal</h2>
            <pre style='background:#1e293b;padding:15px;border-radius:10px;color:#fca5a5;font-size:13px;overflow-x:auto;'>" . htmlspecialchars($e->getMessage()) . "</pre>
            <p style='color:#94a3b8;font-size:13px;margin-top:12px;'>Pastikan konfigurasi <code>DB_DATABASE</code>, <code>DB_USERNAME</code>, dan <code>DB_PASSWORD</code> di file <code>.env</code> cPanel sudah sesuai dengan database MySQL yang telah Anda buat di cPanel.</p>
        </div>", 500);
    }
});

// 3. Migrate + Seeder Otomatis (php artisan migrate --force && php artisan db:seed --force)
Route::get('/migrate-seed', function () {
    try {
        Artisan::call('migrate', ['--force' => true]);
        $migrateOutput = Artisan::output();

        Artisan::call('db:seed', ['--force' => true]);
        $seedOutput = Artisan::output();

        return response("
        <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:700px;margin:50px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,0.3);'>
            <div style='display:flex;align-items:center;gap:10px;margin-bottom:15px;'>
                <span style='background:#10b981;color:#fff;padding:4px 10px;border-radius:9999px;font-size:12px;font-weight:bold;'>SUCCESS</span>
                <h2 style='margin:0;font-size:20px;color:#38bdf8;'>Ã¢Å“â€œ Migrate &amp; Seeder Berhasil Dijalankan</h2>
            </div>
            <p style='color:#94a3b8;font-size:13px;margin-bottom:6px;'>Hasil Migration:</p>
            <pre style='background:#1e293b;padding:12px;border-radius:8px;color:#34d399;font-size:12px;overflow-x:auto;border:1px solid #334155;margin-bottom:15px;'>" . htmlspecialchars($migrateOutput ?: 'Nothing to migrate.') . "</pre>
            <p style='color:#94a3b8;font-size:13px;margin-bottom:6px;'>Hasil Seeder (Termasuk Akun Admin PPDB):</p>
            <pre style='background:#1e293b;padding:12px;border-radius:8px;color:#fbbf24;font-size:12px;overflow-x:auto;border:1px solid #334155;'>" . htmlspecialchars($seedOutput ?: 'Seeding completed.') . "</pre>
            <div style='margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;'>
                <a href='" . url('/admin/login') . "' style='padding:8px 16px;background:#0284c7;color:#fff;text-decoration:none;border-radius:8px;font-size:13px;font-weight:600;'>Buka Login Admin &rarr;</a>
                <a href='" . url('/') . "' style='padding:8px 16px;background:#334155;color:#f1f5f9;text-decoration:none;border-radius:8px;font-size:13px;'>&larr; Beranda</a>
            </div>
        </div>");
    } catch (\Throwable $e) {
        return response("
        <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:700px;margin:50px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;'>
            <h2 style='margin:0 0 15px 0;font-size:20px;color:#ef4444;'>Ã¢Å“â€” Migrate &amp; Seeder Gagal</h2>
            <pre style='background:#1e293b;padding:15px;border-radius:10px;color:#fca5a5;font-size:13px;overflow-x:auto;'>" . htmlspecialchars($e->getMessage()) . "</pre>
        </div>", 500);
    }
});

// 4. Storage Link (php artisan storage:link + PHP native symlink fallback & aliases)
$storageLinkHandler = function () {
    $target = storage_path('app/public');
    $link = public_path('storage');
    $messages = [];
    $isSuccess = true;

    try {
        // Pastikan direktori target storage/app/public ada
        if (!file_exists($target)) {
            @mkdir($target, 0755, true);
            $messages[] = "Direktori target storage/app/public berhasil dibuat.";
        }

        // Cek apakah public/storage sudah ada
        if (file_exists($link) || is_link($link)) {
            $messages[] = "Folder atau symlink [public/storage] sudah ada dan aktif.";
        } else {
            // Coba jalankan perintah artisan terlebih dahulu
            try {
                Artisan::call('storage:link');
                $output = trim(Artisan::output());
                if (!empty($output)) {
                    $messages[] = "Artisan: " . $output;
                }
            } catch (\Throwable $ex) {
                $messages[] = "Artisan storage:link error: " . $ex->getMessage();
            }

            // Jika masih belum terbentuk, coba native symlink (umum pada shared hosting/cPanel)
            if (!file_exists($link) && !is_link($link)) {
                if (function_exists('symlink')) {
                    if (@symlink($target, $link)) {
                        $messages[] = "Native PHP symlink berhasil dibuat: {$link} -> {$target}";
                    } else {
                        $isSuccess = false;
                        $messages[] = "Gagal membuat native symlink. Periksa hak akses / permission folder hosting Anda.";
                    }
                } else {
                    $isSuccess = false;
                    $messages[] = "Fungsi symlink() dinonaktifkan di konfigurasi PHP hosting ini.";
                }
            }
        }

        $allOutput = implode("\n", $messages);
        $badge = $isSuccess ? 'SUCCESS' : 'INFO';
        $badgeBg = $isSuccess ? '#10b981' : '#f59e0b';
        $title = $isSuccess ? 'Ã¢Å“â€œ Storage Symlink Berhasil Diproses' : 'Ã¢â€žÂ¹ Info Storage Symlink';

        return response("
        <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:700px;margin:50px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,0.3);'>
            <div style='display:flex;align-items:center;gap:10px;margin-bottom:15px;'>
                <span style='background:{$badgeBg};color:#fff;padding:4px 10px;border-radius:9999px;font-size:12px;font-weight:bold;'>{$badge}</span>
                <h2 style='margin:0;font-size:20px;color:#38bdf8;'>{$title}</h2>
            </div>
            <p style='color:#94a3b8;font-size:14px;margin-bottom:12px;'>Target: <code>{$target}</code> &rarr; Link: <code>{$link}</code></p>
            <pre style='background:#1e293b;padding:15px;border-radius:10px;color:#34d399;font-size:13px;overflow-x:auto;border:1px solid #334155;'>" . htmlspecialchars($allOutput ?: 'The [public/storage] directory has been linked.') . "</pre>
            <div style='margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;'>
                <a href='" . url('/') . "' style='padding:8px 16px;background:#334155;color:#f1f5f9;text-decoration:none;border-radius:8px;font-size:13px;'>&larr; Beranda</a>
                <a href='" . url('/clear-cache') . "' style='padding:8px 16px;background:#0284c7;color:#fff;text-decoration:none;border-radius:8px;font-size:13px;font-weight:600;'>Clear Cache &rarr;</a>
                <a href='" . url('/admin/login') . "' style='padding:8px 16px;background:#3b82f6;color:#fff;text-decoration:none;border-radius:8px;font-size:13px;'>Login Admin</a>
            </div>
        </div>");
    } catch (\Throwable $e) {
        return response("
        <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:700px;margin:50px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;'>
            <h2 style='margin:0 0 15px 0;font-size:20px;color:#ef4444;'>Ã¢Å“â€” Storage Link Gagal</h2>
            <pre style='background:#1e293b;padding:15px;border-radius:10px;color:#fca5a5;font-size:13px;overflow-x:auto;'>" . htmlspecialchars($e->getMessage()) . "</pre>
            <div style='margin-top:20px;'>
                <a href='" . url('/') . "' style='padding:8px 16px;background:#334155;color:#f1f5f9;text-decoration:none;border-radius:8px;font-size:13px;'>&larr; Beranda</a>
            </div>
        </div>", 500);
    }
};

Route::get('/storage-link', $storageLinkHandler)->name('storage.link');
Route::get('/link-storage', $storageLinkHandler);
Route::get('/linkstorage', $storageLinkHandler);
Route::get('/storage/link', $storageLinkHandler);

// 5. Clear Cache & Optimize (php artisan optimize:clear)
Route::get('/clear-cache', function () {
    try {
        Artisan::call('optimize:clear');
        $output = Artisan::output();

        return response("
        <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:700px;margin:50px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,0.3);'>
            <div style='display:flex;align-items:center;gap:10px;margin-bottom:15px;'>
                <span style='background:#10b981;color:#fff;padding:4px 10px;border-radius:9999px;font-size:12px;font-weight:bold;'>SUCCESS</span>
                <h2 style='margin:0;font-size:20px;color:#38bdf8;'>Ã¢Å“â€œ Seluruh Cache Berhasil Dibersihkan</h2>
            </div>
            <pre style='background:#1e293b;padding:15px;border-radius:10px;color:#34d399;font-size:13px;overflow-x:auto;border:1px solid #334155;'>" . htmlspecialchars($output ?: 'Compiled views, config, and route caches cleared.') . "</pre>
            <div style='margin-top:20px;'>
                <a href='" . url('/') . "' style='padding:8px 16px;background:#334155;color:#f1f5f9;text-decoration:none;border-radius:8px;font-size:13px;'>&larr; Beranda</a>
            </div>
        </div>");
    } catch (\Throwable $e) {
        return response("
        <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:700px;margin:50px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;'>
            <h2 style='margin:0 0 15px 0;font-size:20px;color:#ef4444;'>Ã¢Å“â€” Gagal Clear Cache</h2>
            <pre style='background:#1e293b;padding:15px;border-radius:10px;color:#fca5a5;font-size:13px;overflow-x:auto;'>" . htmlspecialchars($e->getMessage()) . "</pre>
        </div>", 500);
    }
});

// 6. Sinkronisasi Uploads (Salin file dari public_path ke Document Root cPanel jika folder terpisah)
Route::get('/sync-uploads', function () {
    $results = [];
    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
    $publicPath = public_path();
    $folders = ['ppdb_payments', 'ppdb_documents'];
    $totalSynced = 0;
    $filesFound = [];

    // Deteksi target folder cPanel
    $targetRoots = [];
    if ($docRoot && is_dir($docRoot)) {
        $targetRoots[] = rtrim(str_replace('\\', '/', realpath($docRoot) ?: $docRoot), '/');
    }
    $cpanelPublicHtml = dirname(base_path()) . '/public_html';
    if (is_dir($cpanelPublicHtml)) {
        $targetRoots[] = rtrim(str_replace('\\', '/', realpath($cpanelPublicHtml) ?: $cpanelPublicHtml), '/');
    }
    $targetRoots = array_unique($targetRoots);

    // Sumber file
    $sourceDirs = array_unique([
        public_path('uploads'),
        base_path('public/uploads'),
        base_path('uploads'),
    ]);

    foreach ($folders as $folder) {
        foreach ($sourceDirs as $sourceRoot) {
            $sourceDir = $sourceRoot . '/' . $folder;
            if (is_dir($sourceDir)) {
                $files = scandir($sourceDir);
                foreach ($files as $file) {
                    if ($file === '.' || $file === '..') continue;
                    $srcFile = $sourceDir . '/' . $file;
                    if (is_file($srcFile)) {
                        $filesFound[] = "uploads/{$folder}/{$file}";
                        foreach ($targetRoots as $targetRoot) {
                            $targetDir = $targetRoot . '/uploads/' . $folder;
                            if (!is_dir($targetDir)) {
                                @mkdir($targetDir, 0755, true);
                            }
                            $destFile = $targetDir . '/' . $file;
                            if (!file_exists($destFile) || filesize($destFile) !== filesize($srcFile)) {
                                if (@copy($srcFile, $destFile)) {
                                    $totalSynced++;
                                    $results[] = "Disalin: {$folder}/{$file} &rarr; {$destFile}";
                                }
                            } else {
                                $results[] = "Sudah sinkron: {$folder}/{$file}";
                            }
                        }
                    }
                }
            }
        }
    }

    $resultsList = !empty($results) ? implode("\n", $results) : 'Belum ada berkas fisik yang ditemukan di folder uploads sumber.';
    $foundCount = count($filesFound);

    return response("
    <div style='font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:760px;margin:40px auto;padding:25px;background:#0f172a;color:#f8fafc;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,0.3);'>
        <div style='display:flex;align-items:center;gap:10px;margin-bottom:15px;'>
            <span style='background:#10b981;color:#fff;padding:4px 10px;border-radius:9999px;font-size:12px;font-weight:bold;'>SYNC OK</span>
            <h2 style='margin:0;font-size:20px;color:#38bdf8;'>Ã¢Å“â€œ Sinkronisasi Berkas Upload PPDB Berhasil</h2>
        </div>
        <p style='color:#94a3b8;font-size:14px;margin-bottom:6px;'>Lokasi <code>public_path()</code>: <span style='color:#f1f5f9;'>{$publicPath}</span></p>
        <p style='color:#94a3b8;font-size:14px;margin-bottom:12px;'>Lokasi <code>DOCUMENT_ROOT</code>: <span style='color:#f1f5f9;'>" . ($docRoot ?: 'Tidak terdeteksi') . "</span></p>
        <div style='margin-bottom:15px;padding:12px;background:#1e293b;border-radius:8px;border:1px solid #334155;font-size:13px;color:#38bdf8;'>
            Total Berkas Terdeteksi: <strong>{$foundCount}</strong> | Berkas Baru Disinkronkan: <strong>{$totalSynced}</strong>
        </div>
        <pre style='background:#1e293b;padding:15px;border-radius:10px;color:#34d399;font-size:12px;overflow-x:auto;max-height:250px;border:1px solid #334155;'>{$resultsList}</pre>
        <div style='margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;'>
            <a href='" . url('/admin/ppdb/payments') . "' style='padding:8px 16px;background:#0284c7;color:#fff;text-decoration:none;border-radius:8px;font-size:13px;font-weight:600;'>Cek Verifikasi Pembayaran &rarr;</a>
            <a href='" . url('/admin/ppdb/documents') . "' style='padding:8px 16px;background:#10b981;color:#fff;text-decoration:none;border-radius:8px;font-size:13px;font-weight:600;'>Cek Berkas Siswa &rarr;</a>
            <a href='" . url('/') . "' style='padding:8px 16px;background:#334155;color:#f1f5f9;text-decoration:none;border-radius:8px;font-size:13px;'>&larr; Beranda</a>
        </div>
    </div>");
});
