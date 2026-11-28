@props(['booking'])

<div 
    x-data="{
        open: false,
        loading: false,
        submitted: false,
        newDate: '',
        newTime: '14:30',
        reason: '',
        
        handleOpen() {
            this.open = true;
            this.loading = false;
        }
    }"
    @open-reschedule.window="handleOpen()"
    x-cloak
>
    <!-- Modal Backdrop -->
    <div 
        x-show="open" 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-text-primary/40 "
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    >
        <!-- Modal Card -->
        <div 
            x-show="open"
            @click.outside="if(!loading) open = false"
            @keydown.escape.window="if(!loading) open = false"
            @keydown.tab="
                const f = $el.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])');
                if (!f.length) return;
                const first = f[0], last = f[f.length - 1];
                if ($event.shiftKey && document.activeElement === first) { last.focus(); $event.preventDefault(); }
                else if (!$event.shiftKey && document.activeElement === last) { first.focus(); $event.preventDefault(); }
            "
            role="dialog"
            aria-modal="true"
            aria-labelledby="reschedule-modal-title"
            class="bg-surface-raised rounded-lg max-w-lg w-full overflow-hidden shadow-overlay border border-border-default p-6 sm:p-7"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 sm:scale-95"
        >
            <div class="flex items-center justify-between pb-4 border-b border-border-default">
                <div>
                    <h3 id="reschedule-modal-title" class="text-lg font-sans font-semibold text-text-primary">Ajukan Perubahan Jadwal</h3>
                    <p class="text-xs text-text-muted mt-0.5">Permintaan reschedule akan ditinjau dan disetujui admin klinik.</p>
                </div>
                <button 
                    type="button" 
                    @click="open = false" 
                    :disabled="loading"
                    aria-label="Tutup dialog"
                    class="text-text-muted hover:text-text-primary p-1 rounded-sm transition-colors disabled:opacity-50 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Notice: Original booking remains active -->
            <div class="my-4 p-3 bg-surface-raised rounded-md border border-border-control text-xs text-text-secondary space-y-1 shadow-none">
                <div class="flex items-center justify-between">
                    <span class="text-text-muted">Jadwal Asli Saat Ini:</span>
                    <span class="font-semibold text-text-primary">{{ $booking->date }} ({{ $booking->time }} WIB)</span>
                </div>
                <p class="text-xs text-text-muted">Jadwal semula Anda tetap aktif hingga permohonan reschedule baru disetujui pihak klinik.</p>
            </div>

            <!-- Form -->
            <form method="POST" action="{{ route('customer.booking.reschedule', $booking->id) }}" class="space-y-4">
                @csrf
                <div>
                    <x-ui.date-picker 
                        name="new_date"
                        label="Pilih Tanggal Baru"
                        min="today"
                        mode="future"
                        placeholder="Pilih tanggal kunjungan baru"
                        required
                    />
                </div>

                <div>
                    <x-ui.time-picker 
                        name="new_time"
                        label="Pilih Jam Baru (Slot Operasional)"
                        value="11:30"
                        required
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text-primary mb-1">Alasan Pengajuan Reschedule</label>
                    <textarea 
                        name="reason"
                        x-model="reason" 
                        rows="3" 
                        placeholder="Contoh: Ada keperluan dinas mendadak / ingin pindah ke jam siang..." 
                        class="w-full px-3 py-2 rounded-md border border-border-control text-xs text-text-primary focus:outline-hidden focus:ring-2 focus:ring-focus focus:border-transparent bg-surface-raised shadow-none placeholder-text-muted resize-none"
                    ></textarea>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button 
                        type="button" 
                        @click="open = false" 
                        class="w-1/2 py-2 px-4 rounded-md text-xs font-medium border border-border-default text-text-secondary hover:bg-surface-muted transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="w-1/2 py-2 px-4 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary text-white shadow-none transition-colors flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    >
                        <span>Kirim Pengajuan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
