@props([
    'searchPlaceholder' => 'Cari data...', 
    'statuses' => [],
    'statusPlaceholder' => 'Semua Status',
    'sortOptions' => [],
    'hasExport' => false,
    'exportUrl' => null,
    'exportTitle' => 'Ekspor Data Excel (.xlsx)',
    'flat' => false
])

<div class="{{ $flat ? 'flex flex-col md:flex-row md:items-center justify-between gap-3' : 'bg-surface-raised rounded-md border border-border-default p-3 mb-4 shadow-none flex flex-col md:flex-row md:items-center justify-between gap-3' }}">
    <div class="flex-1 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2">
        {{-- Search Input (Seamless reactive, 36px admin standard) --}}
        <div class="relative w-full sm:w-64">
            <svg class="w-4 h-4 text-text-muted absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
            <input 
                type="text" 
                x-model="searchQuery"
                placeholder="{{ $searchPlaceholder }}" 
                aria-label="{{ $searchPlaceholder }}"
                class="w-full pl-8 pr-3 py-1.5 h-9 min-h-[36px] rounded-md border border-border-control text-sm text-text-primary bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all placeholder:text-text-muted font-normal"
            />
        </div>

        {{-- Status Filter --}}
        @if(!empty($statuses))
            <select 
                x-model="selectedStatus" 
                aria-label="{{ $statusPlaceholder }}"
                class="px-2.5 py-1.5 h-9 min-h-[36px] rounded-md border border-border-control text-sm text-text-primary bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all cursor-pointer font-medium"
            >
                <option value="">{{ $statusPlaceholder }}</option>
                @foreach($statuses as $key => $st)
                    <option value="{{ is_numeric($key) ? $st : $key }}">{{ $st }}</option>
                @endforeach
            </select>
        @endif

        {{-- Sort By Dropdown (Universal) --}}
        @if(!empty($sortOptions))
            <div class="flex items-center gap-1.5">
                <label class="text-xs font-semibold text-text-secondary whitespace-nowrap">Urutkan:</label>
                <select 
                    x-model="sortBy" 
                    aria-label="Urutkan data"
                    class="px-2.5 py-1.5 h-9 min-h-[36px] rounded-md border border-border-control text-sm text-text-primary bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all cursor-pointer font-medium"
                >
                    @foreach($sortOptions as $val => $lbl)
                        <option value="{{ $val }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        {{ $slot ?? '' }}
    </div>

    @if($hasExport && $exportUrl)
        <div
            x-data="{
                baseExportUrl: @js($exportUrl),
                buildExportUrl(fmt = 'xlsx') {
                    const url = new URL(this.baseExportUrl, window.location.origin);
                    url.searchParams.set('format', fmt);
                    if (typeof this.searchQuery !== 'undefined' && String(this.searchQuery).trim() !== '') {
                        url.searchParams.set('search', String(this.searchQuery).trim());
                    }
                    if (typeof this.selectedStatus !== 'undefined' && String(this.selectedStatus).trim() !== '' && String(this.selectedStatus).toLowerCase() !== 'all') {
                        url.searchParams.set('status', String(this.selectedStatus).trim());
                    }
                    if (typeof this.selectedTier !== 'undefined' && String(this.selectedTier).trim() !== '') {
                        url.searchParams.set('tier', String(this.selectedTier).trim());
                    }
                    if (typeof this.sortBy !== 'undefined' && String(this.sortBy).trim() !== '') {
                        url.searchParams.set('sort', String(this.sortBy).trim());
                    }
                    return url.toString();
                }
            }"
            class="flex items-center gap-1.5 flex-wrap self-start md:self-auto"
        >
            <a
                href="{{ $exportUrl }}"
                :href="buildExportUrl('xlsx')"
                title="{{ $exportTitle }}"
                class="min-h-[40px] sm:min-h-[36px] h-10 sm:h-9 rounded-md border border-border-default bg-surface-raised text-xs font-semibold text-text-primary hover:bg-surface-muted transition-colors inline-flex items-center gap-1.5 px-3 py-1.5 touch-manipulation cursor-pointer whitespace-nowrap"
            >
                <svg class="w-3.5 h-3.5 text-success shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
            <a
                href="{{ $exportUrl . (str_contains($exportUrl, '?') ? '&' : '?') . 'format=csv' }}"
                :href="buildExportUrl('csv')"
                title="Unduh dalam format CSV (.csv)"
                class="min-h-[40px] sm:min-h-[36px] h-10 sm:h-9 rounded-md border border-border-default bg-surface-raised text-xs font-semibold text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors inline-flex items-center px-2.5 py-1.5 touch-manipulation cursor-pointer whitespace-nowrap"
            >
                <span>CSV</span>
            </a>
        </div>
    @endif
</div>
