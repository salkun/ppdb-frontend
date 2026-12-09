<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamQuestion extends Model
{
    /** Mapel berawalan ini adalah pernyataan skala (SS/S/TS/STS), bukan soal benar-salah. */
    public const SCALE_PREFIX = 'Kesiapan:';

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

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }
}
