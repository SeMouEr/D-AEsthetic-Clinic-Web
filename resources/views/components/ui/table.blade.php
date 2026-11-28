@props([
    'headers' => [],
    'rows' => [],
    'searchable' => false,
    'pagination' => false,
    'emptyMessage' => 'Belum ada data untuk ditampilkan.',
])

<div {{ $attributes->merge(['class' => 'bg-surface-raised border border-border-default rounded-lg overflow-hidden']) }}>
    @if($searchable)
        <div class="p-3 sm:p-4 border-b border-border-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-surface-muted/30">
            <div class="w-full sm:w-72">
                <x-ui.input placeholder="Cari data..." iconLeft="search" size="sm" />
            </div>
            <div class="flex items-center gap-2">
                {{ $actions ?? '' }}
            </div>
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-surface-muted/50 border-b border-border-default text-xs font-semibold text-text-secondary">
                    @foreach($headers as $header)
                        <th scope="col" class="py-3 px-4 first:pl-4 sm:first:pl-5 last:pr-4 sm:last:pr-5">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle text-xs sm:text-sm text-text-primary">
                @if(count($rows) > 0)
                    @foreach($rows as $row)
                        <tr class="hover:bg-surface-muted/60 transition-colors duration-fast">
                            @foreach($row['data'] ?? $row as $cell)
                                <td class="py-3 px-4 first:pl-4 sm:first:pl-5 last:pr-4 sm:last:pr-5">{!! $cell !!}</td>
                            @endforeach
                        </tr>
                    @endforeach
                @else
                    {{ $slot }}
                @endif
            </tbody>
        </table>
    </div>

    @if(isset($footer))
        <div class="p-3 sm:p-4 border-t border-border-subtle bg-surface-muted/30 text-xs text-text-secondary flex items-center justify-between">
            {{ $footer }}
        </div>
    @endif
</div>
