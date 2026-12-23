<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\PpdbRegistration;
use App\Support\GraduationSetting;
use Illuminate\Database\Eloquent\Builder;

class GraduationService
{
    public const MAJORS = [
        'reguler' => 'Reguler',
        'bahasa' => 'Bahasa',
        'tahfidz' => 'Tahfidz',
        'ict' => 'ICT (Teknologi)',
    ];

    /**
     * Ujian dianggap sudah diikuti bila dikumpulkan, dihentikan karena pelanggaran,
     * atau waktunya sudah habis.
     */
    private function finishedAttempts(): Builder
    {
        return ExamAttempt::query()->where(function ($query) {
            $query->whereIn('status', ['submitted', 'terminated'])
                ->orWhere(fn ($open) => $open
                    ->whereIn('status', ['in_progress', 'suspended'])
                    ->where('ends_at', '<', now()));
        });
    }

    public function hasTakenTest(PpdbRegistration $registration): bool
    {
        return $registration->graduation_test_override
            || $this->finishedAttempts()->where('account_id', $registration->account_id)->exists();
    }

    public function participants(Builder $registrations, bool $taken = true): Builder
    {
        $accountIds = $this->finishedAttempts()->select('account_id');

        return $taken
            ? $registrations->where(fn ($query) => $query
                ->where('graduation_test_override', true)
                ->orWhereIn('account_id', $accountIds))
            : $registrations->where('graduation_test_override', false)->whereNotIn('account_id', $accountIds);
    }

    /** Hasil yang boleh dilihat siswa. Null selama belum waktunya atau belum diputuskan. */
    public function resultFor(?PpdbRegistration $registration): ?array
    {
        if (!$registration
            || !$registration->graduation_status
            || !GraduationSetting::isReleased()
            || !$this->hasTakenTest($registration)) {
            return null;
        }

        return $this->describe($registration);
    }

    /** Susunan tampilan hasil. Dipakai juga untuk pratinjau admin sebelum jadwal. */
    public function describe(PpdbRegistration $registration): array
    {
        $formData = is_array($registration->form_data) ? $registration->form_data : [];
        $name = $formData['full_name'] ?? $registration->account?->full_name ?? 'Calon Siswa';
        $passed = $registration->graduation_status === 'lulus';
        $chosen = $registration->graduation_chosen_major ?: ($formData['major'] ?? null);
        $placement = $passed ? $registration->graduation_major : null;
        $type = !$passed ? 'tidak' : ($placement === $chosen ? 'sesuai' : 'alih');
        $chosenLabel = self::MAJORS[$chosen] ?? '-';
        $placementLabel = $placement ? (self::MAJORS[$placement] ?? '-') : '-';

        return [
            'type' => $type,
            'passed' => $passed,
            'name' => $name,
            'first_name' => explode(' ', trim($name))[0],
            'chosen_label' => $chosenLabel,
            'placement_label' => $placementLabel,
            'message' => trim(strtr(GraduationSetting::get()['message_' . $type] ?? '', [
                '{nama}' => $name,
                '{jurusan_pilihan}' => $chosenLabel,
                '{jurusan_diterima}' => $placementLabel,
            ])),
            'note' => trim((string) $registration->graduation_note),
        ];
    }

    /**
     * Simpan keputusan admin. Status kosong berarti keputusan dibatalkan.
     * Mengembalikan true bila ada yang berubah.
     */
    public function decide(PpdbRegistration $registration, ?string $status, ?string $major, ?string $note, string $by): bool
    {
        $major = $status === 'lulus' ? $major : null;
        $note = trim((string) $note) ?: null;

        if ($registration->graduation_status === $status
            && $registration->graduation_major === $major
            && $registration->graduation_note === $note) {
            return false;
        }

        $resultChanged = $registration->graduation_status !== $status || $registration->graduation_major !== $major;
        $registration->fill([
            'graduation_status' => $status,
            'graduation_major' => $major,
            'graduation_note' => $note,
        ]);

        if ($resultChanged) {
            $registration->fill([
                'graduation_chosen_major' => $status ? $registration->major : null,
                'graduation_decided_at' => $status ? now() : null,
                'graduation_decided_by' => $status ? $by : null,
                // Hasil berubah: pop-up harus muncul lagi.
                'graduation_seen_at' => null,
                // Dipakai statistik, filter, dan ekspor admin. Siswa tidak membaca kolom ini.
                'registration_status' => match ($status) {
                    'lulus' => 'accepted',
                    'tidak_lulus' => 'rejected',
                    default => 'pending',
                },
            ]);
        }

        $registration->save();

        return true;
    }
}
