@props(['title', 'subtitle' => null, 'description' => null])

@php
    $sub = $subtitle ?? $description;
@endphp

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div class="min-w-0 flex-1">
        <h1 class="text-[22px] font-sans font-semibold text-text-primary tracking-tight leading-tight">{{ $title }}</h1>
        @if($sub)
            <p class="text-xs sm:text-sm text-text-secondary mt-1">{{ $sub }}</p>
        @endif
    </div>

    @if(isset($actions))
        <div class="flex items-center gap-2 shrink-0 self-start sm:self-auto flex-nowrap overflow-x-auto sm:overflow-visible max-w-full">
            {{ $actions }}
        </div>
    @endif
</div>
