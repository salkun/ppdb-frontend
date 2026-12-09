<?php

namespace Tests\Feature;

use Tests\TestCase;
use Tests\Concerns\SeedsRegistrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Models\PpdbAccount;
use App\Models\PpdbRegistration;
use App\Support\AnnouncementSetting;
use Illuminate\Support\Facades\File;

class AdminPpdbTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsRegistrations;

    /**
     * Test admin login page can be rendered.
     */
    public function test_admin_login_page_renders_successfully(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('SMPS2 Al-Muhajirin');
        $response->assertSee('panitia SPMB');
    }

    /**
     * Test unauthenticated access to admin dashboard redirects to admin login.
     */
    public function test_unauthenticated_admin_is_redirected_to_login(): void
    {
        $response = $this->get('/admin/ppdb');
        $response->assertRedirect('/admin/login');
        $response->assertSessionHas('warning');
    }

    public function test_admin_can_save_student_announcement(): void
    {
        $path = storage_path('app/announcement_setting.json');
        $hadSetting = File::exists($path);
        $previousSetting = $hadSetting ? File::get($path) : null;

        try {
            $session = [
                'admin_api_token' => 'admin-jwt-token-12345',
                'is_admin' => true,
            ];

            $this->withSession($session)
                ->get('/admin/ppdb/announcement')
                ->assertOk()
                ->assertSee('Pengumuman Dashboard Siswa');

            $this->withSession($session)
                ->put('/admin/ppdb/announcement', [
                    'enabled' => '1',
                    'title' => 'Jadwal Seleksi',
                    'message' => 'Seleksi dimulai hari Senin.',
                ])
                ->assertRedirect('/admin/ppdb/announcement')
                ->assertSessionHas('success');

            $this->assertSame([
                'enabled' => true,
                'title' => 'Jadwal Seleksi',
                'message' => 'Seleksi dimulai hari Senin.',
            ], AnnouncementSetting::get());

            $this->withSession($session)
                ->put('/admin/ppdb/announcement', ['enabled' => '0'])
                ->assertRedirect('/admin/ppdb/announcement');

            $this->assertFalse(AnnouncementSetting::get()['enabled']);
        } finally {
            if ($hadSetting) {
                File::put($path, $previousSetting);
            } else {
                File::delete($path);
            }
        }
    }

    /**
     * Test admin can login using local seeded MySQL account.
     */
    public function test_admin_can_login_with_local_seeded_account(): void
    {
        \App\Models\User::updateOrCreate(
            ['email' => 'admin@almuhajirin.sch.id'],
            [
                'name' => 'admin',
                'password' => \Illuminate\Support\Facades\Hash::make('admin123'),
                'email_verified_at' => now(),
            ]
        );

        $response = $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ]);

        $response->assertRedirect('/admin/ppdb');
        $this->assertTrue(session('is_admin'));
        $this->assertStringStartsWith('local_admin_', session('admin_api_token'));
    }

    /**
     * Test admin dashboard renders with mock registrations.
     */
    public function test_admin_dashboard_renders_registrations_table(): void
    {
        foreach ([
                [
                    'id' => 'reg-uuid-101',
                    'account_id' => 'acc-uuid-101',
                    'payment_status' => 'pending_verification',
                    'payment_amount' => 250000.0,
                    'payment_proof_path' => '/uploads/ppdb_payments/test.jpg',
                    'registration_status' => 'pending',
                    'form_data' => null,
                    'created_at' => '2026-09-08T10:00:00Z',
                    'account' => [
                        'nik' => '3201012345670001',
                        'full_name' => 'Ahmad Fauzi',
                        'email' => 'ahmad@example.com',
                    ],
                ]
            ] as $baris) {
            $this->seedRegistration($baris);
        }

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->get('/admin/ppdb');

        $response->assertStatus(200);
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('3201012345670001');
    }

    /**
     * Test admin dashboard renders school origin chart and stats.
     */
    public function test_admin_dashboard_renders_school_origin_chart_and_stats(): void
    {
        foreach ([
                [
                    'id' => 'reg-uuid-1',
                    'account_id' => 'acc-uuid-1',
                    'payment_status' => 'paid',
                    'payment_amount' => 400000.0,
                    'registration_status' => 'accepted',
                    'form_data' => [
                        'school_origin' => 'SD Negeri 1 Purwakarta',
                        'major' => 'reguler',
                        'identity' => ['gender' => 'Laki-laki'],
                    ],
                    'created_at' => '2026-09-08T10:00:00Z',
                    'account' => [
                        'nik' => '3201012345670001',
                        'full_name' => 'Budi Santoso',
                        'email' => 'budi@example.com',
                    ],
                ],
                [
                    'id' => 'reg-uuid-2',
                    'account_id' => 'acc-uuid-2',
                    'payment_status' => 'paid',
                    'payment_amount' => 400000.0,
                    'registration_status' => 'accepted',
                    'form_data' => [
                        'school_origin' => 'sd negeri 1 purwakarta',
                        'major' => 'tahfidz',
                        'identity' => ['gender' => 'Perempuan'],
                    ],
                    'created_at' => '2026-09-08T11:00:00Z',
                    'account' => [
                        'nik' => '3201012345670002',
                        'full_name' => 'Siti Nurhaliza',
                        'email' => 'siti@example.com',
                    ],
                ],
                [
                    'id' => 'reg-uuid-3',
                    'account_id' => 'acc-uuid-3',
                    'payment_status' => 'pending_verification',
                    'payment_amount' => 400000.0,
                    'registration_status' => 'pending',
                    'form_data' => [
                        'school_origin' => 'MIS Al-Muhajirin',
                        'major' => 'bahasa',
                        'gender' => 'Perempuan',
                    ],
                    'created_at' => '2026-09-08T12:00:00Z',
                    'account' => [
                        'nik' => '3201012345670003',
                        'full_name' => 'Dewi Lestari',
                        'email' => 'dewi@example.com',
                    ],
                ],
            ] as $baris) {
            $this->seedRegistration($baris);
        }

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->get('/admin/ppdb');

        $response->assertStatus(200);
        $response->assertSee('Grafik Pendaftar Berdasarkan Asal Sekolah');
        $response->assertSee('schoolOriginChart');
        $response->assertSee('majorChart');
        $response->assertSee('genderChart');
        $response->assertSee('Grafik Peminatan Jurusan');
        $response->assertSee('Grafik Laki-laki vs Perempuan');
        $response->assertSee('SD Negeri 1 Purwakarta');
        $response->assertSee('MIS Al-Muhajirin');
        $response->assertSee('Peringkat Asal Sekolah');
        $response->assertViewHas('schoolStats', function ($stats) {
            return isset($stats['total_unique'])
                && $stats['total_unique'] === 2
                && $stats['total_filled'] === 3
                && ($stats['all']['SD Negeri 1 Purwakarta'] ?? 0) === 2
                && ($stats['all']['MIS Al-Muhajirin'] ?? 0) === 1;
        });
        $response->assertViewHas('majorCounts', function ($counts) {
            return ($counts['reguler'] ?? 0) === 1
                && ($counts['tahfidz'] ?? 0) === 1
                && ($counts['bahasa'] ?? 0) === 1
                && ($counts['ict'] ?? 0) === 0;
        });
        $response->assertViewHas('genderCounts', function ($counts) {
            return ($counts['laki_laki'] ?? 0) === 1
                && ($counts['perempuan'] ?? 0) === 2;
        });
    }

    /**
     * Test admin can verify payment.
     */
    public function test_admin_verify_payment(): void
    {
        $this->seedRegistration(['id' => 'reg-uuid-101', 'payment_status' => 'paid', 'account' => ['full_name' => 'Ahmad Fauzi'], 'form_data' => ['full_name' => 'Ahmad Fauzi', 'nik' => '3201012345670001', 'nisn' => '0051234567', 'major' => 'reguler', 'school_origin' => 'SD Contoh']]);

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->post('/admin/ppdb/registrations/reg-uuid-101/verify-payment', [
            'payment_status' => 'paid',
            'payment_amount' => 250000,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame('paid', \App\Models\PpdbRegistration::find('reg-uuid-101')->payment_status);
        $this->assertSame(250000.0, (float) \App\Models\PpdbRegistration::find('reg-uuid-101')->payment_amount);
    }

    /**
     * Test admin can accept student locally.
     */
    public function test_admin_accept_student(): void
    {
        $this->seedRegistration(['id' => 'reg-uuid-101', 'payment_status' => 'paid', 'account' => ['full_name' => 'Ahmad Fauzi'], 'form_data' => ['full_name' => 'Ahmad Fauzi', 'nik' => '3201012345670001', 'nisn' => '0051234567', 'major' => 'reguler', 'school_origin' => 'SD Contoh']]);

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->post('/admin/ppdb/registrations/reg-uuid-101/accept');

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame('accepted', \App\Models\PpdbRegistration::find('reg-uuid-101')->registration_status);
    }

    public function test_admin_can_change_password_and_seeder_keeps_it(): void
    {
        $admin = \App\Models\User::create(['name' => 'admin.ganti', 'email' => 'admin.ganti@example.test', 'password' => Hash::make('lama-sekali-1')]);
        $session = ['admin_api_token' => 'local_admin_x', 'is_admin' => true, 'admin_user' => ['id' => $admin->id, 'username' => $admin->name]];
        $send = fn (string $current, string $new, ?string $confirm = null) => $this->withSession($session)->put('/admin/password', [
            'current_password' => $current, 'password' => $new, 'password_confirmation' => $confirm ?? $new,
        ]);

        $this->withSession($session)->get('/admin/password')->assertOk()->assertSee('Ganti Password');
        $send('salah-total', 'baru-sekali-2')->assertSessionHasErrors('current_password');
        $send('lama-sekali-1', 'pendek')->assertSessionHasErrors('password');
        $send('lama-sekali-1', 'panitia123')->assertSessionHasErrors('password');
        $send('lama-sekali-1', 'baru-sekali-2', 'tidak-sama-3')->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('lama-sekali-1', $admin->refresh()->password));

        $this->app['cache']->flush(); // lewati batas percobaan
        $send('lama-sekali-1', 'baru-sekali-2')->assertSessionHas('success');
        $this->assertTrue(Hash::check('baru-sekali-2', $admin->refresh()->password));

        $this->seed(\Database\Seeders\AdminSeeder::class);
        $seeded = \App\Models\User::where('email', 'admin@almuhajirin.sch.id')->firstOrFail();
        $seeded->forceFill(['password' => Hash::make('sudah-diganti-9')])->save();
        $this->seed(\Database\Seeders\AdminSeeder::class);
        $this->assertTrue(Hash::check('sudah-diganti-9', $seeded->refresh()->password));
    }

    /**
     * Test admin logout.
     */
    public function test_admin_logout(): void
    {
        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->post('/admin/logout');

        $response->assertRedirect('/admin/login');
        $this->assertNull(session('admin_api_token'));
    }

    /**
     * Test admin dossier show page renders complete parents data, email, and birth order.
     */
    public function test_admin_dossier_renders_parents_and_birth_order(): void
    {
        $this->seedRegistration([
                'id' => 'reg-uuid-101',
                'account_id' => 'acc-uuid-101',
                'payment_status' => 'paid',
                'payment_amount' => 250000.0,
                'payment_proof_path' => '/uploads/ppdb_payments/test.jpg',
                'registration_status' => 'pending',
                'created_at' => '2026-09-08T10:00:00Z',
                'account' => [
                    'nik' => '3201012345670001',
                    'full_name' => 'Ahmad Fauzi Rahman',
                    'email' => 'ahmad@example.com',
                ],
                'form_data' => [
                    'nik' => '3201012345670001',
                    'nisn' => '0051234567',
                    'full_name' => 'Ahmad Fauzi Rahman',
                    'first_name' => 'Ahmad',
                    'last_name' => 'Fauzi Rahman',
                    'identity' => [
                        'family_card_number' => '3201010000000001',
                        'gender' => 'Laki-laki',
                        'religion' => 'Islam',
                        'place_of_birth' => 'Jakarta',
                        'date_of_birth' => '2008-05-14',
                        'birth_order' => 2,
                        'siblings_count' => 3,
                    ],
                    'address' => [
                        'street_address' => 'Jl. Merdeka No. 45',
                        'rt' => '002',
                        'rw' => '005',
                        'village' => 'Sukamaju',
                        'district' => 'Cilodong',
                        'postal_code' => '16415',
                        'residence_type' => 'Bersama Orang Tua',
                        'transportation_mode' => 'Sepeda Motor',
                    ],
                    'contact' => [
                        'phone_number' => '021-77889900',
                        'mobile_number' => '081234567890',
                        'whatsapp_number' => '081234567890',
                        'email' => 'ahmad.fauzi@student.sch.id',
                    ],
                    'student_parents' => [
                        [
                            'relationship_type' => 1,
                            'parent' => [
                                'nik' => '3201011122330001',
                                'full_name' => 'Bambang Sudarsono',
                                'birth_year' => '1978',
                                'education_code' => '05',
                                'occupation_code' => '02',
                                'income_code' => '03',
                                'phone_number' => '081311223344',
                                'whatsapp_number' => '081311223344',
                                'email' => 'bambang.sudarsono@example.com',
                            ],
                        ],
                        [
                            'relationship_type' => 2,
                            'parent' => [
                                'nik' => '3201012233440002',
                                'full_name' => 'Siti Aminah',
                                'birth_year' => '1982',
                                'education_code' => '04',
                                'occupation_code' => '03',
                                'income_code' => '02',
                                'phone_number' => '081399887766',
                                'whatsapp_number' => '081399887766',
                                'email' => 'siti.aminah@example.com',
                            ],
                        ],
                    ],
                ],
            ]);

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->get('/admin/ppdb/registrations/reg-uuid-101');

        $response->assertStatus(200);
        $response->assertSee('Ahmad Fauzi Rahman');
        $response->assertSee('3201012345670001');
        $response->assertSee('Anak ke-');
        $response->assertSee('2');
        $response->assertSee('3');
        $response->assertSee('Bambang Sudarsono');
        $response->assertSee('bambang.sudarsono@example.com');
        $response->assertSee('PNS / TNI / Polri');
        $response->assertSee('D1 / D2 / D3');
        $response->assertSee('Siti Aminah');
        $response->assertSee('siti.aminah@example.com');
    }

    /**
     * Test admin students module renders.
     */
    public function test_admin_students_module_renders(): void
    {
        foreach ([
                [
                    'id' => 'reg-uuid-101',
                    'payment_status' => 'paid',
                    'registration_status' => 'pending',
                    'account' => [
                        'nik' => '3201012345670001',
                        'full_name' => 'Ahmad Fauzi',
                        'email' => 'ahmad@example.com',
                    ],
                    'form_data' => [
                        'major' => 'tahfidz',
                        'school_origin' => 'SD IT Al-Muhajirin',
                    ],
                ]
            ] as $baris) {
            $this->seedRegistration($baris);
        }

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->get('/admin/ppdb/students');

        $response->assertStatus(200);
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('tahfidz');
    }

    /**
     * Test admin users module renders.
     */
    public function test_admin_users_module_renders(): void
    {
        foreach ([
                [
                    'id' => 'reg-uuid-101',
                    'account_id' => 'acc-101',
                    'payment_status' => 'paid',
                    'registration_status' => 'pending',
                    'account' => [
                        'nik' => '3201012345670001',
                        'full_name' => 'Ahmad Fauzi',
                        'email' => 'ahmad@example.com',
                        'phone' => '081234567890',
                    ],
                    'form_data' => null,
                ]
            ] as $baris) {
            $this->seedRegistration($baris);
        }

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->get('/admin/ppdb/users');

        $response->assertStatus(200);
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('ahmad@example.com');
    }

    /**
     * Test admin documents module renders.
     */
    public function test_admin_documents_module_renders(): void
    {
        foreach ([
                [
                    'id' => 'reg-uuid-101',
                    'payment_status' => 'paid',
                    'payment_proof_path' => '/uploads/proof.jpg',
                    'account' => [
                        'nik' => '3201012345670001',
                        'full_name' => 'Ahmad Fauzi',
                    ],
                    'form_data' => [
                        'major' => 'reguler',
                    ],
                ]
            ] as $baris) {
            $this->seedRegistration($baris);
        }

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->get('/admin/ppdb/documents');

        $response->assertStatus(200);
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('Bukti Pembayaran');
    }

    /**
     * Test admin can view student uploaded documents in dossier and modal.
     */
    public function test_admin_can_view_student_uploaded_documents_in_dossier_and_modal(): void
    {
        $accId = (string) \Illuminate\Support\Str::uuid();
        $regId = (string) \Illuminate\Support\Str::uuid();

        $account = \App\Models\PpdbAccount::create([
            'id' => $accId,
            'nik' => '3201019988776655',
            'full_name' => 'Siti Berkas Nurhaliza',
            'email' => 'siti.berkas.' . uniqid() . '@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $reg = \App\Models\PpdbRegistration::create([
            'id' => $regId,
            'account_id' => $account->id,
            'payment_status' => 'paid',
            'payment_proof_path' => 'uploads/ppdb_payments/proof-sample.jpg',
            'registration_status' => 'pending',
            'sync_status' => 'pending',
            'form_data' => [
                'full_name' => 'Siti Berkas Nurhaliza',
                'nik' => '3201019988776655',
                'documents' => [
                    'kk' => 'uploads/ppdb_documents/kk_sample.pdf',
                    'akta' => 'uploads/ppdb_documents/akta_sample.jpg',
                    'nisn' => 'uploads/ppdb_documents/nisn_sample.jpg',
                    'foto' => 'uploads/ppdb_documents/foto_sample.jpg',
                ],
            ],
        ]);

        @mkdir(public_path('uploads/ppdb_documents'), 0777, true);
        file_put_contents(public_path('uploads/ppdb_documents/kk_sample.pdf'), '%PDF-1.4 sample');
        file_put_contents(public_path('uploads/ppdb_documents/akta_sample.jpg'), 'sample');

        try {
            // 1. Cek pada halaman Data Berkas (/admin/ppdb/documents)
            $docResponse = $this->withSession([
                'admin_api_token' => 'admin-jwt-token-12345',
                'is_admin' => true,
            ])->get('/admin/ppdb/documents');

            $docResponse->assertStatus(200);
            $docResponse->assertSee('Siti Berkas Nurhaliza');
            $docResponse->assertSee('docsModalDoc' . $regId);
            $docResponse->assertSee('Kartu Keluarga (KK)');
            $docResponse->assertSee('Akta Kelahiran');
            $docResponse->assertSee('Pas Foto 3x4');

            // 2. Cek pada halaman Detail Siswa / Dossier (/admin/ppdb/registrations/{id})
            $showResponse = $this->withSession([
                'admin_api_token' => 'admin-jwt-token-12345',
                'is_admin' => true,
            ])->get('/admin/ppdb/registrations/' . $reg->id);

            $showResponse->assertStatus(200);
            $showResponse->assertSee('Berkas Persyaratan');
            $showResponse->assertSee('Berkas Lampiran');
            $showResponse->assertSee('Kartu Keluarga (KK)');
            $showResponse->assertSee('Dokumen PDF Terlampir');
            $showResponse->assertSee('uploads/ppdb_documents/kk_sample.pdf');
            $showResponse->assertSee('uploads/ppdb_documents/akta_sample.jpg');
        } finally {
            @unlink(public_path('uploads/ppdb_documents/kk_sample.pdf'));
            @unlink(public_path('uploads/ppdb_documents/akta_sample.jpg'));
            $reg->forceDelete();
            $account->forceDelete();
        }
    }

    /**
     * Test admin payments module renders.
     */
    public function test_admin_payments_module_renders(): void
    {
        foreach ([
                [
                    'id' => 'reg-uuid-101',
                    'payment_status' => 'pending_verification',
                    'payment_amount' => 400000.0,
                    'payment_proof_path' => '/uploads/proof.jpg',
                    'account' => [
                        'nik' => '3201012345670001',
                        'full_name' => 'Ahmad Fauzi',
                        'email' => 'ahmad@example.com',
                    ],
                ]
            ] as $baris) {
            $this->seedRegistration($baris);
        }

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->get('/admin/ppdb/payments?status=pending');

        $response->assertStatus(200);
        $response->assertSee('Ahmad Fauzi');
        $response->assertSee('400.000');
    }

    /**
     * Test admin can manually store a new applicant account.
     */
    public function test_admin_can_store_user_manually(): void
    {
        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->post('/admin/ppdb/users', [
            'full_name' => 'Dimas Arya',
            'email' => 'dimas.arya@example.com',
            'nik' => '3201019999990001',
            'password' => 'Siswa2026!',
        ]);

        $response->assertRedirect('/admin/ppdb/users');
        $response->assertSessionHas('success');
    }

    /**
     * Test admin can manually store user and mark paid instantly.
     */
    public function test_admin_can_store_user_manually_and_mark_paid(): void
    {
        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->post('/admin/ppdb/users', [
            'full_name' => 'Siti Fatimah',
            'email' => 'siti.fatimah@example.com',
            'password' => 'Siswa2026!',
            'mark_as_paid' => '1',
        ]);

        $response->assertRedirect('/admin/ppdb/users');
        $response->assertSessionHas('success');
    }

    /**
     * Test admin can download import templates in XLSX and CSV.
     */
    public function test_admin_can_download_user_import_templates(): void
    {
        // Test CSV
        $responseCsv = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->get('/admin/ppdb/users/template?format=csv');

        $responseCsv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $responseCsv->headers->get('content-type'));
        $this->assertStringContainsString('Nama Lengkap', $responseCsv->getContent());

        // Test XLSX
        $responseXlsx = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->get('/admin/ppdb/users/template?format=xlsx');

        $responseXlsx->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $responseXlsx->headers->get('content-type'));
    }

    /**
     * Test admin can import users via CSV file.
     */
    public function test_admin_can_import_users_via_csv(): void
    {
        $csvData = "NIK,Nama Lengkap,Email,Password\n" .
                   "3201015555550001,Budi Santoso,budi.santoso@example.com,Pass1234!\n" .
                   "3201015555550002,Citra Lestari,citra.lestari@example.com,Pass1234!\n";

        $file = UploadedFile::fake()->createWithContent('calon_siswa.csv', $csvData);

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->post('/admin/ppdb/users/import', [
            'file' => $file,
            'default_password' => 'Ppdb2026!',
        ]);

        $response->assertRedirect('/admin/ppdb/users');
        $response->assertSessionHas('success');
        $response->assertSessionHas('import_summary');

        $summary = session('import_summary');
        $this->assertEquals(2, $summary['success_count']);
        $this->assertEquals(0, $summary['failed_count']);
    }

    /**
     * Test admin can import users via XLSX file.
     */
    public function test_admin_can_import_users_via_xlsx(): void
    {
        $importService = new \App\Services\PpdbImportService();
        $xlsxPath = $importService->generateTemplateXlsx();

        $file = new UploadedFile(
            $xlsxPath,
            'calon_siswa.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->post('/admin/ppdb/users/import', [
            'file' => $file,
            'default_password' => 'Ppdb2026!',
        ]);

        if (file_exists($xlsxPath)) {
            @unlink($xlsxPath);
        }

        $response->assertRedirect('/admin/ppdb/users');
        $response->assertSessionHas('success');
        $response->assertSessionHas('import_summary');

        $summary = session('import_summary');
        $this->assertEquals(3, $summary['success_count']);
        $this->assertEquals(0, $summary['failed_count']);
    }

    /**
     * Test admin can update a user account.
     */
    public function test_admin_can_update_user_account(): void
    {
        $this->seedRegistration([
                'id' => 'reg-uuid-101',
                'account_id' => 'acc-uuid-101',
                'payment_status' => 'unpaid',
                'payment_amount' => 0.0,
                'form_data' => [
                    'full_name' => 'Ahmad Fauzi',
                ],
                'account' => [
                    'nik' => '3201012345670001',
                    'email' => 'ahmad@example.com',
                ],
            ]);

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->put('/admin/ppdb/users/reg-uuid-101', [
            'full_name' => 'Ahmad Fauzi Updated',
            'email' => 'ahmad.new@example.com',
            'nik' => '3201012345679999',
            'phone' => '081299998888',
            'password' => 'NewPassword123!',
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect('/admin/ppdb/users');
        $response->assertSessionHas('success');
        $this->assertStringContainsString('Password baru berhasil disetel', session('success'));
        $this->assertStringNotContainsString('NewPassword123!', session('success'));
    }

    /**
     * Test admin can delete a user account.
     */
    public function test_admin_can_delete_user_account(): void
    {
        $this->seedRegistration(['id' => 'reg-uuid-101', 'payment_status' => 'paid', 'account' => ['full_name' => 'Ahmad Fauzi'], 'form_data' => ['full_name' => 'Ahmad Fauzi', 'nik' => '3201012345670001', 'nisn' => '0051234567', 'major' => 'reguler', 'school_origin' => 'SD Contoh']]);

        $response = $this->withSession([
            'admin_api_token' => 'admin-jwt-token-12345',
            'is_admin' => true,
        ])->delete('/admin/ppdb/users/reg-uuid-101');

        $response->assertRedirect('/admin/ppdb/users');
        $response->assertSessionHas('success');
    }

    /**
     * Test admin can update registration including parent KK status.
     */
    public function test_admin_can_update_registration_with_parent_status(): void
    {
        $regId = (string) Str::uuid();
        $account = PpdbAccount::create([
            'id' => (string) Str::uuid(),
            'email' => 'siswa.ortu.' . time() . '@example.com',
            'full_name' => 'Siswa Status Ortu',
            'nik' => '3201019988770001',
            'password' => Hash::make('secret123'),
        ]);

        $reg = PpdbRegistration::create([
            'id' => $regId,
            'account_id' => $account->id,
            'payment_status' => 'paid',
            'registration_status' => 'pending',
            'form_data' => [
                'full_name' => 'Siswa Status Ortu',
                'nik' => '3201019988770001',
            ],
        ]);

        try {
            $response = $this->withSession([
                'admin_api_token' => 'admin-jwt-token-12345',
                'is_admin' => true,
            ])->put('/admin/ppdb/registrations/' . $reg->id, [
                'full_name' => 'Siswa Status Ortu Updated',
                'nik' => '3201019988770001',
                'email' => $account->email,
                'payment_status' => 'paid',
                'registration_status' => 'pending',
                'father_status' => 'meninggal',
                'father_name' => '',
                'mother_status' => 'cerai',
                'mother_name' => 'Ibu Kandung Pisah',
                'guardian_name' => 'Wali Sah Santri',
            ]);

            $response->assertRedirect('/admin/ppdb/registrations/' . $reg->id);
            $response->assertSessionHas('success');

            $reg->refresh();
            $this->assertEquals('Siswa Status Ortu Updated', $reg->account->full_name);
            $parents = $reg->form_data['student_parents'] ?? [];
            $this->assertCount(3, $parents);
            $this->assertEquals('meninggal', $parents[0]['parent']['status']);
            $this->assertEquals('Meninggal Dunia', $parents[0]['parent']['status_label']);
            $this->assertEquals('cerai', $parents[1]['parent']['status']);
            $this->assertEquals('Wali Sah Santri', $parents[2]['parent']['full_name']);
        } finally {
            $reg->forceDelete();
            $account->forceDelete();
        }
    }

    /**
     * Test admin can delete single document.
     */
    public function test_admin_can_delete_single_document(): void
    {
        $uniqueEmail = 'del_doc_single_' . uniqid() . '@example.com';
        $account = PpdbAccount::create([
            'email' => $uniqueEmail,
            'full_name' => 'Siswa Single Doc Test',
            'password' => Hash::make('password123'),
        ]);

        $reg = PpdbRegistration::create([
            'account_id' => $account->id,
            'payment_status' => 'paid',
            'payment_proof_path' => 'uploads/ppdb_payments/proof_safe.jpg',
            'form_data' => [
                'full_name' => 'Siswa Single Doc Test',
                'documents' => [
                    'kk' => 'uploads/ppdb_documents/kk_del.pdf',
                    'akta' => 'uploads/ppdb_documents/akta_keep.jpg',
                ],
            ],
        ]);

        try {
            $response = $this->withSession([
                'admin_api_token' => 'admin-jwt-token-12345',
                'is_admin' => true,
            ])->delete('/admin/ppdb/registrations/' . $reg->id . '/documents/kk');

            $response->assertRedirect();
            $response->assertSessionHas('success');

            $reg->refresh();
            $docs = $reg->form_data['documents'] ?? [];
            $this->assertArrayNotHasKey('kk', $docs);
            $this->assertEquals('uploads/ppdb_documents/akta_keep.jpg', $docs['akta'] ?? null);
            $this->assertEquals('uploads/ppdb_payments/proof_safe.jpg', $reg->payment_proof_path);
            $this->assertEquals('paid', $reg->payment_status);
        } finally {
            $reg->forceDelete();
            $account->forceDelete();
        }
    }

    /**
     * Test admin can delete all 4 student requirement documents simultaneously.
     */
    public function test_admin_can_delete_all_four_documents_simultaneously(): void
    {
        $uniqueEmail = 'del_all_docs_' . uniqid() . '@example.com';
        $account = PpdbAccount::create([
            'email' => $uniqueEmail,
            'full_name' => 'Siswa All Docs Test',
            'password' => Hash::make('password123'),
        ]);

        $reg = PpdbRegistration::create([
            'account_id' => $account->id,
            'payment_status' => 'paid',
            'payment_proof_path' => 'uploads/ppdb_payments/proof_keep.jpg',
            'form_data' => [
                'full_name' => 'Siswa All Docs Test',
                'documents' => [
                    'kk' => 'uploads/ppdb_documents/kk_all.pdf',
                    'akta' => 'uploads/ppdb_documents/akta_all.jpg',
                    'nisn' => 'uploads/ppdb_documents/nisn_all.jpg',
                    'foto' => 'uploads/ppdb_documents/foto_all.jpg',
                ],
            ],
        ]);

        try {
            $response = $this->withSession([
                'admin_api_token' => 'admin-jwt-token-12345',
                'is_admin' => true,
            ])->delete('/admin/ppdb/registrations/' . $reg->id . '/documents/all');

            $response->assertRedirect();
            $response->assertSessionHas('success');

            $reg->refresh();
            $docs = $reg->form_data['documents'] ?? [];
            $this->assertArrayNotHasKey('kk', $docs);
            $this->assertArrayNotHasKey('akta', $docs);
            $this->assertArrayNotHasKey('nisn', $docs);
            $this->assertArrayNotHasKey('foto', $docs);

            // Bukti pembayaran dan status harus tetap utuh!
            $this->assertEquals('uploads/ppdb_payments/proof_keep.jpg', $reg->payment_proof_path);
            $this->assertEquals('paid', $reg->payment_status);
            $this->assertEquals('pending', $reg->sync_status);
        } finally {
            $reg->forceDelete();
            $account->forceDelete();
        }
    }
}
