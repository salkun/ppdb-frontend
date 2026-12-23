<?php

namespace App\Support;

class SchoolName
{
    /** Seragamkan penulisan nama sekolah agar bisa dihitung. Null bila belum diisi. */
    public static function normalize(?string $raw): ?string
    {
        $raw = trim((string) $raw);

        if ($raw === '' || $raw === '-') {
            return null;
        }

        $clean = preg_replace('/\s+/', ' ', $raw);
        $name = ucwords(mb_strtolower($clean), " \t\r\n\f\v-");

        // Akronim jenjang sekolah tetap huruf besar.
        return preg_replace_callback('/\b(sdn|sds|sd|min|mis|mi|smpn|smp|mts|sdit|miit|smpit)\b/i', function ($matches) {
            $upper = strtoupper($matches[0]);

            return $upper === 'MTS' ? 'MTs' : $upper;
        }, $name);
    }
}
