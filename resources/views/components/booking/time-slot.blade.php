@props(['time', 'available' => true])

<button
    type="button"
    class="px-4 py-2.5 rounded-lg text-sm font-medium transition-colors border text-center"
    :class="selectedTime === '{{ $time }}'
        ? 'bg-brand-primary text-white border-brand-primary'
        : '{{ $available ? 'bg-surface-raised text-brand-primary border-border-default hover:border-brand-primary hover:bg-surface-muted' : 'bg-surface-muted text-text-muted border-border-default cursor-not-allowed opacity-60' }}'"
    @if($available)
        x-on:click="selectedTime = '{{ $time }}'"
    @else
        disabled
    @endif
>
    {{ $time }}
</button>
