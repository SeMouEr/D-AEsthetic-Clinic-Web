@props([
    'transactions' => [], // array of transactions
])

<div {{ $attributes->merge(['class' => 'bg-surface-raised border border-border-default rounded-lg overflow-hidden']) }}>
    <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-b border-border-subtle bg-surface-muted/30">
        <h4 class="font-sans font-semibold text-xs sm:text-sm text-text-primary">Riwayat Transaksi Poin</h4>
    </div>

    <div class="divide-y divide-border-subtle">
        @forelse($transactions as $tx)
            @php
                $isEarned = ($tx['amount'] ?? $tx->points ?? $tx->amount ?? 0) > 0;
                $amount = abs($tx['amount'] ?? $tx->points ?? $tx->amount ?? 0);
                $date = $tx['date'] ?? (is_object($tx->created_at ?? null) ? $tx->created_at->format('d M Y, H:i') : ($tx['created_at'] ?? '—'));
                $desc = $tx['description'] ?? $tx->description ?? 'Penyesuaian poin';
                $balance = $tx['balance'] ?? $tx->balance_after ?? null;
            @endphp
            <div class="p-3.5 sm:p-4 flex items-center justify-between gap-3 text-xs sm:text-sm hover:bg-surface-muted/40 transition-colors">
                <div class="min-w-0">
                    <p class="font-medium text-text-primary truncate">{{ $desc }}</p>
                    <p class="text-xs text-text-secondary font-mono mt-0.5">{{ $date }}</p>
                </div>

                <div class="text-right shrink-0">
                    <span class="font-bold font-mono tabular-nums text-xs sm:text-sm {{ $isEarned ? 'text-success' : 'text-danger' }}">
                        {{ $isEarned ? '+' : '−' }}{{ number_format($amount, 0, ',', '.') }} Poin
                    </span>
                    @if($balance !== null)
                        <p class="text-xs text-text-tertiary font-mono mt-0.5 tabular-nums">
                            Saldo: {{ number_format($balance, 0, ',', '.') }}
                        </p>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-6 text-center text-xs text-text-secondary">
                Belum ada transaksi poin yang tercatat.
            </div>
        @endforelse
    </div>
</div>
