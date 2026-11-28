@extends('layouts.admin')

@section('content')
<div 
    x-data="{
        // Form state with old() fallback
        welcomeEnabled: {{ old('welcome_bonus_enabled', $settings['welcome_bonus_enabled'] ? '1' : '0') == '1' ? 'true' : 'false' }},
        welcomePoints: {{ (int) old('welcome_bonus_points', $settings['welcome_bonus_points']) }},
        treatmentPointsEnabled: {{ old('treatment_points_enabled', ($settings['treatment_points_enabled'] ?? true) ? '1' : '0') == '1' ? 'true' : 'false' }},
        treatmentMethod: '{{ old('treatment_point_method', $settings['treatment_point_method']) }}',
        treatmentThreshold: {{ (int) old('treatment_spend_threshold', $settings['treatment_spend_threshold']) }},
        treatmentPtsPerThreshold: {{ (int) old('treatment_points_per_threshold', $settings['treatment_points_per_threshold']) }},
        referralEnabled: {{ old('referral_enabled', $settings['referral_enabled'] ? '1' : '0') == '1' ? 'true' : 'false' }},
        referralMethod: '{{ old('referral_reward_method', $settings['referral_reward_method']) }}',
        referralFixedPoints: {{ (int) old('referral_fixed_points', $settings['referral_fixed_points']) }},
        referralThreshold: {{ (int) old('referral_spend_threshold', $settings['referral_spend_threshold']) }},
        referralPtsPerThreshold: {{ (int) old('referral_points_per_threshold', $settings['referral_points_per_threshold']) }},
        referralMinSpend: {{ (int) old('referral_min_spend', $settings['referral_min_spend']) }},
        referralMaxPoints: '{{ old('referral_max_points', $settings['referral_max_points'] ?? '') }}',
        referralRefereeEnabled: {{ old('referral_referee_enabled', ($settings['referral_referee_enabled'] ?? true) ? '1' : '0') == '1' ? 'true' : 'false' }},
        referralRefereePoints: {{ (int) old('referral_referee_points', $settings['referral_referee_points'] ?? 50) }},
        referralRefereeTiming: '{{ old('referral_referee_timing', $settings['referral_referee_timing'] ?? 'registration') }}',
        referralFrequency: '{{ old('referral_reward_frequency', $settings['referral_reward_frequency'] ?? 'once') }}',
        referralRecurringMethod: '{{ old('referral_recurring_reward_method', $settings['referral_recurring_reward_method'] ?? 'same_as_first') }}',
        referralRecurringFixedPoints: {{ (int) old('referral_recurring_fixed_points', $settings['referral_recurring_fixed_points'] ?? 25) }},
        referralRecurringThreshold: {{ (int) old('referral_recurring_spend_threshold', $settings['referral_recurring_spend_threshold'] ?? 50000) }},
        referralRecurringPtsPerThreshold: {{ (int) old('referral_recurring_points_per_threshold', $settings['referral_recurring_points_per_threshold'] ?? 1) }},
        referralRecurringMaxPoints: '{{ old('referral_recurring_max_points', $settings['referral_recurring_max_points'] ?? '') }}',
        referralRecurringLimitCount: {{ (int) old('referral_recurring_limit_count', $settings['referral_recurring_limit_count'] ?? 0) }},
        birthdayEnabled: {{ old('birthday_reward_enabled', $settings['birthday_reward_enabled'] ? '1' : '0') == '1' ? 'true' : 'false' }},
        birthdayPoints: {{ (int) old('birthday_reward_points', $settings['birthday_reward_points']) }},
        birthdayRequiresPaid: {{ old('birthday_requires_paid_treatment', $settings['birthday_requires_paid_treatment'] ? '1' : '0') == '1' ? 'true' : 'false' }},
        minSilverPoints: {{ (int) old('min_silver_points', $settings['min_silver_points']) }},
        minGoldPoints: {{ (int) old('min_gold_points', $settings['min_gold_points']) }},
        tierMultiplierBronze: {{ (float) old('tier_multiplier_bronze', $settings['tier_multiplier_bronze'] ?? 1.0) }},
        tierMultiplierSilver: {{ (float) old('tier_multiplier_silver', $settings['tier_multiplier_silver'] ?? 1.5) }},
        tierMultiplierGold: {{ (float) old('tier_multiplier_gold', $settings['tier_multiplier_gold'] ?? 2.0) }},
        tierRetentionEnabled: {{ old('tier_retention_enabled', ($settings['tier_retention_enabled'] ?? false) ? '1' : '0') == '1' ? 'true' : 'false' }},
        tierRetentionMonths: {{ (int) old('tier_retention_months', $settings['tier_retention_months'] ?? 12) }},
        tierRetentionSilverMinSpend: {{ (int) old('tier_retention_silver_min_spend', $settings['tier_retention_silver_min_spend'] ?? 5000000) }},
        tierRetentionGoldMinSpend: {{ (int) old('tier_retention_gold_min_spend', $settings['tier_retention_gold_min_spend'] ?? 10000000) }},
        tierRetentionDowngradeMode: '{{ old('tier_retention_downgrade_mode', $settings['tier_retention_downgrade_mode'] ?? 'soft') }}',
        tierRetentionReminderDays: {{ (int) old('tier_retention_reminder_days', $settings['tier_retention_reminder_days'] ?? 30) }},
        simTierBasePoints: 20,
        expiryMonths: {{ (int) old('points_expiry_months', $settings['points_expiry_months']) }},
        pointRedemptionEnabled: {{ old('point_redemption_enabled', $settings['point_redemption_enabled'] ? '1' : '0') == '1' ? 'true' : 'false' }},
        pointExchangeRate: {{ (int) old('point_exchange_rate', $settings['point_exchange_rate'] ?? 1000) }},
        pointMinRedeem: {{ (int) old('point_min_redeem', $settings['point_min_redeem'] ?? 1) }},
        pointMaxDiscountPercent: {{ (int) old('point_max_discount_percent', $settings['point_max_discount_percent'] ?? 100) }},
        simRedeemPoints: 50,
        applyTierUpgrades: true,
        initialState: null,
        initialSnapshot: '',

        init() {
            this.$nextTick(() => {
                this.captureInitialState();
            });
        },

        // Submission & Feedback State
        isSubmitting: false,
        toast: {
            show: false,
            type: 'success', // 'success' | 'error' | 'warning'
            title: '',
            message: '',
            errors: [],
            timer: null
        },

        showToast(type, title, message, errors = []) {
            if (this.toast.timer) clearTimeout(this.toast.timer);
            this.toast = {
                show: true,
                type: type,
                title: title,
                message: message,
                errors: Array.isArray(errors) ? errors : (errors ? [errors] : []),
                timer: setTimeout(() => {
                    this.toast.show = false;
                }, 7000)
            };
        },

        closeToast() {
            if (this.toast.timer) clearTimeout(this.toast.timer);
            this.toast.show = false;
        },

        getPolicyState() {
            return {
                welcomeEnabled: Boolean(this.welcomeEnabled),
                welcomePoints: Number(this.welcomePoints) || 0,
                treatmentPointsEnabled: Boolean(this.treatmentPointsEnabled),
                treatmentMethod: String(this.treatmentMethod || ''),
                treatmentThreshold: Number(this.treatmentThreshold) || 0,
                treatmentPtsPerThreshold: Number(this.treatmentPtsPerThreshold) || 0,
                referralEnabled: Boolean(this.referralEnabled),
                referralMethod: String(this.referralMethod || ''),
                referralFixedPoints: Number(this.referralFixedPoints) || 0,
                referralThreshold: Number(this.referralThreshold) || 0,
                referralPtsPerThreshold: Number(this.referralPtsPerThreshold) || 0,
                referralMinSpend: Number(this.referralMinSpend) || 0,
                referralMaxPoints: String(this.referralMaxPoints ?? '').trim(),
                referralRefereeEnabled: Boolean(this.referralRefereeEnabled),
                referralRefereePoints: Number(this.referralRefereePoints) || 0,
                referralRefereeTiming: String(this.referralRefereeTiming || ''),
                referralFrequency: String(this.referralFrequency || ''),
                referralRecurringMethod: String(this.referralRecurringMethod || ''),
                referralRecurringFixedPoints: Number(this.referralRecurringFixedPoints) || 0,
                referralRecurringThreshold: Number(this.referralRecurringThreshold) || 0,
                referralRecurringPtsPerThreshold: Number(this.referralRecurringPtsPerThreshold) || 0,
                referralRecurringMaxPoints: String(this.referralRecurringMaxPoints ?? '').trim(),
                referralRecurringLimitCount: Number(this.referralRecurringLimitCount) || 0,
                birthdayEnabled: Boolean(this.birthdayEnabled),
                birthdayPoints: Number(this.birthdayPoints) || 0,
                birthdayRequiresPaid: Boolean(this.birthdayRequiresPaid),
                minSilverPoints: Number(this.minSilverPoints) || 0,
                minGoldPoints: Number(this.minGoldPoints) || 0,
                tierMultiplierBronze: Number(this.tierMultiplierBronze) || 0,
                tierMultiplierSilver: Number(this.tierMultiplierSilver) || 0,
                tierMultiplierGold: Number(this.tierMultiplierGold) || 0,
                tierRetentionEnabled: Boolean(this.tierRetentionEnabled),
                tierRetentionMonths: Number(this.tierRetentionMonths) || 0,
                tierRetentionSilverMinSpend: Number(this.tierRetentionSilverMinSpend) || 0,
                tierRetentionGoldMinSpend: Number(this.tierRetentionGoldMinSpend) || 0,
                tierRetentionDowngradeMode: String(this.tierRetentionDowngradeMode || 'soft'),
                tierRetentionReminderDays: Number(this.tierRetentionReminderDays) || 0,
                applyTierUpgrades: Boolean(this.applyTierUpgrades),
                expiryMonths: Number(this.expiryMonths) || 0,
                pointRedemptionEnabled: Boolean(this.pointRedemptionEnabled),
                pointExchangeRate: Number(this.pointExchangeRate) || 0,
                pointMinRedeem: Number(this.pointMinRedeem) || 0,
                pointMaxDiscountPercent: Number(this.pointMaxDiscountPercent) || 0,
            };
        },

        captureInitialState() {
            const state = this.getPolicyState();
            this.initialState = { ...state };
            this.initialSnapshot = JSON.stringify(state);
        },

        get hasChanges() {
            return this.initialSnapshot !== '' && JSON.stringify(this.getPolicyState()) !== this.initialSnapshot;
        },

        resetChanges() {
            if (!this.initialState) return;
            Object.assign(this, { ...this.initialState });
        },

        syncFormData(formData) {
            const values = {
                welcome_bonus_enabled: this.welcomeEnabled ? '1' : '0',
                welcome_bonus_points: this.welcomePoints,
                treatment_points_enabled: this.treatmentPointsEnabled ? '1' : '0',
                treatment_point_method: this.treatmentMethod,
                treatment_spend_threshold: this.treatmentThreshold,
                treatment_points_per_threshold: this.treatmentPtsPerThreshold,
                referral_enabled: this.referralEnabled ? '1' : '0',
                referral_reward_method: this.referralMethod,
                referral_fixed_points: this.referralFixedPoints,
                referral_spend_threshold: this.referralThreshold,
                referral_points_per_threshold: this.referralPtsPerThreshold,
                referral_min_spend: this.referralMinSpend,
                referral_max_points: this.referralMaxPoints,
                referral_referee_enabled: this.referralRefereeEnabled ? '1' : '0',
                referral_referee_points: this.referralRefereePoints,
                referral_referee_timing: this.referralRefereeTiming,
                referral_reward_frequency: this.referralFrequency,
                referral_recurring_reward_method: this.referralRecurringMethod,
                referral_recurring_fixed_points: this.referralRecurringFixedPoints,
                referral_recurring_spend_threshold: this.referralRecurringThreshold,
                referral_recurring_points_per_threshold: this.referralRecurringPtsPerThreshold,
                referral_recurring_max_points: this.referralRecurringMaxPoints,
                referral_recurring_limit_count: this.referralRecurringLimitCount,
                birthday_reward_enabled: this.birthdayEnabled ? '1' : '0',
                birthday_reward_points: this.birthdayPoints,
                birthday_requires_paid_treatment: this.birthdayRequiresPaid ? '1' : '0',
                min_silver_points: this.minSilverPoints,
                min_gold_points: this.minGoldPoints,
                tier_multiplier_bronze: this.tierMultiplierBronze,
                tier_multiplier_silver: this.tierMultiplierSilver,
                tier_multiplier_gold: this.tierMultiplierGold,
                tier_retention_enabled: this.tierRetentionEnabled ? '1' : '0',
                tier_retention_months: this.tierRetentionMonths,
                tier_retention_silver_min_spend: this.tierRetentionSilverMinSpend,
                tier_retention_gold_min_spend: this.tierRetentionGoldMinSpend,
                tier_retention_downgrade_mode: this.tierRetentionDowngradeMode,
                tier_retention_reminder_days: this.tierRetentionReminderDays,
                apply_tier_upgrades: this.applyTierUpgrades ? '1' : '0',
                points_expiry_months: this.expiryMonths,
                point_redemption_enabled: this.pointRedemptionEnabled ? '1' : '0',
                point_exchange_rate: this.pointExchangeRate,
                point_min_redeem: this.pointMinRedeem,
                point_max_discount_percent: this.pointMaxDiscountPercent,
            };

            Object.entries(values).forEach(([name, value]) => {
                if (value !== undefined && value !== null) {
                    formData.set(name, String(value));
                }
            });

            return formData;
        },

        async submitForm(e) {
            if (e && typeof e.preventDefault === 'function') e.preventDefault();
            if (this.isSubmitting) return;

            // Client-side validation: Gold must be greater than Silver
            if (parseInt(this.minGoldPoints) <= parseInt(this.minSilverPoints)) {
                this.showToast('error', 'Validasi Batas Tier Gagal', 'Batas poin Gold (' + this.minGoldPoints + ') harus lebih tinggi dari batas poin Silver (' + this.minSilverPoints + ').');
                return;
            }

            // Save scroll position for seamless experience
            sessionStorage.setItem('loyalty_scroll_y', String(window.scrollY));

            this.isSubmitting = true;
            const form = this.$refs.loyaltyForm;
            const formData = this.syncFormData(new FormData(form));

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                });

                const data = await res.json().catch(() => null);

                if (res.ok && data?.success) {
                    this.captureInitialState();
                    this.showToast('success', 'Berhasil Disimpan!', data.message || 'Kebijakan poin dan membership berhasil disimpan dan aktif berlaku.');
                    window.dispatchEvent(new CustomEvent('loyalty-settings-updated', { detail: data }));
                } else if (res.status === 422) {
                    const errorList = [];
                    if (data?.errors) {
                        Object.values(data.errors).forEach(errArray => {
                            if (Array.isArray(errArray)) {
                                errorList.push(...errArray);
                            } else if (typeof errArray === 'string') {
                                errorList.push(errArray);
                            }
                        });
                    }
                    this.showToast('error', 'Gagal Menyimpan Kebijakan', data?.message || 'Mohon periksa kembali input formulir.', errorList);
                } else if (res.status === 419) {
                    this.showToast('error', 'Sesi Berakhir (CSRF)', 'Sesi Anda telah kedaluwarsa. Halaman akan dimuat ulang...', []);
                    setTimeout(() => window.location.reload(), 2000);
                } else {
                    const fallbackMsg = (data && data.message) ? data.message : 'Terjadi kendala pada server saat menyimpan kebijakan.';
                    this.showToast('error', 'Terjadi Kesalahan', fallbackMsg, []);
                }
            } catch {
                this.showToast('error', 'Koneksi Bermasalah', 'Gagal menghubungi server. Periksa koneksi internet atau jalankan ulang halaman.', []);
            } finally {
                this.isSubmitting = false;
            }
        },

        // Simulation Calculators
        simTreatmentSpend: 350000,
        simTreatmentConfiguredPoints: 30,
        simReferralSpend: 250000,

        // Modal Impact State
        showImpactModal: false,
        isLoadingImpact: false,
        impactData: null,
        impactError: '',

        formatRupiah(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        },

        formatTierCashbackHelper(multiplier) {
            const mul = Number(multiplier) || 1;
            const threshold = Number(this.treatmentThreshold) || 0;
            const ptsPer = Number(this.treatmentPtsPerThreshold) || 0;
            const rate = Number(this.pointExchangeRate) || 0;
            if (this.treatmentMethod === 'net_spend' && threshold > 0 && ptsPer > 0 && rate > 0) {
                const pct = Number(((ptsPer * rate / threshold) * 100 * mul).toFixed(2));
                const pctStr = String(pct).replace('.', ',');
                return mul > 1
                    ? ('Setara Cashback Poin ' + pctStr + '% (' + mul + 'x lebih cepat dari Bronze)')
                    : ('Setara Cashback Poin ' + pctStr + '% (perolehan standar)');
            }
            return mul > 1
                ? ('Perolehan poin ' + mul + 'x lebih cepat di setiap transaksi')
                : 'Perolehan standar tanpa pengali tambahan';
        },

        formatTierCashbackBadge(multiplier) {
            const mul = Number(multiplier) || 1;
            const threshold = Number(this.treatmentThreshold) || 0;
            const ptsPer = Number(this.treatmentPtsPerThreshold) || 0;
            const rate = Number(this.pointExchangeRate) || 0;
            if (this.treatmentMethod === 'net_spend' && threshold > 0 && ptsPer > 0 && rate > 0) {
                const pct = Number(((ptsPer * rate / threshold) * 100 * mul).toFixed(2));
                return 'Cashback ' + String(pct).replace('.', ',') + '%';
            }
            return mul > 1 ? (mul + 'x Lebih Cepat') : 'Standar';
        },

        get calculatedTreatmentPoints() {
            if (this.treatmentMethod === 'net_spend') {
                const threshold = Math.max(1, parseInt(this.treatmentThreshold) || 10000);
                const pts = parseInt(this.treatmentPtsPerThreshold) || 0;
                return Math.floor(Math.max(0, Number(this.simTreatmentSpend) || 0) / threshold) * pts;
            }
            return Math.max(0, parseInt(this.simTreatmentConfiguredPoints) || 0);
        },

        get calculatedReferralReward() {
            if (!this.referralEnabled || this.simReferralSpend < this.referralMinSpend) return 0;
            let pts = 0;
            if (this.referralMethod === 'spend') {
                const threshold = Math.max(1, parseInt(this.referralThreshold) || 10000);
                const rate = parseInt(this.referralPtsPerThreshold) || 0;
                pts = Math.floor(this.simReferralSpend / threshold) * rate;
            } else {
                pts = parseInt(this.referralFixedPoints) || 0;
            }
            if (this.referralMaxPoints && parseInt(this.referralMaxPoints) > 0) {
                pts = Math.min(pts, parseInt(this.referralMaxPoints));
            }
            return pts;
        },

        get calculatedRecurringReward() {
            if (!this.referralEnabled || this.referralFrequency !== 'recurring' || this.simReferralSpend < this.referralMinSpend) return 0;
            let pts = 0;
            if (this.referralRecurringMethod === 'same_as_first') {
                return this.calculatedReferralReward;
            } else if (this.referralRecurringMethod === 'spend') {
                const threshold = Math.max(1, parseInt(this.referralRecurringThreshold) || 50000);
                const rate = parseInt(this.referralRecurringPtsPerThreshold) || 0;
                pts = Math.floor(this.simReferralSpend / threshold) * rate;
            } else {
                pts = parseInt(this.referralRecurringFixedPoints) || 0;
            }
            const cap = parseInt(this.referralRecurringMaxPoints || this.referralMaxPoints);
            if (cap > 0) {
                pts = Math.min(pts, cap);
            }
            return pts;
        },

        get calculatedRefereeReward() {
            if (!this.referralEnabled || !this.referralRefereeEnabled) return 0;
            if (this.referralRefereeTiming === 'first_treatment' && this.simReferralSpend < this.referralMinSpend) return 0;
            return parseInt(this.referralRefereePoints) || 0;
        },

        async checkTierImpact() {
            this.isLoadingImpact = true;
            this.showImpactModal = true;
            this.impactError = '';
            this.impactData = null;
            try {
                const res = await fetch('{{ route('admin.settings.loyalty.preview-tier-impact') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        silver_points: this.minSilverPoints,
                        gold_points: this.minGoldPoints
                    })
                });
                if (!res.ok) {
                    throw new Error('Pratinjau dampak gagal dimuat.');
                }
                const data = await res.json();
                if (data.success) {
                    this.impactData = data.impact;
                } else {
                    this.impactError = 'Pratinjau dampak tidak tersedia. Periksa batas poin tier lalu coba kembali.';
                }
            } catch {
                this.impactError = 'Pratinjau dampak gagal dimuat. Periksa koneksi lalu coba kembali.';
            } finally {
                this.isLoadingImpact = false;
            }
        }
    }"
    x-init="
        const savedScroll = sessionStorage.getItem('loyalty_scroll_y');
        if (savedScroll) {
            window.scrollTo({ top: parseInt(savedScroll), behavior: 'instant' });
            sessionStorage.removeItem('loyalty_scroll_y');
        }
        @if(session('success'))
            showToast('success', 'Berhasil Disimpan!', '{{ addslashes(session('success')) }}');
        @elseif($errors->any())
            showToast('error', 'Gagal Menyimpan Kebijakan', 'Mohon periksa kembali isian formulir di bawah ini.', {!! json_encode($errors->all()) !!});
        @endif
    "
    class="mx-auto max-w-6xl space-y-6 pb-20 relative"
