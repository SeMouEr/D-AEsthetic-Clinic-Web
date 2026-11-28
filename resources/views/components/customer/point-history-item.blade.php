@props(['transaction'])

@php
    $isPositive = isset($transaction->direction)
        ? $transaction->direction === 'credit'
        : (($transaction->points ?? 0) > 0);

    $amount = isset($transaction->amount) 
        ? $transaction->amount 
        : abs($transaction->points ?? 0);

    $dateFormatted = isset($transaction->created_at) && $transaction->created_at instanceof \Carbon\Carbon
        ? $transaction->created_at->translatedFormat('d F Y')
        : ($transaction->date ?? '-');
@endphp

<div class="flex items-center justify-between py-3 border-b border-border-default last:border-0 hover:bg-surface-muted/50 -mx-2 px-2 rounded-md transition-colors">
    <div class="flex items-center gap-3">
        <div class="w-8 h-8 rounded-md flex items-center justify-center shrink-0 {{ $isPositive ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
            @if($isPositive)
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
            @else
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                </svg>
            @endif
        </div>
        <div>
            <p class="text-xs sm:text-sm font-medium text-text-primary">{{ $transaction->description ?? 'Transaksi Poin' }}</p>
            <p class="text-xs text-text-muted mt-0.5">{{ $dateFormatted }}</p>
        </div>
    </div>
    <div class="text-right">
        <span class="inline-flex items-center text-xs sm:text-sm font-semibold tabular-nums {{ $isPositive ? 'text-success' : 'text-danger' }}">
            {{ $isPositive ? '+' : '-' }}{{ number_format($amount) }} Poin
        </span>
    </div>
</div>
