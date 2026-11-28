<?php

namespace App\Services\Kpi\DTO;

readonly class SheetScoreDTO
{
    /**
     * @param  array<IndicatorScoreDTO>  $indicators
     */
    public function __construct(
        public string $sheetKey, // clinic, U1..U6, individual:userId
        public ?string $sheetTitle,
        public float $totalScore,
        public float $totalWeight,
        public float $finalScore, // totalScore / totalWeight
        public string $predicate,
        public bool $isTemporary,
        public int $filledCount,
        public int $totalActiveIndicators,
        public array $indicators,
    ) {}

    public function toArray(): array
    {
        return [
            'sheet_key' => $this->sheetKey,
            'sheet_title' => $this->sheetTitle,
            'total_score' => $this->totalScore,
            'total_weight' => $this->totalWeight,
            'final_score' => $this->finalScore,
            'predicate' => $this->predicate,
            'is_temporary' => $this->isTemporary,
            'filled_count' => $this->filledCount,
            'total_active_indicators' => $this->totalActiveIndicators,
            'indicators' => array_map(fn (IndicatorScoreDTO $dto) => $dto->toArray(), $this->indicators),
        ];
    }
}
