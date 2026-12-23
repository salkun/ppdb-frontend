<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/** Jadwal pengumuman kelulusan dan pesan bawahnya. */
class GraduationSetting
{
    private const DEFAULTS = [
        'release_at' => null,
        'message_sesuai' => "{nama}, selamat! Anda diterima di jurusan {jurusan_diterima}.\nSilakan tunggu informasi daftar ulang dari panitia.",
        'message_alih' => "{nama}, berdasarkan hasil tes Anda ditempatkan di jurusan {jurusan_diterima}.\nOrang tua dapat berkonsultasi dengan panitia sebelum daftar ulang.",
        'message_tidak' => "{nama}, terima kasih sudah mengikuti seluruh tahapan seleksi. Tetap semangat belajar.\nInformasi lebih lanjut: WhatsApp panitia 0878-2105-5283.",
    ];

    public static function path(): string
    {
        return storage_path('app/graduation_setting.json');
    }

    public static function get(): array
    {
        $saved = File::exists(self::path()) ? json_decode(File::get(self::path()), true) : [];

        return array_merge(self::DEFAULTS, array_intersect_key((array) $saved, self::DEFAULTS));
    }

    public static function save(array $data): void
    {
        File::put(self::path(), json_encode(
            array_merge(self::get(), array_intersect_key($data, self::DEFAULTS)),
            JSON_PRETTY_PRINT
        ));
    }

    public static function releaseAt(): ?Carbon
    {
        $value = self::get()['release_at'];

        return $value ? Carbon::parse($value) : null;
    }

    /** Dihitung dari jam server setiap permintaan, jadi tidak butuh cron. */
    public static function isReleased(): bool
    {
        $releaseAt = self::releaseAt();

        return $releaseAt !== null && $releaseAt->lte(now());
    }
}
