@extends('layouts.admin')

@section('content')
<div 
    x-data="adminPosTerminal({
        catalog: @js($catalogItems),
        members: @js($members),
        pointRedemption: @js($pointRedemption),
        loyaltyPolicy: @js($loyaltyPolicy),
        preselectedApt: @js($preselectedBooking),
        preselectedBlockedReason: @js($preselectedBlockedReason ?? null),
        preselectedWarnings: @js($preselectedWarnings ?? []),
        initialFilterType: @js(request('type', 'all'))
    })"
    class="space-y-5"
    @keydown.window="handleGlobalKeydown($event)"
>
    {{-- 1. Header Operasional POS Kasir --}}
    <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-border-default pb-4">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold bg-success-subtle text-success border border-success/30">
                    Kasir Operasional
                </span>
                <template x-if="bookingId">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold bg-selection text-brand-primary border border-info-solid/30">
                        Checkout Reservasi #<span x-text="preselectedApt?.booking_code || bookingId"></span>
                    </span>
                </template>
                <span class="hidden sm:inline-flex items-center text-xs text-text-tertiary">
                    Pintasan: <kbd class="px-1 py-0.5 mx-1 bg-surface-muted border border-border-control rounded text-xs font-mono">/</kbd> Cari • <kbd class="px-1 py-0.5 mx-1 bg-surface-muted border border-border-control rounded text-xs font-mono">Esc</kbd> Tutup
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold font-sans text-text-primary mt-1 tracking-tight">
                Terminal Kasir Klinik
            </h1>
            <p class="text-xs text-text-secondary mt-0.5">
                Kelola transaksi kasir langsung, walk-in member/tamu, dan pelunasan reservasi treatment.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <x-ui.button
                variant="secondary"
                size="sm"
                :href="route('admin.orders')"
                iconLeft="file-text"
                class="min-h-[40px]"
            >
                Riwayat Transaksi
            </x-ui.button>
            <x-ui.button
                variant="secondary"
                size="sm"
                type="button"
                @click="confirmResetCart()"
                iconLeft="trash"
                class="min-h-[40px]"
            >
                Reset Kasir
            </x-ui.button>
        </div>
    </header>

    {{-- Peringatan Booking Terkunci / Item Katalog Bermasalah --}}
    @if(! empty($preselectedBlockedReason))
        <div class="p-3.5 rounded-lg bg-danger-subtle border border-danger/30 text-xs text-danger flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-center gap-2 font-semibold">
                <x-ui.icon name="alert-triangle" size="sm" class="shrink-0" />
                <span>{{ $preselectedBlockedReason }}</span>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @if($preselectedBooking?->hasActiveOrder() && $preselectedBooking?->order)
                    <a href="{{ route('admin.orders.show', $preselectedBooking->order->id) }}" class="px-2.5 py-1.5 rounded-md bg-brand-primary text-text-inverse font-semibold hover:bg-brand-primary-hover">
                        Lihat Faktur ({{ $preselectedBooking->order->order_code }})
                    </a>
                @endif
                <a href="{{ route('admin.bookings.show', $preselectedBooking->id) }}" class="px-2.5 py-1.5 rounded-md border border-danger/30 bg-surface text-danger font-semibold hover:bg-surface-muted">
                    Kembali ke Booking
                </a>
            </div>
        </div>
    @elseif(! empty($preselectedWarnings))
        <div class="p-3.5 rounded-lg bg-warning-subtle border border-warning/30 text-xs text-warning space-y-1">
            <div class="flex items-center gap-2 font-bold">
                <x-ui.icon name="alert-triangle" size="sm" class="shrink-0" />
                <span>Perhatian Item Booking Sebelum Pembayaran:</span>
            </div>
            <ul class="list-disc pl-6 space-y-0.5 text-text-secondary">
                @foreach($preselectedWarnings as $warn)
                    <li>{{ $warn }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tablet/Mobile Two-Tab Toggle (<lg breakpoint) --}}
    <div class="lg:hidden flex items-center bg-surface-muted p-1 rounded-lg border border-border-default gap-1">
        <button 
            type="button" 
            @click="activeMobileTab = 'catalog'"
            class="flex-1 min-h-[44px] py-2 px-3 text-xs sm:text-sm font-semibold rounded-md text-center transition-colors duration-fast touch-manipulation flex items-center justify-center"
            :class="activeMobileTab === 'catalog' ? 'bg-surface-raised text-text-primary shadow-none' : 'text-text-secondary hover:text-text-primary'"
        >
            Katalog Treatment &amp; Produk
        </button>
        <button 
            type="button" 
            @click="activeMobileTab = 'cart'"
            class="flex-1 min-h-[44px] py-2 px-3 text-xs sm:text-sm font-semibold rounded-md text-center transition-colors duration-fast flex items-center justify-center gap-1.5 touch-manipulation"
            :class="activeMobileTab === 'cart' ? 'bg-surface-raised text-text-primary shadow-none' : 'text-text-secondary hover:text-text-primary'"
        >
            <span>Keranjang Kasir</span>
            <span 
                x-show="cart.length > 0"
                class="px-2 py-0.5 rounded-sm text-xs font-bold bg-brand-primary text-text-inverse tabular-nums" 
                x-text="cart.length"
            ></span>
        </button>
    </div>

    {{-- Split Layout 60/40 (7 Kolom Katalog : 5 Kolom Keranjang) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        {{-- ==================== KOLOM KIRI: KATALOG CEPAT (60% / 7 Kolom) ==================== --}}
        <div 
            class="lg:col-span-7 flex flex-col bg-surface-raised rounded-lg border border-border-default p-3.5 sm:p-4 space-y-4"
            :class="activeMobileTab === 'catalog' ? 'block' : 'hidden lg:block'"
        >
            {{-- Toolbar Pencarian & Filter Tabs --}}
            <div class="bg-surface space-y-3 rounded-md border border-border-subtle p-3 sm:p-3.5">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <div class="relative flex-1">
                        <x-ui.icon name="search" size="xs" class="text-text-tertiary absolute left-3 top-3" />
                        <input 
                            id="pos-search-input"
                            type="search" 
                            x-model="searchQuery" 
                            placeholder="Cari treatment atau produk skincare (Tekan '/' untuk fokus)..." 
                            class="w-full pl-9 pr-8 py-2 rounded-md border border-border-control text-base sm:text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary bg-surface transition-colors min-h-[40px]"
                        />
                        <button 
                            type="button"
                            x-show="searchQuery.length > 0"
                            @click="searchQuery = ''; document.getElementById('pos-search-input').focus()"
                            class="absolute right-2.5 top-2 text-text-tertiary hover:text-text-primary text-xs cursor-pointer p-1 min-w-[32px] min-h-[32px] flex items-center justify-center"
                            aria-label="Bersihkan pencarian"
                        >&times;</button>
                    </div>

                    {{-- Segmented Category Filter Tabs --}}
                    <div class="flex items-center gap-1 shrink-0 overflow-x-auto pb-0.5 sm:pb-0" role="tablist">
                        <button 
                            type="button" 
                            @click="filterType = 'all'" 
                            class="min-h-[40px] px-3 py-1.5 rounded-md text-xs font-medium transition-colors duration-fast cursor-pointer touch-manipulation"
                            :class="filterType === 'all' ? 'bg-brand-primary text-text-inverse font-semibold' : 'bg-surface-muted text-text-secondary hover:text-text-primary'"
                        >
                            Semua (<span x-text="catalog.length"></span>)
                        </button>
                        <button 
                            type="button" 
                            @click="filterType = 'treatment'" 
                            class="min-h-[40px] px-3 py-1.5 rounded-md text-xs font-medium transition-colors duration-fast cursor-pointer touch-manipulation"
                            :class="filterType === 'treatment' ? 'bg-brand-primary text-text-inverse font-semibold' : 'bg-surface-muted text-text-secondary hover:text-text-primary'"
                        >
                            Treatment
                        </button>
                        <button 
                            type="button" 
                            @click="filterType = 'product'" 
                            class="min-h-[40px] px-3 py-1.5 rounded-md text-xs font-medium transition-colors duration-fast cursor-pointer touch-manipulation"
                            :class="filterType === 'product' ? 'bg-brand-primary text-text-inverse font-semibold' : 'bg-surface-muted text-text-secondary hover:text-text-primary'"
                        >
                            Produk Skincare
                        </button>
                    </div>
                </div>
            </div>

            {{-- Grid Item Katalog 2 Kolom Lega (Optimal untuk Pembacaan & Layar Sentuh Kasir) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 content-start">
                <template x-for="item in filteredCatalog" :key="item.id">
                    <div 
                        class="bg-surface-raised rounded-lg border border-border-default p-3.5 sm:p-4 flex flex-col justify-between shadow-none hover:border-brand-primary/60 transition-all duration-fast"
                    >
                        <div class="flex items-start gap-3.5">
                            <img 
                                :src="item.image" 
                                :alt="item.name" 
                                x-on:error.once="$el.src = item.placeholder_image" 
                                class="w-14 h-14 sm:w-16 sm:h-16 rounded-md object-cover bg-surface-muted shrink-0 border border-border-subtle"
                             loading="lazy" decoding="async" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span 
                                        class="inline-flex items-center font-medium rounded-sm border px-1.5 py-0.5 text-xs gap-1"
                                        :class="item.type === 'treatment' ? 'bg-selection text-brand-primary border-info-solid/30' : 'bg-warning-subtle text-warning border-warning/30'"
                                        x-text="item.type === 'treatment' ? 'Treatment' : 'Produk'"
                                    ></span>
                                    <template x-if="item.duration">
                                        <span class="text-xs text-text-tertiary" x-text="item.duration + ' mnt'"></span>
                                    </template>
                                    <template x-if="item.type === 'product'">
                                        <span 
                                            class="text-xs font-semibold"
                                            :class="item.stock > 5 ? 'text-success' : (item.stock > 0 ? 'text-warning' : 'text-danger')"
                                            x-text="'Stok: ' + item.stock"
                                        ></span>
                                    </template>
                                </div>
                                <h4 class="text-xs sm:text-sm font-bold text-text-primary mt-1 line-clamp-2 leading-snug" x-text="item.name" :title="item.name"></h4>
                                <div class="mt-1 flex items-baseline gap-1.5">
                                    <span class="text-xs sm:text-sm font-bold font-sans tabular-nums text-text-primary" x-text="formatRupiah(item.price)"></span>
                                    <template x-if="item.has_promo && item.original_price > item.price">
                                        <span class="text-xs font-sans tabular-nums text-text-tertiary line-through" x-text="formatRupiah(item.original_price)"></span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 pt-2.5 border-t border-border-subtle flex items-center justify-between">
                            <span class="text-xs text-text-tertiary truncate max-w-[150px]" x-text="item.category"></span>
                            <button 
                                type="button" 
                                @click="addToCart(item)" 
                                :disabled="item.type === 'product' && item.stock <= 0"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[40px] rounded-md text-xs font-semibold transition-colors duration-fast cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed touch-manipulation"
                                :class="isInCart(item.id) ? 'bg-brand-primary text-text-inverse' : 'bg-surface-muted text-text-primary hover:bg-border-subtle border border-border-default'"
                            >
                                <x-ui.icon name="plus" size="xs" />
                                <span x-text="isInCart(item.id) ? 'Tambah Lagi' : 'Pilih'"></span>
                            </button>
                        </div>
                    </div>
                </template>

                {{-- Empty State Pencarian Katalog --}}
                <div x-show="filteredCatalog.length === 0" class="col-span-1 sm:col-span-2 py-12 text-center text-xs text-text-secondary bg-surface-raised rounded-lg border border-dashed border-border-default space-y-1">
                    <p class="font-semibold text-text-primary">Tidak ada item yang cocok</p>
                    <p>Coba kata kunci lain atau pilih tab filter yang berbeda.</p>
                </div>
            </div>
        </div>

        {{-- ==================== KOLOM KANAN: KERANJANG KASIR STICKY (40% / 5 Kolom) ==================== --}}
        <div 
            class="lg:col-span-5 bg-surface-raised rounded-lg border border-border-default p-4 sm:p-5 space-y-4 lg:sticky lg:top-6"
            :class="activeMobileTab === 'cart' ? 'block' : 'hidden lg:block'"
        >
            {{-- Header Bagian Pelanggan (Member vs Tamu) --}}
            <div class="space-y-3 border-b border-border-default pb-3.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-text-secondary">Identitas Pelanggan</h3>
                    <div class="inline-flex rounded-md bg-surface-muted p-0.5 border border-border-default">
                        <button 
                            type="button" 
                            @click="setCustomerType('member')" 
                            class="px-3 py-1 rounded-sm text-xs font-semibold transition-colors duration-fast cursor-pointer min-h-[36px] touch-manipulation flex items-center justify-center"
                            :class="customerType === 'member' ? 'bg-brand-primary text-text-inverse' : 'text-text-secondary hover:text-text-primary'"
                        >
                            Member
                        </button>
                        <button 
                            type="button" 
                            @click="setCustomerType('guest')" 
                            class="px-3 py-1 rounded-sm text-xs font-semibold transition-colors duration-fast cursor-pointer min-h-[36px] touch-manipulation flex items-center justify-center"
                            :class="customerType === 'guest' ? 'bg-brand-primary text-text-inverse' : 'text-text-secondary hover:text-text-primary'"
                        >
                            Tamu (Walk-in)
                        </button>
                    </div>
                </div>

                {{-- Mode Pasien Member (Searchable Combobox & Kartu Member) --}}
                <div x-show="customerType === 'member'" class="space-y-2">
                    {{-- Input tersembunyi untuk menjaga kompatibilitas ID elemen form --}}
                    <input type="hidden" id="pos-member-select" :value="selectedUserId">

                    {{-- 1. Mode Pencarian (Aktif bila belum ada member terpilih) --}}
                    <div x-show="!selectedMember" class="relative" @click.outside="isMemberDropdownOpen = false">
                        <div class="flex items-center justify-between mb-1">
                            <label for="pos-member-search-input" class="block text-xs font-semibold text-text-primary">
                                Cari Data Member
                            </label>
                            <span class="text-xs text-text-tertiary" x-text="members.length + ' member terdaftar'"></span>
                        </div>

                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-text-secondary">
                                <x-ui.icon name="search" size="xs" />
                            </div>
                            <input 
                                id="pos-member-search-input"
                                type="text"
                                x-model="memberSearchQuery"
                                @focus="isMemberDropdownOpen = true"
                                @click="isMemberDropdownOpen = true"
                                @keydown="handleMemberSearchKeydown($event)"
                                placeholder="Ketik nama, no HP (08xx), atau ID member..."
                                :class="customerType === 'member' && !selectedUserId && errorMessage.toLowerCase().includes('member') ? 'border-danger ring-1 ring-danger/30 bg-danger-subtle/10' : 'border-border-control bg-surface'"
                                class="w-full pl-9 pr-8 py-2 rounded-md border text-base sm:text-xs font-medium text-text-primary focus:ring-1 focus:ring-brand-primary focus:border-brand-primary min-h-[40px] placeholder:text-text-muted transition-colors"
                                autocomplete="off"
                            />
                            <button 
                                type="button" 
                                x-show="memberSearchQuery" 
                                @click="memberSearchQuery = ''; isMemberDropdownOpen = true"
                                class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-text-muted hover:text-text-primary cursor-pointer"
                                title="Hapus ketikan"
                            >
                                <x-ui.icon name="x" size="xs" />
                            </button>
                        </div>

                        {{-- Panel Dropdown Hasil Pencarian --}}
                        <div 
                            x-show="isMemberDropdownOpen" 
                            x-cloak
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-1"
                            class="absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto rounded-lg border border-border-default bg-surface-raised shadow-overlay divide-y divide-border-subtle"
                        >
                            {{-- Info bar kecil di header dropdown --}}
                            <div class="px-3 py-1.5 bg-surface-muted/70 text-xs font-medium text-text-secondary flex items-center justify-between sticky top-0 z-10 border-b border-border-subtle">
                                <span x-text="filteredMembers.length + ' member ditemukan'"></span>
                                <span class="text-text-tertiary">Klik atau Enter untuk pilih</span>
                            </div>

                            {{-- Daftar Item Member --}}
                            <template x-for="m in filteredMembers" :key="m.id">
                                <button
                                    type="button"
                                    @click="selectMember(m)"
                                    class="w-full text-left px-3 py-2.5 hover:bg-surface-muted transition-colors flex items-center justify-between gap-2.5 cursor-pointer group"
                                >
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <strong class="text-xs font-bold text-text-primary group-hover:text-brand-primary transition-colors truncate" x-text="m.name"></strong>
                                            <x-ui.badge variant="accent" size="sm">
                                                <span x-text="m.tier"></span>
                                            </x-ui.badge>
                                        </div>
                                        <div class="flex items-center gap-2 text-xs text-text-secondary mt-0.5">
                                            <span class="font-mono text-text-primary" x-text="m.phone"></span>
                                            <span>&bull;</span>
                                            <span class="font-mono text-text-tertiary" x-text="m.member_id"></span>
                                        </div>
                                    </div>

                                    <div class="text-right shrink-0">
                                        <span class="text-xs text-text-tertiary block leading-none">Saldo</span>
                                        <span class="text-xs font-bold font-mono text-brand-primary tabular-nums" x-text="m.available_points.toLocaleString('id-ID') + ' pts'"></span>
                                    </div>
                                </button>
                            </template>

                            {{-- State Jika Tidak Ada Hasil Pencarian --}}
                            <template x-if="filteredMembers.length === 0">
                                <div class="p-3.5 text-center space-y-2">
                                    <p class="text-xs text-text-secondary">
                                        Member tidak ditemukan untuk kata kunci "<strong class="text-text-primary" x-text="memberSearchQuery"></strong>"
                                    </p>
                                    <button 
                                        type="button" 
                                        @click="setCustomerType('guest'); guestName = memberSearchQuery"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-xs font-semibold bg-surface-muted hover:bg-surface-raised border border-border-default text-brand-primary cursor-pointer transition-colors"
                                    >
                                        <span>Lanjut sebagai Tamu (Walk-in) &rarr;</span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- 2. Kartu Profil Member Terpilih (Elegan & Lengkap) --}}
                    <template x-if="selectedMember">
                        <div class="rounded-lg border border-brand-primary/30 bg-surface-raised p-3 shadow-none space-y-2 transition-all">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-full bg-brand-primary/10 text-brand-primary flex items-center justify-center font-bold text-xs shrink-0">
                                        <span x-text="selectedMember.name.substring(0, 2).toUpperCase()"></span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <h4 class="text-xs font-bold text-text-primary truncate" x-text="selectedMember.name"></h4>
                                            <x-ui.badge variant="accent" size="sm">
                                                <span x-text="selectedMember.tier"></span>
                                            </x-ui.badge>
                                        </div>
                                        <p class="text-xs text-text-secondary mt-0.5 font-mono">
                                            <span x-text="selectedMember.phone"></span> &bull; <span class="text-text-tertiary" x-text="selectedMember.member_id"></span>
                                        </p>
                                    </div>
                                </div>

                                {{-- Tombol Ganti Member --}}
                                <button 
                                    type="button" 
                                    @click="clearSelectedMember()"
                                    class="px-2 py-1 rounded-sm text-xs font-semibold text-text-secondary hover:text-danger hover:bg-danger-subtle border border-border-control transition-colors cursor-pointer shrink-0 flex items-center gap-1"
                                    title="Pilih atau cari member lain"
                                >
                                    <x-ui.icon name="edit" size="xs" />
                                    <span>Ganti</span>
                                </button>
                            </div>

                            {{-- Saldo Poin & Estimasi Nilai Tukar --}}
                            <div class="pt-2 border-t border-border-subtle flex items-center justify-between text-xs">
                                <span class="text-text-secondary text-xs">Saldo Poin Loyalitas</span>
                                <div class="text-right">
                                    <strong class="font-mono font-bold text-brand-primary text-xs" x-text="selectedMember.available_points.toLocaleString('id-ID') + ' Poin'"></strong>
                                    <template x-if="selectedMember.available_points > 0 && pointRedemption && pointRedemption.enabled">
                                        <span class="text-xs text-text-tertiary block leading-none mt-0.5" x-text="'≈ Rp ' + (selectedMember.available_points * (Number(pointRedemption.exchange_rate) || 1000)).toLocaleString('id-ID')"></span>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Mode Tamu / Non-Member Walk-in --}}
                <div x-show="customerType === 'guest'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div class="sm:col-span-2">
                        <label for="pos-guest-name" class="block text-xs font-semibold text-text-primary">Nama Tamu <span class="text-danger">*</span></label>
                        <input 
                            id="pos-guest-name"
                            type="text" 
                            x-model="guestName" 
                            @input="if (guestName.trim() && errorMessage.toLowerCase().includes('nama tamu')) errorMessage = ''"
                            placeholder="Nama lengkap tamu..." 
                            :class="customerType === 'guest' && !guestName.trim() && errorMessage.toLowerCase().includes('nama tamu') ? 'border-danger ring-1 ring-danger/30 bg-danger-subtle/10' : 'border-border-control bg-surface'"
                            class="w-full mt-1 px-3 py-2 rounded-md border text-base sm:text-xs text-text-primary focus:ring-1 focus:ring-brand-primary min-h-[40px] transition-colors"
                        />
                    </div>
                    <div>
                        <label for="pos-guest-phone" class="block text-xs font-semibold text-text-primary">Nomor WhatsApp</label>
                        <input 
                            id="pos-guest-phone"
                            type="text" 
                            x-model="guestPhone" 
                            placeholder="08xxxxxxxxxx" 
                            class="w-full mt-1 px-3 py-2 rounded-md border border-border-control text-base sm:text-xs text-text-primary focus:ring-1 focus:ring-brand-primary bg-surface min-h-[40px]"
                        />
                    </div>
                    <div>
                        <label for="pos-guest-email" class="block text-xs font-semibold text-text-primary">Email (Opsional)</label>
                        <input 
                            id="pos-guest-email"
                            type="email" 
                            x-model="guestEmail" 
                            placeholder="email@tamu.com" 
                            class="w-full mt-1 px-3 py-2 rounded-md border border-border-control text-base sm:text-xs text-text-primary focus:ring-1 focus:ring-brand-primary bg-surface min-h-[40px]"
                        />
                    </div>
                </div>
            </div>

            {{-- Daftar Baris Item Keranjang (Padat Bergaris F7) --}}
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-text-secondary">
                        Daftar Item (<span x-text="cart.length"></span>)
                    </h3>
                </div>

                <div class="divide-y divide-border-subtle max-h-56 overflow-y-auto pr-1 [scrollbar-color:#cbd5e1_transparent] [scrollbar-width:thin] border border-border-default rounded-md bg-surface">
                    <template x-for="(line, idx) in cart" :key="line.item_id">
                        <div class="p-2.5 flex flex-col gap-1.5 hover:bg-surface-muted/20 transition-colors">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span 
                                            class="inline-flex items-center font-medium rounded-sm border px-1.5 py-0.5 text-xs gap-1 uppercase"
                                            :class="line.type === 'treatment' ? 'bg-selection text-brand-primary border-info-solid/30' : 'bg-warning-subtle text-warning border-warning/30'"
                                            x-text="line.type"
                                        ></span>
                                        <h5 class="text-xs font-semibold text-text-primary truncate" x-text="line.name"></h5>
                                    </div>
                                    <span class="text-xs text-text-secondary font-sans tabular-nums" x-text="formatRupiah(line.price)"></span>
                                </div>
                                <button 
                                    type="button" 
                                    @click="removeFromCart(idx)" 
                                    class="text-text-tertiary hover:text-danger transition-colors p-1 cursor-pointer min-w-[36px] min-h-[36px] flex items-center justify-center" 
                                    title="Hapus item dari keranjang"
                                    aria-label="Hapus item"
                                >
                                    <x-ui.icon name="trash" size="xs" />
                                </button>
                            </div>

                            <div class="flex items-center justify-between pt-1 border-t border-border-subtle gap-2">
                                <span class="text-xs text-text-tertiary" x-text="line.type === 'treatment' ? (line.duration_minutes ? line.duration_minutes + ' mnt' : 'Sesi Tindakan') : 'Produk'"></span>

                                {{-- Stepper Qty & Subtotal Baris --}}
                                <div class="flex items-center gap-2">
                                    <div class="flex items-center rounded-md border border-border-control bg-surface-raised">
                                        <button 
                                            type="button" 
                                            @click="decreaseQty(idx)" 
                                            class="min-w-[36px] min-h-[36px] flex items-center justify-center text-sm font-bold text-text-secondary hover:text-text-primary cursor-pointer transition-colors touch-manipulation" 
                                            aria-label="Kurangi jumlah"
                                        >&minus;</button>
                                        <span class="min-w-7 px-1 text-center text-xs font-bold font-sans tabular-nums text-text-primary" x-text="line.quantity"></span>
                                        <button 
                                            type="button" 
                                            @click="increaseQty(idx)" 
                                            class="min-w-[36px] min-h-[36px] flex items-center justify-center text-sm font-bold text-text-secondary hover:text-text-primary cursor-pointer transition-colors touch-manipulation" 
                                            aria-label="Tambah jumlah"
                                        >+</button>
                                    </div>
                                    <strong class="text-xs font-bold font-sans tabular-nums text-text-primary" x-text="formatRupiah(line.price * line.quantity)"></strong>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Empty State Keranjang (C-02 Spec) --}}
                    <div x-show="cart.length === 0" class="py-8 text-center text-xs text-text-secondary p-4 space-y-1">
                        <p class="font-semibold text-text-primary">Keranjang kosong</p>
                        <p class="text-text-tertiary">Cari treatment atau produk di sebelah kiri.</p>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Perhitungan & Blok Poin --}}
            <div class="border-t border-border-default pt-3.5 space-y-2.5 text-xs">
                <div class="flex justify-between text-text-secondary">
                    <span>Subtotal</span>
                    <strong class="font-bold font-sans tabular-nums text-text-primary" x-text="formatRupiah(subtotal)"></strong>
                </div>

                {{-- Blok Penggunaan Poin Diskon (Member Only) --}}
                <template x-if="canRedeemPoints">
                    <div class="p-2.5 rounded-md bg-warning-subtle border border-warning/30 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-warning flex items-center gap-1.5 text-xs">
                                <x-ui.icon name="award" size="xs" />
                                Tukarkan Poin Belanja
                            </span>
                            <input 
                                type="checkbox" 
                                x-model="usePoints" 
                                class="rounded-sm border-border-control text-brand-primary focus:ring-brand-primary h-5 w-5 cursor-pointer"
                            />
                        </div>

                        <div x-show="usePoints" class="pt-1.5 border-t border-warning/20 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-1">
                                <input 
                                    type="number" 
                                    x-model.number="pointsToUse" 
                                    @input="onPointsInput()" 
                                    :max="maxUsablePoints" 
                                    min="0"
                                    class="w-24 px-2 py-1.5 rounded-md border border-border-control text-base sm:text-xs font-bold font-sans tabular-nums text-text-primary bg-surface min-h-[36px]"
                                />
                                <span class="text-xs text-text-secondary">Maks <strong x-text="maxUsablePoints + ' Poin'"></strong></span>
                            </div>
                            <button 
                                type="button" 
                                @click="pointsToUse = maxUsablePoints" 
                                class="min-h-[36px] px-3 py-1 rounded-md bg-surface-raised border border-border-default text-text-primary text-xs font-semibold hover:bg-surface-muted transition-colors cursor-pointer touch-manipulation"
                            >
                                Maksimal
                            </button>
                        </div>

                        <div x-show="usePoints && pointDiscountAmount > 0" class="flex justify-between text-success font-semibold text-xs pt-0.5">
                            <span>Potongan Tukar Poin:</span>
                            <span class="font-sans tabular-nums" x-text="'-' + formatRupiah(pointDiscountAmount)"></span>
                        </div>
                    </div>
                </template>

                {{-- Umpan Balik Poin yang Didapatkan --}}
                <template x-if="customerType === 'member' && loyaltyPolicy?.enabled">
                    <div class="flex justify-between items-center bg-selection px-2.5 py-1.5 rounded-md text-brand-primary border border-info-solid/30">
                        <span class="flex items-center gap-1 font-medium text-xs">
                            <x-ui.icon name="sparkles" size="xs" />
                            Poin Reward Diperoleh:
                        </span>
                        <strong class="font-bold font-sans tabular-nums text-xs" x-text="pointsEarned > 0 ? '+' + pointsEarned + ' Poin' : '0 Poin'"></strong>
                    </div>
                </template>

                {{-- Total Pembayaran Bersih (Besar, Tabular, Tanpa Animasi Angka) --}}
                <div class="flex justify-between items-baseline pt-2 border-t-2 border-border-default text-sm">
                    <span class="font-bold text-text-primary">Total Pembayaran</span>
                    <strong class="text-2xl font-bold font-sans tabular-nums text-text-primary" x-text="formatRupiah(netPayable)"></strong>
                </div>
            </div>

            {{-- Pemilihan Metode Pembayaran (Tunai, Transfer Bank, QRIS, Kartu) --}}
            <div class="space-y-1.5 pt-2 border-t border-border-default">
                <label class="block text-xs font-semibold text-text-primary">Metode Pembayaran</label>
                <div class="grid grid-cols-2 gap-1.5">
                    <template x-for="pm in paymentMethodsList" :key="pm.value">
                        <button 
                            type="button" 
                            @click="paymentMethod = pm.value" 
                            class="min-h-[44px] px-3 py-2 rounded-md text-xs font-medium border transition-colors duration-fast text-center cursor-pointer flex items-center justify-center gap-1.5 touch-manipulation"
                            :class="paymentMethod === pm.value ? 'bg-brand-primary text-text-inverse border-brand-primary font-semibold' : 'bg-surface-raised text-text-primary border-border-control hover:bg-surface-muted'"
                        >
                            <span x-text="pm.label"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Panel Referensi & Kalkulator Pembayaran (Opsional, Adaptif Sesuai Metode) --}}
            <div class="p-2.5 rounded-md bg-surface-muted/60 border border-border-subtle space-y-2 text-xs">
                {{-- Mode Tunai / Cash: Kalkulator Kembalian Kasir Cepat --}}
                <div x-show="paymentMethod === 'Cash'" class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-medium text-text-secondary">Uang Tunai Diterima</label>
                        <span class="text-xs text-text-tertiary">Opsional</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <div class="relative flex-1">
                            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-text-tertiary font-mono">Rp</span>
                            <input 
                                type="text" 
                                inputmode="numeric"
                                x-money="cashTendered" 
                                placeholder="0" 
                                class="w-full pl-8 pr-2 py-1.5 rounded-md border border-border-control text-xs font-mono font-bold tabular-nums text-text-primary bg-surface focus:border-brand-primary focus:ring-1 focus:ring-brand-primary min-h-[36px]"
                            />
                        </div>
                        <button 
                            type="button" 
                            @click="cashTendered = netPayable" 
                            class="min-h-[36px] px-2.5 py-1.5 rounded-md bg-surface-raised border border-border-default text-xs font-semibold text-text-primary hover:bg-surface-muted transition-colors cursor-pointer touch-manipulation"
                        >
                            Uang Pas
                        </button>
                    </div>

                    {{-- Chips Nominal Cepat --}}
                    <div class="flex items-center gap-1 flex-wrap pt-0.5">
                        <template x-for="chip in quickCashChips" :key="chip">
                            <button 
                                type="button" 
                                @click="cashTendered = chip" 
                                class="px-2 py-1 rounded text-xs font-mono tabular-nums border border-border-subtle bg-surface hover:bg-surface-muted text-text-secondary transition-colors cursor-pointer touch-manipulation"
                                x-text="formatRupiah(chip)"
                            ></button>
                        </template>
                    </div>

                    {{-- Umpan Balik Kembalian --}}
                    <template x-if="cashTendered > 0">
                        <div class="pt-1.5 border-t border-border-subtle flex items-center justify-between text-xs">
                            <span :class="cashTendered >= netPayable ? 'text-text-secondary' : 'text-danger font-medium'" x-text="cashTendered >= netPayable ? 'Kembalian:' : 'Kurang:'"></span>
                            <strong 
                                class="font-mono tabular-nums font-bold" 
                                :class="cashTendered >= netPayable ? 'text-success text-sm' : 'text-danger'"
                                x-text="cashTendered >= netPayable ? formatRupiah(cashTendered - netPayable) : formatRupiah(netPayable - cashTendered)"
                            ></strong>
                        </div>
                    </template>
                </div>

                {{-- Mode Transfer Bank --}}
                <div x-show="paymentMethod === 'Transfer'" x-cloak class="space-y-2">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-medium text-text-secondary">No. Referensi Transfer</label>
                            <span class="text-xs text-text-tertiary">Opsional</span>
                        </div>
                        <input 
                            type="text" 
                            x-model="paymentReference" 
                            placeholder="Contoh: TRF-8291048201 / Bukti Transfer"
                            class="w-full px-2.5 py-1.5 rounded-md border border-border-control text-xs font-mono tabular-nums text-text-primary bg-surface focus:border-brand-primary focus:ring-1 focus:ring-brand-primary min-h-[36px]"
                        />
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-medium text-text-secondary">Bank Tujuan &amp; Pengirim</label>
                            <span class="text-xs text-text-tertiary">Opsional</span>
                        </div>
                        <input 
                            type="text" 
                            x-model="paymentNotes" 
                            placeholder="Contoh: BCA Klinik / an. Budi Santoso"
                            class="w-full px-2.5 py-1.5 rounded-md border border-border-control text-xs text-text-primary bg-surface focus:border-brand-primary focus:ring-1 focus:ring-brand-primary min-h-[36px]"
                        />
                    </div>
                </div>

                {{-- Mode QRIS --}}
                <div x-show="paymentMethod === 'QRIS'" x-cloak class="space-y-2">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-medium text-text-secondary">No. RRN / ID Transaksi QRIS</label>
                            <span class="text-xs text-text-tertiary">Opsional</span>
                        </div>
                        <input 
                            type="text" 
                            x-model="paymentReference" 
                            placeholder="Contoh: 12 digit RRN / ID transaksi"
                            class="w-full px-2.5 py-1.5 rounded-md border border-border-control text-xs font-mono tabular-nums text-text-primary bg-surface focus:border-brand-primary focus:ring-1 focus:ring-brand-primary min-h-[36px]"
                        />
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-medium text-text-secondary">Aplikasi / E-Wallet</label>
                            <span class="text-xs text-text-tertiary">Opsional</span>
                        </div>
                        <input 
                            type="text" 
                            x-model="paymentNotes" 
                            placeholder="Contoh: BCA Mobile / GoPay / ShopeePay"
                            class="w-full px-2.5 py-1.5 rounded-md border border-border-control text-xs text-text-primary bg-surface focus:border-brand-primary focus:ring-1 focus:ring-brand-primary min-h-[36px]"
                        />
                    </div>
                </div>

                {{-- Mode Kartu (Debit / Kredit) --}}
                <div x-show="paymentMethod === 'Debit Card' || paymentMethod === 'Credit Card'" x-cloak class="space-y-2">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-medium text-text-secondary">Approval Code / Trace No EDC</label>
                            <span class="text-xs text-text-tertiary">Opsional</span>
                        </div>
                        <input 
                            type="text" 
                            x-model="paymentReference" 
                            placeholder="Contoh: 123456 (6 digit struk EDC)"
                            class="w-full px-2.5 py-1.5 rounded-md border border-border-control text-xs font-mono tabular-nums text-text-primary bg-surface focus:border-brand-primary focus:ring-1 focus:ring-brand-primary min-h-[36px]"
                        />
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-medium text-text-secondary">Mesin EDC &amp; 4 Digit Kartu</label>
                            <span class="text-xs text-text-tertiary">Opsional</span>
                        </div>
                        <input 
                            type="text" 
                            x-model="paymentNotes" 
                            placeholder="Contoh: EDC BCA - Kartu Mandiri **** 8821"
                            class="w-full px-2.5 py-1.5 rounded-md border border-border-control text-xs text-text-primary bg-surface focus:border-brand-primary focus:ring-1 focus:ring-brand-primary min-h-[36px]"
                        />
                    </div>
                </div>
            </div>

            {{-- Notifikasi Validasi / Error Transaksi tepat di dekat tombol Bayar (terlihat saat layar penuh / di-scroll) --}}
            <div 
                id="pos-submit-error-alert"
                x-show="errorMessage" 
                x-cloak 
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                role="alert"
                aria-live="assertive"
                class="p-3 rounded-md bg-danger-subtle border border-danger/30 text-xs font-medium text-danger flex items-start justify-between gap-2.5"
            >
                <div class="flex items-start gap-2 min-w-0 flex-1">
                    <x-ui.icon name="alert-circle" size="sm" class="shrink-0 text-danger mt-0.5" />
                    <div class="space-y-1.5 min-w-0 flex-1">
                        <p class="leading-snug font-semibold" x-text="errorMessage"></p>
                        <template x-if="(customerType === 'member' && !selectedUserId && errorMessage.toLowerCase().includes('member')) || (customerType === 'guest' && !guestName.trim() && errorMessage.toLowerCase().includes('nama tamu'))">
                            <button
                                type="button"
                                @click="focusCustomerInput()"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-sm text-xs font-semibold bg-surface border border-danger/30 text-danger hover:bg-danger hover:text-white transition-colors cursor-pointer touch-manipulation"
                            >
                                <span x-text="customerType === 'member' ? 'Pilih Member di Atas' : 'Isi Nama Tamu di Atas'"></span>
                                <span aria-hidden="true">&uarr;</span>
                            </button>
                        </template>
                    </div>
                </div>
                <button 
                    type="button" 
                    @click="errorMessage = ''" 
                    class="text-danger/70 hover:text-danger text-base leading-none cursor-pointer p-1 min-w-[32px] min-h-[32px] flex items-center justify-center shrink-0" 
                    aria-label="Tutup pesan error"
                >&times;</button>
            </div>

            {{-- Tombol Aksi Submit Transaksi & Cegah Klik Ganda --}}
            <button 
                type="button" 
                @click="submitOrder()" 
                :disabled="cart.length === 0 || isSubmitting || Boolean(preselectedBlockedReason)"
                class="w-full min-h-[48px] py-3.5 rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse font-bold text-sm transition-colors duration-fast disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary focus-visible:ring-offset-2 touch-manipulation"
            >
                <x-ui.icon name="check" size="xs" x-show="!isSubmitting" />
                <svg x-show="isSubmitting" x-cloak class="w-4 h-4 animate-spin text-text-inverse" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span x-text="isSubmitting ? 'Memproses Transaksi...' : 'Bayar & Cetak Struk'"></span>
            </button>
        </div>
    </div>

    {{-- Peringatan Khusus Layar Mobile saat di Tab Katalog (misal: batas stok saat klik + Pilih) --}}
    <div 
        x-show="activeMobileTab === 'catalog' && errorMessage" 
        x-cloak
        role="alert"
        class="lg:hidden fixed bottom-[max(5.5rem,calc(env(safe-area-inset-bottom,0px)+5.25rem))] inset-x-4 z-40 p-3 rounded-lg bg-danger-subtle border border-danger/40 text-xs font-semibold text-danger shadow-overlay flex items-center justify-between gap-2.5"
    >
        <div class="flex items-center gap-2 min-w-0">
            <x-ui.icon name="alert-circle" size="sm" class="shrink-0 text-danger" />
            <span class="leading-snug" x-text="errorMessage"></span>
        </div>
        <button 
            type="button" 
            @click="errorMessage = ''" 
            class="text-danger/70 hover:text-danger text-base leading-none cursor-pointer p-1 min-w-[32px] min-h-[32px] flex items-center justify-center shrink-0" 
            aria-label="Tutup pesan error"
        >&times;</button>
    </div>

    {{-- Floating Sticky Cart Bar on Tablet / Mobile (<lg) when in Catalog View (Solid Semantics, Bebas AI-Slop) --}}
    <div 
        x-show="activeMobileTab === 'catalog' && cart.length > 0"
        x-cloak
        x-transition:enter="transition ease-out duration-fast"
        x-transition:enter-start="translate-y-4 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-fast"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-4 opacity-0"
        class="lg:hidden fixed bottom-[max(1rem,env(safe-area-inset-bottom,0px))] inset-x-4 z-40 bg-brand-primary text-text-inverse p-3.5 rounded-lg shadow-overlay flex items-center justify-between border border-brand-primary"
    >
        <div class="flex items-center gap-3">
            <span class="w-7 h-7 rounded-full bg-accent text-brand-primary font-bold text-xs flex items-center justify-center font-sans tabular-nums" x-text="cart.length"></span>
            <div>
                <span class="text-xs text-text-inverse/80 block">Total Sementara:</span>
                <strong class="text-sm font-bold font-sans tabular-nums text-text-inverse" x-text="formatRupiah(subtotal)"></strong>
            </div>
        </div>
        <button 
            type="button" 
            @click="activeMobileTab = 'cart'" 
            class="min-h-[44px] px-4 py-2 rounded-md bg-accent text-brand-primary font-bold text-xs hover:bg-surface-raised transition-colors cursor-pointer flex items-center gap-1.5 touch-manipulation"
        >
            <span>Buka Keranjang</span>
            <x-ui.icon name="arrow-right" size="xs" />
        </button>
    </div>
