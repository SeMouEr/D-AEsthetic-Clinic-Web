<?php

namespace App\Http\Controllers;

use App\Models\MembershipTier;
use App\Models\Setting;
use Illuminate\View\View;

class PublicMembershipController extends Controller
{
    /**
     * Display membership tiers and loyalty rewards benefits.
     */
    public function index(): View
    {
        $tiers = MembershipTier::query()
            ->orderBy('min_lifetime_points')
            ->get();
        $treatmentPointMethod = (string) Setting::get('treatment_point_method', 'treatment_fixed');
        $treatmentPoints = (int) Setting::get('treatment_points_per_threshold', 1);
        $treatmentThreshold = (int) Setting::get('treatment_spend_threshold', 10000);
        $pointsExpiryMonths = Setting::getPointsExpiryMonths();
        $autoExtendOnTreatment = true;
        $exchangeRate = (int) Setting::get('point_exchange_rate', 1000);
        $minRedeem = (int) Setting::get('point_min_redeem', 1);
        $maxDiscountPercent = (int) Setting::get('point_max_discount_percent', 100);
        $multipliers = Setting::getAllTierMultipliers();
        $formatMul = fn (float $mul): string => rtrim(rtrim(number_format($mul, 2, '.', ''), '0'), '.').'x';
        $bronzeMul = (float) ($multipliers['Bronze'] ?? 1.0);
        $silverMul = (float) ($multipliers['Silver'] ?? 1.5);
        $goldMul = (float) ($multipliers['Gold'] ?? 2.0);
        $maxMul = max($bronzeMul, $silverMul, $goldMul);
        $bronzeCb = Setting::formatTierCashbackLabel('Bronze');
        $silverCb = Setting::formatTierCashbackLabel('Silver');
        $goldCb = Setting::formatTierCashbackLabel('Gold');
        $retentionEnabled = Setting::isTierRetentionEnabled();
        $retentionMonths = Setting::getTierRetentionMonths();
        $retentionSilverMinSpend = Setting::getTierRetentionMinSpend('Silver');
        $retentionGoldMinSpend = Setting::getTierRetentionMinSpend('Gold');
        $retentionMode = Setting::getTierRetentionDowngradeMode();
        $retentionReminderDays = Setting::getTierRetentionReminderDays();

        $membership = [
            'tiers' => $tiers->values()->map(function (MembershipTier $tier, int $index) use ($tiers, $multipliers, $formatMul): array {
                $isEntryTier = $index === 0;
                $minimumPoints = (int) $tier->min_lifetime_points;
                $nextTier = $tiers->get($index + 1);
                $multiplier = (float) ($multipliers[$tier->name] ?? Setting::getTierMultiplier($tier->name));
                $multiplierLabel = $formatMul($multiplier);

                $benefits = is_array($tier->perks) && $tier->perks !== []
                    ? $tier->perks
                    : [$tier->description ?: 'Benefit membership mengikuti kebijakan klinik.'];

                // Filter out old percentage discount perks & stale hardcoded multiplier/exchange rate perks
                $cleanedBenefits = array_filter($benefits, function ($b) {
                    $lower = strtolower((string) $b);
                    if (str_contains($lower, 'diskon 5%') || str_contains($lower, 'diskon 10%')) {
                        return false;
                    }

                    return ! preg_match('/(\b\d+(?:[.,]\d+)?x\b|double\s*point|poin\s*ganda|akselerasi|pengali|poin\s*ekstra|cashback\s*poin|1\s*poin\s*=\s*rp)/i', (string) $b);
                });

                $dynamicMultiplierBenefit = Setting::formatTierBenefitSummary($tier->name);

                $cleanedBenefits = array_values(array_unique(array_merge([$dynamicMultiplierBenefit], $cleanedBenefits)));

                return [
                    'id' => strtolower($tier->name),
                    'name' => $tier->name,
                    'multiplier' => $multiplier,
                    'multiplier_label' => $multiplierLabel,
                    'cashback_label' => Setting::formatTierCashbackLabel($tier->name),
                    'badge' => $isEntryTier ? 'Member Perdana' : ($nextTier ? 'Member Loyal' : 'Member Utama'),
                    'min_spend' => $isEntryTier ? 'Pendaftaran Gratis' : 'Mulai '.$this->formatPoints($minimumPoints).' Poin',
                    'short_spend' => $isEntryTier ? 'Gratis Mendaftar' : 'Naik otomatis di '.$this->formatPoints($minimumPoints).' poin',
                    'points_rate' => $multiplierLabel.' Poin Reward per transaksi',
                    'is_entry' => $isEntryTier,
                    'unlock_rule' => $isEntryTier
                        ? 'Otomatis aktif sejak pendaftaran akun pertama tanpa iuran.'
                        : 'Naik otomatis saat total akumulasi poin mencapai '.$this->formatPoints($minimumPoints).' poin.',
                    'benefits' => $cleanedBenefits,
                    'minimum_points' => $minimumPoints,
                    'range_label' => $isEntryTier
                        ? '0–'.($nextTier ? $this->formatPoints($nextTier->min_lifetime_points - 1) : '∞').' Poin'
                        : ($nextTier
                            ? $this->formatPoints($minimumPoints).'–'.$this->formatPoints($nextTier->min_lifetime_points - 1).' Poin'
                            : $this->formatPoints($minimumPoints).' Poin ke atas'),
                ];
            })->all(),
            'multipliers' => $multipliers,
            'points_expiry_months' => $pointsExpiryMonths,
            'auto_extend_on_treatment' => $autoExtendOnTreatment,
            'exchange_rate' => $exchangeRate,
            'treatment_point_method' => $treatmentPointMethod,
            'treatment_threshold' => $treatmentThreshold,
            'treatment_points' => $treatmentPoints,
            'min_redeem' => $minRedeem,
            'max_discount_percent' => $maxDiscountPercent,
            'tier_retention' => [
                'enabled' => $retentionEnabled,
                'months' => $retentionMonths,
                'silver_min_spend' => $retentionSilverMinSpend,
                'gold_min_spend' => $retentionGoldMinSpend,
                'downgrade_mode' => $retentionMode,
                'reminder_days' => $retentionReminderDays,
            ],
            'member_benefits' => [
                [
                    'icon' => 'user-check',
                    'title' => 'Pendaftaran Membership Gratis',
                    'description' => 'Langsung resmi menjadi member tanpa biaya iuran, tanpa syarat saldo awal, dan aktif selamanya.',
                    'tone' => 'periwinkle',
                ],
                [
                    'icon' => 'zap',
                    'title' => ($bronzeCb && $silverCb && $goldCb)
                        ? 'Cashback Poin Hingga '.$goldCb
                        : 'Akselerasi Pengali Poin',
                    'description' => ($bronzeCb && $silverCb && $goldCb)
                        ? "Nikmati Cashback Poin {$bronzeCb} (Bronze), {$silverCb} (Silver), hingga {$goldCb} (Gold) di setiap kunjungan."
                        : 'Tier Silver ('.$formatMul($silverMul).') dan Gold ('.$formatMul($goldMul).') mengumpulkan poin hingga '.$formatMul($maxMul).' lebih cepat di tiap kunjungan.',
                    'tone' => 'peach',
                ],
                [
                    'icon' => 'dollar-sign',
                    'title' => 'Potongan Tagihan 1 Poin = Rp '.number_format($exchangeRate, 0, ',', '.'),
                    'description' => 'Poin langsung memotong total tagihan kasir hingga '.$maxDiscountPercent.'% biaya perawatan sesuai ketentuan.',
                    'tone' => 'emerald',
                ],
                $retentionEnabled
                    ? [
                        'icon' => 'shield-check',
                        'title' => "Evaluasi Tier Tiap {$retentionMonths} Bulan",
                        'description' => 'Pertahankan Silver (min. belanja '.$this->formatRupiah($retentionSilverMinSpend).') & Gold (min. '.$this->formatRupiah($retentionGoldMinSpend).'). Tukar poin tidak mengurangi tier.',
                        'tone' => 'amber',
                    ]
                    : [
                        'icon' => 'shield-check',
                        'title' => 'Status Tingkat Berlaku Seumur Hidup',
                        'description' => 'Poin yang dipakai hanya memotong saldo belanja. Akumulasi tingkatan member Anda tidak pernah berkurang.',
                        'tone' => 'amber',
                    ],
            ],
            'how_it_works' => [
                ['step' => '01', 'title' => 'Daftar Akun Member Gratis', 'desc' => 'Buat akun pasien di website atau saat reservasi pertama di klinik. Otomatis resmi tercatat sebagai member.'],
                ['step' => '02', 'title' => 'Perawatan & Belanja Skincare', 'desc' => 'Setiap tindakan medis dan pembelian skincare resmi di kasir menghasilkan '.$treatmentPoints.' Poin per Rp '.number_format($treatmentThreshold, 0, ',', '.').'.'],
                ($bronzeCb && $silverCb && $goldCb)
                    ? ['step' => '03', 'title' => 'Cashback Poin Sesuai Tier', 'desc' => "Setiap transaksi menghasilkan Cashback Poin {$bronzeCb} (Bronze), {$silverCb} (Silver), hingga {$goldCb} (Gold)."]
                    : ['step' => '03', 'title' => 'Poin Masuk Lebih Cepat', 'desc' => 'Kumpulkan poin lebih cepat sesuai tingkatan tier Anda: Bronze '.$formatMul($bronzeMul).', Silver '.$formatMul($silverMul).', hingga Gold '.$formatMul($goldMul).'.'],
                ['step' => '04', 'title' => 'Tukarkan Jadi Potongan Nyata', 'desc' => 'Gunakan saldo poin untuk langsung memotong biaya tagihan berikutnya dengan nilai 1 Poin = Rp '.number_format($exchangeRate, 0, ',', '.').'.'],
            ],
        ];

        return view('pages.membership.index', [
            'membership' => $membership,
        ]);
    }

    private function formatPoints(int $points): string
    {
        return number_format($points, 0, ',', '.');
    }

    private function formatRupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
