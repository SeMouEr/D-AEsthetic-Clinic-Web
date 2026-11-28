@props([
    'picker',
    'label',
    'required' => false,
    'placeholder' => 'Pilih tanggal & waktu',
    'align' => 'left'
])

<div>
    <label class="block text-xs font-bold text-text-primary mb-1">
        {{ $label }} @if($required)<span class="text-danger">*</span>@endif
    </label>
    <div 
        class="relative" 
        @click.outside="{{ $picker }}.open = false" 
        @keydown.escape.window="{{ $picker }}.open = false"
    >
        <input 
            type="hidden" 
            :name="{{ $picker }}.name" 
            :value="{{ $picker }}.value" 
            @if($required) required @endif
        >

        <button
            type="button"
            @click="{{ $picker }}.open = !{{ $picker }}.open"
            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border bg-surface-raised text-base sm:text-xs text-left transition-all flex items-center justify-between group focus:outline-none cursor-pointer shadow-none touch-manipulation"
            :class="{{ $picker }}.hasError ? 'border-danger ring-2 ring-danger/20 bg-danger-subtle/20' : ({{ $picker }}.open ? 'border-border-default ring-2 ring-brand-primary/10' : 'border-border-default hover:border-border-default')"
        >
            <div class="flex items-center gap-2 truncate">
                <span :class="{{ $picker }}.hasError ? 'text-danger' : 'text-text-secondary group-hover:text-text-secondary'" class="transition-colors">
                    <x-ui.icon name="calendar" size="xs" />
                </span>
                <span 
                    x-text="{{ $picker }}.formattedDisplay || '{{ $placeholder }}'"
                    :class="{{ $picker }}.formattedDisplay ? 'font-bold text-text-primary' : ({{ $picker }}.hasError ? 'text-danger font-medium' : 'text-text-secondary')"
                ></span>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <span
                    x-show="{{ $picker }}.value"
                    @click.stop="{{ $picker }}.clear()"
                    class="p-1 rounded-md text-text-secondary hover:text-danger hover:bg-danger-subtle/80 transition min-h-[32px] min-w-[32px] flex items-center justify-center touch-manipulation"
                    title="Hapus tanggal"
                >
                    <x-ui.icon name="x" size="xs" />
                </span>
                <span class="text-text-secondary transition-transform duration-200" :class="{{ $picker }}.open ? 'rotate-180' : ''">
                    <x-ui.icon name="chevron-down" size="xs" />
                </span>
            </div>
        </button>

        {{-- Dropdown Popover --}}
        <div
            x-show="{{ $picker }}.open"
            x-cloak
            x-transition:enter="transition ease-out duration-150 transform"
            x-transition:enter-start="opacity-0 translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100 transform"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
            class="absolute mt-1.5 z-40 w-72 sm:w-80 rounded-lg bg-surface-raised p-3.5 shadow-none border border-border-default ring-1 ring-brand-primary/10"
            :class="'{{ $align }}' === 'right' ? 'right-0 sm:right-0 sm:left-auto' : 'left-0 sm:left-0 sm:right-auto'"
        >
            {{-- Header Controls --}}
            <div class="flex items-center justify-between gap-1 pb-2.5 mb-2 border-b border-border-default">
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        @click="{{ $picker }}.viewMode = ({{ $picker }}.viewMode === 'months' ? 'days' : 'months')"
                        class="px-2 py-1 rounded-lg text-xs font-bold text-text-primary hover:bg-surface-muted transition flex items-center gap-1 cursor-pointer"
                        :class="{{ $picker }}.viewMode === 'months' ? 'bg-surface-muted text-brand-primary' : ''"
                    >
                        <span x-text="{{ $picker }}.monthsList[{{ $picker }}.viewMonth]"></span>
                        <x-ui.icon name="chevron-down" size="xs" class="w-3 h-3 text-text-secondary" />
                    </button>

                    <button
                        type="button"
                        @click="{{ $picker }}.viewMode = ({{ $picker }}.viewMode === 'years' ? 'days' : 'years')"
                        class="px-2 py-1 rounded-lg text-xs font-bold text-text-primary hover:bg-surface-muted transition flex items-center gap-1 cursor-pointer"
                        :class="{{ $picker }}.viewMode === 'years' ? 'bg-surface-muted text-brand-primary' : ''"
                    >
                        <span x-text="{{ $picker }}.viewYear"></span>
                        <x-ui.icon name="chevron-down" size="xs" class="w-3 h-3 text-text-secondary" />
                    </button>
                </div>

                <div class="flex items-center gap-0.5" x-show="{{ $picker }}.viewMode === 'days'">
                    <button
                        type="button"
                        @click="{{ $picker }}.prevMonth()"
                        class="p-1 rounded-lg text-text-secondary hover:text-text-primary hover:bg-surface-muted transition  cursor-pointer"
                        aria-label="Bulan sebelumnya"
                    >
                        <x-ui.icon name="chevron-left" size="xs" />
                    </button>
                    <button
                        type="button"
                        @click="{{ $picker }}.nextMonth()"
                        class="p-1 rounded-lg text-text-secondary hover:text-text-primary hover:bg-surface-muted transition  cursor-pointer"
                        aria-label="Bulan berikutnya"
                    >
                        <x-ui.icon name="chevron-right" size="xs" />
                    </button>
                </div>

                <button
                    type="button"
                    x-show="{{ $picker }}.viewMode !== 'days'"
                    @click="{{ $picker }}.viewMode = 'days'"
                    class="text-xs font-semibold text-text-primary hover:underline px-1 cursor-pointer"
                >
                    Kembali
                </button>
            </div>

            {{-- Mode 1: Days Grid --}}
            <div x-show="{{ $picker }}.viewMode === 'days'">
                <div class="grid grid-cols-7 gap-1 text-center mb-1">
                    <template x-for="d in ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']" :key="d">
                        <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary py-0.5" x-text="d"></span>
                    </template>
                </div>

                <div class="grid grid-cols-7 gap-1 text-center">
                    <template x-for="(item, idx) in {{ $picker }}.days" :key="idx">
                        <div>
                            <template x-if="item">
                                <button
                                    type="button"
                                    @click="{{ $picker }}.selectDay(item)"
                                    class="w-full aspect-square rounded-lg flex items-center justify-center text-xs transition-all cursor-pointer font-medium"
                                    :class="item.isSelected
                                        ? 'bg-brand-primary text-white font-bold shadow-none scale-105'
                                        : (item.isToday
                                            ? 'text-text-primary font-bold bg-surface-muted ring-1 ring-brand-accent hover:bg-surface-muted'
                                            : 'text-text-secondary hover:bg-surface-muted hover:text-text-primary ')"
                                    x-text="item.day"
                                ></button>
                            </template>
                            <template x-if="!item">
                                <div class="w-full aspect-square"></div>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- Time Selector --}}
                <div class="mt-3 pt-2.5 border-t border-border-default space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center gap-1.5 text-text-secondary font-semibold text-xs">
                            <x-ui.icon name="clock" size="xs" class="text-text-secondary" />
                            <span>Pukul (WIB):</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <select 
                                x-model="{{ $picker }}.selectedHour" 
                                @change="{{ $picker }}.updateValue()" 
                                class="rounded-lg border border-border-default bg-surface-muted/50 px-2 py-1.5 min-h-[36px] text-base sm:text-xs font-bold text-text-primary focus:outline-none focus:border-border-default"
                            >
                                @foreach(range(0, 23) as $h)
                                    <option value="{{ sprintf('%02d', $h) }}">{{ sprintf('%02d', $h) }}</option>
                                @endforeach
                            </select>
                            <span class="font-bold text-text-secondary">:</span>
                            <select 
                                x-model="{{ $picker }}.selectedMinute" 
                                @change="{{ $picker }}.updateValue()" 
                                class="rounded-lg border border-border-default bg-surface-muted/50 px-2 py-1.5 min-h-[36px] text-base sm:text-xs font-bold text-text-primary focus:outline-none focus:border-border-default"
                            >
                                @foreach(['00', '05', '10', '15', '20', '25', '30', '35', '40', '45', '50', '55'] as $m)
                                    <option value="{{ $m }}">{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Quick preset hours --}}
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                        <span class="text-xs text-text-secondary shrink-0 font-medium">Jam:</span>
                        @foreach(['09:00', '10:00', '13:00', '14:00', '16:00', '19:00'] as $timePreset)
                            @php [$ph, $pm] = explode(':', $timePreset); @endphp
                            <button
                                type="button"
                                @click="{{ $picker }}.setTime('{{ $ph }}', '{{ $pm }}')"
                                class="px-2.5 py-1 min-h-[32px] rounded-md text-xs font-semibold border transition shrink-0 cursor-pointer touch-manipulation flex items-center justify-center"
                                :class="{{ $picker }}.selectedHour === '{{ $ph }}' && {{ $picker }}.selectedMinute === '{{ $pm }}'
                                    ? 'bg-brand-primary text-white border-border-default'
                                    : 'bg-surface-muted text-text-secondary border-border-default hover:bg-surface-muted'"
                            >
                                {{ $timePreset }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Footer Action Buttons --}}
                <div class="mt-2.5 pt-2 border-t border-border-default flex items-center justify-between text-xs">
                    <button
                        type="button"
                        @click="{{ $picker }}.setToday()"
                        class="text-text-secondary hover:text-text-primary font-semibold hover:underline cursor-pointer"
                    >
                        Hari Ini
                    </button>
                    <button
                        type="button"
                        @click="{{ $picker }}.open = false"
                        class="px-3 py-1 rounded-lg bg-brand-primary text-white font-semibold hover:bg-brand-primary transition cursor-pointer"
                    >
                        Pilih
                    </button>
                </div>
            </div>

            {{-- Mode 2: Month Grid --}}
            <div x-show="{{ $picker }}.viewMode === 'months'" x-cloak class="py-1">
                <p class="text-xs font-semibold text-text-secondary mb-2">Pilih Bulan:</p>
                <div class="grid grid-cols-3 gap-1.5">
                    <template x-for="(mName, mIdx) in {{ $picker }}.monthsList" :key="mIdx">
                        <button
                            type="button"
                            @click="{{ $picker }}.selectMonth(mIdx)"
                            class="py-2 px-1 rounded-lg text-xs font-medium text-center transition cursor-pointer"
                            :class="{{ $picker }}.viewMonth === mIdx
                                ? 'bg-brand-primary text-white font-bold shadow-none'
                                : 'text-text-secondary bg-surface-muted hover:bg-surface-muted hover:text-text-primary'"
                            x-text="mName"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Mode 3: Year Grid --}}
            <div x-show="{{ $picker }}.viewMode === 'years'" x-cloak class="py-1">
                <p class="text-xs font-semibold text-text-secondary mb-2">Pilih Tahun:</p>
                <div class="max-h-52 overflow-y-auto grid grid-cols-4 gap-1.5 pr-1">
                    <template x-for="y in {{ $picker }}.yearsList" :key="y">
                        <button
                            type="button"
                            @click="{{ $picker }}.selectYear(y)"
                            class="py-2 rounded-lg text-xs font-semibold text-center transition cursor-pointer"
                            :class="{{ $picker }}.viewYear === y
                                ? 'bg-brand-primary text-white shadow-none font-bold'
                                : 'text-text-secondary bg-surface-muted hover:bg-surface-muted hover:text-text-primary'"
                            x-text="y"
                        ></button>
                    </template>
                </div>
            </div>
        </div>
    </div>
    <template x-if="{{ $picker }}.hasError && {{ $picker }}.errorMessage">
        <p class="mt-1.5 text-xs text-danger font-medium flex items-center gap-1">
            <x-ui.icon name="alert-circle" size="xs" class="shrink-0 text-danger" />
            <span x-text="{{ $picker }}.errorMessage"></span>
        </p>
    </template>
</div>
