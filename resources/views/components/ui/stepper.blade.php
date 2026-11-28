@props([
    'steps' => [], // array of step names e.g. ['Treatment', 'Jadwal', 'Data Diri', 'Konfirmasi']
    'current' => 1, // 1-indexed
])

@php
    $totalSteps = count($steps) > 0 ? count($steps) : 4;
    $currentStep = max(1, min((int)$current, $totalSteps));
    $progressPercent = ($currentStep / $totalSteps) * 100;
    $currentTitle = $steps[$currentStep - 1] ?? "Langkah $currentStep";
@endphp

<div {{ $attributes->merge(['class' => 'w-full my-4 sm:my-6']) }} role="progressbar" aria-valuenow="{{ $currentStep }}" aria-valuemin="1" aria-valuemax="{{ $totalSteps }}" aria-label="Progres langkah: {{ $currentTitle }}">
    {{-- Text indicator --}}
    <div class="flex items-center justify-between text-xs sm:text-sm mb-2">
        <span class="font-medium text-text-primary">
            Langkah {{ $currentStep }} dari {{ $totalSteps }}: <strong class="font-semibold text-brand-primary">{{ $currentTitle }}</strong>
        </span>
        <span class="text-text-secondary tabular-nums font-mono text-xs">
            {{ round($progressPercent) }}%
        </span>
    </div>

    {{-- 2px hairline progress bar --}}
    <div class="w-full h-1 bg-border-subtle rounded-full overflow-hidden">
        <div
            class="h-full bg-brand-primary transition-all duration-base ease-out"
            style="width: {{ $progressPercent }}%;"
        ></div>
    </div>
</div>
