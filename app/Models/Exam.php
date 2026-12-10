<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'type',
        'title',
        'instructions',
        'access_token',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'published',
        'shuffle_questions',
        'shuffle_options',
        'results_released',
    ];

    protected $hidden = ['access_token'];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'published' => 'boolean',
        'shuffle_questions' => 'boolean',
        'shuffle_options' => 'boolean',
        'results_released' => 'boolean',
    ];

    /** Paket ujian yang wajib dikerjakan menurut pilihan kelas. */
    public static function typesForMajor(?string $major): array
    {
        return match ($major) {
            'reguler', 'tahfidz', 'ict' => ['general'],
            'bahasa' => ['language'],
            default => [],
        };
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }
}
