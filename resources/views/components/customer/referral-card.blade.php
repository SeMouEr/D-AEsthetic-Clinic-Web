@props(['customer'])

@php
    $referralCode = (string) ($customer->referral_code ?? $customer->referralCode ?? 'DAE-MEMBER');
    $shareText = rawurlencode("Informasi Referral D'AEsthetic Clinic\n\nHalo, saya membagikan informasi layanan D'AEsthetic Clinic by dr. Eny.\n\nApabila Anda ingin melakukan reservasi atau membuat akun, silakan gunakan kode referral berikut:\n{$referralCode}\n\nAnda akan mendapatkan bonus poin saat mendaftar!\n\nInformasi layanan dan registrasi:\n".url('/')."\n\nTerima kasih.");
    $referrals = $customer->referrals ?? collect();
    $refereeBonusPoints = \App\Models\Setting::isReferralRefereeEnabled() ? \App\Models\Setting::getReferralRefereePoints() : 0;
@endphp

<div
    x-data="{
        copied: false,
        showList: false,
        async copyReferralCode() {
            const code = @js($referralCode);
            if (!code) return;

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(code);
                } else {
                    const textarea = document.createElement('textarea');
                    textarea.value = code;
                    textarea.setAttribute('readonly', '');
                    textarea.style.position = 'fixed';
                    textarea.style.opacity = '0';
                    document.body.appendChild(textarea);
                    textarea.select();
                    document.execCommand('copy');
                    textarea.remove();
                }

                this.copied = true;
                setTimeout(() => this.copied = false, 2500);
            } catch (error) {
                this.copied = false;
            }
        }
    }"
    class="bg-surface-raised rounded-lg p-5 sm:p-6 border border-border-default/90 shadow-none space-y-4"
>
    <div class="flex items-start gap-3">
        <div class="w-10 h-10 rounded-md bg-accent-subtle text-brand-primary flex items-center justify-center shrink-0 border border-border-default">
            <x-ui.icon name="share-2" size="sm" />
        </div>
        <div>
            <h3 class="text-sm sm:text-base font-semibold text-text-primary font-sans">Ajak Teman &amp; Dapat Bonus</h3>
            <p class="text-xs text-text-secondary mt-0.5 leading-relaxed">
                Bagikan kode Anda ke teman. Anda dapat poin reward, dan teman Anda juga dapat bonus @if($refereeBonusPoints > 0) +{{ $refereeBonusPoints }} @endif Poin!
            </p>
        </div>
    </div>

    <!-- Referral Code Box & Action Buttons -->
    <div class="rounded-lg bg-surface-muted/80 p-3.5 border border-border-default flex flex-col gap-3">
        <div class="min-w-0">
            <span class="text-xs uppercase font-bold tracking-wider text-text-secondary block">Kode Referral Anda</span>
            <span class="font-mono text-base font-bold text-text-primary tracking-wider select-all break-all">{{ $referralCode ?: 'DAE-MEMBER' }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <button 
                type="button" 
                @click="copyReferralCode()" 
                class="min-w-0 min-h-[44px] inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted hover:border-border-control transition-all shadow-none cursor-pointer"
                title="Salin kode referral ke clipboard"
            >
                <span x-show="!copied" class="inline-flex items-center gap-1.5">
                    <x-ui.icon name="clipboard" size="xs" />
                    <span>Salin Kode</span>
                </span>
                <span x-show="copied" x-cloak class="inline-flex items-center gap-1.5 text-success font-bold">
                    <x-ui.icon name="check" size="xs" />
                    <span>Tersalin!</span>
                </span>
            </button>

            <a 
                href="https://wa.me/?text={{ $shareText }}" 
                target="_blank" 
                rel="noopener noreferrer" 
                class="min-w-0 min-h-[44px] inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold bg-whatsapp hover:bg-whatsapp-hover text-white transition-all shadow-none"
                title="Bagikan via WhatsApp"
            >
                <x-ui.icon name="whatsapp" size="xs" />
                <span>Bagikan via WhatsApp</span>
            </a>
        </div>
    </div>

    <!-- Status Referral Teman yang Diundang -->
    <div class="pt-2 border-t border-border-subtle text-xs space-y-2">
        <div class="flex flex-col items-start gap-2">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <span class="font-semibold text-text-primary text-xs break-words">
                    Teman Terdaftar: <strong>{{ $referrals->count() }} Orang</strong>
                </span>
                <span class="text-border-control hidden sm:inline">|</span>
                <span class="font-semibold text-brand-primary text-xs break-words font-mono tabular-nums">
                    Bonus Didapat: <strong>Rp {{ number_format($customer->referral_nominal_earned ?? 0, 0, ',', '.') }}</strong> <span class="text-text-secondary font-normal">(+{{ number_format($customer->referral_points_earned ?? 0, 0, ',', '.') }} Poin)</span>
                </span>
            </div>
            @if($referrals->isNotEmpty())
                <button 
                    type="button" 
                    @click="showList = !showList"
                    class="min-h-[44px] text-xs text-brand-primary font-semibold hover:underline inline-flex items-center gap-1 cursor-pointer"
                >
                    <span x-text="showList ? 'Tutup Daftar' : 'Lihat Status Teman'"></span>
                    <x-ui.icon name="chevron-down" size="xs" ::class="showList ? 'rotate-180' : ''" />
                </button>
            @endif
        </div>

        @if($referrals->isNotEmpty())
            <div x-show="showList" x-cloak class="mt-2.5 max-h-40 space-y-2 overflow-y-auto overscroll-contain pr-1 [scrollbar-color:#cbd5e1_transparent] [scrollbar-width:thin]">
                @foreach($referrals as $ref)
                    @php
                        $status = $ref->referral_status ?? 'pending';
                    @endphp
                    <div class="p-2.5 rounded-lg bg-surface-muted/60 border border-border-default flex flex-col items-start gap-2 text-xs sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <span class="font-bold text-text-primary">{{ $ref->name }}</span>
                            <span class="text-text-muted block text-xs">Terdaftar: {{ $ref->created_at ? $ref->created_at->format('d M Y') : '-' }}</span>
                        </div>
                        <div class="max-w-full">
                            @if($status === 'completed')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-sm text-xs font-bold bg-success-subtle text-success whitespace-normal">
                                    <x-ui.icon name="check-circle" size="2xs" />
                                    <span>Berhasil (Reward Cair)</span>
                                </span>
                            @elseif($status === 'ineligible')
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-sm text-xs font-bold bg-surface-muted text-text-secondary whitespace-normal" title="Nilai transaksi kunjungan pertama di bawah syarat minimum">
                                    <x-ui.icon name="x-circle" size="2xs" />
                                    <span>Tidak Memenuhi Syarat</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-sm text-xs font-bold bg-warning-subtle text-warning whitespace-normal">
                                    <x-ui.icon name="clock" size="2xs" />
                                    <span>Menunggu Treatment Pertama</span>
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-text-secondary mt-1 italic">
                Belum ada rekan yang menggunakan kode referral Anda. Bagikan kode Anda sekarang!
            </p>
        @endif
    </div>
</div>
