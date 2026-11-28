<?php

namespace App\Services\Kpi\DTO;

readonly class RewardCalculationDTO
{
    /**
     * @param  array<EmployeeRewardDTO>  $employeeRewards
     * @param  array<string, float>  $unitScores
     */
    public function __construct(
        public int $quarter,
        public float $targetRevenueMillion,
        public float $realizationRevenueMillion,
        public bool $isRevenueAchieved,
        public bool $allUnitsMetMinScore,
        public float $minUnitScore,
        public array $unitScores,
        public string $bonusStatus, // "Tidak cair" | "Cair sebagian" | "Cair penuh"
        public float $bonusPercentRevenue,
        public float $bonusPercentExcess,
        public float $partialShareFactor,
        public int $poolBonusIdr,
        public float $totalWeightedPoints,
        public array $employeeRewards,
    ) {}

    public function toArray(): array
    {
        return [
            'quarter' => $this->quarter,
            'target_revenue_million' => $this->targetRevenueMillion,
            'realization_revenue_million' => $this->realizationRevenueMillion,
            'is_revenue_achieved' => $this->isRevenueAchieved,
            'all_units_met_min_score' => $this->allUnitsMetMinScore,
            'min_unit_score' => $this->minUnitScore,
            'unit_scores' => $this->unitScores,
            'bonus_status' => $this->bonusStatus,
            'bonus_percent_revenue' => $this->bonusPercentRevenue,
            'bonus_percent_excess' => $this->bonusPercentExcess,
            'partial_share_factor' => $this->partialShareFactor,
            'pool_bonus_idr' => $this->poolBonusIdr,
            'total_weighted_points' => $this->totalWeightedPoints,
            'employee_rewards' => array_map(fn (EmployeeRewardDTO $dto) => $dto->toArray(), $this->employeeRewards),
        ];
    }
}
