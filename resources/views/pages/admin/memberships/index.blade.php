@extends('layouts.admin')

@section('title', 'Membership Program — D\'Aesthetic Clinic')

@section('content')
    <div 
        x-data="seamlessTable({ perPage: 15, defaultSort: 'newest' })"
        class="space-y-6"
    >
        <!-- Page Header -->
        <x-admin.page-header 
            title="Membership Program" 
            description="Manajemen keanggotaan loyalitas pasien, status tier otomatis, dan saldo poin member."
        >
            <x-slot name="actions">
                <div class="flex items-center gap-2 flex-wrap">
                    @if(auth()->user()?->isOwner())
                        <x-ui.button 
                            href="{{ route('admin.settings.loyalty') }}" 
                            variant="primary" 
                            size="sm"
                        >
                            <span>Aturan poin &amp; member (Owner)</span>
                        </x-ui.button>
                    @endif
                    <x-ui.button 
                        href="{{ route('admin.points') }}" 
                        variant="secondary" 
                        size="sm"
                    >
                        <svg class="w-3.5 h-3.5 mr-1 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Ledger poin</span>
                    </x-ui.button>
                </div>
            </x-slot>
        </x-admin.page-header>

        <!-- KPI Strip -->
        <div class="grid grid-cols-2 lg:grid-cols-4 bg-surface-raised border border-border-default rounded-lg overflow-hidden divide-y sm:divide-y-0 sm:divide-x divide-border-default">
            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Total member</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ count($adminCustomers) }}</span>
                    <span class="text-xs text-muted">pasien</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Akun terdaftar dalam program</span>
            </div>

            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Tier Bronze</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">
                        {{ $adminCustomers->where('tier', 'Bronze')->count() }}
                    </span>
                    <span class="text-xs text-muted">member</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Tier dasar loyalitas</span>
            </div>

            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Tier Silver</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">
                        {{ $adminCustomers->where('tier', 'Silver')->count() }}
                    </span>
                    <span class="text-xs text-muted">member</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Member berkembang</span>
            </div>

            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Tier Gold</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">
                        {{ $adminCustomers->where('tier', 'Gold')->count() }}
                    </span>
                    <span class="text-xs text-muted">member</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Tier tertinggi loyalitas</span>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-3.5 sm:p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
            <div class="flex flex-1 flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5">
                <div class="relative w-full sm:w-72">
                    <svg class="w-4 h-4 text-muted absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input 
                        type="search" 
                        x-model="searchQuery" 
                        placeholder="Cari nama member, telepon, Member ID..." 
                        class="w-full min-h-[40px] pl-9 pr-3 rounded-md border border-border bg-surface-raised text-text-primary placeholder:text-muted focus:border-foreground focus:ring-1 focus:ring-foreground focus:outline-none text-base sm:text-xs"
                    />
                </div>

                <select x-model="selectedTier" class="min-h-[40px] px-3 rounded-md border border-border bg-surface-raised text-text-primary text-base sm:text-xs focus:border-foreground focus:outline-none font-medium cursor-pointer">
                    <option value="">Semua tier</option>
                    <option value="Bronze">Tier Bronze</option>
                    <option value="Silver">Tier Silver</option>
                    <option value="Gold">Tier Gold</option>
                </select>

                {{-- Sort By --}}
                <div class="flex items-center gap-1.5">
                    <label class="text-xs font-semibold text-muted whitespace-nowrap text-xs">Urutkan:</label>
                    <select x-model="sortBy" class="min-h-[40px] px-3 rounded-md border border-border bg-surface-raised text-text-primary text-base sm:text-xs focus:border-foreground focus:outline-none font-medium cursor-pointer">
                        <option value="newest">Member terbaru</option>
                        <option value="oldest">Member terlama</option>
                        <option value="name_asc">Nama (A - Z)</option>
                        <option value="name_desc">Nama (Z - A)</option>
                        <option value="num_desc">Poin terbanyak</option>
                        <option value="num_asc">Poin paling sedikit</option>
                    </select>
                </div>
            </div>

            <span class="text-xs text-muted whitespace-nowrap self-start md:self-auto">
                Total: <strong class="text-text-primary font-semibold" x-text="totalItems">{{ count($adminCustomers) }}</strong> member
            </span>
        </div>

        <!-- Members Table -->
        <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse block md:table">
                    <thead class="hidden md:table-header-group">
                        <tr class="bg-surface-muted border-b border-border text-xs font-semibold text-muted">
                            <th scope="col" class="py-3 px-4">Member pasien</th>
                            <th scope="col" class="py-3 px-4">Member ID</th>
                            <th scope="col" class="py-3 px-4">Tier keanggotaan</th>
                            <th scope="col" class="py-3 px-4 text-right">Poin aktif</th>
                            <th scope="col" class="py-3 px-4 text-right">Lifetime poin</th>
                            <th scope="col" class="py-3 px-4">Masa aktif poin</th>
                            <th scope="col" class="py-3 px-4 text-center">Status</th>
                            <th scope="col" class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle text-text-primary block md:table-row-group">
                        @forelse($adminCustomers as $m)
                            <tr 
                                data-sort-name="{{ $m->name }}"
                                data-sort-num="{{ $m->availablePoints }}"
                                data-sort-status="{{ $m->status }}"
                                data-filter-tier="{{ $m->tier }}"
                                class="block md:table-row p-3.5 sm:p-4 md:p-0 hover:bg-surface-muted transition-colors border-b border-border md:border-b-0 space-y-1.5 md:space-y-0"
                            >
                                <td class="block md:table-cell py-1 md:py-3.5 px-0 md:px-4 font-semibold text-text-primary">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full bg-surface-muted border border-border text-text-primary flex items-center justify-center font-bold text-xs shrink-0">
                                            {{ substr($m->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <a href="{{ route('admin.customers.show', ['id' => $m->id, 'from' => 'memberships']) }}" class="font-semibold text-text-primary hover:underline text-sm md:text-xs">
                                                {{ $m->name }}
                                            </a>
                                            <span class="text-xs text-muted font-normal block">{{ $m->phone ?: '-' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 font-mono font-medium text-text-primary text-xs mr-3 md:mr-0">
                                    {{ $m->memberId ?: '-' }}
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-xs mr-3 md:mr-0">
                                    @if($m->tier === 'Gold')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-accent-subtle text-text-primary border border-border">
                                            Gold
                                        </span>
                                    @elseif($m->tier === 'Silver')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-surface-muted text-text-primary border border-border">
                                            Silver
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-surface-muted text-muted border border-border">
                                            {{ $m->tier }}
                                        </span>
                                    @endif
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-left md:text-right font-mono font-semibold tabular-nums text-text-primary text-xs mr-3 md:mr-0">
                                    {{ number_format($m->availablePoints) }} Poin
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-left md:text-right font-mono tabular-nums text-muted text-xs mr-3 md:mr-0">
                                    {{ number_format($m->lifetimePoints) }} Poin
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-xs mr-3 md:mr-0">
                                    <div class="space-y-0.5">
                                        <span class="font-medium text-text-primary block font-mono text-xs">{{ $m->pointsExpireAt }}</span>
                                        <span class="text-xs text-muted block">Rolling aktif</span>
                                    </div>
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-center whitespace-nowrap text-xs mr-3 md:mr-0">
                                    @if(strtolower($m->status) === 'active')
                                        <x-ui.badge variant="success" size="sm">Aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="neutral" size="sm">{{ $m->status }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="block md:table-cell py-1.5 md:py-3.5 px-0 md:px-4 text-left md:text-right whitespace-nowrap pt-2 md:pt-3.5 border-t border-border/40 md:border-t-0">
                                    <div class="inline-flex items-center gap-1.5 flex-wrap md:flex-nowrap">
                                        <x-ui.table-action 
                                            type="view" 
                                            :href="route('admin.customers.show', ['id' => $m->id, 'from' => 'memberships'])" 
                                            title="Detail Member" 
                                        />
                                        @if($m->phone)
                                            <x-ui.table-action 
                                                type="whatsapp" 
                                                :href="'https://wa.me/' . \App\Support\WhatsAppHelper::formatPhone((string)$m->phone)" 
                                                title="Chat WhatsApp" 
                                            />
                                        @endif
                                        @if(auth()->user()?->isOwner())
                                            <x-ui.table-action 
                                                type="toggle" 
                                                :action="route('admin.customers.toggle-status', $m->id)" 
                                                method="PATCH"
                                                :active="strtolower($m->status) === 'active'"
                                                :confirm="strtolower($m->status) === 'active' ? 'Nonaktifkan akun member ini? Riwayat treatment dan poin tetap tersimpan.' : 'Aktifkan kembali akun member ini?'"
                                                :confirmTitle="strtolower($m->status) === 'active' ? 'Nonaktifkan Member?' : 'Aktifkan Member?'"
                                                :confirmVariant="strtolower($m->status) === 'active' ? 'warning' : 'success'"
                                                :title="strtolower($m->status) === 'active' ? 'Nonaktifkan' : 'Aktifkan'"
                                            />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="block md:table-row">
                                <td colspan="8" class="block md:table-cell">
                                    <x-ui.empty-state 
                                        icon="sparkles" 
                                        title="Belum ada member" 
                                        description="Belum ada data member yang sesuai dengan kriteria pencarian." 
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Seamless Client-side Pagination --}}
            <x-admin.seamless-pagination />
        </div>
    </div>
@endsection
