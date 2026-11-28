@extends('layouts.admin')

@section('content')
    <div class="space-y-4">
        {{-- Page Header --}}
        <x-admin.page-header 
            title="Audit Log Aktivitas Sistem" 
            subtitle="Pantau aktivitas Owner dan Admin secara jelas: siapa yang melakukan, apa yang berubah, dan kapan aktivitas dilakukan."
        >
            <x-slot name="actions">
                <x-ui.badge variant="neutral" size="sm" icon="shield-check">
                    Akses Khusus Owner
                </x-ui.badge>
            </x-slot>
        </x-admin.page-header>

        {{-- Single Unified Panel: Filter Toolbar + Data Table + Server-Side Pagination --}}
        <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden shadow-none">
            {{-- Panel Header --}}
            <div class="px-4 sm:px-5 py-3.5 border-b border-border-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-surface-muted/30">
                <div>
                    <h2 class="text-sm font-sans font-semibold text-text-primary">Daftar Log Audit Operasional</h2>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Total <strong class="text-text-primary font-semibold">{{ $auditLogs->total() }}</strong> log aktivitas tercatat
                    </p>
                </div>
                <div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-sm text-xs font-medium bg-surface-muted text-text-secondary border border-border-default">
                        <span class="w-1.5 h-1.5 rounded-full bg-status-success inline-block"></span>
                        Pencatatan Aktif (Real-time)
                    </span>
                </div>
            </div>

            {{-- Unified Filter Toolbar (Server-Side GET Form) --}}
            <div class="p-3.5 sm:p-4 border-b border-border-default bg-surface-raised">
                <form method="GET" action="{{ route('admin.audit.logs') }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 flex-1">
                        {{-- Search Input (h-9 / 36px) --}}
                        <div class="relative w-full sm:w-64">
                            <svg class="w-4 h-4 text-text-muted absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            <input 
                                type="search" 
                                name="search"
                                value="{{ $search }}" 
                                placeholder="Cari aksi, aktor, modul..." 
                                aria-label="Cari aktivitas audit"
                                class="w-full pl-8 pr-3 py-1.5 h-9 min-h-[36px] rounded-md border border-border-control text-xs text-text-primary bg-surface-raised focus:outline-none focus:ring-1 focus:ring-brand-primary placeholder:text-text-muted"
                            />
                        </div>

                        {{-- Module Filter Dropdown (h-9 / 36px) --}}
                        <div class="w-full sm:w-auto">
                            <select 
                                name="module"
                                onchange="this.form.submit()"
                                aria-label="Filter kategori modul"
                                class="w-full sm:w-auto px-2.5 py-1.5 h-9 min-h-[36px] rounded-md border border-border-control text-xs text-text-primary bg-surface-raised focus:outline-none focus:ring-1 focus:ring-brand-primary font-medium cursor-pointer"
                            >
                                <option value="">Semua Kategori Modul</option>
                                @foreach($modules as $value => $label)
                                    <option value="{{ $value }}" @selected(request('module') === $value || ($module ?? '') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Sort Dropdown (h-9 / 36px) --}}
                        <div class="flex items-center gap-1.5 w-full sm:w-auto">
                            <span class="text-xs font-semibold text-text-secondary whitespace-nowrap">Urutkan:</span>
                            <select 
                                name="sort"
                                onchange="this.form.submit()"
                                aria-label="Urutkan log audit"
                                class="w-full sm:w-auto px-2.5 py-1.5 h-9 min-h-[36px] rounded-md border border-border-control text-xs text-text-primary bg-surface-raised focus:outline-none focus:ring-1 focus:ring-brand-primary font-medium cursor-pointer"
                            >
                                <option value="newest" @selected(($sort ?? 'newest') === 'newest')>Waktu (Terbaru)</option>
                                <option value="oldest" @selected(($sort ?? '') === 'oldest')>Waktu (Terlama)</option>
                                <option value="name_asc" @selected(($sort ?? '') === 'name_asc')>Aktor (A - Z)</option>
                                <option value="name_desc" @selected(($sort ?? '') === 'name_desc')>Aktor (Z - A)</option>
                                <option value="status_asc" @selected(($sort ?? '') === 'status_asc')>Modul (A - Z)</option>
                            </select>
                        </div>

                        {{-- Tombol Terapkan --}}
                        <button 
                            type="submit" 
                            class="inline-flex items-center justify-center gap-1 px-3 py-1.5 h-9 min-h-[36px] rounded-md bg-brand-primary hover:bg-brand-primary-hover text-white text-xs font-semibold transition-colors cursor-pointer"
                        >
                            Terapkan
                        </button>

                        {{-- Reset Button --}}
                        @if($search !== '' || ($module ?? '') !== '' || ($sort ?? 'newest') !== 'newest')
                            <a 
                                href="{{ route('admin.audit.logs') }}" 
                                class="inline-flex items-center justify-center gap-1 px-2.5 py-1.5 h-9 min-h-[36px] rounded-md text-xs font-semibold text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Reset</span>
                            </a>
                        @endif
                    </div>

                    {{-- Real Server Counter --}}
                    <div class="text-xs text-text-secondary self-start lg:self-center shrink-0 whitespace-nowrap">
                        Menampilkan <strong class="text-text-primary font-semibold">{{ $auditLogs->firstItem() ?? 0 }} - {{ $auditLogs->lastItem() ?? 0 }}</strong> dari <strong class="text-text-primary font-semibold">{{ $auditLogs->total() }}</strong> aktivitas
                    </div>
                </form>
            </div>

            {{-- Table Content --}}
            <div class="overflow-x-auto scrollbar-thin">
                <table class="w-full text-left text-xs border-collapse min-w-full md:min-w-[800px]">
                    <thead>
                        <tr class="border-b border-border-default bg-surface-muted/60 text-xs font-semibold text-text-secondary">
                            <th scope="col" class="py-3 px-4 whitespace-nowrap w-36">Waktu</th>
                            <th scope="col" class="py-3 px-4 whitespace-nowrap w-40">Aktor</th>
                            <th scope="col" class="py-3 px-3 whitespace-nowrap w-36">Modul</th>
                            <th scope="col" class="py-3 px-4 min-w-[280px]">Aksi &amp; Deskripsi Perubahan</th>
                            <th scope="col" class="py-3 px-3 whitespace-nowrap w-36">Ref ID</th>
                            <th scope="col" class="py-3 px-3 whitespace-nowrap w-28">IP Address</th>
                            <th scope="col" class="py-3 px-4 text-right whitespace-nowrap w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle text-xs">
                        @forelse($auditLogs as $log)
                            @php
                                $moduleLower = strtolower($log->module ?? 'general');
                                $targetRoute = match(true) {
                                    str_contains($moduleLower, 'treatment') && Route::has('admin.treatments.index') => route('admin.treatments.index'),
                                    str_contains($moduleLower, 'event') && Route::has('admin.events.index') => route('admin.events.index'),
                                    (str_contains($moduleLower, 'point') || str_contains($moduleLower, 'ledger')) && Route::has('admin.points') => route('admin.points'),
                                    (str_contains($moduleLower, 'loyalty') || str_contains($moduleLower, 'membership')) && Route::has('admin.settings.loyalty') => route('admin.settings.loyalty'),
                                    str_contains($moduleLower, 'user') && Route::has('admin.users') => route('admin.users'),
                                    str_contains($moduleLower, 'booking') && Route::has('admin.bookings') => route('admin.bookings'),
                                    str_contains($moduleLower, 'customer') && Route::has('admin.customers') => route('admin.customers'),
                                    str_contains($moduleLower, 'product') && Route::has('admin.products.index') => route('admin.products.index'),
                                    (str_contains($moduleLower, 'inventory') || str_contains($moduleLower, 'stok')) && Route::has('admin.inventory') => route('admin.inventory'),
                                    str_contains($moduleLower, 'order') && Route::has('admin.orders') => route('admin.orders'),
                                    str_contains($moduleLower, 'hero') && Route::has('admin.hero-slides.index') => route('admin.hero-slides.index'),
                                    str_contains($moduleLower, 'team') && Route::has('admin.team-members.index') => route('admin.team-members.index'),
                                    str_contains($moduleLower, 'testimonial') && Route::has('admin.testimonials.index') => route('admin.testimonials.index'),
                                    str_contains($moduleLower, 'faq') && Route::has('admin.faq.index') => route('admin.faq.index'),
                                    str_contains($moduleLower, 'gallery') && Route::has('admin.gallery.index') => route('admin.gallery.index'),
                                    str_contains($moduleLower, 'setting') && Route::has('admin.settings') => route('admin.settings'),
                                    default => null,
                                };
                            @endphp
                            <tr class="hover:bg-surface-muted/40 transition-colors">
                                {{-- Waktu --}}
                                <td class="py-3 px-4 whitespace-nowrap text-text-secondary">
                                    <span class="font-medium text-text-primary block">{{ $log->created_at?->translatedFormat('d M Y') }}</span>
                                    <span class="text-xs text-text-secondary font-mono">{{ $log->created_at?->translatedFormat('H:i') }} WIB</span>
                                </td>

                                {{-- Aktor --}}
                                <td class="py-3 px-4 font-semibold text-text-primary whitespace-nowrap">
                                    {{ $log->actor }}
                                </td>

                                {{-- Modul --}}
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <x-ui.badge variant="neutral" size="sm">
                                        {{ $log->humanModule }}
                                    </x-ui.badge>
                                </td>

                                {{-- Aksi & Deskripsi Perubahan --}}
                                <td class="py-3 px-4">
                                    <p class="font-semibold text-text-primary leading-tight">{{ $log->humanAction }}</p>
                                    <p class="text-xs text-text-secondary mt-0.5 leading-relaxed">
                                        {{ $log->description ?: 'Aktivitas administrasi tercatat pada sistem.' }}
                                    </p>
                                    @if($log->readableChanges && $log->readableChanges !== 'Tidak ada rincian perubahan.' && $log->readableChanges !== 'Data aktivitas dicatat.')
                                        <div class="mt-1.5 text-xs text-text-secondary bg-surface-muted/80 px-2 py-0.5 rounded border border-border-subtle inline-block">
                                            <span class="font-medium text-text-primary">Perubahan:</span> {{ $log->readableChanges }}
                                        </div>
                                    @endif
                                </td>

                                {{-- Ref ID --}}
                                <td class="py-3 px-3 font-mono text-xs text-text-secondary whitespace-nowrap">
                                    {{ $log->record && $log->record !== '-' ? '#' . $log->record : '-' }}
                                </td>

                                {{-- IP Address --}}
                                <td class="py-3 px-3 font-mono text-xs text-text-muted whitespace-nowrap">
                                    {{ $log->ip_address ?: '-' }}
                                </td>

                                {{-- Aksi Buka Modul --}}
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    @if($targetRoute)
                                        <x-ui.button 
                                            variant="ghost" 
                                            size="sm" 
                                            iconRight="arrow-right" 
                                            :href="$targetRoute"
                                        >
                                            Buka modul
                                        </x-ui.button>
                                    @else
                                        <span class="text-text-muted text-xs">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-ui.empty-state 
                                colspan="7"
                                title="Belum Ada Jejak Aktivitas Audit"
                                description="Aktivitas baru staf dan owner akan tercatat otomatis di sini."
                            />
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Server-Side Pagination Footer --}}
            @if($auditLogs->hasPages())
                <div class="p-3.5 sm:p-4 border-t border-border-subtle bg-surface-muted/30">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
