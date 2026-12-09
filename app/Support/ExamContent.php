<?php

namespace App\Support;

/**
 * Isi soal/pilihan disimpan sebagai teks biasa, atau sebagai HTML buatan DocxQuestionReader
 * (ditandai MARKER) bila memuat gambar, rumus, atau format teks.
 */
class ExamContent
{
    public const MARKER = '<!--rich-->';

    public static function html(?string $value): string
    {
        $value = (string) $value;

        return str_starts_with($value, self::MARKER)
            ? substr($value, strlen(self::MARKER))
            : e($value);
    }

    /**
     * Isi sebagai teks yang bisa diketik ulang di form edit.
     * Null bila memuat gambar, rumus, atau format yang akan hilang jika dijadikan teks.
     */
    public static function editableText(?string $value): ?string
    {
        $value = (string) $value;
        if (!str_starts_with($value, self::MARKER)) {
            return $value;
        }
        $text = str_replace('<br>', "\n", substr($value, strlen(self::MARKER)));

        return str_contains($text, '<') ? null : html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** Kebalikan editableText(): teks berbaris disimpan sebagai HTML yang sudah di-escape. */
    public static function fromText(string $text): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if (!str_contains($text, "\n") && !str_starts_with($text, self::MARKER)) {
            return $text;
        }

        return self::MARKER . implode('<br>', array_map(fn ($line) => e($line), explode("\n", $text)));
    }

    /** Untuk daftar yang diulang per peserta, agar halaman tidak membengkak. */
    public static function withoutImages(?string $value): string
    {
        return preg_replace('/<img\b[^>]*>/', '<span class="text-muted">[gambar]</span>', self::html($value));
    }
}
