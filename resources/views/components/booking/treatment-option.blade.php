<!-- Single Treatment Option Card -->
@props(['treatment', 'selected' => false])
<div class="border rounded-lg p-4 bg-surface-raised hover:border-brand-primary transition-colors cursor-pointer @if($selected) border-brand-primary bg-brand-primary/5 @else border-border-default @endif"
     x-on:click="selectedTreatment = $treatment;">
    <div class="flex items-center">
        <img src="{{ $treatment['image'] }}" alt="{{ $treatment['name'] }}" class="w-16 h-16 object-cover rounded mr-4"  loading="lazy" decoding="async" />
        <div class="flex-1">
            <h3 class="font-sans font-semibold text-brand-primary">{{ $treatment['name'] }}</h3>
            <p class="text-sm text-text-secondary">{{ $treatment['category'] }}</p>
            <p class="text-sm text-text-muted mt-1">{{ $treatment['description'] }}</p>
        </div>
    </div>
    <div class="mt-3 flex items-center justify-between text-sm">
        <span class="line-through text-text-muted" @if(!$treatment['promo_price']) hidden @endif>Rp{{ number_format($treatment['price'],0,',','.') }}</span>
        <span class="font-semibold text-brand-primary">Rp{{ number_format($treatment['promo_price'] ?? $treatment['price'],0,',','.') }}</span>
        <span class="text-text-muted">{{ $treatment['duration'] }} menit</span>
    </div>
</div>
