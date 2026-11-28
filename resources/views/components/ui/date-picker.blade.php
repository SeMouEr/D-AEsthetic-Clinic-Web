@props([
    'name' => 'date',
    'value' => null,
    'model' => null, // Optional Alpine variable expression for two-way binding e.g. 'formData.promo_start'
    'id' => null,
    'label' => null,
    'required' => false,
    'placeholder' => 'Pilih tanggal',
    'min' => null, // 'YYYY-MM-DD' or 'today'
    'max' => null, // 'YYYY-MM-DD' or 'today'
    'mode' => 'default', // 'default' | 'future' | 'past' | 'birthdate'
    'align' => 'left',
    'disabled' => false,
    'clearable' => true,
    'error' => null,
])

@php
    $inputId = $id ?? 'dp_' . $name . '_' . \Illuminate\Support\Str::random(6);
    $initialValue = old($name, $value ?? '');
    if ($initialValue instanceof \Carbon\CarbonInterface) {
        $initialValue = $initialValue->format('Y-m-d');
    }
    
    // Resolve dynamic min/max keywords
    $todayIso = date('Y-m-d');
    $resolvedMin = $min === 'today' ? $todayIso : $min;
    $resolvedMax = $max === 'today' ? $todayIso : $max;

    if ($mode === 'future' && ! $resolvedMin) {
        $resolvedMin = $todayIso;
    } elseif ($mode === 'past' && ! $resolvedMax) {
        $resolvedMax = $todayIso;
    } elseif ($mode === 'birthdate' && ! $resolvedMax) {
        // Minimum 12-18 years old or today
        $resolvedMax = $todayIso;
    }
@endphp

