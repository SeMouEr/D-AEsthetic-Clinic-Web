@props(['currentStep' => 1])

@php
    $steps = [
        'Treatment',
        'Tanggal',
        'Waktu',
        'Data Pasien',
        'Konfirmasi',
        'Selesai',
    ];
    $totalSteps = count($steps);
    $stepNum = max(1, min((int)$currentStep, $totalSteps));
    $currentName = $steps[$stepNum - 1] ?? "Langkah $stepNum";
    $percent = round(($stepNum / $totalSteps) * 100);
@endphp

<div class="w-full max-w-xl mx-auto my-4 sm:my-6" role="progressbar" aria-valuenow="{{ $stepNum }}" aria-valuemin="1" aria-valuemax="{{ $totalSteps }}" aria-label="Progres booking: {{ $currentName }}">
    <div class="flex items-center justify-between text-xs sm:text-sm mb-2">
        <span class="font-medium text-brand-primary">
            Langkah {{ $stepNum }} dari {{ $totalSteps }}: <strong class="font-semibold text-brand-primary">{{ $currentName }}</strong>
        </span>
        <span class="text-xs font-mono text-text-secondary tabular-nums">
            {{ $percent }}%
        </span>
    </div>

    {{-- Hairline 2px progress bar --}}
    <div class="w-full h-1 bg-border-subtle rounded-full overflow-hidden">
        <div
            class="h-full bg-brand-primary transition-all duration-base ease-out"
            style="width: {{ $percent }}%;"
        ></div>
    </div>
</div>
