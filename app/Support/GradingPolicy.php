<?php

namespace App\Support;

/**
 * The institute's grading rule, as used by the Scores gradebook since it was built:
 *  - overall % = homework 40%, quizzes 40%, attendance 20%, re-weighted over the parts that exist;
 *  - letter: A ≥ 85, B ≥ 70, C ≥ 55, D ≥ 50, otherwise F;
 *  - pass mark 50.
 * Kept in one place so the gradebook and the transcript can never disagree.
 *
 * Grade points (A=4 … F=0) and default credits (3) come from config/academic.php;
 * a course can set its own credits.
 */
final class GradingPolicy
{
    public const WEIGHTS = ['homework' => 0.4, 'quiz' => 0.4, 'attendance' => 0.2];

    public const PASS_MARK = 50;

    public static function overall(?int $homework, ?int $quiz, ?int $attendance): ?int
    {
        $parts = array_filter(
            ['homework' => $homework, 'quiz' => $quiz, 'attendance' => $attendance],
            fn ($v) => $v !== null
        );
        $weight = array_sum(array_intersect_key(self::WEIGHTS, $parts));
        if (! $weight) {
            return null;
        }

        return (int) round(array_sum(array_map(fn ($k) => $parts[$k] * self::WEIGHTS[$k], array_keys($parts))) / $weight);
    }

    public static function letter(?int $overall): ?string
    {
        if ($overall === null) {
            return null;
        }

        return match (true) {
            $overall >= 85 => 'A',
            $overall >= 70 => 'B',
            $overall >= 55 => 'C',
            $overall >= 50 => 'D',
            default => 'F',
        };
    }

    public static function passed(?int $overall): ?bool
    {
        return $overall === null ? null : $overall >= self::PASS_MARK;
    }

    /** Grade points for a letter, or null when the institute has not configured a point scale. */
    public static function gradePoints(?string $letter): ?float
    {
        $scale = config('academic.grade_points', []);

        return $letter !== null && isset($scale[$letter]) ? (float) $scale[$letter] : null;
    }

    /** Credit hours for a course: the course's own value, else a code override, else the default (3). */
    public static function credits(?string $courseCode, int|float|string|null $courseCredits = null): ?float
    {
        if ($courseCredits !== null && $courseCredits !== '') {
            return (float) $courseCredits;
        }
        $byCode = config('academic.credits.by_course_code', []);
        $value = $courseCode !== null && isset($byCode[$courseCode]) ? $byCode[$courseCode] : config('academic.credits.default');

        return $value === null ? null : (float) $value;
    }
}
