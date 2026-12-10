<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamQuestion extends Model
{
    /** Mapel berawalan ini adalah pernyataan skala (SS/S/TS/STS), bukan soal benar-salah. */
    public const SCALE_PREFIX = 'Kesiapan:';

    /** Pilihan skala, ditulis lengkap; kuncinya A-D dari yang paling sesuai (skor 4) sampai yang paling tidak (skor 1). */
    public const SCALE_LABELS = [
        'A' => 'Sangat Sesuai',
        'B' => 'Sesuai',
        'C' => 'Tidak Sesuai',
        'D' => 'Sangat Tidak Sesuai',
    ];

    /** Singkatan lama pada berkas Word yang masih diterima. */
    public const SCALE_ABBREVIATIONS = ['SS' => 'A', 'S' => 'B', 'TS' => 'C', 'STS' => 'D'];

    protected $fillable = [
        'exam_id',
        'position',
        'subject',
        'question',
        'options',
        'correct_option',
    ];

    protected $casts = [
        'options' => 'array',
    ];

    public static function isScaleSubject(?string $subject): bool
    {
        return $subject !== null && str_starts_with($subject, self::SCALE_PREFIX);
    }

    public function isScale(): bool
    {
        return self::isScaleSubject($this->subject);
    }

    /** Non akademik: TPA dan asesmen kesiapan. Mapel lainnya akademik. */
    public function isNonAcademic(): bool
    {
        return $this->isScale() || str_starts_with(strtoupper(trim((string) $this->subject)), 'TPA');
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }
}
