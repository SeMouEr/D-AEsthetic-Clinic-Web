<?php

namespace App\Services\Kpi;

class MutualFillCalculator
{
    public function __construct(
        public float $cap = 1.20,
    ) {}

    /**
     * Compute mutual fill achievement for Front Office and Marketing.
     * Formula:
     * target_combined = target_fo + target_mkt
     * realization_combined = real_fo + real_mkt
     * achievement_combined = min(realization_combined / target_combined, cap)
     * achievement_fo = max(achievement_fo_self, achievement_combined)
     * achievement_mkt = max(achievement_mkt_self, achievement_combined)
     *
     * @return array{
     *   combined_target: float,
     *   combined_realization: ?float,
     *   combined_achievement: ?float,
     *   fo_achievement: ?float,
     *   fo_is_boosted: bool,
     *   mkt_achievement: ?float,
     *   mkt_is_boosted: bool
     * }
     */
    public function calculateMutualFill(
        ?float $targetFo,
        ?float $realizationFo,
        ?float $achievementFoSelf,
        ?float $targetMkt,
        ?float $realizationMkt,
        ?float $achievementMktSelf,
    ): array {
        $tFo = (float) ($targetFo ?? 0.0);
        $tMkt = (float) ($targetMkt ?? 0.0);
        $combinedTarget = round($tFo + $tMkt, 4);

        $hasRealFo = $realizationFo !== null;
        $hasRealMkt = $realizationMkt !== null;

        // If neither has realization
        if (! $hasRealFo && ! $hasRealMkt) {
            return [
                'combined_target' => $combinedTarget,
                'combined_realization' => null,
                'combined_achievement' => null,
                'fo_achievement' => $achievementFoSelf,
                'fo_is_boosted' => false,
                'mkt_achievement' => $achievementMktSelf,
                'mkt_is_boosted' => false,
            ];
        }

        $rFo = (float) ($realizationFo ?? 0.0);
        $rMkt = (float) ($realizationMkt ?? 0.0);
        $combinedRealization = round($rFo + $rMkt, 4);

        if ($combinedTarget <= 0.0) {
            $combinedAchievement = 1.0;
        } else {
            $combinedAchievement = round(min($combinedRealization / $combinedTarget, $this->cap), 4);
        }

        $finalFoAchievement = $achievementFoSelf;
        $foBoosted = false;
        if ($achievementFoSelf !== null && $combinedAchievement > $achievementFoSelf) {
            $finalFoAchievement = $combinedAchievement;
            $foBoosted = true;
        }

        $finalMktAchievement = $achievementMktSelf;
        $mktBoosted = false;
        if ($achievementMktSelf !== null && $combinedAchievement > $achievementMktSelf) {
            $finalMktAchievement = $combinedAchievement;
            $mktBoosted = true;
        }

        return [
            'combined_target' => $combinedTarget,
            'combined_realization' => $combinedRealization,
            'combined_achievement' => $combinedAchievement,
            'fo_achievement' => $finalFoAchievement,
            'fo_is_boosted' => $foBoosted,
            'mkt_achievement' => $finalMktAchievement,
            'mkt_is_boosted' => $mktBoosted,
        ];
    }
}
