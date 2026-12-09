{{-- Satu kartu tes. Perlu: $formData, $name, $email, $regId, $photoPath. --}}
@php
    $majorLabels = [
        'reguler' => 'Reguler (Umum)',
        'bahasa' => 'Bahasa & Literasi',
        'tahfidz' => 'Tahfidzul Qur\'an',
        'ict' => 'ICT (Teknologi)',
    ];
    $selectedMajor = $majorLabels[$formData['major'] ?? ''] ?? ($formData['major'] ?? '-');
    $photoUrl = $photoPath ? ppdb_doc_url($photoPath) : null;
@endphp
        <div class="test-card-a6">

            {{-- 1. Kop Sekolah --}}
            <div class="tc-header">
                <div class="tc-brand">
                    <div class="tc-logo">
                        <img src="{{ asset('logo/logo-5.png') }}" alt="Logo SMPS2 Al-Muhajirin" style="width: 100%; height: 100%; object-fit: contain;">
                    </div>
                    <div class="tc-school-info">
                        <div class="tc-school-name">SMPS2 AL-MUHAJIRIN</div>
                        <div class="tc-school-sub">PURWAKARTA — TERAKREDITASI A</div>
                        <div class="tc-school-addr">Jl. Ipik Gandamanah No. 33, Ciseureuh, Purwakarta</div>
                    </div>
                </div>
            </div>

            {{-- Accent Color Line --}}
            <div class="tc-accent-bar"></div>

            {{-- 2. Title Ribbon --}}
            <div class="tc-title-ribbon">
                <div class="tc-title-text">KARTU PESERTA TES SELEKSI</div>
                <div class="tc-title-reg">NO. REG: <strong>{{ $regId }}</strong></div>
            </div>

            {{-- 3. Body: Foto & Data Siswa --}}
            <div class="tc-body">
                {{-- Foto 3x4 Frame --}}
                <div class="tc-photo-col">
                    @if(!empty($photoUrl))
                        <div class="tc-photo-box has-photo">
                            <img src="{{ $photoUrl }}" alt="Pas Foto Siswa" class="tc-photo-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'; this.parentElement.classList.remove('has-photo');">
                            <div class="tc-photo-fallback" style="display:none;flex-direction:column;align-items:center;justify-content:center;height:100%;width:100%;">
                                <span class="material-symbols-outlined tc-photo-icon">person</span>
                                <span class="tc-photo-label">PAS FOTO<br>3 × 4</span>
                            </div>
                        </div>
                    @else
                        <div class="tc-photo-box">
                            <span class="material-symbols-outlined tc-photo-icon">person</span>
                            <span class="tc-photo-label">PAS FOTO<br>3 × 4</span>
                        </div>
                    @endif
                </div>

                {{-- Data Siswa Table --}}
                <div class="tc-data-col">
                    <table class="tc-table">
                        <tr>
                            <td class="tc-lbl">Nama Siswa</td>
                            <td class="tc-sep">:</td>
                            <td class="tc-val tc-name"><strong>{{ $name }}</strong></td>
                        </tr>
                        <tr>
                            <td class="tc-lbl">NIK / NISN</td>
                            <td class="tc-sep">:</td>
                            <td class="tc-val tc-mono">{{ $formData['nik'] ?? '-' }} / {{ $formData['nisn'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="tc-lbl">Jenis Kelamin</td>
                            <td class="tc-sep">:</td>
                            <td class="tc-val">{{ $formData['identity']['gender'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="tc-lbl">TTL</td>
                            <td class="tc-sep">:</td>
                            <td class="tc-val">
                                {{ $formData['identity']['place_of_birth'] ?? '-' }}, 
                                {{ isset($formData['identity']['date_of_birth']) ? date('d/m/Y', strtotime($formData['identity']['date_of_birth'])) : '-' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="tc-lbl">Peminatan</td>
                            <td class="tc-sep">:</td>
                            <td class="tc-val tc-major"><strong>{{ $selectedMajor }}</strong></td>
                        </tr>
                        <tr>
                            <td class="tc-lbl">Asal Sekolah</td>
                            <td class="tc-sep">:</td>
                            <td class="tc-val">{{ $formData['school_origin'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="tc-lbl">Email</td>
                            <td class="tc-sep">:</td>
                            <td class="tc-val">{{ $email ?: ($formData['contact']['email'] ?? '-') }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            {{-- 4. Jadwal & Ruang Tes --}}
            <div class="tc-schedule-box">
                <div class="tc-schedule-header">
                    <span class="material-symbols-outlined" style="font-size:13px;">event_available</span>
                    JADWAL & LOKASI PELAKSANAAN TES
                </div>
                <div class="tc-schedule-grid">
                    <div class="tc-sch-item">
                        <span class="tc-sch-label">GELOMBANG / TP</span>
                        <span class="tc-sch-val">TP 2027/2028</span>
                    </div>
                    <div class="tc-sch-item">
                        <span class="tc-sch-label">WAKTU TES</span>
                        <span class="tc-sch-val">08.00 - 11.30 WIB</span>
                    </div>
                    <div class="tc-sch-item">
                        <span class="tc-sch-label">LOKASI TES</span>
                        <span class="tc-sch-val">Kampus 2 SMPS2</span>
                    </div>
                </div>
            </div>

            {{-- 5. Footer: Tata Tertib & Tanda Tangan --}}
            <div class="tc-footer">
                <div class="tc-rules">
                    <div class="tc-rules-title">Ketentuan Peserta:</div>
                    <ol class="tc-rules-list">
                        <li>Wajib membawa kartu ini saat tes seleksi.</li>
                        <li>Hadir 30 menit sebelum ujian dimulai.</li>
                        <li>Membawa alat tulis (pensil 2B, pulpen, penghapus).</li>
                        <li>Mengenakan pakaian seragam sekolah asal yang rapi.</li>
                    </ol>
                </div>
                <div class="tc-sign">
                    <div class="tc-sign-date">Purwakarta, {{ date('d M Y') }}</div>
                    <div class="tc-sign-role">Ketua Panitia SPMB</div>
                    <div class="tc-sign-space"></div>
                    <div class="tc-sign-name">( Panitia SPMB )</div>
                    <div class="tc-sign-badge">VERIFIED DIGITAL</div>
                </div>
            </div>

        </div>
