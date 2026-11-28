@props(['perPage' => 10])

<div 
    x-show="totalItems > 0" 
    class="p-4 border-t border-border-subtle bg-surface-muted/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-text-secondary select-none"
>
    <div class="flex items-center gap-1.5 text-text-secondary">
        <span>Menampilkan <strong class="text-text-primary font-bold" x-text="startItem"></strong> - <strong class="text-text-primary font-bold" x-text="endItem"></strong> dari <strong class="text-text-primary font-bold" x-text="totalItems"></strong> data</span>
        <span x-show="sortBy && sortBy !== 'default'" class="hidden md:inline text-xs text-text-tertiary font-medium">
            (Diurutkan)
        </span>
    </div>

    <div class="flex items-center gap-2 self-center sm:self-auto" x-show="totalPages > 1">
        {{-- Previous Page Button --}}
        <button 
            type="button" 
            @click="prevPage()" 
            :disabled="currentPage === 1" 
            title="Halaman Sebelumnya"
            class="min-h-[44px] min-w-[44px] px-3.5 sm:min-h-[40px] sm:min-w-[40px] sm:px-3 lg:min-h-8 lg:h-8 lg:px-2.5 rounded-md border border-border-control bg-surface-raised hover:bg-surface-muted text-text-primary disabled:opacity-40 disabled:cursor-not-allowed text-sm lg:text-xs font-semibold transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5 touch-manipulation focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary"
        >
            <x-ui.icon name="chevron-left" size="xs" />
            <span class="hidden sm:inline">Sebelumnya</span>
        </button>
        
        {{-- Page Number Buttons (Gap >= 8px) --}}
        <div class="flex items-center gap-2">
            <template x-for="p in pageNumbers" :key="p">
                <button 
                    type="button" 
                    @click="goToPage(p)" 
                    :class="currentPage === p ? 'bg-brand-primary text-text-inverse font-bold border border-brand-primary' : 'bg-surface-raised text-text-secondary hover:bg-surface-muted border border-border-control'" 
                    class="min-h-[44px] min-w-[44px] sm:min-h-[40px] sm:min-w-[40px] lg:min-h-8 lg:min-w-8 lg:w-8 lg:h-8 rounded-md text-sm lg:text-xs font-semibold flex items-center justify-center transition-colors cursor-pointer touch-manipulation focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary"
                >
                    <span x-text="p"></span>
                </button>
            </template>
        </div>

        {{-- Next Page Button --}}
        <button 
            type="button" 
            @click="nextPage()" 
            :disabled="currentPage === totalPages" 
            title="Halaman Berikutnya"
            class="min-h-[44px] min-w-[44px] px-3.5 sm:min-h-[40px] sm:min-w-[40px] sm:px-3 lg:min-h-8 lg:h-8 lg:px-2.5 rounded-md border border-border-control bg-surface-raised hover:bg-surface-muted text-text-primary disabled:opacity-40 disabled:cursor-not-allowed text-sm lg:text-xs font-semibold transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5 touch-manipulation focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary"
        >
            <span class="hidden sm:inline">Berikutnya</span>
            <x-ui.icon name="chevron-right" size="xs" />
        </button>
    </div>
</div>
