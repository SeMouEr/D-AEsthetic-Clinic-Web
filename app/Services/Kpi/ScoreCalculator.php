<?php

namespace App\Services\Kpi;

use App\Enums\Kpi\Direction;
use App\Services\Kpi\DTO\IndicatorScoreDTO;
use App\Services\Kpi\DTO\SheetScoreDTO;

class ScoreCalculator
{
    public function __construct(
        public float $cap = 1.20,
        public float $thresholdAlmost = 0.85,
        public float $thresholdNeedsAttention = 0.70,
    ) {}

    /**
     * Compute indicator achievement based on Bagian 2 formulas.
     *
     * @param  Direction|string  $direction  Higher | Lower
     * @return ?float null if realization is empty
     */
    public function calculateAchievement(?float $target, ?float $realization, Direction|string $direction): ?float
    {
        if ($realization === null) {
            return null;
        }

        $dirStr = $direction instanceof Direction ? $direction->value : strtolower((string) $direction);
        $t = (float) ($target ?? 0.0);
        $r = (float) $realization;

        if ($dirStr === Direction::HIGHER->value || $dirStr === 'higher') {
            if ($t == 0.0) {
                return 1.0;
            }

            return round(min($r / $t, $this->cap), 4);
        }

        // Direction::LOWER
        if ($r <= $t) {
            if ($r == 0.0) {
                return $t == 0.0 ? 1.0 : $this->cap;
            }

            return round(min($t / $r, $this->cap), 4);
        }

        // R > T
        if ($r == 0.0) {
            return 1.0;
        }

        return round($t / $r, 4);
    }

    /**
     * Determine status label for an indicator achievement.
     */
    public function determineStatus(?float $achievement): string
    {
        if ($achievement === null) {
            return 'Belum diisi';
        }

        if ($achievement >= 1.0) {
            return 'Tercapai';
        }

        if ($achievement >= $this->thresholdAlmost) {
            return 'Hampir tercapai';
        }

        return 'Perlu perhatian';
    }

    /**
     * Determine predicate for sheet final score.
     */
    public function determinePredicate(float $score): string
    {
        if ($score >= 1.0) {
            return 'Sangat Baik';
        }

        if ($score >= $this->thresholdAlmost) {
            return 'Baik';
        }

        if ($score >= $this->thresholdNeedsAttention) {
            return 'Cukup';
        }

        return 'Kurang';
    }

    /**
     * Score a single indicator.
     */
    public function scoreIndicator(
        ?int $indicatorId,
        int $number,
        string $name,
        ?float $target,
        ?float $realization,
        Direction|string $direction,
        float $weight,
        bool $isMutualFilled = false,
        ?float $overrideAchievement = null,
        ?float $originalAchievement = null,
    ): IndicatorScoreDTO {
        $achievement = $overrideAchievement !== null
            ? $overrideAchievement
            : $this->calculateAchievement($target, $realization, $direction);

        $score = $achievement !== null ? round($achievement * $weight, 4) : null;
        $status = $this->determineStatus($achievement);

        return new IndicatorScoreDTO(
            indicatorId: $indicatorId,
            number: $number,
            name: $name,
            target: $target,
            realization: $realization,
            achievement: $achievement,
            score: $score,
            weight: round($weight, 4),
            status: $status,
            isMutualFilled: $isMutualFilled,
            originalAchievement: $originalAchievement,
        );
    }

    /**
     * Calculate total score and predicate for an entire sheet.
     *
     * @param  array<IndicatorScoreDTO>  $indicators
     */
    public function calculateSheetScore(string $sheetKey, ?string $sheetTitle, array $indicators): SheetScoreDTO
    {
        $totalScore = 0.0;
        $totalWeight = 0.0;
        $filledCount = 0;
        $activeCount = 0;

        foreach ($indicators as $dto) {
            if ($dto->weight > 0) {
                $activeCount++;
                $totalWeight += $dto->weight;
            }

            if ($dto->score !== null) {
                $totalScore += $dto->score;
                $filledCount++;
            }
        }

        $totalWeight = round($totalWeight, 4);
        $totalScore = round($totalScore, 4);

        // Formula: SUM(skor indikator terisi) / SUM(bobot SEMUA indikator lembar)
        $finalScore = $totalWeight > 0.0 ? round($totalScore / $totalWeight, 4) : 0.0;
        $basePredicate = $this->determinePredicate($finalScore);

        $isTemporary = $filledCount < $activeCount;
        $predicate = $isTemporary ? "{$basePredicate} (sementara)" : $basePredicate;

        return new SheetScoreDTO(
            sheetKey: $sheetKey,
            sheetTitle: $sheetTitle,
            totalScore: $totalScore,
            totalWeight: $totalWeight,
            finalScore: $finalScore,
            predicate: $predicate,
            isTemporary: $isTemporary,
            filledCount: $filledCount,
            totalActiveIndicators: $activeCount,
            indicators: $indicators,
        );
    }
}