</div>

<script>
function adminPosTerminal(config) {
    return {
        catalog: config.catalog || [],
        members: config.members || [],
        pointRedemption: config.pointRedemption || { enabled: false, exchange_rate: 1000 },
        loyaltyPolicy: config.loyaltyPolicy || { enabled: true, method: 'net_spend', threshold: 10000, points_per_threshold: 1, points_per_ten_thousand: 1 },
        preselectedApt: config.preselectedApt || null,
        preselectedBlockedReason: config.preselectedBlockedReason || null,
        preselectedWarnings: config.preselectedWarnings || [],

        searchQuery: '',
        filterType: (['treatment', 'product'].includes(config.initialFilterType)) ? config.initialFilterType : 'all',
        customerType: 'member',
        selectedUserId: '',
        memberSearchQuery: '',
        isMemberDropdownOpen: false,
        guestName: '',
        guestPhone: '',
        guestEmail: '',
        bookingId: null,

        cart: [],
        usePoints: false,
        pointsToUse: 0,
        paymentMethod: 'Cash',
        paymentReference: '',
        paymentNotes: '',
        cashTendered: '',
        paymentMethodsList: [
            { label: 'Tunai', value: 'Cash' },
            { label: 'Transfer Bank', value: 'Transfer' },
            { label: 'QRIS', value: 'QRIS' },
            { label: 'Kartu', value: 'Debit Card' }
        ],
        get quickCashChips() {
            const due = Number(this.netPayable) || 0;
            if (due <= 0) return [50000, 100000];
            const chips = [];
            const presets = [50000, 100000, 200000, 500000];
            presets.forEach(p => {
                const rounded = Math.ceil(due / p) * p;
                if (rounded >= due && !chips.includes(rounded)) {
                    chips.push(rounded);
                }
            });
            presets.forEach(p => {
                if (p > due && !chips.includes(p) && chips.length < 4) {
                    chips.push(p);
                }
            });
            chips.sort((a, b) => a - b);
            return chips.slice(0, 4);
        },
        isSubmitting: false,
        errorMessage: '',
        activeMobileTab: 'catalog',

        init() {
            // Preselect booking booking jika diakses dari detail booking
            if (this.preselectedApt) {
                this.bookingId = this.preselectedApt.id;
                if (this.preselectedApt.user_id) {
                    this.customerType = 'member';
                    this.selectedUserId = this.preselectedApt.user_id;
                } else {
                    this.customerType = 'guest';
                    this.guestName = this.preselectedApt.guest_name || 'Tamu Pasien';
                    this.guestPhone = this.preselectedApt.guest_phone || '';
                    this.guestEmail = this.preselectedApt.guest_email || '';
                }

                // Tambahkan treatment & produk dari booking ke keranjang
                if (this.preselectedApt.items && this.preselectedApt.items.length > 0) {
                    this.preselectedApt.items.forEach(aptItem => {
                        const targetId = aptItem.item_id || aptItem.id;
                        const match = this.catalog.find(i => i.id == targetId);
                        if (match) {
                            const qty = Math.max(1, Number(aptItem.quantity) || 1);
                            for (let q = 0; q < qty; q++) {
                                this.addToCart(match);
                            }
                        }
                    });
                } else if (this.preselectedApt.treatment) {
                    const match = this.catalog.find(i => i.id == this.preselectedApt.treatment.id);
                    if (match) {
                        this.addToCart(match);
                    }
                }

                // Preload points_used dari booking jika pasien menggunakan poin saat booking
                const prePts = Number(this.preselectedApt.points_used || 0);
                if (!this.preselectedBlockedReason && prePts > 0 && this.customerType === 'member' && this.canRedeemPoints) {
                    this.usePoints = true;
                    this.pointsToUse = Math.min(prePts, this.maxUsablePoints);
                }
            }
        },

        handleGlobalKeydown(e) {
            // Pintasan keyboard: '/' untuk fokus ke kotak pencarian katalog
            if (e.key === '/' && document.activeElement?.tagName !== 'INPUT' && document.activeElement?.tagName !== 'TEXTAREA') {
                e.preventDefault();
                const searchEl = document.getElementById('pos-search-input');
                if (searchEl) searchEl.focus();
            }
            // Escape untuk menutup pesan error
            if (e.key === 'Escape') {
                this.errorMessage = '';
            }
        },

        get selectedMember() {
            if (!this.selectedUserId) return null;
            return this.members.find(m => m.id == this.selectedUserId) || null;
        },

        get filteredMembers() {
            const q = (this.memberSearchQuery || '').toLowerCase().trim();
            if (!q) {
                return this.members;
            }
            return this.members.filter(m => {
                const name = (m.name || '').toLowerCase();
                const phone = (m.phone || '').toLowerCase();
                const id = (m.member_id || '').toLowerCase();
                
                // Pencarian cepat kasir berfokus pada Nama, No WhatsApp/HP, dan ID Member (field yang tampak di kartu)
                const matchesIdentity = name.includes(q) || phone.includes(q) || id.includes(q);
                
                // Dukungan pencarian email hanya jika kasir secara sengaja mengetik tanda '@'
                const matchesEmail = q.includes('@') && m.email && m.email.toLowerCase().includes(q);
                
                return matchesIdentity || matchesEmail;
            });
        },

        selectMember(member) {
            if (!member) return;
            this.selectedUserId = member.id;
            this.memberSearchQuery = '';
            this.isMemberDropdownOpen = false;
            this.errorMessage = '';
            this.onMemberSelect();
        },

        focusCustomerInput() {
            this.activeMobileTab = 'cart';
            this.$nextTick(() => {
                const targetId = this.customerType === 'member' ? 'pos-member-search-input' : 'pos-guest-name';
                const el = document.getElementById(targetId);
                if (!el) return;
                if (typeof el.scrollIntoView === 'function') {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                el.focus();
                if (this.customerType === 'member') {
                    this.isMemberDropdownOpen = true;
                }
            });
        },

        clearSelectedMember() {
            this.selectedUserId = '';
            this.memberSearchQuery = '';
            this.isMemberDropdownOpen = true;
            this.onMemberSelect();
            this.$nextTick(() => {
                const input = document.getElementById('pos-member-search-input');
                if (input) input.focus();
            });
        },

        handleMemberSearchKeydown(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (this.filteredMembers.length > 0) {
                    this.selectMember(this.filteredMembers[0]);
                }
            } else if (e.key === 'Escape') {
                this.isMemberDropdownOpen = false;
            }
        },

        get filteredCatalog() {
            const q = this.searchQuery.toLowerCase().trim();
            return this.catalog.filter(item => {
                const matchesType = this.filterType === 'all' || item.type === this.filterType;
                const matchesSearch = !q || item.name.toLowerCase().includes(q) || (item.category && item.category.toLowerCase().includes(q));
                return matchesType && matchesSearch;
            });
        },

        isInCart(itemId) {
            return this.cart.some(c => c.item_id === itemId);
        },

        addToCart(item) {
            const existing = this.cart.find(c => c.item_id === item.id);
            if (existing) {
                if (item.type === 'product' && existing.quantity >= item.stock) {
                    this.errorMessage = `Stok maksimal produk ${item.name} adalah ${item.stock} pcs.`;
                    return;
                }
                existing.quantity++;
                this.errorMessage = '';
            } else {
                this.cart.push({
                    item_id: item.id,
                    name: item.name,
                    type: item.type,
                    price: Number(item.price),
                    duration_minutes: item.duration || null,
                    points_earned: Number(item.points_earned) || 0,
                    quantity: 1,
                    discount_amount: 0,
                    stock: item.stock
                });
                this.errorMessage = '';
            }
        },

        increaseQty(idx) {
            const line = this.cart[idx];
            if (line.type === 'product' && line.quantity >= line.stock) {
                this.errorMessage = `Stok maksimal untuk ${line.name} adalah ${line.stock} pcs.`;
                return;
            }
            line.quantity++;
            this.errorMessage = '';
        },

        decreaseQty(idx) {
            const line = this.cart[idx];
            this.errorMessage = '';
            if (line.quantity > 1) {
                line.quantity--;
            } else {
                this.removeFromCart(idx);
            }
        },

        removeFromCart(idx) {
            this.cart.splice(idx, 1);
            this.errorMessage = '';
        },

        confirmResetCart() {
            if (this.cart.length === 0) return;
            window.dispatchEvent(new CustomEvent('app-confirm', {
                detail: {
                    title: 'Kosongkan Keranjang Kasir?',
                    message: 'Seluruh item layanan dan produk yang ada di keranjang kasir saat ini akan dihapus.',
                    confirmText: 'Ya, Kosongkan',
                    cancelText: 'Batal',
                    variant: 'danger',
                    icon: 'trash',
                    onAccept: () => this.resetCart(),
                },
            }));
        },

        resetCart() {
            this.cart = [];
            this.pointsToUse = 0;
            this.usePoints = false;
            this.errorMessage = '';
        },

        setCustomerType(type) {
            this.customerType = type;
            this.errorMessage = '';
            if (type === 'guest') {
                this.selectedUserId = '';
                this.memberSearchQuery = '';
                this.isMemberDropdownOpen = false;
                this.usePoints = false;
                this.pointsToUse = 0;
            } else if (type === 'member') {
                this.$nextTick(() => {
                    const input = document.getElementById('pos-member-search-input');
                    if (input && !this.selectedUserId) input.focus();
                });
            }
        },

        onMemberSelect() {
            this.usePoints = false;
            this.pointsToUse = 0;
        },

        get subtotal() {
            return this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        },

        get canRedeemPoints() {
            return this.customerType === 'member' && 
                   this.selectedMember && 
                   this.selectedMember.available_points > 0 && 
                   Boolean(this.pointRedemption?.enabled);
        },

        get maxUsablePoints() {
            if (!this.canRedeemPoints) return 0;
            const rate = Number(this.pointRedemption.exchange_rate) || 1000;
            const maxPercent = Number(this.pointRedemption.max_discount_percent) || 100;
            const maxRupiah = (this.subtotal * maxPercent) / 100;
            const maxByPrice = Math.floor(maxRupiah / rate);
            return Math.max(0, Math.min(this.selectedMember.available_points, maxByPrice));
        },

        get pointDiscountAmount() {
            if (!this.usePoints || !this.canRedeemPoints) return 0;
            const rate = Number(this.pointRedemption.exchange_rate) || 1000;
            const pts = Math.min(Math.max(0, Number(this.pointsToUse) || 0), this.maxUsablePoints);
            return pts * rate;
        },

        get netPayable() {
            return Math.max(0, this.subtotal - this.pointDiscountAmount);
        },

        get pointsEarned() {
            if (this.customerType !== 'member' || !this.loyaltyPolicy?.enabled) return 0;
            if (this.loyaltyPolicy.method === 'net_spend') {
                const threshold = Math.max(1, Number(this.loyaltyPolicy.threshold) || 10000);
                const pts = Math.max(0, Number(this.loyaltyPolicy.points_per_threshold) || 0);
                return Math.floor(this.netPayable / threshold) * pts;
            }

            const fixedPoints = this.cart.reduce(
                (total, item) => total + Math.max(0, Number(item.points_earned) || 0) * item.quantity,
                0
            );

            return fixedPoints > 0
                ? fixedPoints
                : Math.floor(this.netPayable / 10000) * Math.max(1, Number(this.loyaltyPolicy.points_per_ten_thousand) || 1);
        },

        onPointsInput() {
            let val = parseInt(this.pointsToUse, 10);
            if (isNaN(val) || val < 0) val = 0;
            if (val > this.maxUsablePoints) val = this.maxUsablePoints;
            this.pointsToUse = val;
        },

        formatRupiah(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        },

        async submitOrder() {
            this.errorMessage = '';
            if (this.preselectedBlockedReason) {
                this.errorMessage = this.preselectedBlockedReason;
                return;
            }
            if (this.cart.length === 0) {
                this.errorMessage = 'Keranjang transaksi tidak boleh kosong.';
                return;
            }

            if (this.customerType === 'member' && !this.selectedUserId) {
                this.errorMessage = 'Silakan pilih member terdaftar terlebih dahulu.';
                return;
            }

            if (this.customerType === 'guest' && !this.guestName.trim()) {
                this.errorMessage = 'Nama tamu wajib diisi untuk transaksi non-member.';
                return;
            }

            this.isSubmitting = true;

            const payload = {
                customer_type: this.customerType,
                user_id: this.customerType === 'member' ? this.selectedUserId : null,
                customer_name: this.customerType === 'member' ? this.selectedMember?.name : this.guestName,
                customer_phone: this.customerType === 'member' ? this.selectedMember?.phone : this.guestPhone,
                customer_email: this.customerType === 'member' ? this.selectedMember?.email : this.guestEmail,
                booking_id: this.bookingId,
                source: this.bookingId ? 'booking' : 'walk_in',
                items: this.cart.map(c => ({
                    item_id: c.item_id,
                    quantity: c.quantity,
                    discount_amount: c.discount_amount || 0
                })),
                points_used: this.usePoints ? this.pointsToUse : 0,
                payment_method: this.paymentMethod,
                transaction_reference: this.paymentReference ? this.paymentReference.trim() : null,
                notes: this.paymentNotes ? this.paymentNotes.trim() : (this.paymentMethod === 'Cash' && this.cashTendered ? ('Uang Tunai: ' + this.formatRupiah(this.cashTendered) + (this.cashTendered > this.netPayable ? (' | Kembalian: ' + this.formatRupiah(this.cashTendered - this.netPayable)) : '')) : null)
            };

            try {
                const res = await fetch('{{ route('admin.pos.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    this.errorMessage = data.message || Object.values(data.errors || {})[0]?.[0] || 'Gagal memproses transaksi kasir.';
                    this.isSubmitting = false;
                    return;
                }

                // Redirect ke invoice struk kasir
                window.location.href = data.redirect_url;
            } catch (err) {
                this.errorMessage = 'Terjadi kesalahan sistem saat menghubungi server.';
                this.isSubmitting = false;
            }
        }
    };
}
</script>
@endsection
