@extends('layouts.admin')

@section('title', 'Riwayat Poin Member — D\'Aesthetic Clinic')

@section('content')
    <div x-data="{ 
        adjustModal: false, 
        showConfirm: false,
        formError: '',
        selectedUserId: '{{ $members->first()?->id ?? '' }}', 
        type: 'add', 
        amount: 100, 
        reason: '', 
        affectLifetime: false,
        membersData: {{ Js::from($members->keyBy('id')->map(fn($m) => ['points' => (int) $m->available_points, 'name' => $m->name])) }},
        getCurrentPoints() {
            return this.membersData[this.selectedUserId]?.points ?? 0;
        }
    }" class="space-y-6">
        <!-- Top Page Header -->
        <x-admin.page-header 
            title="Riwayat Mutasi Poin Member" 
            description="Catatan lengkap perolehan poin treatment, penukaran diskon kasir, dan penyesuaian poin member."
        >
            <x-slot name="actions">
                <div class="flex items-center gap-2 flex-wrap">
                    @if(auth()->user()?->isOwner())
                        <x-ui.button 
                            href="{{ route('admin.settings.loyalty') }}" 
                            variant="secondary" 
                            size="sm"
                        >
                            <span>Ubah aturan poin (Owner)</span>
                        </x-ui.button>
                    @endif
                    <x-ui.button 
                        type="button" 
                        @click="adjustModal = true; showConfirm = false; formError = ''"
                        variant="primary" 
                        size="sm"
                    >
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Koreksi poin manual</span>
                    </x-ui.button>
                </div>
            </x-slot>
        </x-admin.page-header>

        <!-- Alerts -->
        @if(session('success'))
            <x-ui.alert variant="success" dismissible="true">
                {{ session('success') }}
            </x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="danger" dismissible="true">
                {{ session('error') }}
            </x-ui.alert>
        @endif

        <!-- Filter Bar -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-3.5 sm:p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
            <form action="{{ route('admin.points') }}" method="GET" class="flex flex-1 flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5">
                <div class="relative w-full sm:w-72">
                    <svg class="w-4 h-4 text-muted absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input 
                        type="search" 
                        name="search" 
                        value="{{ $search }}" 
                        placeholder="Cari nama member, alasan, sumber..." 
                        class="w-full min-h-[40px] pl-9 pr-3 rounded-md border border-border bg-surface-raised text-text-primary placeholder:text-muted focus:border-foreground focus:ring-1 focus:ring-foreground focus:outline-none text-base sm:text-xs"
                    />
                </div>

                <select name="status" onchange="this.form.submit()" class="min-h-[40px] px-3 rounded-md border border-border bg-surface-raised text-text-primary text-base sm:text-xs focus:border-foreground focus:outline-none font-medium cursor-pointer">
                    <option value="">Semua arah mutasi</option>
                    <option value="Credit" {{ strtolower((string)$status) === 'credit' ? 'selected' : '' }}>Poin Masuk (+)</option>
                    <option value="Debit" {{ strtolower((string)$status) === 'debit' ? 'selected' : '' }}>Poin Keluar (-)</option>
                </select>

                @if($search || $status)
                    <a href="{{ route('admin.points') }}" class="min-h-[40px] px-3.5 inline-flex items-center justify-center rounded-md border border-border text-xs font-medium text-muted hover:text-text-primary hover:bg-surface-muted transition-colors touch-manipulation">
                        Reset
                    </a>
                @endif
            </form>

            <span class="text-xs text-muted whitespace-nowrap self-start md:self-auto">
                Total entri: <strong class="text-text-primary font-semibold">{{ $ledger->total() }}</strong> transaksi
            </span>
        </div>

        <!-- Ledger Table -->
        <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse block md:table">
                    <thead class="hidden md:table-header-group">
                        <tr class="bg-surface-muted border-b border-border text-xs font-semibold text-muted">
                            <th scope="col" class="py-3 px-4">Member pasien</th>
                            <th scope="col" class="py-3 px-4 text-right">Jumlah poin</th>
                            <th scope="col" class="py-3 px-4 text-center">Arah mutasi</th>
                            <th scope="col" class="py-3 px-4">Jenis transaksi</th>
                            <th scope="col" class="py-3 px-4">Keterangan &amp; alasan</th>
                            <th scope="col" class="py-3 px-4">Waktu transaksi</th>
                            <th scope="col" class="py-3 px-4 text-right">Diproses oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle text-text-primary block md:table-row-group">
                        @forelse($adminPointsLedger as $pl)
                            <tr class="block md:table-row p-3.5 sm:p-4 md:p-0 hover:bg-surface-muted transition-colors border-b border-border md:border-b-0 space-y-1.5 md:space-y-0">
                                <td class="block md:table-cell py-1 md:py-3.5 px-0 md:px-4">
                                    <span class="font-semibold text-text-primary block text-sm md:text-xs">{{ $pl->member }}</span>
                                    <span class="text-xs font-mono text-muted block mt-0.5">{{ $pl->memberId }}</span>
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-left md:text-right font-mono font-semibold tabular-nums whitespace-nowrap text-xs mr-3 md:mr-0">
                                    <span class="{{ $pl->amount > 0 ? 'text-text-primary' : 'text-danger' }}">
                                        {{ $pl->amount > 0 ? '+' : '' }}{{ number_format($pl->amount) }} Poin
                                    </span>
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-center whitespace-nowrap text-xs mr-3 md:mr-0">
                                    @if($pl->direction === 'Credit')
                                        <x-ui.badge variant="success" size="sm">Masuk</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="danger" size="sm">Keluar</x-ui.badge>
                                    @endif
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 font-medium text-text-primary whitespace-nowrap text-xs mr-3 md:mr-0">
                                    {{ $pl->type }}
                                </td>
                                <td class="block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-muted text-xs max-w-xs">
                                    {{ $pl->reason }}
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-muted text-xs font-mono whitespace-nowrap mr-3 md:mr-0">
                                    {{ $pl->date }}
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-left md:text-right text-muted text-xs whitespace-nowrap">
                                    {{ $pl->createdBy }}
                                </td>
                            </tr>
                        @empty
                            <tr class="block md:table-row">
                                <td colspan="7" class="block md:table-cell py-12 text-center text-muted">
                                    <p class="text-xs font-semibold text-text-primary">Belum ada riwayat mutasi poin</p>
                                    <p class="text-xs text-muted mt-0.5">Seluruh perolehan atau penggunaan poin loyalitas akan tercatat otomatis di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($ledger->hasPages())
                <div class="p-4 border-t border-border">
                    {{ $ledger->links() }}
                </div>
            @endif
        </div>

        <!-- Controlled Point Adjustment Modal -->
        <div 
            x-show="adjustModal" 
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-primary/60"
        >
            <div 
                @click.outside="adjustModal = false"
                class="bg-surface-raised rounded-t-lg sm:rounded-lg max-w-md w-full p-4 sm:p-6 shadow-overlay border border-border-default space-y-4 max-h-[90dvh] overflow-y-auto text-text-primary"
            >
                <div class="flex items-center justify-between pb-3 border-b border-border-default">
                    <div>
                        <h3 class="text-base font-semibold text-text-primary">Koreksi Poin Manual</h3>
                        <p class="text-xs text-text-secondary mt-0.5">Penyesuaian saldo poin member dengan pencatatan audit log.</p>
                    </div>
                    <button type="button" @click="adjustModal = false" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted cursor-pointer transition-colors" aria-label="Tutup modal">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.points.adjust') }}" class="space-y-4 text-xs">
                    @csrf
                    <!-- Form Input State -->
                    <div x-show="!showConfirm" class="space-y-4">
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Pilih member pasien <span class="text-danger">*</span></label>
                            <select name="user_id" x-model="selectedUserId" required class="w-full min-h-[40px] px-3 rounded-lg border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none">
                                @foreach($members as $m)
                                    <option value="{{ $m->id }}">
                                        {{ $m->name }} ({{ $m->member_id ?? 'DAE-M-'.$m->id }}) — Saldo: {{ number_format($m->available_points) }} Poin
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Tipe penyesuaian</label>
                            <input type="hidden" name="type" :value="type">
                            <div class="grid grid-cols-2 gap-2">
                                <button 
                                    type="button" 
                                    @click="type = 'add'" 
                                    :class="type === 'add' ? 'bg-surface border-brand-primary font-semibold text-brand-primary shadow-none' : 'border-border-default text-text-secondary hover:bg-surface-muted'" 
                                    class="min-h-[40px] border rounded-lg text-center transition-colors cursor-pointer text-xs touch-manipulation flex items-center justify-center"
                                >
                                    + Tambah Poin Masuk
                                </button>
                                <button 
                                    type="button" 
                                    @click="type = 'subtract'" 
                                    :class="type === 'subtract' ? 'bg-surface border-brand-primary font-semibold text-brand-primary shadow-none' : 'border-border-default text-text-secondary hover:bg-surface-muted'" 
                                    class="min-h-[40px] border rounded-lg text-center transition-colors cursor-pointer text-xs touch-manipulation flex items-center justify-center"
                                >
                                    - Kurangi Poin Keluar
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Jumlah poin <span class="text-danger">*</span></label>
                            <input type="number" name="amount" x-model.number="amount" @input="formError = ''" min="1" required class="w-full min-h-[40px] px-3 rounded-lg border border-border-control bg-surface text-text-primary text-base sm:text-xs font-mono focus:border-brand-primary focus:outline-none" />
                        </div>

                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Alasan penyesuaian (Wajib diisi) <span class="text-danger">*</span></label>
                            <textarea name="reason" x-model="reason" @input="if (amount > 0 && reason.trim().length >= 3) formError = ''" rows="2" placeholder="Contoh: Kompensasi billing / penyesuaian promo khusus..." required class="w-full px-3 py-2 rounded-lg border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none resize-none"></textarea>
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="checkbox" name="affect_lifetime" value="1" id="affect_lifetime" x-model="affectLifetime" class="rounded border-border-control text-brand-primary focus:ring-brand-primary w-4 h-4">
                            <label for="affect_lifetime" class="text-text-secondary text-xs cursor-pointer">Sertakan juga dalam akumulasi poin seumur hidup (Lifetime Points)</label>
                        </div>

                        <!-- Impact Preview -->
                        <div class="p-3 bg-surface-muted rounded-md border border-border text-xs space-y-1">
                            <span class="font-semibold text-text-primary block">Ringkasan perubahan saldo:</span>
                            <div class="flex justify-between text-muted">
                                <span>Saldo saat ini:</span>
                                <span class="font-mono tabular-nums" x-text="getCurrentPoints().toLocaleString() + ' Poin'"></span>
                            </div>
                            <div class="flex justify-between font-semibold" :class="type === 'add' ? 'text-text-primary' : 'text-danger'">
                                <span>Penyesuaian:</span>
                                <span class="font-mono tabular-nums" x-text="(type === 'add' ? '+' : '-') + (parseInt(amount) || 0).toLocaleString() + ' Poin'"></span>
                            </div>
                            <div class="flex justify-between font-bold text-text-primary pt-1 border-t border-border">
                                <span>Saldo baru:</span>
                                <span class="font-mono tabular-nums" x-text="(type === 'add' ? (getCurrentPoints() + (parseInt(amount) || 0)) : Math.max(0, getCurrentPoints() - (parseInt(amount) || 0))).toLocaleString() + ' Poin'"></span>
                            </div>
                        </div>

                        <div x-show="formError" x-cloak role="alert" class="p-3 rounded-md bg-danger-subtle border border-danger/30 text-danger text-xs font-medium flex items-center gap-2">
                            <x-ui.icon name="alert-circle" size="xs" class="shrink-0" />
                            <span x-text="formError"></span>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-2 pt-2 border-t border-border">
                            <x-ui.button type="button" @click="adjustModal = false; showConfirm = false; formError = ''" variant="secondary" size="sm" class="w-full sm:w-auto min-h-[44px] sm:min-h-0">
                                Batal
                            </x-ui.button>
                            <x-ui.button 
                                type="button" 
                                @click="if(amount > 0 && reason.trim().length >= 3) { formError = ''; showConfirm = true } else { formError = 'Mohon isi jumlah poin minimal 1 dan alasan penyesuaian minimal 3 karakter.' }" 
                                variant="primary" 
                                size="sm"
                                class="w-full sm:w-auto min-h-[44px] sm:min-h-0"
                            >
                                Lanjut Konfirmasi
                            </x-ui.button>
                        </div>
                    </div>

                    <!-- Explicit Confirmation State -->
                    <div x-show="showConfirm" x-cloak class="space-y-3.5">
                        <div class="p-3.5 bg-surface-muted border border-border rounded-md text-xs space-y-2">
                            <div class="font-bold text-sm text-text-primary flex items-center gap-1.5">
                                <span>Konfirmasi Penyesuaian Poin</span>
                            </div>
                            <p class="text-muted leading-relaxed">
                                Apakah Anda yakin ingin <strong class="text-text-primary" x-text="type === 'add' ? 'menambah (+)' : 'mengurangi (-)'"></strong> saldo sebesar <strong class="text-text-primary font-mono tabular-nums" x-text="(parseInt(amount) || 0).toLocaleString() + ' poin'"></strong> untuk member <strong class="text-text-primary" x-text="membersData[selectedUserId]?.name"></strong>?
                            </p>
                            <div class="p-2.5 bg-surface rounded border border-border text-text-primary space-y-1">
                                <span class="text-xs uppercase font-bold text-muted block">Alasan Penyesuaian (Audit Log):</span>
                                <p class="italic text-xs" x-text="'&ldquo;' + reason + '&rdquo;'"></p>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-2 pt-2 border-t border-border">
                            <x-ui.button type="button" @click="showConfirm = false" variant="secondary" size="sm" class="w-full sm:w-auto min-h-[44px] sm:min-h-0">
                                Kembali Ubah
                            </x-ui.button>
                            <x-ui.button type="submit" variant="primary" size="sm" class="w-full sm:w-auto min-h-[44px] sm:min-h-0">
                                Ya, Simpan Penyesuaian
                            </x-ui.button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