>
    <!-- Modern Floating Notification Toast (High Visibility & Persistent Feedback) -->
    <div 
        x-show="toast.show" 
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:translate-x-4 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="fixed bottom-6 right-6 z-[250] max-w-md w-[calc(100vw-3rem)] rounded-lg shadow-none border p-4.5 transition-all text-xs"
        :class="{
            'bg-surface-success text-status-success border-border-default': toast.type === 'success',
            'bg-surface-danger text-status-danger border-border-danger': toast.type === 'error',
            'bg-surface-warning text-status-warning border-border-default': toast.type === 'warning'
        }"
        role="alert"
    >
        <div class="flex items-start gap-3">
            <!-- Icon Badge -->
            <div 
                class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5 shadow-none"
                :class="{
                    'bg-surface-success text-status-success border-border-default': toast.type === 'success',
                    'bg-surface-danger text-status-danger border-border-danger': toast.type === 'error',
                    'bg-surface-warning text-status-warning border-border-default': toast.type === 'warning'
                }"
            >
                <template x-if="toast.type === 'success'">
                    <x-ui.icon name="check-circle" size="sm" />
                </template>
                <template x-if="toast.type === 'error'">
                    <x-ui.icon name="alert-triangle" size="sm" />
                </template>
                <template x-if="toast.type === 'warning'">
                    <x-ui.icon name="info" size="sm" />
                </template>
            </div>

            <!-- Content -->
            <div class="flex-1 min-w-0 space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <h4 class="font-bold text-sm font-sans" x-text="toast.title"></h4>
                    <button 
                        type="button" 
                        @click="closeToast()" 
                        class="text-text-secondary hover:text-text-primary transition-colors cursor-pointer p-0.5 rounded-lg hover:bg-surface-muted"
                        title="Tutup Notifikasi"
                    >
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>
                <p class="text-xs leading-relaxed opacity-90" x-text="toast.message"></p>

                <!-- Detailed Error List if Any -->
                <template x-if="toast.errors && toast.errors.length > 0">
                    <ul class="mt-2 list-disc list-inside space-y-0.5 text-xs text-status-danger pl-1 border-t border-border-danger pt-1.5">
                        <template x-for="(err, idx) in toast.errors" :key="idx">
                            <li x-text="err"></li>
                        </template>
                    </ul>
                </template>
            </div>
        </div>

        <!-- Progress Auto-dismiss Indicator -->
        <div class="mt-3 w-full bg-surface-raised/10 rounded-sm h-1 overflow-hidden">
            <div 
                class="h-full rounded-sm animate-[progress_7s_linear]"
                :class="{
                    'bg-status-success': toast.type === 'success',
                    'bg-status-danger': toast.type === 'error',
                    'bg-status-warning': toast.type === 'warning'
                }"
            ></div>
        </div>
    </div>

    <!-- Page Header -->
    <x-admin.page-header 
        title="Pengaturan Poin & Kebijakan Membership" 
        subtitle="Kelola bonus registrasi, metode perolehan poin treatment, bonus referral kunjungan pertama, hadiah ulang tahun, batas tier, dan masa aktif poin."
    >
        <x-slot name="actions">
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.points') }}" class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted shadow-none transition-colors inline-flex items-center gap-1.5">
                    <x-ui.icon name="list" size="xs" class="text-brand-primary" />
                    <span>Buka Riwayat Poin</span>
                </a>
                <button 
                    type="button" 
                    @click.prevent="submitForm($event)" 
                    :disabled="isSubmitting"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover disabled:opacity-60 text-text-inverse shadow-none transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <x-ui.icon name="save" size="xs" class="text-text-inverse" />
                    <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                </button>
                <x-ui.badge variant="neutral" size="sm" icon="shield-check">
                    Akses Khusus Owner
                </x-ui.badge>
            </div>
        </x-slot>
    </x-admin.page-header>

    @if(session('success'))
        <x-ui.alert variant="success" dismissible>{{ session('success') }}</x-ui.alert>
    @endif

    @if($errors->any())
        <x-ui.alert variant="danger" title="Terdapat kesalahan validasi:">
            <ul class="list-disc pl-4 space-y-0.5 text-xs">
                @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <form 
        x-ref="loyaltyForm"
        @submit.prevent="submitForm($event)"
        method="POST" 
        action="{{ route('admin.settings.loyalty.update') }}" 
        novalidate
        class="space-y-6"
    >
        @csrf

        <!-- 1. BONUS REGISTRASI MEMBER BARU -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-border-default">
                <div>
                    <h3 class="text-base font-sans font-bold text-text-primary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center text-xs font-bold font-sans">A</span>
                        <span>Bonus Registrasi Member Baru (Welcome Bonus)</span>
                    </h3>
                    <p class="text-xs text-text-secondary mt-0.5">Diberikan sekali saat pasien membuat akun. Hanya menambah saldo yang dapat ditukar, tidak menambah poin penentu tier.</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold" :class="welcomeEnabled ? 'text-status-success' : 'text-text-secondary'" x-text="welcomeEnabled ? 'Status: Aktif' : 'Status: Nonaktif'"></span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="welcome_bonus_enabled" :value="welcomeEnabled ? '1' : '0'">
                        <input type="checkbox" x-model="welcomeEnabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-border-default peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-border-default after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-surface-raised after:border-border-default after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-semibold text-text-primary mb-1">Jumlah Poin Bonus</label>
                    <div class="relative">
                        <input 
                            type="number" 
                            name="welcome_bonus_points" 
                            x-model.number="welcomePoints"
                            min="0" 
                            required 
                            :readonly="!welcomeEnabled"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs focus:ring-2 focus:ring-focus disabled:bg-surface-muted disabled:text-text-secondary"
                        />
                        <span class="absolute right-3.5 top-2.5 text-text-secondary font-semibold text-xs">Poin</span>
                    </div>
                    <span class="text-xs text-text-secondary mt-1 block">Pasien baru akan otomatis menerima nominal poin ini setelah berhasil mendaftar akun.</span>
                </div>

                <div class="p-3.5 rounded-lg bg-surface-muted/80 border border-border-default/90 text-text-secondary space-y-1">
                    <span class="font-bold text-xs  text-brand-primary flex items-center gap-1">
                        <x-ui.icon name="info" size="xs" />
                        <span>Kebijakan Keamanan &amp; Penukaran:</span>
                    </span>
                    <p class="text-xs leading-relaxed">
                        Poin bonus langsung tampil di profil pasien. Namun, <strong>penukaran reward baru diperbolehkan setelah pasien menyelesaikan minimal satu treatment berbayar</strong>. Aturan ini dikunci secara otomatis di tingkat backend.
                    </p>
                </div>
            </div>
        </div>

        <!-- 2. METODE POIN TREATMENT -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-border-default">
                <div>
                    <h3 class="text-base font-sans font-bold text-text-primary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center text-xs font-bold font-sans">B</span>
                        <span>Kebijakan Poin Treatment Medis</span>
                    </h3>
                    <p class="text-xs text-text-secondary mt-0.5">Diberikan setelah treatment COMPLETED dan pembayaran PAID. Poin treatment menambah saldo aktif sekaligus poin penentu tier (Lifetime Points).</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold" :class="treatmentPointsEnabled ? 'text-status-success' : 'text-text-secondary'" x-text="treatmentPointsEnabled ? 'Status: Aktif' : 'Status: Nonaktif'"></span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="treatment_points_enabled" :value="treatmentPointsEnabled ? '1' : '0'">
                        <input type="checkbox" x-model="treatmentPointsEnabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-border-default peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-border-default after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-surface-raised after:border-border-default after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                    </label>
                </div>
            </div>

            <div class="space-y-4 text-xs transition-opacity duration-200" :class="!treatmentPointsEnabled ? 'opacity-40 pointer-events-none' : ''">
                <!-- Radio Selection -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label 
                        class="p-4 rounded-lg border cursor-pointer transition-all flex items-start gap-3"
                        :class="treatmentMethod === 'treatment_fixed' ? 'border-border-default bg-brand-primary/5 ring-1 ring-brand-primary' : 'border-border-default bg-surface-raised hover:bg-surface-muted'"
                    >
                        <input type="radio" name="treatment_point_method" value="treatment_fixed" x-model="treatmentMethod" class="mt-0.5 text-text-primary focus:ring-focus">
                        <div>
                            <span class="font-bold text-text-primary block text-xs">1. Poin Tetap Sesuai Konfigurasi Treatment / Produk (Default)</span>
                            <span class="text-text-secondary text-xs mt-0.5 block leading-relaxed">
                                Poin dihitung dari nilai reward yang diatur pada masing-masing treatment atau produk di menu katalog.
                            </span>
                        </div>
                    </label>

                    <label 
                        class="p-4 rounded-lg border cursor-pointer transition-all flex items-start gap-3"
                        :class="treatmentMethod === 'net_spend' ? 'border-border-default bg-brand-primary/5 ring-1 ring-brand-primary' : 'border-border-default bg-surface-raised hover:bg-surface-muted'"
                    >
                        <input type="radio" name="treatment_point_method" value="net_spend" x-model="treatmentMethod" class="mt-0.5 text-text-primary focus:ring-focus">
                        <div>
                            <span class="font-bold text-text-primary block text-xs">2. Poin Berdasarkan Pembayaran Bersih (Net Spend)</span>
                            <span class="text-text-secondary text-xs mt-0.5 block leading-relaxed">
                                Dihitung dari pembayaran bersih treatment maupun produk setelah diskon dan penukaran poin.
                            </span>
                        </div>
                    </label>
                </div>

                <!-- Net Spend Config Sub-section -->
                <div x-show="treatmentMethod === 'net_spend'" x-cloak class="p-4 rounded-lg bg-surface-muted/70 border border-border-default space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Nominal Belanja Bersih per Kelipatan</label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-2.5 text-text-secondary font-semibold text-xs">Rp</span>
                                <input 
                                    type="text" 
                                    inputmode="numeric"
                                    name="treatment_spend_threshold" 
                                    x-money="treatmentThreshold"
                                    :disabled="treatmentMethod !== 'net_spend'"
                                    :required="treatmentMethod === 'net_spend'" 
                                    class="w-full pl-9 pr-3.5 py-2 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs focus:ring-2 focus:ring-focus tabular-nums font-mono"
                                />
                            </div>
                            <span class="text-xs text-text-secondary mt-1 block">Contoh standar: Rp 10.000</span>
                        </div>
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Jumlah Poin Diperoleh per Kelipatan</label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    name="treatment_points_per_threshold" 
                                    x-model.number="treatmentPtsPerThreshold"
                                    :disabled="treatmentMethod !== 'net_spend'"
                                    min="0" 
                                    :required="treatmentMethod === 'net_spend'" 
                                    class="w-full px-3.5 py-2 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs focus:ring-2 focus:ring-focus"
                                />
                                <span class="absolute right-3.5 top-2.5 text-text-secondary font-semibold text-xs">Poin</span>
                            </div>
                            <span class="text-xs text-text-secondary mt-1 block">Contoh: 1 poin (berarti Rp 10.000 = 1 poin)</span>
                        </div>
                    </div>

                    <!-- Interactive Simulation Preview -->
                    <div class="pt-3 border-t border-border-default/80 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 bg-surface-raised p-3 rounded-lg border border-border-default">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-text-secondary">Simulasi Belanja Treatment / Produk:</span>
                            <input 
                                type="text" 
                                inputmode="numeric"
                                x-money="simTreatmentSpend"
                                class="w-32 px-2.5 py-1 rounded-lg border border-border-default text-xs font-bold text-text-primary tabular-nums font-mono"
                            />
                            <label x-show="treatmentMethod === 'treatment_fixed'" class="flex items-center gap-1.5 text-xs font-semibold text-text-secondary">
                                Poin tetap item
                                <input
                                    type="number"
                                    x-model.number="simTreatmentConfiguredPoints"
                                    min="0"
                                    class="w-20 px-2.5 py-1 rounded-lg border border-border-default text-xs font-bold text-text-primary"
                                    aria-label="Poin konfigurasi treatment untuk simulasi"
                                />
                            </label>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-text-secondary" x-text="treatmentMethod === 'net_spend' ? 'Pasien akan menerima:' : 'Poin treatment terpilih:'"></span>
                            <span class="text-sm font-bold text-status-success ml-1 font-mono" x-text="calculatedTreatmentPoints + ' Poin Dasar'"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. BONUS REFERRAL KUNJUNGAN PERDANA & BERULANG (RECURRING) -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-border-default">
                <div>
                    <h3 class="text-base font-sans font-bold text-text-primary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center text-xs font-bold font-sans">C</span>
                        <span>Program Referral &amp; Hadiah Kunjungan</span>
                    </h3>
                    <p class="text-xs text-text-secondary mt-0.5">Atur pemberian bonus poin kepada member pengajak serta teman yang diundang saat bertransaksi atau menyelesaikan treatment.</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold" :class="referralEnabled ? 'text-status-success' : 'text-text-secondary'" x-text="referralEnabled ? 'Status: Aktif' : 'Status: Nonaktif'"></span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="referral_enabled" :value="referralEnabled ? '1' : '0'">
                        <input type="checkbox" x-model="referralEnabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-border-default peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-border-default after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-surface-raised after:border-border-default after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                    </label>
                </div>
            </div>

            <div class="space-y-4 text-xs">
                <!-- 1. FREKUENSI BONUS PENGAJAK (ONCE VS RECURRING) -->
                <div class="p-4 rounded-lg bg-surface-muted/70 border border-border-default space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="font-bold text-text-primary block text-xs">Pola Frekuensi Bonus Member Pengajak</span>
                            <span class="text-text-secondary text-xs block">Pilih apakah pengajak hanya dapat reward 1 kali di awal, atau terus menikmati poin di setiap treatment teman.</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <label 
                            class="p-3.5 rounded-lg border cursor-pointer transition-all flex items-start gap-2.5"
                            :class="referralFrequency === 'once' ? 'border-border-default bg-surface-raised ring-1 ring-brand-primary shadow-none' : 'border-border-default bg-surface-raised/60 hover:bg-surface-raised'"
                        >
                            <input type="radio" name="referral_reward_frequency" value="once" x-model="referralFrequency" class="mt-0.5 text-text-primary">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-text-primary block text-xs">Hanya Kunjungan Perdana (1x Saja)</span>
                                    <span class="text-[9.5px] px-1.5 py-0.5 rounded font-semibold bg-surface-muted text-text-secondary">Standar</span>
                                </div>
                                <span class="text-text-secondary text-xs block mt-0.5">Bonus masuk ke pengajak sekali saja saat teman menyelesaikan treatment berbayar pertamanya.</span>
                            </div>
                        </label>

                        <label 
                            class="p-3.5 rounded-lg border cursor-pointer transition-all flex items-start gap-2.5"
                            :class="referralFrequency === 'recurring' ? 'border-border-strong bg-surface-muted ring-1 ring-border-strong shadow-none' : 'border-border-default bg-surface-raised/60 hover:bg-surface-raised'"
                        >
                            <input type="radio" name="referral_reward_frequency" value="recurring" x-model="referralFrequency" class="mt-0.5 text-status-success">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-text-primary block text-xs">Berulang di Setiap Treatment</span>
                                    <span class="text-[9.5px] px-1.5 py-0.5 rounded font-semibold bg-surface-success text-status-success">Berulang</span>
                                </div>
                                <span class="text-text-secondary text-xs block mt-0.5">Pengajak terus menerima poin setiap kali kawan yang diajak kembali melakukan treatment berbayar.</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- 2. ATURAN HADIAH KUNJUNGAN PERDANA (FIRST VISIT) -->
                <div class="space-y-3 pt-1">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold  text-text-secondary">A. Aturan Hadiah Kunjungan Pertama Teman</span>
                        <div class="h-px bg-surface-muted flex-1"></div>
                    </div>

                    <!-- Method Selection -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label 
                            class="p-3.5 rounded-lg border cursor-pointer transition-all flex items-start gap-2.5"
                            :class="referralMethod === 'fixed' ? 'border-border-default bg-brand-primary/5 ring-1 ring-brand-primary' : 'border-border-default bg-surface-raised'"
                        >
                            <input type="radio" name="referral_reward_method" value="fixed" x-model="referralMethod" class="mt-0.5 text-text-primary">
                            <div>
                                <span class="font-bold text-text-primary block text-xs">Bonus Poin Tetap</span>
                                <span class="text-text-secondary text-xs block">Memberi jumlah poin tetap tanpa tergantung nominal invoice teman.</span>
                            </div>
                        </label>

                        <label 
                            class="p-3.5 rounded-lg border cursor-pointer transition-all flex items-start gap-2.5"
                            :class="referralMethod === 'spend' ? 'border-border-default bg-brand-primary/5 ring-1 ring-brand-primary' : 'border-border-default bg-surface-raised'"
                        >
                            <input type="radio" name="referral_reward_method" value="spend" x-model="referralMethod" class="mt-0.5 text-text-primary">
                            <div>
                                <span class="font-bold text-text-primary block text-xs">Berdasarkan Pembayaran Treatment Pertama</span>
                                <span class="text-text-secondary text-xs block">Dihitung proporsional dari nilai treatment pertama yang dibayarkan teman.</span>
                            </div>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
                        <!-- Fixed Points Input -->
                        <div x-show="referralMethod === 'fixed'">
                            <label class="block font-semibold text-text-primary mb-1">Jumlah Poin Tetap untuk Pengajak</label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    name="referral_fixed_points" 
                                    x-model.number="referralFixedPoints"
                                    :disabled="referralMethod !== 'fixed'"
                                    min="0" 
                                    :required="referralMethod === 'fixed'" 
                                    class="w-full px-3.5 py-2 rounded-lg border border-border-default font-bold text-text-primary"
                                />
                                <span class="absolute right-3.5 top-2 text-text-secondary font-semibold text-xs">Poin</span>
                            </div>
                        </div>

                        <!-- Spend Multiplier Inputs -->
                        <div x-show="referralMethod === 'spend'" class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-text-primary mb-1">Kelipatan Nominal Belanja</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-2 text-text-secondary font-semibold text-xs">Rp</span>
                                    <input 
                                        type="text" 
                                        inputmode="numeric"
                                        name="referral_spend_threshold" 
                                        x-money="referralThreshold"
                                        :disabled="referralMethod !== 'spend'"
                                        :required="referralMethod === 'spend'" 
                                        class="w-full pl-9 pr-3 py-2 rounded-lg border border-border-default font-bold text-text-primary tabular-nums font-mono"
                                    />
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-text-primary mb-1">Poin per Kelipatan</label>
                                <div class="relative">
                                    <input 
                                        type="number" 
                                        name="referral_points_per_threshold" 
                                        x-model.number="referralPtsPerThreshold"
                                        :disabled="referralMethod !== 'spend'"
                                        min="0" 
                                        :required="referralMethod === 'spend'" 
                                        class="w-full px-3 py-2 rounded-lg border border-border-default font-bold text-text-primary"
                                    />
                                    <span class="absolute right-3 top-2 text-text-secondary font-semibold text-xs">Poin</span>
                                </div>
                            </div>
                        </div>

                        <!-- Minimum spend requirement -->
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Minimum Pembayaran Kunjungan Pertama</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-text-secondary font-semibold text-xs">Rp</span>
                                <input 
                                    type="text" 
                                    inputmode="numeric"
                                    name="referral_min_spend" 
                                    x-money="referralMinSpend"
                                    required 
                                    class="w-full pl-9 pr-3 py-2 rounded-lg border border-border-default font-bold text-text-primary tabular-nums font-mono"
                                />
                            </div>
                            <span class="text-[10.5px] text-text-secondary mt-1 block">Bila invoice &lt; batas ini, referral ditandai tidak memenuhi syarat.</span>
                        </div>

                        <!-- Optional Max Cap -->
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Batas Maksimum Poin Kunjungan Pertama</label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    name="referral_max_points" 
                                    x-model="referralMaxPoints"
                                    min="1" 
                                    placeholder="Tanpa batas maksimum"
                                    class="w-full px-3 py-2 rounded-lg border border-border-default font-bold text-text-primary placeholder:font-normal placeholder:text-text-secondary"
                                />
                                <span class="absolute right-3 top-2 text-text-secondary font-semibold text-xs">Poin</span>
                            </div>
                            <span class="text-[10.5px] text-text-secondary mt-1 block">Kosongkan jika tidak ada batas atas poin referral.</span>
                        </div>
                    </div>
                </div>

                <!-- 3. ATURAN HADIAH KUNJUNGAN BERIKUTNYA (RECURRING VISIT REWARD) -->
                <div 
                    x-show="referralFrequency === 'recurring'" 
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="p-4 rounded-lg bg-surface-raised border border-border-success/80 space-y-3.5"
                >
                    <div class="flex items-center justify-between pb-2 border-b border-border-subtle">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold  text-status-success">B. Aturan Reward Kunjungan Berikutnya (Treatment ke-2 &amp; Seterusnya)</span>
                                <span class="text-[9.5px] px-1.5 py-0.5 rounded font-bold bg-surface-success text-status-success">Aktif</span>
                            </div>
                            <p class="text-text-secondary text-xs mt-0.5">Konfigurasi poin yang diperoleh pengajak saat kawan kembali melakukan treatment setelah kunjungan pertama.</p>
                        </div>
                    </div>

                    <!-- Recurring Method Selector -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <label 
                            class="p-3 rounded-lg border cursor-pointer transition-all flex items-start gap-2"
                            :class="referralRecurringMethod === 'same_as_first' ? 'border-brand-primary bg-surface-raised ring-1 ring-brand-primary shadow-none' : 'border-border-default bg-surface-raised/70 hover:bg-surface-raised'"
                        >
                            <input type="radio" name="referral_recurring_reward_method" value="same_as_first" x-model="referralRecurringMethod" class="mt-0.5 text-status-success">
                            <div>
                                <span class="font-bold text-text-primary block text-xs">Sama dengan Kunjungan Pertama</span>
                                <span class="text-text-secondary text-[10.5px] block mt-0.5">Mengikuti persis rumus &amp; nilai di bagian A.</span>
                            </div>
                        </label>

                        <label 
                            class="p-3 rounded-lg border cursor-pointer transition-all flex items-start gap-2"
                            :class="referralRecurringMethod === 'fixed' ? 'border-brand-primary bg-surface-raised ring-1 ring-brand-primary shadow-none' : 'border-border-default bg-surface-raised/70 hover:bg-surface-raised'"
                        >
                            <input type="radio" name="referral_recurring_reward_method" value="fixed" x-model="referralRecurringMethod" class="mt-0.5 text-status-success">
                            <div>
                                <span class="font-bold text-text-primary block text-xs">Poin Tetap Khusus (Flat)</span>
                                <span class="text-text-secondary text-[10.5px] block mt-0.5">Nominal poin tetap berbeda untuk kunjungan selanjutnya.</span>
                            </div>
                        </label>

                        <label 
                            class="p-3 rounded-lg border cursor-pointer transition-all flex items-start gap-2"
                            :class="referralRecurringMethod === 'spend' ? 'border-brand-primary bg-surface-raised ring-1 ring-brand-primary shadow-none' : 'border-border-default bg-surface-raised/70 hover:bg-surface-raised'"
                        >
                            <input type="radio" name="referral_recurring_reward_method" value="spend" x-model="referralRecurringMethod" class="mt-0.5 text-status-success">
                            <div>
                                <span class="font-bold text-text-primary block text-xs">Berdasarkan Belanja Berikutnya</span>
                                <span class="text-text-secondary text-[10.5px] block mt-0.5">Dihitung dari kelipatan nominal invoice treatment berikutnya.</span>
                            </div>
                        </label>
                    </div>

                    <!-- Conditional Recurring Inputs -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                        <!-- Recurring Fixed Points Input -->
                        <div x-show="referralRecurringMethod === 'fixed'">
                            <label class="block font-semibold text-text-primary mb-1">Jumlah Poin Tetap per Kunjungan Berikutnya</label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    name="referral_recurring_fixed_points" 
                                    x-model.number="referralRecurringFixedPoints"
                                    min="0" 
                                    class="w-full px-3.5 py-2 rounded-lg border border-border-default font-bold text-text-primary"
                                />
                                <span class="absolute right-3.5 top-2 text-text-secondary font-semibold text-xs">Poin</span>
                            </div>
                            <span class="text-[10.5px] text-text-secondary mt-1 block">Diberikan setiap kali teman selesai treatment berbayar.</span>
                        </div>

                        <!-- Recurring Spend Inputs -->
                        <div x-show="referralRecurringMethod === 'spend'" class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-text-primary mb-1">Kelipatan Belanja Kunjungan Berikutnya</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-2 text-text-secondary font-semibold text-xs">Rp</span>
                                    <input 
                                        type="text" 
                                        inputmode="numeric"
                                        name="referral_recurring_spend_threshold" 
                                        x-money="referralRecurringThreshold"
                                        class="w-full pl-9 pr-3 py-2 rounded-lg border border-border-default font-bold text-text-primary tabular-nums font-mono"
                                    />
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-text-primary mb-1">Poin per Kelipatan</label>
                                <div class="relative">
                                    <input 
                                        type="number" 
                                        name="referral_recurring_points_per_threshold" 
                                        x-model.number="referralRecurringPtsPerThreshold"
                                        min="0" 
                                        class="w-full px-3 py-2 rounded-lg border border-border-default font-bold text-text-primary"
                                    />
                                    <span class="absolute right-3 top-2 text-text-secondary font-semibold text-xs">Poin</span>
                                </div>
                            </div>
                        </div>

                        <!-- Recurring Cap (Max Points) -->
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Batas Maksimum Poin per Kunjungan Berikutnya</label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    name="referral_recurring_max_points" 
                                    x-model="referralRecurringMaxPoints"
                                    min="1" 
                                    placeholder="Kosongkan jika mengikuti batas pertama"
                                    class="w-full px-3 py-2 rounded-lg border border-border-default font-bold text-text-primary placeholder:font-normal placeholder:text-text-secondary"
                                />
                                <span class="absolute right-3 top-2 text-text-secondary font-semibold text-xs">Poin</span>
                            </div>
                            <span class="text-[10.5px] text-text-secondary mt-1 block">Batas poin per invoice treatment berikutnya.</span>
                        </div>

                        <!-- Recurring Limit Count -->
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Batas Frekuensi Treatment yang Diberi Poin</label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    name="referral_recurring_limit_count" 
                                    x-model.number="referralRecurringLimitCount"
                                    min="0" 
                                    required
                                    class="w-full px-3 py-2 rounded-lg border border-border-default font-bold text-text-primary"
                                />
                                <span class="absolute right-3 top-2 text-text-secondary font-semibold text-xs">Kali</span>
                            </div>
                            <span class="text-[10.5px] text-text-secondary mt-1 block">Isi <strong>0</strong> untuk tanpa batas (seumur hidup), atau isi misal <strong>5</strong> untuk maks 5x treatment.</span>
                        </div>
                    </div>
                </div>

                <!-- 4. REFEREE BONUS CONFIGURATION (TWO-SIDED REFERRAL) -->
                <div class="p-4 rounded-lg bg-surface-muted/80 border border-border-default/90 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-border-default">
                        <div>
                            <span class="font-bold text-text-primary block text-xs">Bonus Poin untuk Teman yang Diundang</span>
                            <span class="text-text-secondary text-xs block">Berikan poin tambahan kepada kawan baru yang mendaftar menggunakan kode referral.</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold" :class="referralRefereeEnabled ? 'text-status-success' : 'text-text-secondary'" x-text="referralRefereeEnabled ? 'Bonus Teman: Aktif' : 'Bonus Teman: Nonaktif'"></span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="referral_referee_enabled" :value="referralRefereeEnabled ? '1' : '0'">
                                <input type="checkbox" x-model="referralRefereeEnabled" :disabled="!referralEnabled" class="sr-only peer">
                                <div class="w-9 h-5 bg-border-default peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-border-default after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-surface-raised after:border-border-default after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-primary peer-disabled:opacity-50"></div>
                            </label>
                        </div>
                    </div>

                    <div x-show="referralRefereeEnabled" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Jumlah Poin Bonus untuk Teman</label>
                            <div class="relative">
                                <input 
                                    type="number" 
                                    name="referral_referee_points" 
                                    x-model.number="referralRefereePoints"
                                    :disabled="!referralEnabled || !referralRefereeEnabled"
                                    min="0" 
                                    required 
                                    class="w-full px-3.5 py-2 rounded-lg border border-border-default font-bold text-text-primary"
                                />
                                <span class="absolute right-3.5 top-2 text-text-secondary font-semibold text-xs">Poin</span>
                            </div>
                            <span class="text-[10.5px] text-text-secondary mt-1 block">Poin tambahan yang langsung diterima kawan baru.</span>
                        </div>

                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Waktu Pencairan Poin Teman</label>
                            <div class="grid grid-cols-1 gap-1.5">
                                <label 
                                    class="px-3 py-1.5 rounded-lg border cursor-pointer transition-all flex items-center gap-2"
                                    :class="referralRefereeTiming === 'registration' ? 'border-border-default bg-surface-raised ring-1 ring-brand-primary' : 'border-border-default bg-surface-raised/60'"
                                >
                                    <input type="radio" name="referral_referee_timing" value="registration" x-model="referralRefereeTiming" class="text-text-primary">
                                    <div>
                                        <span class="font-bold text-text-primary block text-xs">Saat Registrasi Akun (Instan)</span>
                                        <span class="text-text-secondary text-xs block">Poin langsung cair saat akun baru selesai dibuat.</span>
                                    </div>
                                </label>
                                <label 
                                    class="px-3 py-1.5 rounded-lg border cursor-pointer transition-all flex items-center gap-2"
                                    :class="referralRefereeTiming === 'first_treatment' ? 'border-border-default bg-surface-raised ring-1 ring-brand-primary' : 'border-border-default bg-surface-raised/60'"
                                >
                                    <input type="radio" name="referral_referee_timing" value="first_treatment" x-model="referralRefereeTiming" class="text-text-primary">
                                    <div>
                                        <span class="font-bold text-text-primary block text-xs">Setelah Treatment Pertama Selesai</span>
                                        <span class="text-text-secondary text-xs block">Poin cair bersamaan setelah kunjungan pertama lunas (Perlindungan Penyalahgunaan).</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5. SIMULATION INFO BOX -->
                <div class="p-4 rounded-lg bg-surface-muted border border-border-default space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2 border-b border-border-default/80">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-text-secondary text-xs">Simulasi Belanja Teman:</span>
                            <div class="relative">
                                <span class="absolute left-2.5 top-1 text-text-secondary font-semibold text-xs">Rp</span>
                                <input 
                                    type="text" 
                                    inputmode="numeric"
                                    x-money="simReferralSpend"
                                    class="w-36 pl-8 pr-2.5 py-1 rounded-lg border border-border-default text-xs font-bold text-text-primary tabular-nums font-mono"
                                    placeholder="Nominal belanja"
                                />
                            </div>
                        </div>
                        <div class="text-xs text-text-secondary">
                            Min. Belanja: <strong class="text-text-primary" x-text="formatRupiah(referralMinSpend)"></strong>
                        </div>
                    </div>

                    <div>
                        <template x-if="simReferralSpend < referralMinSpend">
                            <div class="text-xs font-bold text-status-danger flex items-center gap-1.5">
                                <x-ui.icon name="x-circle" size="xs" />
                                <span x-text="'Tidak Memenuhi Syarat Bonus (Di bawah batas minimum belanja ' + formatRupiah(referralMinSpend) + ')'"></span>
                            </div>
                        </template>

                        <template x-if="simReferralSpend >= referralMinSpend">
                            <div x-show="referralEnabled" class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                                    <span class="font-bold text-status-success flex items-center gap-1">
                                        <x-ui.icon name="check-circle" size="xs" class="text-status-success" />
                                        <span>Reward Kunjungan Pertama Pengajak: <strong class="font-mono text-status-success" x-text="calculatedReferralReward + ' Poin'"></strong></span>
                                    </span>

                                    <template x-if="referralFrequency === 'recurring'">
                                        <span class="font-bold text-status-success flex items-center gap-1 bg-surface-success/70 px-2 py-0.5 rounded-md">
                                            <span>Reward Kunjungan Berikutnya: <strong class="font-mono text-status-success" x-text="calculatedRecurringReward + ' Poin/treatment'"></strong></span>
                                            <span class="text-xs text-status-success font-normal" x-text="referralRecurringLimitCount > 0 ? '(Maks ' + referralRecurringLimitCount + 'x)' : '(Tanpa Batas)'"></span>
                                        </span>
                                    </template>
                                </div>

                                <div x-show="referralRefereeEnabled" class="text-xs text-text-secondary">
                                    Bonus Teman yang Diajak: <strong class="font-mono text-status-success" x-text="calculatedRefereeReward + ' Poin'"></strong>
                                    <span class="text-text-secondary" x-text="'(' + (referralRefereeTiming === 'registration' ? 'Diterima Saat Registrasi' : 'Diterima Saat Treatment Pertama') + ')'"></span>
                                </div>
                            </div>
                        </template>

                        <template x-if="!referralEnabled">
                            <span class="text-xs font-semibold text-text-secondary">Program referral sedang dinonaktifkan.</span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. HADIAH ULANG TAHUN -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-border-default">
                <div>
                    <h3 class="text-base font-sans font-bold text-text-primary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center text-xs font-bold font-sans">D</span>
                        <span>Hadiah Poin Ulang Tahun Member (Birthday Gift)</span>
                    </h3>
                    <p class="text-xs text-text-secondary mt-0.5">Diberikan satu kali per tahun kalender (WIB). Hanya menambah saldo yang dapat ditukar, tidak menambah poin tier.</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold" :class="birthdayEnabled ? 'text-status-success' : 'text-text-secondary'" x-text="birthdayEnabled ? 'Status: Aktif' : 'Status: Nonaktif'"></span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="birthday_reward_enabled" :value="birthdayEnabled ? '1' : '0'">
                        <input type="checkbox" x-model="birthdayEnabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-border-default peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-border-default after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-surface-raised after:border-border-default after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-semibold text-text-primary mb-1">Jumlah Poin Hadiah Ulang Tahun</label>
                    <div class="relative">
                        <input 
                            type="number" 
                            name="birthday_reward_points" 
                            x-model.number="birthdayPoints"
                            min="0" 
                            required 
                            :readonly="!birthdayEnabled"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs focus:ring-2 focus:ring-focus disabled:bg-surface-muted disabled:text-text-secondary"
                        />
                        <span class="absolute right-3.5 top-2.5 text-text-secondary font-semibold text-xs">Poin</span>
                    </div>
                </div>

                <div class="flex flex-col justify-center">
                    <label class="flex items-start gap-2.5 cursor-pointer p-3 rounded-lg border border-border-default bg-surface-muted/70">
                        <input type="hidden" name="birthday_requires_paid_treatment" :value="birthdayRequiresPaid ? '1' : '0'">
                        <input type="checkbox" x-model="birthdayRequiresPaid" class="mt-0.5 rounded text-text-primary focus:ring-focus">
                        <div>
                            <span class="font-bold text-text-primary block text-xs">Wajib Pernah Menyelesaikan Treatment Berbayar</span>
                            <span class="text-text-secondary text-xs block leading-relaxed">
                                Mencegah akun yang hanya mendaftar tanpa pernah berkunjung mendapatkan hadiah poin.
                            </span>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        <!-- 5. AMBANG BATAS TIER MEMBERSHIP -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-border-default">
                <div>
                    <h3 class="text-base font-sans font-bold text-text-primary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center text-xs font-bold font-sans">E</span>
                        <span>Batas Poin Tier Membership (Dalam Poin Treatment)</span>
                    </h3>
                    <p class="text-xs text-text-secondary mt-0.5">Tier dihitung dari akumulasi poin treatment yang sah (Lifetime Points). Poin bonus registrasi/referral tidak menaikkan tier.</p>
                </div>
                <button 
                    type="button" 
                    @click="checkTierImpact()"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-surface-muted text-text-primary hover:bg-surface-raised border border-border-default transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <x-ui.icon name="bar-chart-2" size="xs" />
                    <span>Cek Dampak Perubahan</span>
                </button>
            </div>

            <!-- Tier Cards Grid with Multiplier Inputs -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                <!-- Bronze -->
                <div class="p-4 rounded-lg border border-border-default bg-surface-muted space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="font-sans font-bold text-text-primary text-sm">Bronze Member</span>
                        <span class="text-xs px-2 py-0.5 rounded-sm font-semibold bg-surface-warning text-status-warning border border-border-default">Tier Awal</span>
                    </div>
                    <p class="text-text-secondary text-xs">Ambang batas awal pendaftaran akun (100% Gratis).</p>
                    <div class="pt-1 font-mono font-bold text-text-primary text-xs">
                        Rentang: <span>0 s/d </span><span x-text="(minSilverPoints - 1) + ' Poin'"></span>
                    </div>

                    <!-- Multiplier Bronze -->
                    <div class="pt-2 border-t border-border-default/80">
                        <label class="block font-semibold text-text-primary mb-1 text-xs">Pengali Poin Reward (Multiplier)</label>
                        <div class="relative">
                            <input 
                                type="number" 
                                name="tier_multiplier_bronze" 
                                x-model.number="tierMultiplierBronze"
                                min="1.0" 
                                max="5.0"
                                step="0.1" 
                                required 
                                class="w-full px-3 py-1.5 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs font-mono"
                            />
                            <span class="absolute right-3 top-1.5 text-text-secondary font-bold text-xs">x Poin</span>
                        </div>
                        <span class="text-xs text-text-secondary mt-1 block" x-text="formatTierCashbackHelper(tierMultiplierBronze)"></span>
                    </div>

                    <span class="text-xs text-text-secondary block pt-1 border-t border-border-default/50">Total Member: {{ $tierCounts['Bronze'] ?? 0 }} Pasien</span>
                </div>

                <!-- Silver -->
                <div class="p-4 rounded-lg border border-border-default bg-surface-muted/50 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="font-sans font-bold text-text-primary text-sm">Silver Member</span>
                        <span class="text-xs px-2 py-0.5 rounded-sm font-semibold bg-surface-muted text-text-primary border border-border-default">Akselerasi Poin</span>
                    </div>
                    <div>
                        <label class="block font-semibold text-text-primary mb-1 text-xs">Minimum Poin Tier Silver</label>
                        <input 
                            type="number" 
                            name="min_silver_points" 
                            x-model.number="minSilverPoints"
                            min="1" 
                            required 
                            class="w-full px-3 py-1.5 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs font-mono"
                        />
                    </div>
                    <div class="font-mono text-text-secondary text-xs">
                        Rentang: <strong x-text="minSilverPoints + ' s/d ' + (minGoldPoints - 1) + ' Poin'"></strong>
                    </div>

                    <!-- Multiplier Silver -->
                    <div class="pt-2 border-t border-border-default/80">
                        <label class="block font-semibold text-text-primary mb-1 text-xs">Pengali Poin Reward (Multiplier)</label>
                        <div class="relative">
                            <input 
                                type="number" 
                                name="tier_multiplier_silver" 
                                x-model.number="tierMultiplierSilver"
                                min="1.0" 
                                max="5.0"
                                step="0.1" 
                                required 
                                class="w-full px-3 py-1.5 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs font-mono"
                            />
                            <span class="absolute right-3 top-1.5 text-text-secondary font-bold text-xs">x Poin</span>
                        </div>
                        <span class="text-xs text-text-secondary mt-1 block" x-text="formatTierCashbackHelper(tierMultiplierSilver)"></span>
                    </div>

                    <span class="text-xs text-text-secondary block pt-1 border-t border-border-default/50">Total Member: {{ $tierCounts['Silver'] ?? 0 }} Pasien</span>
                </div>

                <!-- Gold -->
                <div class="p-4 rounded-lg border border-border-default bg-surface-muted space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="font-sans font-bold text-text-primary text-sm">Gold Member</span>
                        <span class="text-xs px-2 py-0.5 rounded-sm font-semibold bg-surface-warning text-status-warning border border-border-default">Hak Istimewa Gold</span>
                    </div>
                    <div>
                        <label class="block font-semibold text-text-primary mb-1 text-xs">Minimum Poin Tier Gold</label>
                        <input 
                            type="number" 
                            name="min_gold_points" 
                            x-model.number="minGoldPoints"
                            :min="minSilverPoints + 1" 
                            required 
                            class="w-full px-3 py-1.5 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs font-mono"
                        />
                    </div>
                    <div class="font-mono text-text-secondary text-xs">
                        Rentang: <strong x-text="minGoldPoints + ' Poin ke atas'"></strong>
                    </div>

                    <!-- Multiplier Gold -->
                    <div class="pt-2 border-t border-border-default/80">
                        <label class="block font-semibold text-text-primary mb-1 text-xs">Pengali Poin Reward (Multiplier)</label>
                        <div class="relative">
                            <input 
                                type="number" 
                                name="tier_multiplier_gold" 
                                x-model.number="tierMultiplierGold"
                                min="1.0" 
                                max="5.0"
                                step="0.1" 
                                required 
                                class="w-full px-3 py-1.5 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs font-mono"
                            />
                            <span class="absolute right-3 top-1.5 text-text-secondary font-bold text-xs">x Poin</span>
                        </div>
                        <span class="text-xs text-text-secondary mt-1 block" x-text="formatTierCashbackHelper(tierMultiplierGold)"></span>
                    </div>

                    <span class="text-xs text-text-secondary block pt-1 border-t border-border-default/50">Total Member: {{ $tierCounts['Gold'] ?? 0 }} Pasien</span>
                </div>
            </div>

            <!-- Tier Acceleration Simulation Box -->
            <div class="p-4 rounded-lg bg-surface-muted border border-border-default space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2 border-b border-border-default/80">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-text-primary text-xs">Simulasi Akselerasi Perolehan Poin Antar Tier:</span>
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs text-text-secondary">Poin Dasar Tindakan:</span>
                            <input 
                                type="number" 
                                x-model.number="simTierBasePoints"
                                min="1" 
                                step="5"
                                class="w-20 px-2.5 py-1 rounded-lg border border-border-default text-xs font-bold text-text-primary text-center font-mono"
                            />
                            <span class="text-xs text-text-secondary">Poin</span>
                        </div>
                    </div>
                    <span class="text-xs text-text-secondary" x-text="'Kurs: 1 Poin = ' + formatRupiah(pointExchangeRate)"></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-2.5 rounded-md bg-surface-raised border border-border-default flex items-center justify-between">
                        <div>
                            <span class="font-semibold text-text-secondary block text-xs">Bronze (<span x-text="(Number(tierMultiplierBronze) || 0) + 'x'"></span>):</span>
                            <span class="text-xs text-text-muted" x-text="formatTierCashbackBadge(tierMultiplierBronze)"></span>
                        </div>
                        <div class="text-right">
                            <span class="font-mono font-bold text-text-primary text-sm" x-text="Math.round(simTierBasePoints * (Number(tierMultiplierBronze) || 0)) + ' Poin'"></span>
                            <span class="block text-xs font-mono text-status-success" x-text="'(' + formatRupiah(Math.round(simTierBasePoints * (Number(tierMultiplierBronze) || 0)) * (Number(pointExchangeRate) || 0)) + ')'"></span>
                        </div>
                    </div>

                    <div class="p-2.5 rounded-md bg-surface-raised border border-border-default flex items-center justify-between">
                        <div>
                            <span class="font-semibold text-text-secondary block text-xs">Silver (<span x-text="(Number(tierMultiplierSilver) || 0) + 'x'"></span>):</span>
                            <span class="text-xs text-text-muted" x-text="formatTierCashbackBadge(tierMultiplierSilver)"></span>
                        </div>
                        <div class="text-right">
                            <span class="font-mono font-bold text-brand-secondary text-sm" x-text="Math.round(simTierBasePoints * (Number(tierMultiplierSilver) || 0)) + ' Poin'"></span>
                            <span class="block text-xs font-mono text-status-success" x-text="'(' + formatRupiah(Math.round(simTierBasePoints * (Number(tierMultiplierSilver) || 0)) * (Number(pointExchangeRate) || 0)) + ')'"></span>
                        </div>
                    </div>

                    <div class="p-2.5 rounded-md bg-surface-raised border border-brand-accent/50 flex items-center justify-between bg-brand-accent/5">
                        <div>
                            <span class="font-semibold text-text-primary block text-xs">Gold (<span x-text="(Number(tierMultiplierGold) || 0) + 'x'"></span>):</span>
                            <span class="text-xs font-semibold text-status-success" x-text="formatTierCashbackBadge(tierMultiplierGold)"></span>
                        </div>
                        <div class="text-right">
                            <span class="font-mono font-bold text-brand-primary text-sm" x-text="Math.round(simTierBasePoints * (Number(tierMultiplierGold) || 0)) + ' Poin'"></span>
                            <span class="block text-xs font-mono text-status-success font-bold" x-text="'(' + formatRupiah(Math.round(simTierBasePoints * (Number(tierMultiplierGold) || 0)) * (Number(pointExchangeRate) || 0)) + ')'"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-3.5 rounded-lg bg-surface-muted border border-border-default flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 cursor-pointer font-medium text-text-primary">
                    <input type="checkbox" name="apply_tier_upgrades" x-model="applyTierUpgrades" value="1" class="rounded text-text-primary focus:ring-focus">
                    <span>Otomatis naikkan member yang telah memenuhi ambang batas baru saat disimpan (Perlindungan: Member yang sudah ada tidak akan diturunkan secara otomatis).</span>
                </label>
            </div>

            <!-- Kebijakan Pertahankan Tier (Evaluasi Berkala) -->
            <div class="pt-4 border-t border-border-default space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-sans font-bold text-text-primary">Kebijakan Pertahankan Tier (Evaluasi Tahunan)</h4>
                        <p class="text-xs text-text-secondary mt-0.5">
                            Jika aktif, member Silver dan Gold wajib memenuhi minimal belanja periode berjalan agar tier diperpanjang. Jika nonaktif, tier berlaku seumur hidup.
                        </p>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="text-xs font-semibold" :class="tierRetentionEnabled ? 'text-status-success' : 'text-text-secondary'" x-text="tierRetentionEnabled ? 'Status: Aktif' : 'Status: Nonaktif (Seumur Hidup)'"></span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="tier_retention_enabled" :value="tierRetentionEnabled ? '1' : '0'">
                            <input type="checkbox" x-model="tierRetentionEnabled" class="sr-only peer">
                            <div class="w-11 h-6 bg-border-default peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-border-default after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-surface-raised after:border-border-default after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                        </label>
                    </div>
                </div>

                <div x-show="tierRetentionEnabled" x-cloak class="space-y-4 rounded-lg border border-border-default bg-surface p-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Durasi Masa Berlaku Tier</label>
                            <div class="relative">
                                <input
                                    type="number"
                                    name="tier_retention_months"
                                    x-model.number="tierRetentionMonths"
                                    min="1"
                                    max="36"
                                    required
                                    class="w-full px-3 py-2 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs font-mono"
                                />
                                <span class="absolute right-3 top-2 text-text-secondary font-semibold text-xs">Bulan</span>
                            </div>
                            <span class="text-xs text-text-secondary mt-1 block">Rolling sejak naik/diperpanjang.</span>
                        </div>

                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Min. Belanja Pertahankan Silver</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-text-secondary font-semibold text-xs">Rp</span>
                                <input
                                    type="text"
                                    inputmode="numeric"
                                    name="tier_retention_silver_min_spend"
                                    x-money="tierRetentionSilverMinSpend"
                                    required
                                    class="w-full pl-8 pr-3 py-2 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs font-mono tabular-nums"
                                />
                            </div>
                            <span class="text-xs text-text-secondary mt-1 block">Isi 0 jika Silver selalu dipertahankan.</span>
                        </div>

                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Min. Belanja Pertahankan Gold</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-text-secondary font-semibold text-xs">Rp</span>
                                <input
                                    type="text"
                                    inputmode="numeric"
                                    name="tier_retention_gold_min_spend"
                                    x-money="tierRetentionGoldMinSpend"
                                    required
                                    class="w-full pl-8 pr-3 py-2 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs font-mono tabular-nums"
                                />
                            </div>
                            <span class="text-xs text-text-secondary mt-1 block">Harus ≥ minimal belanja Silver.</span>
                        </div>

                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Pengingat Sebelum Berakhir</label>
                            <div class="relative">
                                <input
                                    type="number"
                                    name="tier_retention_reminder_days"
                                    x-model.number="tierRetentionReminderDays"
                                    min="1"
                                    max="90"
                                    required
                                    class="w-full px-3 py-2 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs font-mono"
                                />
                                <span class="absolute right-3 top-2 text-text-secondary font-semibold text-xs">Hari</span>
                            </div>
                            <span class="text-xs text-text-secondary mt-1 block">Default: 30 hari sebelum jatuh tempo.</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <label
                            class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer transition-colors"
                            :class="tierRetentionDowngradeMode === 'soft' ? 'border-brand-primary bg-surface-muted' : 'border-border-default bg-surface-raised'"
                        >
                            <input type="radio" name="tier_retention_downgrade_mode" value="soft" x-model="tierRetentionDowngradeMode" class="mt-0.5 text-brand-primary focus:ring-focus" />
                            <div>
                                <span class="font-bold text-text-primary block">Turun 1 Tingkat (Soft Downgrade)</span>
                                <span class="text-text-secondary leading-relaxed">Jika target periode belum tercapai, Gold turun ke Silver dan Silver turun ke Bronze.</span>
                            </div>
                        </label>

                        <label
                            class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer transition-colors"
                            :class="tierRetentionDowngradeMode === 'strict' ? 'border-brand-primary bg-surface-muted' : 'border-border-default bg-surface-raised'"
                        >
                            <input type="radio" name="tier_retention_downgrade_mode" value="strict" x-model="tierRetentionDowngradeMode" class="mt-0.5 text-brand-primary focus:ring-focus" />
                            <div>
                                <span class="font-bold text-text-primary block">Sesuaikan Realisasi Belanja</span>
                                <span class="text-text-secondary leading-relaxed">Jika target tidak tercapai, tier langsung disesuaikan ke level yang realisasi belanjanya terpenuhi.</span>
                            </div>
                        </label>
                    </div>

                    <div class="p-3 rounded-md bg-surface-muted border border-border-subtle text-xs text-text-secondary leading-relaxed">
                        <strong class="text-text-primary">Ringkasan Aturan Aktif:</strong>
                        Masa tier berlaku <strong class="text-text-primary font-mono" x-text="tierRetentionMonths + ' bulan'"></strong> sejak naik tier. Member Silver perlu transaksi bersih minimal
                        <strong class="text-text-primary font-mono" x-text="formatRupiah(tierRetentionSilverMinSpend)"></strong> dan Gold minimal
                        <strong class="text-text-primary font-mono" x-text="formatRupiah(tierRetentionGoldMinSpend)"></strong> untuk perpanjangan otomatis.
                        Member lama yang sudah Silver/Gold otomatis mendapat masa tenggang penuh <strong class="text-text-primary font-mono" x-text="tierRetentionMonths + ' bulan'"></strong> saat kebijakan diaktifkan.
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. MASA AKTIF SALDO POIN -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
            <div class="pb-3 border-b border-border-default">
                <h3 class="text-base font-sans font-bold text-text-primary flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center text-xs font-bold font-sans">F</span>
                    <span>Masa Aktif Saldo Poin (Model Ketidakaktifan)</span>
                </h3>
                <p class="text-xs text-text-secondary mt-0.5">
                    Tanggal Kedaluwarsa = Tanggal Transaksi Berbayar Terakhir + Jumlah Bulan Masa Aktif.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-semibold text-text-primary mb-1">Durasi Masa Aktif (Bulan)</label>
                    <div class="relative">
                        <input 
                            type="number" 
                            name="points_expiry_months" 
                            x-model.number="expiryMonths"
                            min="1" 
                            max="60"
                            required 
                            class="w-full px-3.5 py-2.5 rounded-lg border border-border-default font-bold text-text-primary"
                        />
                        <span class="absolute right-3.5 top-2.5 text-text-secondary font-semibold text-xs">Bulan</span>
                    </div>
                    <span class="text-xs text-text-secondary mt-1 block">Rekomendasi standar: 6 bulan tanpa transaksi berbayar yang sah.</span>
                </div>

                <div class="p-3.5 rounded-lg bg-surface-muted/80 border border-border-default text-text-secondary space-y-2 text-xs">
                    <div>
                        <strong class="text-status-success font-bold inline-flex items-center gap-1.5">
                            <x-ui.icon name="check" size="xs" class="text-status-success" />
                            <span>Aktivitas yang memperpanjang saldo:</span>
                        </strong>
                        <p class="text-text-secondary mt-0.5">Treatment berbayar berstatus selesai (completed + paid) dan pembelian produk yang dibayar.</p>
                    </div>
                    <div class="pt-1.5 border-t border-border-default">
                        <strong class="text-status-danger font-bold inline-flex items-center gap-1.5">
                            <x-ui.icon name="x" size="xs" class="text-status-danger" />
                            <span>Aktivitas yang TIDAK memperpanjang:</span>
                        </strong>
                        <p class="text-text-secondary mt-0.5">Login, booking jadwal, DP tanpa penyelesaian, bonus pendaftaran/referral/ultah, dan menukar poin reward.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. NILAI TUKAR POIN MENJADI RUPIAH (POTONGAN TRANSAKSI LANGSUNG) -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-border-default">
                <div>
                    <h3 class="text-base font-sans font-bold text-text-primary flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center text-xs font-bold font-sans">G</span>
                        <span>Nilai Tukar Poin Menjadi Uang (Potongan Transaksi Langsung)</span>
                    </h3>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Poin pasien langsung memiliki nilai rupiah dan dapat digunakan untuk memotong total tagihan saat booking atau di kasir.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold" :class="pointRedemptionEnabled ? 'text-status-success' : 'text-text-secondary'" x-text="pointRedemptionEnabled ? 'Status: Aktif' : 'Status: Nonaktif'"></span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="point_redemption_enabled" :value="pointRedemptionEnabled ? '1' : '0'">
                        <input type="checkbox" x-model="pointRedemptionEnabled" class="sr-only peer">
                        <div class="w-11 h-6 bg-border-default peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-border-default after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-surface-raised after:border-border-default after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-primary"></div>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                <div>
                    <label class="block font-semibold text-text-primary mb-1">Nilai Tukar Rupiah per 1 Poin</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-2.5 text-text-secondary font-semibold text-xs">Rp</span>
                        <input 
                            type="text" 
                            inputmode="numeric"
                            name="point_exchange_rate" 
                            x-money="pointExchangeRate"
                            required 
                            :readonly="!pointRedemptionEnabled"
                            class="w-full pl-9 pr-3.5 py-2.5 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs focus:ring-2 focus:ring-focus disabled:bg-surface-muted disabled:text-text-secondary font-mono tabular-nums"
                            placeholder="1.000"
                        />
                    </div>
                    <span class="text-xs text-text-secondary mt-1 block">Contoh: 1 Poin = Rp 1.000 (100 Poin = Rp 100.000).</span>
                </div>

                <div>
                    <label class="block font-semibold text-text-primary mb-1">Minimal Poin Digunakan</label>
                    <div class="relative">
                        <input 
                            type="number" 
                            name="point_min_redeem" 
                            x-model.number="pointMinRedeem"
                            min="1" 
                            required 
                            :readonly="!pointRedemptionEnabled"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs focus:ring-2 focus:ring-focus disabled:bg-surface-muted disabled:text-text-secondary font-mono"
                            placeholder="1"
                        />
                        <span class="absolute right-3.5 top-2.5 text-text-secondary font-semibold text-xs">Poin</span>
                    </div>
                    <span class="text-xs text-text-secondary mt-1 block">Ambang batas poin paling sedikit untuk dapat dipotongkan.</span>
                </div>

                <div>
                    <label class="block font-semibold text-text-primary mb-1">Maksimal Potongan dari Total Tagihan</label>
                    <div class="relative">
                        <input 
                            type="number" 
                            name="point_max_discount_percent" 
                            x-model.number="pointMaxDiscountPercent"
                            min="1" 
                            max="100"
                            required 
                            :readonly="!pointRedemptionEnabled"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-border-default bg-surface-raised font-bold text-text-primary text-xs focus:ring-2 focus:ring-focus disabled:bg-surface-muted disabled:text-text-secondary font-mono"
                            placeholder="100"
                        />
                        <span class="absolute right-3.5 top-2.5 text-text-secondary font-semibold text-xs">%</span>
                    </div>
                    <span class="text-xs text-text-secondary mt-1 block">100% = pasien bisa membayar full menggunakan poin jika saldo cukup.</span>
                </div>
            </div>

            <!-- Live Simulation of Direct Point Redemption -->
            <div class="p-4 rounded-lg bg-surface-muted border border-border-default space-y-2">
                <div class="flex items-center justify-between pb-2 border-b border-border-default">
                    <span class="font-semibold text-text-primary text-xs flex items-center gap-1.5">
                        <x-ui.icon name="sparkles" size="xs" class="text-brand-primary" />
                        <span>Kalkulator Simulasi Potongan Tagihan Pasien</span>
                    </span>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-text-secondary">Poin Pasien:</span>
                        <input 
                            type="number" 
                            x-model.number="simRedeemPoints" 
                            min="0" 
                            step="10" 
                            class="w-24 px-2 py-1 rounded-lg border border-border-default bg-surface-raised text-xs font-mono font-bold text-text-primary text-center"
                        />
                        <span class="text-xs font-semibold text-text-secondary">Poin</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 text-xs pt-1">
                    <div>
                        <span class="text-text-secondary text-xs block">Nilai Diskon yang Didapat:</span>
                        <span class="font-bold text-status-success font-mono text-sm" x-text="formatRupiah(simRedeemPoints * pointExchangeRate)"></span>
                    </div>
                    <div class="text-right">
                        <span class="text-text-secondary text-xs block">Contoh Treatment Rp 300.000:</span>
                        <span class="font-bold text-text-primary font-mono text-sm">
                            Pasien bayar bersih <strong class="text-brand-primary" x-text="formatRupiah(Math.max(0, 300000 - (simRedeemPoints * pointExchangeRate)))"></strong> di kasir
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="flex items-center justify-between pt-4 border-t border-border-default">
            <a href="{{ route('admin.settings') }}" class="px-5 py-2.5 rounded-lg text-xs font-semibold bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted transition-colors">
                Kembali ke Pengaturan Umum
            </a>

            <button 
                type="button" 
                @click.prevent="submitForm($event)"
                :disabled="isSubmitting"
                class="px-6 py-2.5 rounded-lg text-xs font-semibold bg-brand-primary hover:bg-brand-primary disabled:opacity-60 disabled:cursor-not-allowed text-white shadow-none transition-all inline-flex items-center gap-2 cursor-pointer "
            >
                <template x-if="!isSubmitting">
                    <div class="flex items-center gap-2">
                        <x-ui.icon name="save" size="xs" class="text-white" />
                        <span>Simpan Seluruh Kebijakan Poin &amp; Membership</span>
                    </div>
                </template>
                <template x-if="isSubmitting">
                    <div class="flex items-center gap-2">
                        <svg class="animate-spin h-3.5 w-3.5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Menyimpan Kebijakan...</span>
                    </div>
                </template>
            </button>
        </div>
    </form>

    <!-- IMPACT MODAL (Tiers Simulation) -->
    <div 
        x-show="showImpactModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/60 flex items-center justify-center p-4"
    >
        <div 
            @click.away="showImpactModal = false"
            class="bg-surface-raised rounded-lg max-w-lg w-full p-6 shadow-none border border-border-default space-y-4"
        >
            <div class="flex items-center justify-between pb-3 border-b border-border-default">
                <h3 class="font-sans font-bold text-text-primary text-base flex items-center gap-2">
                    <x-ui.icon name="bar-chart-2" size="sm" class="text-brand-primary" />
                    <span>Pratinjau Dampak Perubahan Batas Tier</span>
                </h3>
                <button type="button" @click="showImpactModal = false" class="text-text-secondary hover:text-text-primary p-1.5 rounded-lg hover:bg-surface-muted transition-colors cursor-pointer" title="Tutup">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <div x-show="isLoadingImpact" class="py-8 text-center text-xs text-text-secondary">
                Sedang menganalisis basis data member...
            </div>

            <p
                x-show="impactError"
                x-text="impactError"
                role="alert"
                class="rounded-lg border border-border-danger bg-surface-danger p-3 text-xs font-medium text-status-danger"
            ></p>

            <div x-show="!isLoadingImpact && impactData" class="space-y-4 text-xs">
                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="p-3 bg-surface-success border border-border-success rounded-lg">
                        <span class="text-[10.5px] uppercase font-bold text-status-success block">Potensi Member Naik Tier</span>
                        <span class="text-xl font-bold text-status-success font-mono mt-0.5 block" x-text="impactData?.potential_upgrades + ' Orang'"></span>
                    </div>
                    <div class="p-3 bg-surface-warning border border-border-default rounded-lg">
                        <span class="text-[10.5px] uppercase font-bold text-status-warning block">Member di Bawah Ambang Baru</span>
                        <span class="text-xl font-bold text-status-warning font-mono mt-0.5 block" x-text="impactData?.below_new_threshold_existing + ' Orang'"></span>
                    </div>
                </div>

                <div class="p-3.5 rounded-lg bg-surface-muted border border-border-default space-y-1.5">
                    <span class="font-bold text-text-primary block">Perbandingan Ambang Batas:</span>
                    <div class="flex items-center justify-between">
                        <span>Tier Silver:</span>
                        <span class="font-mono font-bold" x-text="impactData?.current_silver + ' Poin → ' + impactData?.new_silver + ' Poin'"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Tier Gold:</span>
                        <span class="font-mono font-bold" x-text="impactData?.current_gold + ' Poin → ' + impactData?.new_gold + ' Poin'"></span>
                    </div>
                </div>

                <div class="p-3 rounded-lg bg-surface-muted border border-border-default text-text-primary text-xs">
                    <div class="flex items-start gap-2">
                        <x-ui.icon name="info" size="xs" class="shrink-0 text-brand-secondary mt-0.5" />
                        <div>
                            <strong>Prinsip Perlindungan Member:</strong> Member existing yang berada di bawah ambang baru <em>tidak akan diturunkan secara otomatis</em>. Hanya member yang poinnya mencukupi ambang baru yang akan dinaikkan tingkatnya.
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-border-default text-right">
                <button 
                    type="button" 
                    @click="showImpactModal = false"
                    class="px-4 py-2 rounded-lg text-xs font-semibold bg-brand-primary text-white"
                >
                    Tutup Pratinjau
                </button>
            </div>
        </div>
    </div>

    <!-- 7. RIWAYAT PERUBAHAN AUDIT LOG -->
    @if($auditLogs->isNotEmpty())
        <div class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-3">
            <h3 class="text-sm font-sans font-bold text-text-primary pb-2 border-b border-border-default flex items-center justify-between">
                <span>Riwayat Perubahan Kebijakan Poin (Audit Log)</span>
                <span class="text-xs text-text-secondary font-sans font-normal">10 Perubahan Terakhir</span>
            </h3>

            <div class="divide-y divide-border-subtle text-xs">
                @foreach($auditLogs as $log)
                    <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="font-semibold text-text-primary">{{ $log->actor_name }}</span>
                            <p class="text-text-secondary text-xs mt-0.5">{{ $log->description }}</p>
                        </div>
                        <span class="text-text-secondary text-[10.5px] font-mono shrink-0">
                            {{ $log->created_at ? $log->created_at->format('d M Y H:i:s') : '-' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Sticky Unsaved Changes Bar (Follows Scroll When Dirty) -->
    <div
        x-show="hasChanges"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-4"
        class="sticky bottom-4 z-40 print:hidden"
        role="region"
        aria-label="Aksi simpan perubahan kebijakan poin"
    >
        <div class="rounded-lg border border-brand-primary/30 bg-surface-raised px-4 py-3 sm:px-5 sm:py-3.5 shadow-overlay flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-2.5 h-2.5 rounded-full bg-brand-accent shrink-0" aria-hidden="true"></span>
                <div class="min-w-0">
                    <p class="text-xs sm:text-sm font-bold text-text-primary leading-tight">
                        Ada perubahan yang belum disimpan
                    </p>
                    <p class="hidden sm:block text-xs text-text-secondary mt-0.5">
                        Simpan sekarang agar kebijakan poin dan membership langsung berlaku.
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 shrink-0">
                <button
                    type="button"
                    @click="resetChanges()"
                    :disabled="isSubmitting"
                    class="min-h-[40px] px-3.5 py-2 rounded-md text-xs font-semibold bg-surface border border-border-default text-text-secondary hover:text-text-primary hover:bg-surface-muted disabled:opacity-60 transition-colors cursor-pointer"
                >
                    Reset
                </button>
                <button
                    type="button"
                    @click.prevent="submitForm($event)"
                    :disabled="isSubmitting"
                    class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover disabled:opacity-60 disabled:cursor-not-allowed text-text-inverse transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <template x-if="!isSubmitting">
                        <span class="inline-flex items-center gap-1.5">
                            <x-ui.icon name="save" size="xs" class="text-text-inverse" />
                            <span>Simpan Perubahan</span>
                        </span>
                    </template>
                    <template x-if="isSubmitting">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="animate-spin h-3.5 w-3.5 text-text-inverse" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>Menyimpan...</span>
                        </span>
                    </template>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
