@extends('layouts.customer')

@section('page')
@php
    $exchangeRate = \App\Models\Setting::getPointExchangeRate();
    $availablePoints = (int) ($customer->availablePoints ?? 0);
    $lifetimePoints = (int) ($customer->lifetimePoints ?? 0);
    $tierName = is_object($customer->tier) ? ($customer->tier->name ?? 'Bronze') : ($customer->tier ?? 'Bronze');
@endphp

<div class="max-w-3xl mx-auto space-y-6 sm:space-y-8">
    {{-- Page Header --}}
    <header class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 pb-2 border-b border-border-subtle">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">Program Loyalitas &bull; D'AEsthetic Clinic</p>
            <h1 class="mt-1 font-sans text-2xl sm:text-3xl font-bold text-text-primary tracking-tight">Poin &amp; Keuntungan</h1>
            <p class="mt-1 text-xs sm:text-sm text-text-secondary max-w-xl font-sans">
                Pantau akumulasi poin reward dari setiap transaksi dan manfaatkan sebagai potongan langsung.
            </p>
        </div>
        <div class="shrink-0">
            <x-ui.button 
                variant="primary" 
                size="sm" 
                href="{{ route('booking') }}" 
                iconLeft="calendar"
                class="min-h-[44px] w-full sm:w-auto font-semibold"
            >
                Booking &amp; Gunakan Poin
            </x-ui.button>
        </div>
    </header>

    {{-- Sub-navigation: Poin & Tier --}}
    <x-customer.rewards-nav />

    {{-- Section 1: Typographic Balance Block (B-09) --}}
    <section aria-label="Ringkasan Saldo Poin" class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-7">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
            <div class="space-y-1.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-muted">Saldo Poin Belanja</span>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl sm:text-4xl font-bold font-mono tracking-tight text-text-primary tabular-nums">
                        {{ number_format($availablePoints, 0, ',', '.') }}
                    </span>
                    <span class="text-sm font-semibold text-text-secondary">Poin</span>
                </div>
                <p class="text-xs text-text-secondary font-sans leading-relaxed pt-1">
                    Setara dengan <strong class="text-text-primary font-bold">Rp {{ number_format($availablePoints * $exchangeRate, 0, ',', '.') }}</strong> potongan langsung pada kasir klinik &amp; reservasi online.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row md:flex-col justify-center gap-3 pt-4 md:pt-0 md:pl-6 border-t md:border-t-0 md:border-l border-border-subtle text-xs">
                <div>
                    <span class="text-text-muted font-medium block">Tingkat Member Aktif</span>
                    <span class="font-semibold text-text-primary inline-flex items-center gap-1.5 mt-0.5 text-sm">
                        <span class="w-2 h-2 rounded-full bg-brand-primary"></span>
                        <span>MEMBER {{ strtoupper($tierName) }}</span>
                    </span>
                </div>
                @php
                    $tierCashback = \App\Models\Setting::formatTierCashbackLabel($tierName);
                    $tierMulLabel = rtrim(rtrim(number_format((float) \App\Models\Setting::getTierMultiplier($tierName), 2, '.', ''), '0'), '.') . 'x';
                @endphp
                <div>
                    <span class="text-text-muted font-medium block">Keuntungan Poin Member</span>
                    <span class="font-mono font-bold text-brand-primary text-sm tabular-nums">
                        {{ $tierCashback ? "Cashback Poin {$tierCashback} ({$tierMulLabel})" : "{$tierMulLabel} Reward Tiap Kunjungan" }}
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 2: Interactive Simulation Potongan (Read-Only UX Simulation) --}}
    <section 
        aria-label="Simulasi Potongan Checkout"
        x-data="{
            rate: {{ $exchangeRate }},
            maxPoints: {{ $availablePoints }},
            simPoints: {{ min(100, $availablePoints) }},
            get discountAmount() {
                return (this.simPoints || 0) * this.rate;
            },
            get remainingPoints() {
                return Math.max(0, this.maxPoints - (this.simPoints || 0));
            },
            useMax() {
                this.simPoints = this.maxPoints;
            }
        }"
        class="rounded-lg border border-border-default bg-surface-raised p-5 sm:p-6 space-y-4"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-border-subtle">
            <div>
                <h3 class="font-sans text-base font-bold text-text-primary">Simulasi Potongan Transaksi</h3>
                <p class="text-xs text-text-secondary font-sans">
                    Hitung estimasi potongan biaya yang didapat dengan menukar poin aktif Anda.
                </p>
            </div>
            <button 
                type="button" 
                @click="useMax()"
                class="self-start sm:self-auto text-xs font-semibold text-brand-primary hover:underline cursor-pointer min-h-[36px] flex items-center"
            >
                Pakai Semua Poin
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
            <div class="sm:col-span-5 space-y-1.5">
                <label for="simulation-points-input" class="text-xs font-semibold text-text-secondary block">
                    Jumlah Poin Ditukarkan:
                </label>
                <div class="flex items-center gap-2">
                    <input 
                        id="simulation-points-input"
                        type="number" 
                        min="0" 
                        :max="maxPoints"
                        x-model.number="simPoints"
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-md border border-border-default bg-surface text-text-primary font-mono text-base sm:text-sm font-semibold focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary tabular-nums"
                    />
                    <span class="text-xs font-semibold text-text-secondary shrink-0">Poin</span>
                </div>
            </div>

            <div class="sm:col-span-2 flex justify-center text-text-muted">
                <x-ui.icon name="arrow-right" size="sm" class="hidden sm:block" />
                <x-ui.icon name="arrow-down" size="sm" class="sm:hidden" />
            </div>

            <div class="sm:col-span-5 p-4 rounded-md bg-surface-muted border border-border-subtle space-y-1">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-muted block">Estimasi Potongan Langsung</span>
                <p class="text-lg sm:text-xl font-bold font-mono text-text-primary tabular-nums">
                    Rp <span x-text="new Intl.NumberFormat('id-ID').format(discountAmount)"></span>
                </p>
                <p class="text-xs text-text-secondary">
                    Sisa saldo poin: <strong class="font-mono text-text-primary" x-text="new Intl.NumberFormat('id-ID').format(remainingPoints)"></strong> Poin
                </p>
            </div>
        </div>
    </section>

    {{-- Section 3: Point Policy & Tier Rules (BR-12) --}}
    <section class="rounded-lg border border-border-default bg-surface p-5 sm:p-6 space-y-3">
        <h4 class="font-sans text-sm font-bold text-text-primary flex items-center gap-2">
            <x-ui.icon name="info" size="xs" class="text-brand-primary" />
            <span>Ketentuan &amp; Perolehan Poin</span>
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs text-text-secondary leading-relaxed font-sans">
            <div class="p-3 rounded-md bg-surface-raised border border-border-subtle">
                <strong class="text-text-primary block mb-1">Nilai Tukar Poin</strong>
                Setiap 1 poin bernilai <strong class="text-text-primary">Rp {{ number_format($exchangeRate, 0, ',', '.') }}</strong> potongan tunai tanpa syarat minimal.
            </div>
            <div class="p-3 rounded-md bg-surface-raised border border-border-subtle">
                <strong class="text-text-primary block mb-1">Cashback Tiap Perawatan</strong>
                Dapatkan poin reward otomatis setiap menyelesaikan treatment dan pembelian produk skincare.
            </div>
            <div class="p-3 rounded-md bg-surface-raised border border-border-subtle">
                <strong class="text-text-primary block mb-1">Bebas Gunakan Poin</strong>
                Gunakan poin Anda kapan saja untuk potongan harga. Pemakaian poin tidak akan mengurangi level member yang telah Anda capai.
            </div>
        </div>
    </section>

    {{-- Section 4: Point Ledger / History --}}
    <section 
        aria-labelledby="point-history-heading" 
        x-data="seamlessTable({ perPage: 10, defaultSort: 'newest' })"
        class="overflow-hidden rounded-lg border border-border-default bg-surface-raised"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-border-subtle px-5 py-4 sm:px-6">
            <div>
                <h2 id="point-history-heading" class="text-base font-sans font-semibold text-text-primary">Riwayat Aktivitas Poin</h2>
                <p class="text-xs text-text-secondary font-sans mt-0.5">
                    Catatan lengkap transaksi masuk dan pemakaian poin Anda.
                </p>
            </div>

            <div class="flex items-center gap-2 self-start sm:self-auto">
                <label for="sort-points" class="text-xs font-medium text-text-secondary whitespace-nowrap">Urutan:</label>
                <select 
                    id="sort-points"
                    x-model="sortBy" 
                    class="min-h-[44px] px-3 py-2 rounded-md border border-border-default bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary font-medium cursor-pointer"
                >
                    <option value="newest">Terbaru</option>
                    <option value="oldest">Terlama</option>
                    <option value="num_desc">Poin Terbanyak</option>
                    <option value="num_asc">Poin Paling Sedikit</option>
                </select>
            </div>
        </div>

        <div data-seamless-container class="space-y-3 p-4 sm:p-5">
            @forelse($pointTransactions as $tx)
                <div data-seamless-item data-sort-date="{{ $tx->created_at?->timestamp }}" data-sort-num="{{ (float) ($tx->points ?? $tx->amount ?? 0) }}">
                    <x-customer.point-transaction-item :transaction="$tx" />
                </div>
            @empty
                <div class="flex flex-col items-center px-4 py-12 text-center space-y-2">
                    <span class="flex h-12 w-12 items-center justify-center rounded-md bg-surface-muted text-text-muted border border-border-subtle">
                        <x-ui.icon name="file-text" size="md" />
                    </span>
                    <p class="text-sm font-semibold text-text-primary font-sans">Belum ada riwayat aktivitas poin</p>
                    <p class="max-w-sm text-xs leading-relaxed text-text-secondary font-sans">
                        Poin reward akan tercatat secara otomatis di sini setelah pembayaran transaksi selesai.
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Seamless Pagination --}}
        <x-admin.seamless-pagination />
    </section>
</div>
@endsection
