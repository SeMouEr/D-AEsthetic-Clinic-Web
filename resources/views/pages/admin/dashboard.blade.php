@extends('layouts.admin')

@section('content')
    <div class="space-y-6 sm:space-y-8 max-w-7xl mx-auto">
        {{-- 1. Header Operasional (Clean & Functional) --}}
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-border-subtle pb-4 sm:pb-5">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-sm bg-surface-muted text-text-secondary text-xs font-medium mb-1.5 border border-border-default">
                    <span class="w-2 h-2 rounded-full bg-success"></span>
                    <span>Operasional Klinik Aktif • {{ $operatingHours['open'] ?? '09:00' }} - {{ $operatingHours['close'] ?? '18:00' }} WIB</span>
                </div>
                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold font-sans text-text-primary tracking-tight">
                    Ringkasan Operasional Hari Ini
                </h1>
                <p class="text-xs sm:text-sm text-text-secondary mt-1">
                    Fokus pada antrean pasien, verifikasi reservasi, dan aktivitas loyalty hari ini ({{ now()->translatedFormat('l, d F Y') }}).
                </p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                <x-ui.button
                    variant="secondary"
                    size="sm"
                    :href="route('admin.pos')"
                    iconLeft="shopping-bag"
                >
                    Buka Kasir POS
                </x-ui.button>

                <x-ui.button
                    variant="primary"
                    size="sm"
                    :href="route('admin.bookings')"
                    iconLeft="plus"
                >
                    Tambah Booking
                </x-ui.button>

                <x-ui.button
                    variant="secondary"
                    size="sm"
                    :href="route('admin.points')"
                >
                    Ledger Poin
                </x-ui.button>
            </div>
        </header>

        {{-- 2. Owner Executive Insights (Eksklusif Role Owner — Tanpa AI-slop / No Gradient Orbs) --}}
        @if(auth()->check() && auth()->user()->isOwner())
            <div class="bg-brand-primary rounded-lg border border-brand-primary p-4 sm:p-5 text-text-inverse">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-sm bg-surface-raised/10 text-brand-accent text-xs font-semibold border border-brand-accent/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-accent"></span>
                            <span class="text-text-inverse font-semibold">Executive Access &bull; {{ auth()->user()->name }} (Owner)</span>
                        </div>
                        <h2 class="text-base sm:text-lg font-bold text-text-inverse tracking-tight">Executive Overview & Kontrol Finansial</h2>
                        <p class="text-xs text-text-inverse/80 max-w-2xl leading-relaxed">
                            Akses manajemen klinik tingkat lanjut: analitik bisnis, kelola staf operasional, audit trail seluruh aktivitas, dan konfigurasi klinik.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('admin.analytics') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-sm text-xs font-semibold bg-accent text-brand-primary hover:bg-accent-hover transition-colors">
                            <x-ui.icon name="trending-up" size="xs" />
                            <span>Analitik Bisnis</span>
                        </a>
                        <a href="{{ route('admin.users') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-sm text-xs font-medium bg-surface-raised/15 hover:bg-surface-raised/25 text-text-inverse border border-border-default/30 transition-colors">
                            <x-ui.icon name="users" size="xs" />
                            <span>Kelola Staf</span>
                        </a>
                        <a href="{{ route('admin.audit.logs') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-sm text-xs font-medium bg-surface-raised/15 hover:bg-surface-raised/25 text-text-inverse border border-border-default/30 transition-colors">
                            <x-ui.icon name="file-text" size="xs" />
                            <span>Audit Trail</span>
                        </a>
                        <a href="{{ route('admin.settings') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-sm text-xs font-medium bg-surface-raised/15 hover:bg-surface-raised/25 text-text-inverse border border-border-default/30 transition-colors">
                            <x-ui.icon name="settings" size="xs" />
                            <span>Pengaturan</span>
                        </a>
                    </div>
                </div>
            </div>
        @endif

        {{-- 3. Banner Perlu Tindakan Operasional (Action Alert) --}}
        @if(($adminStats->pendingBookings ?? 0) > 0 || ($adminPendingActions->isNotEmpty()))
            <div class="bg-warning-subtle border border-warning/40 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-sm bg-warning/15 text-warning flex items-center justify-center shrink-0 mt-0.5">
                        <x-ui.icon name="alert-triangle" size="sm" />
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-text-primary">Perhatian Operasional Hari Ini</h2>
                        <p class="text-xs text-text-secondary mt-0.5 leading-relaxed">
                            Terdapat <strong class="text-warning font-semibold">{{ $adminStats->pendingBookings }} reservasi pasien</strong> yang belum dikonfirmasi, serta <strong class="text-warning font-semibold">{{ $adminPendingActions->count() }} permohonan</strong> yang memerlukan keputusan admin klinik.
                        </p>
                    </div>
                </div>
                <div class="shrink-0 self-start sm:self-auto">
                    <x-ui.button
                        variant="secondary"
                        size="sm"
                        :href="route('admin.bookings')"
                        iconRight="arrow-right"
                    >
                        Proses Antrean
                    </x-ui.button>
                </div>
            </div>
        @endif

        {{-- 4. Strip KPI dalam SATU Panel Bergaris (C2 Component Spec & C-01) --}}
        <section aria-label="Ringkasan Indikator Kinerja Utama">
            <div class="bg-surface-raised border border-border-default rounded-lg grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-border-default overflow-hidden">
                {{-- KPI 1: Booking Pending --}}
                <div class="p-4 sm:p-5 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-text-primary/80">Booking Pending</span>
                        @if(($adminStats->pendingBookings ?? 0) > 0)
                            <span class="w-2 h-2 rounded-full bg-warning" title="Perlu tindakan"></span>
                        @endif
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-text-primary tracking-tight">
                            {{ $adminStats->pendingBookings }}
                        </div>
                        <p class="text-xs text-text-secondary mt-1">Perlu konfirmasi admin</p>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-border-subtle flex items-center justify-between text-xs">
                        <span class="text-text-tertiary">Prioritas kerja</span>
                        <a href="{{ route('admin.bookings') }}" class="text-text-link hover:underline font-bold">Tinjau &rarr;</a>
                    </div>
                </div>

                {{-- KPI 2: Jadwal Hari Ini --}}
                <div class="p-4 sm:p-5 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-text-primary/80">Jadwal Hari Ini</span>
                        <span class="text-xs font-mono text-text-tertiary">{{ date('d M') }}</span>
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-text-primary tracking-tight">
                            {{ $adminStats->bookingsToday }}
                        </div>
                        <p class="text-xs text-text-secondary mt-1">
                            {{ $adminStats->confirmedBookings }} terkonfirmasi &bull; {{ $adminStats->completedBookings }} total selesai
                        </p>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-border-subtle flex items-center justify-between text-xs">
                        <span class="text-text-tertiary">Antrean aktif</span>
                        <a href="{{ route('admin.bookings') }}" class="text-text-link hover:underline font-bold">Jadwal &rarr;</a>
                    </div>
                </div>

                {{-- KPI 3: Pasien & Member Baru --}}
                <div class="p-4 sm:p-5 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-text-primary/80">Pasien Baru Hari Ini</span>
                        <span class="text-xs font-mono text-text-tertiary">Hari Ini</span>
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-text-primary tracking-tight">
                            +{{ $adminStats->newCustomersToday }}
                        </div>
                        <p class="text-xs text-text-secondary mt-1">
                            +{{ $adminStats->newMembersToday }} member (Total: {{ $adminStats->totalMembers }})
                        </p>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-border-subtle flex items-center justify-between text-xs">
                        <span class="text-text-tertiary">Pertumbuhan</span>
                        <a href="{{ route('admin.customers') }}" class="text-text-link hover:underline font-bold">Pasien &rarr;</a>
                    </div>
                </div>

                {{-- KPI 4: Loyalty Poin Hari Ini --}}
                <div class="p-4 sm:p-5 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-text-primary/80">Poin Diterbitkan</span>
                        <span class="text-xs font-mono text-text-tertiary">Loyalitas</span>
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-text-primary tracking-tight">
                            {{ number_format($adminStats->pointsIssuedToday) }} <span class="text-sm font-medium font-sans text-text-secondary">Poin</span>
                        </div>
                        <p class="text-xs text-text-secondary mt-1">
                            Ditukar: {{ number_format($adminStats->pointsRedeemedToday) }} Poin ({{ $adminStats->rewardsRedeemedToday }} transaksi)
                        </p>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-border-subtle flex items-center justify-between text-xs">
                        <span class="text-text-tertiary">Loyalitas</span>
                        <a href="{{ route('admin.points') }}" class="text-text-link hover:underline font-bold">Riwayat Poin &rarr;</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- 5. Grid Utama: Kolom Kiri 2/3 (Antrean & Tindakan) + Kolom Kanan 1/3 (Poin, Promo, Audit) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8 items-start">
            
            {{-- Kolom Kiri (2/3): Jadwal Treatment Hari Ini & Permohonan Perubahan --}}
            <div class="lg:col-span-2 space-y-6">
                
                {{-- (A) Antrean Janji Hari Ini (Tabel Padat C3) --}}
                <section aria-labelledby="today-bookings-title" class="bg-surface-raised border border-border-default rounded-lg overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-border-default flex items-center justify-between gap-3 bg-surface-muted/30">
                        <div>
                            <h2 id="today-bookings-title" class="text-sm sm:text-base font-bold text-text-primary flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-brand-primary"></span>
                                Jadwal Treatment Hari Ini
                            </h2>
                            <p class="text-xs text-text-secondary mt-0.5">Antrean pasien yang terjadwal di klinik hari ini ({{ date('d M Y') }}).</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-mono font-medium text-text-secondary bg-surface-muted px-2.5 py-1 rounded-sm border border-border-subtle">
                                {{ count($adminTodayBookings) }} Pasien
                            </span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[620px]">
                            <thead>
                                <tr class="bg-surface-muted border-b-2 border-border-default text-xs font-bold uppercase tracking-wider text-text-primary">
                                    <th scope="col" class="py-2.5 px-4">Jam</th>
                                    <th scope="col" class="py-2.5 px-4">Pasien</th>
                                    <th scope="col" class="py-2.5 px-4">Treatment & Terapis</th>
                                    <th scope="col" class="py-2.5 px-3">Status</th>
                                    <th scope="col" class="py-2.5 px-3">Pembayaran</th>
                                    <th scope="col" class="py-2.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-subtle text-xs">
                                @forelse($adminTodayBookings as $apt)
                                    @php
                                        $statusKey = strtolower(trim((string)$apt->status));
                                        $statusVariant = match($statusKey) {
                                            'completed' => 'success',
                                            'confirmed' => 'info',
                                            'cancelled' => 'danger',
                                            default => 'warning',
                                        };
                                        $statusLabel = match($statusKey) {
                                            'completed' => 'Selesai',
                                            'confirmed' => 'Terkonfirmasi',
                                            'cancelled' => 'Dibatalkan',
                                            'pending' => 'Menunggu',
                                            default => ucfirst((string)$apt->status),
                                        };

                                        $paymentKey = strtolower(trim((string)$apt->payment));
                                        $paymentVariant = match($paymentKey) {
                                            'paid' => 'success',
                                            default => 'warning',
                                        };
                                        $paymentLabel = match($paymentKey) {
                                            'paid' => 'Lunas',
                                            'refunded' => 'Dikembalikan',
                                            default => 'Belum Bayar',
                                        };
                                    @endphp
                                    <tr class="hover:bg-surface-muted/60 transition-colors duration-fast">
                                        <td class="py-3 px-4 font-mono font-bold text-text-primary tabular-nums whitespace-nowrap">
                                            {{ $apt->time }} <span class="text-xs font-normal text-text-tertiary">WIB</span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <p class="font-semibold text-text-primary">{{ $apt->customer }}</p>
                                            <span class="text-xs text-text-secondary font-normal">{{ $apt->type }}</span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <p class="font-medium text-text-primary">{{ $apt->treatments_summary ?: ($apt->item?->name ?: '-') }}</p>
                                            <span class="text-xs text-text-secondary">{{ $apt->teamMember?->name ?: ($apt->item?->category?->name ?: 'Pelayanan Klinik') }}</span>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <x-ui.badge :variant="$statusVariant" size="sm">
                                                {{ $statusLabel }}
                                            </x-ui.badge>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            <x-ui.badge :variant="$paymentVariant" size="sm">
                                                {{ $paymentLabel }}
                                            </x-ui.badge>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <x-ui.table-action 
                                                    type="view" 
                                                    :href="route('admin.bookings.show', ['id' => $apt->id])" 
                                                    label="Rincian" 
                                                    title="Rincian Jadwal" 
                                                />
                                                @if($paymentKey === 'unpaid' && ! $apt->hasActiveOrder())
                                                    <x-ui.table-action 
                                                        type="stock" 
                                                        :href="route('admin.pos', ['booking_id' => $apt->id])" 
                                                        label="Kasir" 
                                                        title="Buka Pembayaran POS" 
                                                    />
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center text-xs text-text-secondary">
                                            <div class="space-y-1">
                                                <p class="font-medium text-text-primary">Tidak ada booking hari ini</p>
                                                <p class="text-text-tertiary">Semua antrean terjadwal hari ini akan ditampilkan pada tabel ini.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- (B) Permohonan Ubah Jadwal & Pembatalan (Pending Actions) --}}
                <section aria-labelledby="pending-requests-title" class="bg-surface-raised border border-border-default rounded-lg overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-border-default flex items-center justify-between gap-3 bg-surface-muted/30">
                        <div>
                            <h2 id="pending-requests-title" class="text-sm sm:text-base font-bold text-text-primary flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-warning"></span>
                                Permohonan Ubah Jadwal &amp; Pembatalan
                            </h2>
                            <p class="text-xs text-text-secondary mt-0.5">Reservasi baru &amp; permintaan perubahan yang menunggu tindak lanjut admin.</p>
                        </div>
                        <a href="{{ route('admin.bookings') }}" class="text-xs font-semibold text-text-link hover:underline">
                            Lihat Semua &rarr;
                        </a>
                    </div>

                    <div class="divide-y divide-border-subtle">
                        @forelse($adminPendingActions as $req)
                            @php
                                $isReschedule = ($req->type === 'Reschedule Request');
                            @endphp
                            <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-3.5 hover:bg-surface-muted/40 transition-colors duration-fast">
                                <div class="space-y-1.5 flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-mono text-xs font-bold text-text-primary">{{ $req->bookingCode }}</span>
                                        <x-ui.badge :variant="$isReschedule ? 'warning' : 'danger'" size="sm">
                                            {{ $isReschedule ? 'Permohonan Ubah Jadwal' : 'Permohonan Pembatalan' }}
                                        </x-ui.badge>
                                    </div>
                                    <p class="text-xs font-semibold text-text-primary">
                                        {{ $req->customer }} <span class="text-text-tertiary font-normal">({{ $req->phone ?: '-' }})</span>
                                    </p>
                                    @if(!empty($req->reason))
                                        <p class="text-xs text-text-primary leading-relaxed not-italic bg-surface-muted p-2.5 rounded-md border border-border-default">
                                            &ldquo;{{ $req->reason }}&rdquo;
                                        </p>
                                    @endif
                                    <div class="text-xs text-text-secondary flex flex-wrap items-center gap-x-2 gap-y-1 pt-0.5">
                                        <span>Jadwal Asli: <strong class="text-text-primary font-medium">{{ $req->originalSchedule ?? '-' }}</strong></span>
                                        @if(!empty($req->requestedSchedule) && $req->requestedSchedule !== '-')
                                            <span>&bull;</span>
                                            <span>Permintaan Baru: <strong class="text-warning font-semibold">{{ $req->requestedSchedule }}</strong></span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0 self-start sm:self-auto pt-1 sm:pt-0">
                                    <x-ui.table-action 
                                        type="view" 
                                        :href="route('admin.bookings.show', ['id' => $req->id])" 
                                        label="Tinjau"
                                        title="Tinjau Permohonan Reservasi" 
                                    />
                                    @if(!empty($req->phone))
                                        <x-ui.table-action 
                                            type="whatsapp" 
                                            :href="'https://wa.me/' . \App\Support\WhatsAppHelper::formatPhone((string)$req->phone)" 
                                            title="Chat WhatsApp Pasien" 
                                        />
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-text-secondary">
                                Tidak ada permohonan yang menunggu persetujuan admin.
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            {{-- Kolom Kanan (1/3): Point Activity, Promo Aktif, Audit Trail --}}
            <div class="space-y-6">
                
                {{-- (C) Aktivitas Loyalty Poin Terkini --}}
                <section aria-labelledby="recent-points-title" class="bg-surface-raised border border-border-default rounded-lg p-4 sm:p-5 space-y-3.5">
                    <div class="flex items-center justify-between pb-3 border-b border-border-subtle">
                        <div class="flex items-center gap-2">
                            <h2 id="recent-points-title" class="text-sm font-bold text-text-primary">Aktivitas Poin Terkini</h2>
                        </div>
                        <a href="{{ route('admin.points') }}" class="text-xs text-text-link hover:underline font-semibold">Riwayat Poin &rarr;</a>
                    </div>

                    <div class="max-h-[22rem] space-y-2.5 overflow-y-auto overscroll-contain pr-1 scrollbar-thin">
                        @forelse($adminPointsLedger as $pt)
                            <div class="p-2.5 rounded-sm bg-surface-muted/40 border border-border-subtle flex items-start justify-between gap-3 text-xs">
                                <div class="min-w-0">
                                    <p class="font-semibold text-text-primary truncate">{{ $pt->member }}</p>
                                    <p class="text-xs text-text-secondary mt-0.5 line-clamp-1">{{ $pt->reason }}</p>
                                    <span class="text-xs text-text-tertiary mt-1 block">{{ $pt->date }} &bull; {{ $pt->createdBy }}</span>
                                </div>
                                <span class="font-mono font-bold shrink-0 tabular-nums {{ $pt->amount > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $pt->amount > 0 ? '+' . $pt->amount : $pt->amount }} Poin
                                </span>
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-text-secondary">Belum ada aktivitas poin terbaru.</p>
                        @endforelse
                    </div>
                </section>

                {{-- (D) Promo & Penawaran Aktif --}}
                <section aria-labelledby="active-promos-title" class="bg-surface-raised border border-border-default rounded-lg p-4 sm:p-5 space-y-3.5">
                    <div class="flex items-center justify-between pb-3 border-b border-border-subtle">
                        <div class="flex items-center gap-2">
                            <h2 id="active-promos-title" class="text-sm font-bold text-text-primary">Promo &amp; Penawaran Aktif</h2>
                        </div>
                        <a href="{{ route('admin.events.index') }}" class="text-xs text-text-link hover:underline font-semibold">Kelola &rarr;</a>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($adminActiveEvents as $ev)
                            <div class="p-3 rounded-sm border border-border-subtle bg-surface-raised hover:bg-surface-muted/40 transition-colors duration-fast space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-xs font-bold text-text-primary line-clamp-1">{{ $ev->title }}</h3>
                                    <x-ui.badge :variant="$ev->is_featured ? 'accent' : 'success'" size="sm">
                                        {{ $ev->is_featured ? 'Unggulan' : 'Aktif' }}
                                    </x-ui.badge>
                                </div>
                                <div class="flex items-center justify-between text-xs text-text-secondary">
                                    <span class="font-medium text-text-primary">{{ $ev->items_count ?? ($ev->items ? $ev->items->count() : 0) }} item terkait</span>
                                    <span class="text-xs text-text-tertiary">
                                        {{ $ev->event_start ? $ev->event_start->translatedFormat('d M') : '' }}{{ $ev->event_end ? ' - '.$ev->event_end->translatedFormat('d M Y') : '' }}
                                    </span>
                                </div>
                                @if($ev->button_text || $ev->button_url)
                                    <div class="text-xs text-text-tertiary pt-1 border-t border-border-subtle flex items-center justify-between">
                                        <span class="truncate max-w-[180px]">{{ $ev->button_text ?: 'Lihat Promo' }}</span>
                                        <a href="{{ route('events.show', $ev->slug) }}" target="_blank" class="text-text-link hover:underline">Pratinjau &rarr;</a>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-text-secondary">Belum ada promo aktif saat ini.</p>
                        @endforelse
                    </div>
                </section>

                {{-- (E) Audit Log & Aktivitas Terbaru --}}
                <section aria-labelledby="audit-logs-title" class="bg-surface-raised border border-border-default rounded-lg p-4 sm:p-5 space-y-3.5">
                    <div class="flex items-center justify-between pb-3 border-b border-border-subtle">
                        <div class="flex items-center gap-2">
                            <h2 id="audit-logs-title" class="text-sm font-bold text-text-primary">Catatan Aktivitas Sistem</h2>
                        </div>
                        @if(auth()->user()?->isOwner())
                            <a href="{{ route('admin.audit.logs') }}" class="text-xs text-text-link hover:underline font-semibold">Semua catatan &rarr;</a>
                        @endif
                    </div>

                    <div class="max-h-[18rem] space-y-2.5 overflow-y-auto overscroll-contain pr-1 scrollbar-thin">
                        @forelse($adminRecentActivities as $log)
                            <div class="p-2.5 rounded-sm bg-surface-muted/30 border border-border-subtle text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-text-primary truncate">{{ $log->humanAction ?? $log->action ?? 'Aktivitas Operasional' }}</span>
                                    <span class="text-xs text-text-tertiary whitespace-nowrap">{{ $log->created_at?->diffForHumans() ?? '-' }}</span>
                                </div>
                                <p class="text-xs text-text-secondary line-clamp-2">
                                    {{ $log->description ?? $log->details ?? 'Pencatatan aktivitas sistem.' }}
                                </p>
                                <span class="text-xs text-text-tertiary block font-mono">
                                    Oleh: {{ $log->actor ?? $log->user?->name ?? 'Sistem Klinik' }}
                                </span>
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-text-secondary">Belum ada riwayat aktivitas sistem.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