<div 
    class="w-full text-xs"
    x-data="{
        open: false,
        name: '{{ $name }}',
        value: '{{ $initialValue }}',
        min: '{{ $resolvedMin }}',
        max: '{{ $resolvedMax }}',
        mode: '{{ $mode }}',
        viewMode: 'days', // 'days' | 'months' | 'years'
        viewYear: {{ $initialValue ? (int) substr($initialValue, 0, 4) : ($mode === 'birthdate' ? (date('Y') - 20) : (int) date('Y')) }},
        viewMonth: {{ $initialValue ? (int) substr($initialValue, 5, 2) - 1 : (int) date('n') - 1 }},
        
        get monthsList() {
            return [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
        },

        get shortMonthsList() {
            return ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        },

        get formattedDisplay() {
            if (!this.value) return '';
            const parts = this.value.split('-');
            if (parts.length === 3) {
                const y = parts[0];
                const mIdx = parseInt(parts[1], 10) - 1;
                const m = this.shortMonthsList[mIdx] || parts[1];
                const d = parseInt(parts[2], 10);
                return `${d} ${m} ${y}`;
            }
            return this.value;
        },

        get yearsList() {
            const currentYear = new Date().getFullYear();
            const years = [];
            if (this.mode === 'birthdate') {
                for (let y = currentYear - 90; y <= currentYear; y++) {
                    years.push(y);
                }
                return years.reverse();
            } else {
                const startY = this.min ? parseInt(this.min.split('-')[0], 10) - 1 : currentYear - 3;
                const endY = this.max ? parseInt(this.max.split('-')[0], 10) + 1 : currentYear + 5;
                for (let y = Math.min(startY, currentYear - 2); y <= Math.max(endY, currentYear + 5); y++) {
                    years.push(y);
                }
                return years;
            }
        },

        isDateDisabled(iso) {
            if (this.min && iso < this.min) return true;
            if (this.max && iso > this.max) return true;
            return false;
        },

        get days() {
            const year = this.viewYear;
            const month = this.viewMonth;
            const firstDayIndex = new Date(year, month, 1).getDay(); // 0 = Min, 1 = Sen, etc.
            const totalDays = new Date(year, month + 1, 0).getDate();
            const todayIso = new Date().toISOString().split('T')[0];

            const days = [];
            for (let i = 0; i < firstDayIndex; i++) {
                days.push(null);
            }
            for (let d = 1; d <= totalDays; d++) {
                const iso = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                days.push({
                    day: d,
                    iso: iso,
                    isSelected: this.value === iso,
                    isToday: iso === todayIso,
                    isDisabled: this.isDateDisabled(iso)
                });
            }
            return days;
        },

        init() {
            @if($model)
                this.$watch('{{ $model }}', (val) => {
                    this.value = val || '';
                    if (val) {
                        const parts = val.split('-');
                        if (parts.length === 3) {
                            this.viewYear = parseInt(parts[0], 10);
                            this.viewMonth = parseInt(parts[1], 10) - 1;
                        }
                    }
                });
                if (typeof {{ $model }} !== 'undefined' && {{ $model }}) {
                    this.value = {{ $model }};
                    const parts = String({{ $model }}).split('-');
                    if (parts.length === 3) {
                        this.viewYear = parseInt(parts[0], 10);
                        this.viewMonth = parseInt(parts[1], 10) - 1;
                    }
                }
            @endif
        },

        selectDay(item) {
            if (!item || item.isDisabled) return;
            this.value = item.iso;
            @if($model)
                {{ $model }} = this.value;
            @endif
            this.open = false;
            $dispatch('input', this.value);
            $dispatch('date-selected', this.value);
        },

        selectMonth(idx) {
            this.viewMonth = idx;
            this.viewMode = 'days';
        },

        selectYear(yr) {
            this.viewYear = yr;
            this.viewMode = 'days';
        },

        prevMonth() {
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear--;
            } else {
                this.viewMonth--;
            }
        },

        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear++;
            } else {
                this.viewMonth++;
            }
        },

        setToday() {
            const today = new Date();
            const iso = today.toISOString().split('T')[0];
            if (!this.isDateDisabled(iso)) {
                this.viewYear = today.getFullYear();
                this.viewMonth = today.getMonth();
                this.value = iso;
                @if($model)
                    {{ $model }} = this.value;
                @endif
                this.open = false;
                $dispatch('input', this.value);
            }
        },

        clear() {
            this.value = '';
            @if($model)
                {{ $model }} = '';
            @endif
            this.open = false;
            $dispatch('input', '');
        },

        popoverStyle: '',

        toggleOpen() {
            if ({{ $disabled ? 'true' : 'false' }}) return;
            this.open = !this.open;
            if (this.open) {
                this.viewMode = 'days';
                this.updatePosition();
                this.$nextTick(() => this.updatePosition());
            }
        },

        updatePosition() {
            const trigger = this.$refs.trigger;
            if (!trigger) return;
            const rect = trigger.getBoundingClientRect();
            const vw = window.innerWidth;
            const vh = window.innerHeight;
            const popWidth = Math.min(280, vw - 24);
            const popHeight = 296;

            const container = trigger.closest('.max-w-sm, .max-w-md, .max-w-lg, .max-w-xl, .max-w-2xl, .max-w-3xl, form') || document.body;
            const bounds = container.getBoundingClientRect();

            let left = ('{{ $align }}' === 'right' || (rect.left + popWidth > bounds.right - 8))
                ? (rect.right - popWidth)
                : rect.left;

            left = Math.max(12, Math.min(left, vw - popWidth - 12));

            const spaceBelow = vh - rect.bottom - 12;
            const spaceAbove = rect.top - 12;

            if (spaceBelow < popHeight && spaceAbove > spaceBelow) {
                const bottom = Math.max(12, vh - rect.top + 6);
                this.popoverStyle = `position: fixed; width: ${popWidth}px; left: ${left}px; bottom: ${bottom}px; top: auto;`;
            } else {
                const top = Math.max(12, Math.min(rect.bottom + 6, vh - popHeight - 12));
                this.popoverStyle = `position: fixed; width: ${popWidth}px; left: ${left}px; top: ${top}px; bottom: auto;`;
            }
        }
    }"
    @keydown.escape.window="open = false"
    @click.outside="open = false"
    @resize.window="if (open) updatePosition()"
    @scroll.window.capture="if (open) updatePosition()"
