@props(['transactions' => []])

<div class="bg-surface rounded-lg p-5 sm:p-6 border border-border-default shadow-none" x-data="{ filter: 'all' }">
    <div class="flex flex-col gap-3.5 mb-4 pb-4 border-b border-border-default">
        <div>
            <h3 class="text-sm sm:text-base font-semibold text-text-primary font-sans">Riwayat Mutasi Poin</h3>
            <p class="text-xs text-text-muted mt-0.5">Catatan poin masuk dan poin yang sudah dipakai.</p>
        </div>
        
        <!-- Filter Tabs -->
        <div class="inline-flex items-center bg-surface-muted p-1 rounded-md self-start border border-border-default">
            <button 
                type="button" 
                @click="filter = 'all'" 
                :class="filter === 'all' ? 'bg-surface text-text-primary shadow-none font-semibold' : 'text-text-secondary hover:text-text-primary font-medium'"
                class="min-h-[40px] px-3 py-1.5 rounded-sm text-xs transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
            >
                Semua
            </button>
            <button 
                type="button" 
                @click="filter = 'in'" 
                :class="filter === 'in' ? 'bg-surface text-text-primary shadow-none font-semibold' : 'text-text-secondary hover:text-text-primary font-medium'"
                class="min-h-[40px] px-3 py-1.5 rounded-sm text-xs transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
            >
                Poin Masuk
            </button>
            <button 
                type="button" 
                @click="filter = 'out'" 
                :class="filter === 'out' ? 'bg-surface text-text-primary shadow-none font-semibold' : 'text-text-secondary hover:text-text-primary font-medium'"
                class="min-h-[40px] px-3 py-1.5 rounded-sm text-xs transition-colors cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
            >
                Poin Keluar
            </button>
        </div>
    </div>

    <div class="divide-y divide-border-default max-h-64 overflow-y-auto overscroll-contain pr-1">
        @forelse($transactions as $trx)
            @php
                $isPositive = isset($trx->direction)
                    ? $trx->direction === 'credit'
                    : (($trx->points ?? 0) > 0);
            @endphp
            <div 
                x-show="filter === 'all' || (filter === 'in' && {{ $isPositive ? 'true' : 'false' }}) || (filter === 'out' && {{ !$isPositive ? 'true' : 'false' }})"
                x-transition
            >
                <x-customer.point-history-item :transaction="$trx" />
            </div>
        @empty
            <div class="py-10 text-center">
                <div class="w-12 h-12 rounded-md bg-surface-muted text-text-muted mx-auto flex items-center justify-center mb-2.5">
                    <x-ui.icon name="clock" size="md" />
                </div>
                <p class="text-xs font-semibold text-text-primary">Belum ada riwayat transaksi poin</p>
                <p class="text-xs text-text-muted mt-0.5">Poin reward akan tercatat otomatis setiap Anda menyelesaikan treatment atau pembelian produk.</p>
            </div>
        @endforelse
    </div>
</div>
