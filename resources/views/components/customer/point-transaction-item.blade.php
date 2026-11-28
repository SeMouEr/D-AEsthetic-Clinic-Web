@php
    $isCredit = isset($transaction->direction)
        ? $transaction->direction === 'credit'
        : (($transaction->amount ?? $transaction->points ?? 0) > 0);
    $amount = abs((int) ($transaction->amount ?? $transaction->points ?? 0));
    $date = $transaction->created_at ?? null;
    $dateFormatted = $date instanceof \Carbon\CarbonInterface
        ? $date->translatedFormat('d M Y, H:i')
        : ($transaction->date ?? '-');
@endphp
<article class="flex items-center gap-3 sm:gap-4 rounded-md border border-border-default bg-surface-raised p-3.5 sm:p-4 transition-colors hover:border-border-strong">
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md border {{ $isCredit ? 'bg-success-subtle text-success border-success/20' : 'bg-danger-subtle text-danger border-danger/20' }}">
        @if($isCredit)
            <x-ui.icon name="plus" size="xs" />
        @else
            <x-ui.icon name="minus" size="xs" />
        @endif
    </span>

    <div class="min-w-0 flex-1">
        <p class="break-words text-xs sm:text-sm font-semibold leading-snug text-text-primary">{{ $transaction->description ?? 'Transaksi Poin' }}</p>
        <p class="mt-1 text-xs sm:text-xs text-text-secondary font-mono">{{ $dateFormatted }}</p>
    </div>

    <div class="shrink-0 text-right">
        <p class="text-xs sm:text-sm font-bold tabular-nums {{ $isCredit ? 'text-success' : 'text-danger' }}">
            <span>{{ $isCredit ? '+' : '−' }}{{ number_format($amount, 0, ',', '.') }}</span>
            <span class="ml-0.5 text-xs font-medium text-text-secondary">Poin</span>
            <span class="sr-only">{{ $isCredit ? 'poin masuk' : 'poin keluar' }}</span>
        </p>
    </div>
</article>
