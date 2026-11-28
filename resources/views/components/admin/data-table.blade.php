@props([
    'title' => null, 
    'total' => null,
    'seamless' => false,
    'standalone' => false,
    'perPage' => 10,
    'defaultSort' => 'newest',
    'tableClass' => 'min-w-full md:min-w-[640px]'
])

<div 
    @if($standalone)
        x-data="seamlessTable({ perPage: {{ (int)$perPage }}, defaultSort: '{{ $defaultSort }}' })"
    @endif
    class="bg-surface-raised rounded-lg border border-border-default overflow-hidden shadow-none"
>
    @if($title || isset($headerActions))
        <div class="px-4 py-3 border-b border-border-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-surface-muted/30">
            @if($title)
                <div>
                    <h2 class="text-sm font-sans font-semibold text-text-primary">{{ $title }}</h2>
                    @if($total !== null)
                        <p class="text-xs text-text-secondary mt-0.5">
                            @if($seamless || $standalone)
                                Total <strong class="text-text-primary font-semibold" x-text="totalItems">{{ $total }}</strong> data ditemukan
                            @else
                                Total {{ $total }} data ditemukan
                            @endif
                        </p>
                    @endif
                </div>
            @endif

            @if(isset($headerActions))
                <div class="flex items-center gap-2 self-start sm:self-auto">
                    {{ $headerActions }}
                </div>
            @endif
        </div>
    @endif

    {{-- Toolbar Filter Terpadu (Guide D7 & C3 Table) --}}
    @if(isset($toolbar))
        <div class="p-3 border-b border-border-default bg-surface-raised">
            {{ $toolbar }}
        </div>
    @endif

    <div class="overflow-x-auto scrollbar-thin">
        <table class="w-full text-left text-xs border-collapse {{ $tableClass }}">
            {{ $slot }}
        </table>
    </div>

    @if($seamless || $standalone)
        <x-admin.seamless-pagination :perPage="$perPage" />
    @elseif(isset($pagination))
        <div class="p-4 border-t border-border-subtle bg-surface-muted flex items-center justify-between text-xs text-text-secondary">
            {{ $pagination }}
        </div>
    @endif
</div>
