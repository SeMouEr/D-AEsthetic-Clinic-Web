@props(['illustration' => null])

<div class="min-h-screen bg-surface-muted flex">
    {{-- Left: Illustration (desktop only) --}}
    <div class="hidden lg:flex lg:w-1/2 bg-brand-primary relative items-center justify-center overflow-hidden">
        
        
        <div class="relative text-center px-12 space-y-6">
            <h2 class="font-sans text-3xl font-bold text-white leading-tight">
                Healthy Skin, <br />
                <span class="italic font-normal text-brand-accent">Confident You.</span>
            </h2>
            <p class="text-sm text-text-inverse/80 max-w-sm mx-auto leading-relaxed">
                Bergabunglah dengan D'AEsthetic Clinic dan rasakan pengalaman perawatan kulit medis yang personal dan profesional.
            </p>
            <div class="flex items-center justify-center gap-6 pt-4 text-text-inverse/70 text-xs">
                <div class="flex items-center gap-1.5">
                    <x-ui.icon name="shield-check" size="xs" />
                    <span>Aman</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <x-ui.icon name="sparkles" size="xs" />
                    <span>Medis</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <x-ui.icon name="heart-handshake" size="xs" />
                    <span>Personal</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Right: Form content --}}
    <div class="flex-1 flex items-center justify-center px-4 py-12 sm:px-6 lg:px-12">
        <div class="w-full max-w-md">
            {{ $slot }}
        </div>
    </div>
</div>
