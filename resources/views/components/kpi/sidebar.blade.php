<aside 
    id="kpi-sidebar"
    data-surface="dark"
    aria-label="Sidebar Navigasi KPI"
    class="fixed inset-y-0 left-0 z-50 h-screen h-dvh flex flex-col bg-surface-inverse text-text-inverse transition-all duration-200 ease-in-out border-r border-border-default/20 lg:static lg:h-full lg:z-20 shrink-0 select-none overscroll-contain"
    :class="{
        'w-[232px]': isDesktop && sidebarOpen,
        'w-16': isDesktop && !sidebarOpen,
        'translate-x-0 w-[232px]': !isDesktop && sidebarOpen,
        '-translate-x-full': !isDesktop && !sidebarOpen
    }"
>
    <!-- Brand / Clinic Header -->
    <div class="h-16 px-3.5 border-b border-border-default/20 flex items-center justify-between shrink-0 overflow-hidden bg-surface-inverse">
        <a 
            href="{{ route('kpi.dashboard') }}" 
            class="flex items-center gap-2.5 min-w-0 group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus rounded-md"
            :class="{ 'justify-center w-full': isDesktop && !sidebarOpen }"
        >
            <img 
                src="{{ $clinicContact['logo_url'] ?? asset("images/logo/Logo D'AEsthetic Clinic - Icon Only.png") }}" 
                alt="{{ $clinicContact['name'] ?? "D'AEsthetic Clinic" }}" 
                class="w-8 h-8 object-contain shrink-0"
                loading="eager" fetchpriority="high" decoding="async"
            >
            <div x-show="!isDesktop || sidebarOpen" x-cloak class="min-w-0 whitespace-nowrap">
                <p class="font-sans font-bold text-sm text-text-inverse leading-tight truncate" title="{{ $clinicContact['brand_name'] ?? $clinicContact['name'] ?? "D'AEsthetic Clinic" }}">
                    {{ $clinicContact['brand_name'] ?? $clinicContact['name'] ?? "D'AEsthetic Clinic" }}
                </p>
                <span class="text-xs font-semibold text-text-inverse/85 block truncate">Modul KPI</span>
            </div>
        </a>

        <!-- Mobile Drawer Close Button -->
        <button 
            type="button" 
            @click="closeSidebar()"
            class="lg:hidden min-w-[44px] min-h-[44px] flex items-center justify-center rounded-md text-text-inverse/70 hover:text-text-inverse hover:bg-surface-raised/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus cursor-pointer"
            aria-label="Tutup Menu KPI"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation Groups -->
    @php
        $authUser = auth()->user();
        $isOwnerNav = $authUser?->isOwner() ?? false;
        $ownerPendingCount = 0;
        $doctorUnitId = null;
        if ($isOwnerNav) {
            try {
                $ownerPendingCount = \App\Models\Kpi\KpiRealization::where('status', \App\Enums\Kpi\RealizationStatus::DIAJUKAN)->count();
                $doctorUnitId = \App\Models\Kpi\KpiUnit::where('code', 'U1')->value('id');
            } catch (\Throwable) {
                $ownerPendingCount = 0;
                $doctorUnitId = null;
            }
        }
    @endphp
    <nav 
        id="kpi-sidebar-nav" 
        @click="if (!isDesktop && $event.target.closest('a')) closeSidebar()"
        class="flex-1 min-h-0 px-2.5 py-3 space-y-4 overflow-y-auto overscroll-contain text-xs font-medium text-text-inverse/80 scrollbar-thin scrollbar-dark"
    >
        @if(! $isOwnerNav)
            <!-- Group: MENU KARYAWAN -->
            <div>
                <div 
                    x-show="!isDesktop || sidebarOpen" 
                    class="px-2.5 py-1 text-xs text-brand-accent/90 font-bold"
                >
                    Menu KPI Saya
                </div>
                <div class="space-y-1 mt-1">
                    @php $isActive = request()->routeIs('kpi.dashboard'); @endphp
                    <a 
                        href="{{ route('kpi.dashboard') }}" 
                        title="Ringkasan Saya"
                        @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Ringkasan Saya</span>
                    </a>

                    @php $isSheetActive = request()->routeIs('kpi.sheet*'); @endphp
                    <a 
                        href="{{ route('kpi.sheet') }}" 
                        title="Isi KPI Triwulan"
                        @if($isSheetActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isSheetActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isSheetActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Isi KPI Triwulan</span>
                    </a>

                    @php $isRewardActive = request()->routeIs('kpi.reward*'); @endphp
                    <a 
                        href="{{ route('kpi.reward') }}" 
                        title="Tunjangan & Slip Kinerja"
                        @if($isRewardActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isRewardActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isRewardActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7" />
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Tunjangan &amp; Slip</span>
                    </a>

                    <div class="pt-2 mt-2 border-t border-border-default/20">
                        @php $isGuideActive = request()->routeIs('kpi.panduan*'); @endphp
                        <a 
                            href="{{ route('kpi.panduan') }}" 
                            title="Panduan Lengkap KPI"
                            @if($isGuideActive) aria-current="page" data-sidebar-active="true" @endif
                            class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isGuideActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                            :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                        >
                            <svg class="w-5 h-5 {{ $isGuideActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span x-show="!isDesktop || sidebarOpen" class="truncate">Panduan Lengkap KPI</span>
                        </a>
                    </div>
                </div>
            </div>
        @else
            <!-- Group: ALUR KERJA OWNER (6 MENU UTAMA) -->
            <div>
                <div 
                    x-show="!isDesktop || sidebarOpen" 
                    class="px-2.5 py-1 text-xs text-brand-accent/90 font-bold"
                >
                    Alur Kerja Owner
                </div>
                <div class="space-y-1 mt-1">
                    @php $isControlActive = request()->routeIs('kpi.dashboard'); @endphp
                    <a 
                        href="{{ route('kpi.dashboard') }}" 
                        title="Pusat Kendali KPI"
                        @if($isControlActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isControlActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isControlActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Pusat Kendali KPI</span>
                    </a>

                    @php
                        $isDoctorSheetActive = request()->routeIs('kpi.sheet*')
                            && ! request()->filled('employee_id')
                            && (! request()->filled('unit_id') || (int) request('unit_id') === (int) $doctorUnitId);
                    @endphp
                    <a 
                        href="{{ route('kpi.sheet', $doctorUnitId ? ['unit_id' => $doctorUnitId] : []) }}" 
                        title="Isi KPI Dokter (Unit U1)"
                        @if($isDoctorSheetActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isDoctorSheetActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isDoctorSheetActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Isi KPI Dokter (U1)</span>
                    </a>

                    @php
                        $isEvalActive = request()->routeIs('kpi.kelola.verifikasi*', 'kpi.kelola.monitoring*', 'kpi.revenue*')
                            || (request()->routeIs('kpi.sheet*') && ! $isDoctorSheetActive);
                    @endphp
                    <a 
                        href="{{ route('kpi.kelola.verifikasi') }}" 
                        title="Evaluasi Triwulan (Verifikasi & Indikator Klinik)"
                        @if($isEvalActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isEvalActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-5 h-5 {{ $isEvalActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                            <span x-show="!isDesktop || sidebarOpen" class="truncate">Evaluasi Triwulan</span>
                        </div>
                        @if($ownerPendingCount > 0)
                            <span x-show="!isDesktop || sidebarOpen" class="px-1.5 py-0.5 rounded-sm bg-brand-accent text-brand-primary font-mono text-xs font-bold tabular-nums shrink-0">
                                {{ $ownerPendingCount }}
                            </span>
                        @endif
                    </a>

                    @php
                        $isHasilActive = request()->routeIs('kpi.kelola.rekap*', 'kpi.kelola.reward*');
                    @endphp
                    <a 
                        href="{{ route('kpi.kelola.rekap') }}" 
                        title="Rapor & Kelola Reward"
                        @if($isHasilActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isHasilActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isHasilActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Rapor &amp; Kelola Reward</span>
                    </a>

                    @php
                        $isStaffActive = request()->routeIs('kpi.kelola.karyawan*');
                    @endphp
                    <a 
                        href="{{ route('kpi.kelola.karyawan') }}" 
                        title="Manajemen Akun Karyawan KPI"
                        @if($isStaffActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isStaffActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isStaffActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Akun Karyawan KPI</span>
                    </a>

                    @php
                        $isSetupActive = request()->routeIs('kpi.kelola.periode*', 'kpi.kelola.unit*', 'kpi.kelola.indikator*', 'kpi.kelola.distribusi*', 'kpi.kelola.setting*');
                    @endphp
                    <a 
                        href="{{ route('kpi.kelola.periode') }}" 
                        title="Pengaturan Tahun & Target"
                        @if($isSetupActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isSetupActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isSetupActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Pengaturan &amp; Target</span>
                    </a>

                    <!-- Panduan Lengkap KPI & Navigasi Balik ke Admin Console -->
                    <div class="pt-2 mt-2 border-t border-border-default/20 space-y-1">
                        @php $isOwnerGuideActive = request()->routeIs('kpi.panduan*'); @endphp
                        <a 
                            href="{{ route('kpi.panduan') }}" 
                            title="Panduan Lengkap KPI"
                            @if($isOwnerGuideActive) aria-current="page" data-sidebar-active="true" @endif
                            class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isOwnerGuideActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                            :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                        >
                            <svg class="w-5 h-5 {{ $isOwnerGuideActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span x-show="!isDesktop || sidebarOpen" class="truncate">Panduan Lengkap KPI</span>
                        </a>

                        <a 
                            href="{{ route('admin.dashboard') }}" 
                            title="Kembali ke Admin Console"
                            class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] border-transparent text-brand-accent hover:bg-surface-raised/15 font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus min-h-[44px]"
                            :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                        >
                            <svg class="w-5 h-5 text-brand-accent shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12" />
                            </svg>
                            <span x-show="!isDesktop || sidebarOpen" class="truncate">Kembali ke Admin</span>
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </nav>

    <!-- Bottom User Profile with Logout Button -->
    <div class="p-3 border-t border-border-default/20 flex items-center justify-between gap-2 shrink-0 overflow-hidden bg-surface-inverse">
        <div 
            class="flex items-center gap-2.5 min-w-0"
            :class="{ 'justify-center w-full': isDesktop && !sidebarOpen }"
        >
            <div class="w-7 h-7 rounded-full {{ auth()->user()?->isOwner() ? 'bg-brand-accent text-brand-primary' : 'bg-surface-raised/30 text-text-inverse' }} font-bold text-xs flex items-center justify-center shrink-0">
                {{ strtoupper(substr(auth()->user()?->name ?? 'K', 0, 1)) }}
            </div>
            <div x-show="!isDesktop || sidebarOpen" class="min-w-0">
                <p class="text-xs font-semibold text-text-inverse truncate">{{ auth()->user()?->name ?? 'Pengguna' }}</p>
                <p class="text-xs text-text-inverse/60 truncate">
                    {{ auth()->user()?->isOwner() ? 'Owner Klinik (dr. Ummi Hani)' : 'Karyawan Unit' }}
                </p>
            </div>
        </div>

        <form action="{{ route('logout') }}" method="POST" x-show="!isDesktop || sidebarOpen">
            @csrf
            <button 
                type="submit" 
                title="Keluar / Logout"
                class="p-1.5 rounded-md text-text-inverse/70 hover:text-danger hover:bg-surface-raised/20 transition-colors cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center"
                aria-label="Logout"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </button>
        </form>
    </div>
</aside>

<!-- KPI Sidebar Scroll Persistence Script -->
<script>
    (function() {
        try {
            const nav = document.getElementById('kpi-sidebar-nav');
            if (!nav) return;

            const savedScroll = sessionStorage.getItem('kpi_sidebar_scroll');
            if (savedScroll !== null) {
                nav.scrollTop = parseInt(savedScroll, 10);
            } else {
                const activeItem = nav.querySelector('[data-sidebar-active="true"]') || nav.querySelector('[aria-current="page"]');
                if (activeItem) {
                    activeItem.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                }
            }

            requestAnimationFrame(function() {
                if (nav && savedScroll !== null) {
                    nav.scrollTop = parseInt(savedScroll, 10);
                }
            });

            nav.addEventListener('scroll', function() {
                sessionStorage.setItem('kpi_sidebar_scroll', nav.scrollTop);
            }, { passive: true });

            nav.addEventListener('click', function(e) {
                const link = e.target.closest('a');
                if (link) {
                    sessionStorage.setItem('kpi_sidebar_scroll', nav.scrollTop);
                }
            });
        } catch (e) {
            console.warn('KPI sidebar scroll persistence error:', e);
        }
    })();
</script>