>
    @if($label)
        <label for="{{ $inputId }}" class="block text-xs font-semibold text-text-primary mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        {{-- Real Hidden Input for Form Submission --}}
        <input 
            type="hidden" 
            id="{{ $inputId }}"
            :name="name" 
            :value="value"
            @if($required) required @endif
            @if($disabled) disabled @endif
        />

        {{-- Aesthetic Trigger Button --}}
        <button
            type="button"
            x-ref="trigger"
            @click="toggleOpen()"
            @disabled($disabled)
            class="w-full min-h-[40px] px-3 py-2 rounded-md border text-base sm:text-xs text-left transition-all duration-fast flex items-center justify-between group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary {{ $disabled ? 'opacity-60 bg-surface-muted cursor-not-allowed border-border-default' : 'bg-surface hover:border-border-strong cursor-pointer border-border-control' }}"
            :class="open ? 'border-brand-primary ring-1 ring-brand-primary/20 bg-surface' : ''"
            aria-haspopup="dialog"
            :aria-expanded="open"
        >
            <div class="flex items-center gap-2 truncate">
                <span class="text-text-secondary group-hover:text-text-primary transition-colors shrink-0">
                    <x-ui.icon name="calendar" size="xs" />
                </span>
                <span 
                    x-text="formattedDisplay || '{{ $placeholder }}'"
                    :class="value ? 'font-semibold text-text-primary font-mono' : 'text-text-muted'"
                    class="truncate"
                ></span>
            </div>

            <div class="flex items-center gap-1.5 shrink-0 ml-1">
                @if($clearable && !$disabled)
                    <span
                        x-show="value"
                        @click.stop="clear()"
                        class="p-1 rounded-sm text-text-muted hover:text-danger hover:bg-danger-subtle transition-colors min-h-[24px] min-w-[24px] flex items-center justify-center cursor-pointer"
                        title="Hapus tanggal"
                    >
                        <x-ui.icon name="x" size="2xs" />
                    </span>
                @endif
                <span class="text-text-muted transition-transform duration-200" :class="open ? 'rotate-180' : ''">
                    <x-ui.icon name="chevron-down" size="2xs" />
                </span>
            </div>
        </button>

        @if($error)
            <p class="mt-1 text-xs text-danger font-medium">{{ $error }}</p>
        @endif

        {{-- Dropdown Popover (Fixed Viewport-Aware to Prevent Modal Clipping) --}}
        <div
            x-show="open"
            x-cloak
            :style="popoverStyle"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            role="dialog"
            aria-modal="true"
            aria-label="Kalender pemilih tanggal"
            class="z-[120] rounded-lg bg-surface-raised p-3 shadow-overlay border border-border-default text-text-primary"
        >
            {{-- Header Controls --}}
            <div class="flex items-center justify-between gap-1.5 pb-2 mb-2 border-b border-border-default">
                <div class="flex items-center gap-1">
                    {{-- Month Switcher --}}
                    <button
                        type="button"
                        @click="viewMode = (viewMode === 'months' ? 'days' : 'months')"
                        class="px-2 py-1 min-h-[28px] rounded-md text-xs font-bold border transition flex items-center gap-1 cursor-pointer"
                        :class="viewMode === 'months' ? 'bg-brand-primary text-text-inverse border-brand-primary' : 'bg-surface-muted/60 text-text-primary border-border-default hover:bg-surface-muted'"
                        title="Pilih bulan"
                    >
                        <span x-text="monthsList[viewMonth]"></span>
                        <x-ui.icon name="chevron-down" size="2xs" class="opacity-70" />
                    </button>

                    {{-- Year Switcher --}}
                    <button
                        type="button"
                        @click="viewMode = (viewMode === 'years' ? 'days' : 'years')"
                        class="px-2 py-1 min-h-[28px] rounded-md text-xs font-bold border transition flex items-center gap-1 cursor-pointer font-mono tabular-nums"
                        :class="viewMode === 'years' ? 'bg-brand-primary text-text-inverse border-brand-primary' : 'bg-surface-muted/60 text-text-primary border-border-default hover:bg-surface-muted'"
                        title="Pilih tahun"
                    >
                        <span x-text="viewYear"></span>
                        <x-ui.icon name="chevron-down" size="2xs" class="opacity-70" />
                    </button>
                </div>

                {{-- Prev / Next Month in Days View --}}
                <div class="flex items-center gap-1" x-show="viewMode === 'days'">
                    <button
                        type="button"
                        @click="prevMonth()"
                        class="h-7 w-7 flex items-center justify-center rounded-md border border-border-subtle bg-surface text-text-secondary hover:text-text-primary hover:bg-surface-muted transition cursor-pointer"
                        aria-label="Bulan sebelumnya"
                    >
                        <x-ui.icon name="chevron-left" size="2xs" />
                    </button>
                    <button
                        type="button"
                        @click="nextMonth()"
                        class="h-7 w-7 flex items-center justify-center rounded-md border border-border-subtle bg-surface text-text-secondary hover:text-text-primary hover:bg-surface-muted transition cursor-pointer"
                        aria-label="Bulan berikutnya"
                    >
                        <x-ui.icon name="chevron-right" size="2xs" />
                    </button>
                </div>

                <button
                    type="button"
                    x-show="viewMode !== 'days'"
                    @click="viewMode = 'days'"
                    class="text-xs font-semibold text-brand-primary hover:underline px-1.5 cursor-pointer min-h-[28px] flex items-center"
                >
                    Kembali
                </button>
            </div>

            {{-- Mode 1: Days Grid --}}
            <div x-show="viewMode === 'days'">
                <div class="grid grid-cols-7 gap-0.5 text-center mb-1 py-1 rounded bg-surface-muted/50">
                    <template x-for="d in ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']" :key="d">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-text-secondary" x-text="d"></span>
                    </template>
                </div>

                <div class="grid grid-cols-7 gap-0.5 text-center">
                    <template x-for="(item, idx) in days" :key="idx">
                        <div>
                            <template x-if="item">
                                <button
                                    type="button"
                                    :disabled="item.isDisabled"
                                    @click="selectDay(item)"
                                    class="w-full h-8 rounded-md flex items-center justify-center text-xs font-medium transition-colors tabular-nums"
                                    :class="item.isSelected
                                        ? 'bg-brand-primary text-text-inverse font-bold shadow-none'
                                        : (item.isDisabled
                                            ? 'text-text-muted/40 cursor-not-allowed bg-transparent'
                                            : (item.isToday
                                                ? 'text-brand-primary font-bold bg-surface-muted border border-brand-primary/30'
                                                : 'text-text-primary hover:bg-surface-muted cursor-pointer'))"
                                    x-text="item.day"
                                ></button>
                            </template>
                            <template x-if="!item">
                                <div class="w-full h-8"></div>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- Footer Controls --}}
                <div class="mt-2.5 pt-2 border-t border-border-default flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="setToday()"
                            :disabled="isDateDisabled(new Date().toISOString().split('T')[0])"
                            class="text-xs font-semibold text-brand-primary hover:underline transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed min-h-[28px] px-1"
                        >
                            Hari Ini
                        </button>
                        @if($clearable && !$disabled)
                            <button
                                type="button"
                                x-show="value"
                                @click="clear()"
                                class="text-xs font-semibold text-danger hover:underline transition-colors cursor-pointer min-h-[28px] px-1"
                            >
                                Kosongkan
                            </button>
                        @endif
                    </div>
                    <button
                        type="button"
                        @click="open = false"
                        class="px-3 py-1 rounded-md bg-brand-primary text-text-inverse text-xs font-semibold hover:bg-brand-primary-hover transition-colors cursor-pointer min-h-[28px]"
                    >
                        Tutup
                    </button>
                </div>
            </div>

            {{-- Mode 2: Month Grid --}}
            <div x-show="viewMode === 'months'" x-cloak class="py-1">
                <p class="text-xs font-bold text-text-primary mb-2">Pilih Bulan:</p>
                <div class="grid grid-cols-3 gap-1.5">
                    <template x-for="(mName, mIdx) in monthsList" :key="mIdx">
                        <button
                            type="button"
                            @click="selectMonth(mIdx)"
                            class="py-2 px-1 rounded-md text-xs font-semibold text-center transition-colors cursor-pointer min-h-[36px]"
                            :class="viewMonth === mIdx
                                ? 'bg-brand-primary text-text-inverse font-bold'
                                : 'text-text-secondary bg-surface-muted hover:bg-surface hover:text-text-primary border border-border-subtle'"
                            x-text="mName"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Mode 3: Year Grid --}}
            <div x-show="viewMode === 'years'" x-cloak class="py-1">
                <p class="text-xs font-bold text-text-primary mb-2">Pilih Tahun:</p>
                <div class="max-h-52 overflow-y-auto grid grid-cols-4 gap-1.5 pr-1 scrollbar-thin">
                    <template x-for="y in yearsList" :key="y">
                        <button
                            type="button"
                            @click="selectYear(y)"
                            class="py-2 rounded-md text-xs font-semibold text-center transition-colors cursor-pointer font-mono min-h-[36px]"
                            :class="viewYear === y
                                ? 'bg-brand-primary text-text-inverse font-bold'
                                : 'text-text-secondary bg-surface-muted hover:bg-surface hover:text-text-primary border border-border-subtle'"
                            x-text="y"
                        ></button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
