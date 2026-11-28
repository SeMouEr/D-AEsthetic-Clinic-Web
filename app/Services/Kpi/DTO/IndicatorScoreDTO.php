<?php

namespace App\Services\Kpi\DTO;

readonly class IndicatorScoreDTO
{
    public function __construct(
        public ?int $indicatorId,
        public int $number,
        public string $name,
        public ?float $target,
        public ?float $realization,
        public ?float $achievement,
        public ?float $score,
        public float $weight,
        public string $status,
        public bool $isMutualFilled = false,
        public ?float $originalAchievement = null,
    ) {}

    public function toArray(): array
    {
        return [
            'indicator_id' => $this->indicatorId,
            'number' => $this->number,
            'name' => $this->name,
            'target' => $this->target,
            'realization' => $this->realization,
            'achievement' => $this->achievement,
            'score' => $this->score,
            'weight' => $this->weight,
            'status' => $this->status,
            'is_mutual_filled' => $this->isMutualFilled,
            'original_achievement' => $this->originalAchievement,
        ];
    }
}
