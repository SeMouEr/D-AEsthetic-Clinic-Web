@props([
    'name' => 'time',
    'value' => null,
    'id' => null,
    'label' => null,
    'required' => false,
    'placeholder' => 'Pilih jam kedatangan',
    'mode' => 'slots', // 'slots' | 'clock'
    'slots' => null,
    'unavailableSlots' => [],
    'align' => 'left',
    'disabled' => false,
    'error' => null,
])

@php
    $inputId = $id ?? 'tp_' . $name . '_' . \Illuminate\Support\Str::random(6);
    $initialValue = old($name, $value ?? '');
    
    // Resolve slots for booking mode
    if ($mode === 'slots') {
        $resolvedSlots = $slots ?? \App\Models\Setting::getValidBookingSlots();
    } else {
        $resolvedSlots = [];
    }

    $unavailableList = is_array($unavailableSlots) ? $unavailableSlots : [];
@endphp

<div 
    class="w-full text-xs"
    x-data="{
        open: false,
        name: '{{ $name }}',
        value: '{{ $initialValue }}',
        mode: '{{ $mode }}',
        selectedHour: '{{ $initialValue ? explode(':', $initialValue)[0] : '10' }}',
        selectedMinute: '{{ $initialValue && count(explode(':', $initialValue)) > 1 ? explode(':', $initialValue)[1] : '00' }}',
        unavailableSlots: @js($unavailableList),

        get formattedDisplay() {
            if (!this.value) return '';
            return `${this.value} WIB`;
        },

        selectSlot(slotTime) {
            if (this.unavailableSlots.includes(slotTime)) return;
            this.value = slotTime;
            this.open = false;
            $dispatch('input', this.value);
            $dispatch('slot-selected', this.value);
        },

        setTime(h, m) {
            this.selectedHour = String(h).padStart(2, '0');
            this.selectedMinute = String(m).padStart(2, '0');
            this.value = `${this.selectedHour}:${this.selectedMinute}`;
            $dispatch('input', this.value);
        },

        applyClock() {
            this.value = `${this.selectedHour}:${this.selectedMinute}`;
            this.open = false;
            $dispatch('input', this.value);
        },

        clear() {
            this.value = '';
            this.open = false;
            $dispatch('input', '');
        }
    }"
    @keydown.escape.window="open = false"
    @click.outside="open = false"
