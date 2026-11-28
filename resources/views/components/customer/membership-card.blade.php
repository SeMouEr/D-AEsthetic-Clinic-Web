@props(['customer'])

{{-- Forward directly to the unified luxury editorial membership card --}}
<x-ui.membership-card :customer="$customer" {{ $attributes }} />
