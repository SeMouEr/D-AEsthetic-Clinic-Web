@props(['items' => []])

<nav aria-label="Breadcrumb" class="py-3">
    <ol class="flex items-center flex-wrap gap-2 text-xs text-text-secondary">
        <li>
            <a href="{{ route('home') }}" class="flex items-center gap-1 hover:text-brand-primary transition-colors">
                <x-ui.icon name="home" size="xs" />
                <span>Beranda</span>
            </a>
        </li>

        @foreach($items as $item)
            <li class="flex items-center gap-2">
                <x-ui.icon name="chevron-right" size="xs" class="text-border-default" />
                @if(!empty($item['url']) && !$loop->last)
                    <a href="{{ $item['url'] }}" class="hover:text-brand-primary transition-colors">
                        {{ $item['label'] }}
                    </a>
                @else
                    <span class="font-semibold text-text-primary" aria-current="page">
                        {{ $item['label'] }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
