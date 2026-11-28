@props(['booking'])

<div 
    x-data="{
        open: false,
        loading: false,
        reason: 'Ada keperluan mendadak',
        note: '',
        
        handleOpen() {
            this.open = true;
            this.loading = false;
        },
        submitCancellation() {
            this.loading = true;
            setTimeout(() => {
                this.loading = false;
                this.open = false;
                $dispatch('cancellation-requested', {
                    reason: this.reason,
                    note: this.note
                });
            }, 1000);
        }
    }"
    @open-cancellation.window="handleOpen()"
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
            role="dialog"
            aria-modal="true"
            aria-labelledby="cancellation-modal-title"
            @keydown.escape.window="if(!loading) open = false"
            @keydown.tab="
                const f = $el.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])');
                if (!f.length) return;
                const first = f[0], last = f[f.length - 1];
                if ($event.shiftKey && document.activeElement === first) { last.focus(); $event.preventDefault(); }
                else if (!$event.shiftKey && document.activeElement === last) { first.focus(); $event.preventDefault(); }
            "
            class="bg-surface-raised rounded-lg max-w-md w-full overflow-hidden shadow-overlay border border-border-default p-6 sm:p-7"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 sm:scale-95"
        >
            <div class="flex items-center justify-between pb-4 border-b border-border-default">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-danger-subtle text-danger flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <h3 class="text-base font-sans font-semibold text-text-primary">Ajukan Pembatalan Booking?</h3>
                </div>
                <button 
                    type="button" 
                    @click="open = false" 
                    :disabled="loading"
                    class="text-text-muted hover:text-text-primary p-1 rounded-sm transition-colors disabled:opacity-50 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <p class="text-xs text-text-secondary my-4 leading-relaxed">
                Permintaan pembatalan akan ditinjau terlebih dahulu oleh tim reservasi D'AEsthetic Clinic.
            </p>

            @if($booking->points_used > 0)
                <div class="my-3 p-3 rounded-md bg-warning-subtle border border-warning/30 text-xs text-warning flex items-center gap-2.5">
                    <x-ui.icon name="sparkles" size="xs" class="text-warning shrink-0" />
                    <span>
                        Booking ini memakai <strong>{{ number_format($booking->points_used, 0, ',', '.') }} poin</strong>. Seluruh poin akan <strong>otomatis dikembalikan</strong> ke akun member Anda saat pembatalan disetujui.
                    </span>
                </div>
            @endif

            <form method="POST" action="{{ route('customer.booking.cancel', $booking->id) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-text-primary mb-1">Pilih Alasan Pembatalan</label>
                    <select 
                        name="reason"
                        x-model="reason" 
                        class="w-full px-3 py-2 rounded-md border border-border-control text-xs text-text-primary focus:outline-hidden focus:ring-2 focus:ring-danger focus:border-transparent bg-surface-raised shadow-none"
                    >
                        <option value="Sakit / Kondisi kesehatan">Sakit / Kondisi kesehatan tidak memungkinkan</option>
                        <option value="Ada keperluan mendadak">Ada keperluan mendadak / dinas</option>
                        <option value="Salah pilih jadwal">Salah pilih jadwal / jam perawatan</option>
                        <option value="Ingin reschedule ke tanggal lain">Ingin reschedule ke tanggal lain</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text-primary mb-1">Catatan Tambahan (Opsional)</label>
                    <textarea 
                        name="note"
                        x-model="note" 
                        rows="3" 
                        placeholder="Berikan penjelasan singkat bila ada..." 
                        class="w-full px-3 py-2 rounded-md border border-border-control text-xs text-text-primary focus:outline-hidden focus:ring-2 focus:ring-danger focus:border-transparent bg-surface-raised shadow-none placeholder-text-muted resize-none"
                    ></textarea>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button 
                        type="button" 
                        @click="open = false" 
                        class="w-1/2 py-2 px-4 rounded-md text-xs font-medium border border-border-default text-text-secondary hover:bg-surface-muted transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    >
                        Kembali
                    </button>
                    <button 
                        type="submit" 
                        class="w-1/2 py-2 px-4 rounded-md text-xs font-semibold bg-danger hover:bg-danger/90 text-white shadow-none transition-colors flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-danger"
                    >
                        <span>Kirim Permintaan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