>
    @if($label)
        <label for="{{ $inputId }}" class="block text-xs font-semibold text-text-primary mb-1">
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
            @click="if (! {{ $disabled ? 'true' : 'false' }}) open = !open"
            @disabled($disabled)
            class="w-full min-h-[40px] px-3 py-2 rounded-md border text-base sm:text-xs text-left transition-all duration-fast flex items-center justify-between group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary {{ $disabled ? 'opacity-60 bg-surface-muted cursor-not-allowed border-border-default' : 'bg-surface hover:border-border-strong cursor-pointer border-border-control' }}"
            :class="open ? 'border-brand-primary ring-2 ring-brand-primary/10 bg-surface' : ''"
            aria-haspopup="dialog"
            :aria-expanded="open"
        >
            <div class="flex items-center gap-2 truncate">
                <span class="text-text-secondary group-hover:text-text-primary transition-colors shrink-0">
                    <x-ui.icon name="clock" size="xs" />
                </span>
                <span 
                    x-text="formattedDisplay || '{{ $placeholder }}'"
                    :class="value ? 'font-semibold text-text-primary font-mono' : 'text-text-muted'"
                    class="truncate"
                ></span>
            </div>

            <div class="flex items-center gap-1.5 shrink-0 ml-1">
                @if(!$disabled)
                    <span
                        x-show="value"
                        @click.stop="clear()"
                        class="p-1 rounded-sm text-text-muted hover:text-danger hover:bg-danger-subtle transition-colors min-h-[28px] min-w-[28px] flex items-center justify-center cursor-pointer"
                        title="Hapus jam"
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

        {{-- Popover Dropdown --}}
        <div
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-150 transform"
            x-transition:enter-start="opacity-0 translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100 transform"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
            role="dialog"
            aria-modal="true"
            aria-label="Pemilih jam operasional"
            class="absolute mt-1.5 z-50 w-72 sm:w-80 max-w-[calc(100vw-2rem)] rounded-lg bg-surface-raised p-3.5 shadow-overlay border border-border-default ring-1 ring-border-default/20 text-text-primary"
            :class="'{{ $align }}' === 'right' ? 'right-0 sm:right-0 sm:left-auto' : 'left-0 sm:left-0 sm:right-auto'"
        >
            @if($mode === 'slots')
                {{-- Mode 1: Clinic Operational Slots --}}
                <div>
                    <div class="flex items-center justify-between pb-2 mb-2.5 border-b border-border-default">
                        <div class="flex items-center gap-1.5 font-bold text-xs text-text-primary">
                            <x-ui.icon name="clock" size="xs" class="text-brand-primary" />
                            <span>Pilih Jam Operasional</span>
                        </div>
                        <span class="text-xs text-text-muted font-medium">Klinik dr. Eny</span>
                    </div>

                    <div class="max-h-52 overflow-y-auto overscroll-contain pr-1">
                        <div class="grid grid-cols-2 gap-2 sm:gap-2.5">
                            @foreach($resolvedSlots as $slotItem)
                                @php
                                    $sTime = is_array($slotItem) ? ($slotItem['time'] ?? '') : $slotItem;
                                @endphp
                                <button
                                    type="button"
                                    @click="selectSlot('{{ $sTime }}')"
                                    :disabled="unavailableSlots.includes('{{ $sTime }}')"
                                    class="min-h-[40px] px-2.5 rounded-md border text-xs font-semibold transition-all duration-fast flex items-center justify-center gap-1 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary"
                                    :class="value === '{{ $sTime }}'
                                        ? 'bg-brand-primary text-text-inverse border-brand-primary font-bold shadow-none'
                                        : (unavailableSlots.includes('{{ $sTime }}')
                                            ? 'bg-surface-muted text-text-muted border-border-subtle cursor-not-allowed opacity-40'
                                            : 'bg-surface text-text-primary border-border-default hover:border-brand-primary hover:bg-surface-muted')"
                                >
                                    <span class="font-mono tabular-nums">{{ $sTime }}</span>
                                    <span class="text-xs opacity-80">WIB</span>
                                    <template x-if="unavailableSlots.includes('{{ $sTime }}')">
                                        <span class="text-xs text-danger ml-0.5">(Penuh)</span>
                                    </template>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-3 pt-2 border-t border-border-default flex items-center justify-between text-xs">
                        <span class="text-xs text-text-secondary">Waktu Indonesia Barat (WIB)</span>
                        <button
                            type="button"
                            @click="open = false"
                            class="px-3 py-1 rounded-sm bg-surface-muted text-text-primary font-medium hover:bg-surface hover:text-text-primary border border-border-default transition-colors cursor-pointer min-h-[28px]"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            @else
                {{-- Mode 2: General Clock (Hour & Minute Selector) --}}
                <div class="space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-border-default">
                        <div class="flex items-center gap-1.5 font-bold text-xs text-text-primary">
                            <x-ui.icon name="clock" size="xs" class="text-brand-primary" />
                            <span>Pukul (Jam : Menit)</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-center gap-2 py-1">
                        <select 
                            x-model="selectedHour" 
                            class="rounded-md border border-border-control bg-surface px-3 py-2 min-h-[40px] text-sm font-mono font-bold text-text-primary focus:outline-none focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                        >
                            @foreach(range(0, 23) as $h)
                                @php $hh = sprintf('%02d', $h); @endphp
                                <option value="{{ $hh }}">{{ $hh }}</option>
                            @endforeach
                        </select>

                        <span class="font-bold text-base text-text-primary font-mono">:</span>

                        <select 
                            x-model="selectedMinute" 
                            class="rounded-md border border-border-control bg-surface px-3 py-2 min-h-[40px] text-sm font-mono font-bold text-text-primary focus:outline-none focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                        >
                            @foreach(['00', '05', '10', '15', '20', '25', '30', '35', '40', '45', '50', '55'] as $mm)
                                <option value="{{ $mm }}">{{ $mm }}</option>
                            @endforeach
                        </select>

                        <span class="font-semibold text-xs text-text-muted">WIB</span>
                    </div>

                    {{-- Quick Presets --}}
                    <div>
                        <p class="text-xs font-semibold text-text-secondary mb-1.5">Jam Operasional Rekomendasi:</p>
                        <div class="grid grid-cols-4 gap-1.5">
                            @foreach(['09:00', '10:00', '11:30', '13:30', '15:00', '16:30', '18:00', '19:00'] as $timePreset)
                                @php [$ph, $pm] = explode(':', $timePreset); @endphp
                                <button
                                    type="button"
                                    @click="setTime('{{ $ph }}', '{{ $pm }}')"
                                    class="py-1 rounded-sm text-xs font-mono font-medium border transition-colors cursor-pointer min-h-[30px]"
                                    :class="selectedHour === '{{ $ph }}' && selectedMinute === '{{ $pm }}'
                                        ? 'bg-brand-primary text-text-inverse border-brand-primary font-bold'
                                        : 'bg-surface-muted text-text-primary border-border-default hover:bg-surface'"
                                >
                                    {{ $timePreset }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Footer Action Buttons --}}
                    <div class="pt-2 border-t border-border-default flex items-center justify-between text-xs">
                        <button
                            type="button"
                            @click="clear()"
                            class="text-xs font-semibold text-text-muted hover:text-danger cursor-pointer min-h-[28px]"
                        >
                            Reset
                        </button>
                        <button
                            type="button"
                            @click="applyClock()"
                            class="px-4 py-1.5 rounded-sm bg-brand-primary text-text-inverse font-semibold hover:bg-brand-primary-hover transition-colors cursor-pointer min-h-[30px]"
                        >
                            Pilih Jam
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
