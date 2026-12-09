<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Support\ReadinessGuide;
use Illuminate\Support\Collection;

/**
 * Nilai per mapel dan profil kesiapan sekolah satu peserta.
 * Dihitung dari jawaban dan kunci saat ini, jadi perbaikan kunci langsung ikut terbawa.
 */
class ExamScoring
{
    /** Batas rata-rata per butir (skala 1-4) untuk kategori, dari yang paling kuat. */
    private const ASPECT_LIMITS = [3.4, 2.6, 1.8];   // 17, 13, 9 dari 20
    private const OVERALL_LIMITS = [3.26, 2.51, 1.76];

    /**
     * @param Collection<int, ExamQuestion> $questions soal ujian (cukup id, position, subject, correct_option)
     * @return array{score: ?float, subjects: array, readiness: ?array}
     */
    public function summarize(Collection $questions, ExamAttempt $attempt): array
    {
        $questions = $questions->whereIn('id', $attempt->question_order ?? [])->sortBy('position');
        $answers = $attempt->answers ?? [];
        [$scale, $academic] = $questions->partition(fn (ExamQuestion $question) => $question->isScale());

        $isCorrect = fn (ExamQuestion $question) => ($answers[$question->id] ?? null) === $question->correct_option;
        $percent = fn (int $correct, int $total) => round($correct / $total * 100, 2);

        $subjects = [];
        foreach ($academic->whereNotNull('subject')->groupBy('subject') as $name => $items) {
            $correct = $items->filter($isCorrect)->count();
            $subjects[$name] = ['correct' => $correct, 'total' => $items->count(), 'score' => $percent($correct, $items->count())];
        }

        return [
            'score' => $academic->isEmpty() ? null : $percent($academic->filter($isCorrect)->count(), $academic->count()),
            'subjects' => $subjects,
            'readiness' => $scale->isEmpty() ? null : $this->readiness($scale, $answers),
        ];
    }

    private function readiness(Collection $questions, array $answers): array
    {
        $aspects = [];
        foreach ($questions->groupBy('subject') as $subject => $items) {
            $name = trim(substr($subject, strlen(ExamQuestion::SCALE_PREFIX)));
            $points = $items->map(fn (ExamQuestion $question) => $this->points($question, $answers[$question->id] ?? null))->filter();
            $complete = $points->count() === $items->count();
            $category = $complete ? $this->category($points->sum() / $items->count(), self::ASPECT_LIMITS) : null;

            $aspects[$name] = [
                'score' => $points->sum(),
                'max' => $items->count() * 4,
                'answered' => $points->count(),
                'items' => $items->count(),
                'category' => $category,
                'narrative' => $category ? ReadinessGuide::aspectNarrative($name, $category) : null,
            ];
        }

        $answered = array_sum(array_column($aspects, 'answered'));
        $total = array_sum(array_column($aspects, 'score'));
        // Pengisian yang belum lengkap tidak boleh tampil sebagai hasil keseluruhan.
        $complete = $answered === $questions->count();
        $category = $complete ? $this->category($total / $questions->count(), self::OVERALL_LIMITS) : null;

        return [
            'aspects' => $aspects,
            'answered' => $answered,
            'items' => $questions->count(),
            'complete' => $complete,
            'total' => $complete ? $total : null,
            'max' => $questions->count() * 4,
            'average' => $complete ? round($total / $questions->count(), 2) : null,
            'category' => $category,
            'narrative' => $category ? ReadinessGuide::CONCLUSIONS[$category] : null,
        ];
    }

    /** SS=4 sampai STS=1; dibalik untuk pernyataan negatif. */
    private function points(ExamQuestion $question, ?string $answer): ?int
    {
        $points = ['A' => 4, 'B' => 3, 'C' => 2, 'D' => 1][$answer] ?? null;

        return $points !== null && $question->correct_option === '-' ? 5 - $points : $points;
    }

    private function category(float $average, array $limits): string
    {
        foreach ($limits as $index => $limit) {
            if (round($average, 2) >= $limit) {
                return ReadinessGuide::CATEGORIES[$index];
            }
        }

        return ReadinessGuide::CATEGORIES[3];
    }
}
