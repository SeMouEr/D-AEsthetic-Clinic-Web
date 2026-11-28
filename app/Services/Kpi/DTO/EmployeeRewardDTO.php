<?php

namespace App\Services\Kpi\DTO;

readonly class EmployeeRewardDTO
{
    public function __construct(
        public int $userId,
        public string $name,
        public string $unitCode,
        public string $positionTitle,
        public ?string $qualification,
        public float $score,
        public string $predicate,
        public float $predicateFactor,
        public int $allowanceCapIdr,
        public int $allowanceIdr,
        public float $baseBonusPoints,
        public float $weightedBonusPoints,
        public int $bonusShareIdr,
        public int $totalRewardIdr,
        public ?string $overrideNote = null,
    ) {}

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'name' => $this->name,
            'unit_code' => $this->unitCode,
            'position_title' => $this->positionTitle,
            'qualification' => $this->qualification,
            'score' => $this->score,
            'predicate' => $this->predicate,
            'predicate_factor' => $this->predicateFactor,
            'allowance_cap_idr' => $this->allowanceCapIdr,
            'allowance_idr' => $this->allowanceIdr,
            'base_bonus_points' => $this->baseBonusPoints,
            'weighted_bonus_points' => $this->weightedBonusPoints,
            'bonus_share_idr' => $this->bonusShareIdr,
            'total_reward_idr' => $this->totalRewardIdr,
            'override_note' => $this->overrideNote,
        ];
    }
}
