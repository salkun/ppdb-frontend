<?php

namespace App\Support;

/** Daftar ceklis daftar ulang dan status turunannya. */
class Reregistration
{
    public const REGISTERED = 'registrasi';

    public const DOCUMENTS = [
        'kk' => 'KK',
        'akta' => 'Akta',
        'nisn' => 'NISN',
        'ktp_ortu' => 'KTP Ortu',
        'bukti_bayar' => 'Bukti Bayar',
        'surat_pernyataan' => 'Surat Pernyataan',
        'ikan_koi' => 'Ikan Koi',
    ];

    public const STATUSES = [
        'belum' => 'Belum registrasi',
        'kurang' => 'Berkas kurang',
        'lengkap' => 'Lengkap',
    ];

    public static function keys(): array
    {
        return array_merge([self::REGISTERED], array_keys(self::DOCUMENTS));
    }

    public static function status(array $checks): string
    {
        if (!isset($checks[self::REGISTERED])) {
            return 'belum';
        }

        return self::documentCount($checks) === count(self::DOCUMENTS) ? 'lengkap' : 'kurang';
    }

    public static function documentCount(array $checks): int
    {
        return count(array_intersect_key($checks, self::DOCUMENTS));
    }
}
