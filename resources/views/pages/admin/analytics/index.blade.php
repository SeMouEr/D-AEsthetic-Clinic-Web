@extends('layouts.admin')

@section('content')
    <div class="space-y-4 sm:space-y-6">
        <!-- 1. Page Header -->
        <x-admin.page-header 
            title="Analitik & Performa Bisnis Klinik" 
            subtitle="Ringkasan eksekutif wawasan finansial, efisiensi jadwal pelayanan, dan loyalitas pasien khusus Owner klinik."
        >
            <x-slot name="actions">
                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                    <x-ui.badge variant="success" size="sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-status-success inline-block mr-1.5"></span>
                        Data Riil Operasional
                    </x-ui.badge>
                    <x-ui.badge variant="neutral" size="sm" icon="shield-check">
                        Akses Khusus Owner
                    </x-ui.badge>
                </div>
            </x-slot>
        </x-admin.page-header>

        <!-- 2. Unified Responsive Filter Panel -->
        <div class="rounded-lg border border-border bg-surface-raised p-3.5 sm:p-5 shadow-none">
            <form method="GET" action="{{ route('admin.analytics') }}" id="analyticsFilterForm" class="space-y-3 sm:space-y-4">
                <!-- Preset Range Pills & Secondary Filters -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-4">
                    <!-- Preset Period Buttons (Swipeable Horizontal Scroll on Mobile) -->
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none -mx-1 px-1 sm:mx-0 sm:px-0">
                        <span class="text-xs font-bold text-text-primary mr-1 shrink-0 flex items-center gap-1.5">
                            <x-ui.icon name="calendar" size="xs" class="text-text-secondary" />
                            <span class="hidden sm:inline">Periode:</span>
                        </span>
                        @php
                            $presets = [
                                'today' => 'Hari Ini',
                                '7d' => '7 Hari',
                                '30d' => '30 Hari',
                                'month' => 'Bulan Ini',
                                'last_month' => 'Bulan Lalu',
                                'year' => 'Tahun Ini',
                                'custom' => 'Kustom',
                            ];
                        @endphp
                        @foreach($presets as $key => $lbl)
                            <a 
                                href="{{ route('admin.analytics', array_merge(request()->query(), ['period' => $key])) }}" 
                                class="shrink-0 px-2.5 sm:px-3 py-1.5 rounded-md text-xs font-semibold transition-all shadow-none {{ $period === $key ? 'bg-brand-primary text-text-inverse font-bold' : 'bg-surface-muted text-text-secondary border border-border hover:bg-surface-muted/80 hover:text-text-primary' }}"
                            >
                                {{ $lbl }}
                            </a>
                        @endforeach
                        <input type="hidden" name="period" value="{{ $period }}">
                    </div>

                    <!-- Secondary Filters Dropdowns -->
                    <div class="grid grid-cols-1 sm:flex sm:items-center gap-2 sm:gap-2.5">
                        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
                            <!-- Service Type Filter -->
                            <select 
                                name="service_type" 
                                onchange="document.getElementById('analyticsFilterForm').submit()"
                                class="w-full sm:w-auto text-xs rounded-md border border-border bg-surface-muted/70 px-2.5 sm:px-3 py-1.5 text-text-primary font-medium focus:outline-none focus:ring-1 focus:ring-brand-primary cursor-pointer min-h-[38px]"
                            >
                                <option value="all" {{ ($filters['service_type'] ?? 'all') === 'all' ? 'selected' : '' }}>Semua Layanan</option>
                                <option value="treatment" {{ ($filters['service_type'] ?? '') === 'treatment' ? 'selected' : '' }}>Treatment Saja</option>
                                <option value="product" {{ ($filters['service_type'] ?? '') === 'product' ? 'selected' : '' }}>Produk Saja</option>
                            </select>

                            <!-- Patient Type Filter -->
                            <select 
                                name="patient_type" 
                                onchange="document.getElementById('analyticsFilterForm').submit()"
                                class="w-full sm:w-auto text-xs rounded-md border border-border bg-surface-muted/70 px-2.5 sm:px-3 py-1.5 text-text-primary font-medium focus:outline-none focus:ring-1 focus:ring-brand-primary cursor-pointer min-h-[38px]"
                            >
                                <option value="all" {{ ($filters['patient_type'] ?? 'all') === 'all' ? 'selected' : '' }}>Semua Pasien</option>
                                <option value="member" {{ ($filters['patient_type'] ?? '') === 'member' ? 'selected' : '' }}>Member Terdaftar</option>
                                <option value="guest" {{ ($filters['patient_type'] ?? '') === 'guest' ? 'selected' : '' }}>Pasien Tamu (Guest)</option>
                            </select>
                        </div>

                        @if(request()->hasAny(['period', 'service_type', 'patient_type', 'start_date', 'end_date']))
                            <a 
                                href="{{ route('admin.analytics') }}" 
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-md border border-border bg-surface-raised text-xs font-semibold text-text-secondary hover:bg-surface-muted transition shadow-none min-h-[38px]"
                                title="Reset filter ke pengaturan awal"
                            >
                                <x-ui.icon name="x" size="xs" />
                                <span>Reset Filter</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Custom Date Inputs (when 'custom' is active) -->
                @if($period === 'custom')
                    <div class="pt-2 sm:pt-3 border-t border-border flex items-end gap-2 sm:gap-3 flex-wrap bg-surface-muted/50 p-2.5 sm:p-3 rounded-md">
                        <div class="w-44 text-xs">
                            <x-ui.date-picker 
                                name="start_date" 
                                label="Mulai:"
                                value="{{ request('start_date', $dateRanges['current']['start']->toDateString()) }}"
                            />
                        </div>
                        <div class="w-44 text-xs">
                            <x-ui.date-picker 
                                name="end_date" 
                                label="Sampai:"
                                value="{{ request('end_date', $dateRanges['current']['end']->toDateString()) }}"
                            />
                        </div>
                        <button 
                            type="submit" 
                            class="px-3.5 py-2 rounded-md bg-brand-primary text-text-inverse text-xs font-bold hover:bg-brand-primary-hover transition-colors shadow-none min-h-[40px] cursor-pointer"
                        >
                            Terapkan Rentang
                        </button>
                    </div>
                @endif

                <!-- Active Date Context Bar -->
                <div class="pt-2.5 sm:pt-3 border-t border-border flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                        <span class="inline-flex items-center gap-1.5 text-text-primary font-semibold">
                            <span class="w-2 h-2 rounded-full bg-brand-primary"></span>
                            <span>Periode Aktif: <strong>{{ $dateRanges['current']['label'] }}</strong></span>
                        </span>
                        <span class="text-text-muted">vs</span>
                        <span class="inline-flex items-center gap-1.5 text-text-secondary">
                            <span class="w-2 h-2 rounded-full bg-border border border-text-muted"></span>
                            <span>Tolok Ukur: <strong>{{ $dateRanges['prior']['label'] }}</strong></span>
                        </span>
                    </div>

                    <div class="text-xs text-text-secondary flex items-center gap-1.5">
                        <x-ui.icon name="info" size="xs" class="text-brand-secondary shrink-0" />
                        <span>Realisasi pendapatan hanya menghitung invoice dengan status pembayaran lunas (paid).</span>
                    </div>
                </div>
            </form>
        </div>

        <!-- 3. Pilar 1: Finansial & Operasional (4 Executive Stat Cards) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <!-- Card 1: Omzet Realisasi & Rasio Treatment vs Skincare -->
            <div class="rounded-lg border border-border bg-surface-raised p-4 sm:p-5 shadow-none flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-text-secondary truncate">Omzet Terbayar Lunas</span>
                        <div class="h-8 w-8 rounded-md bg-surface-success text-status-success flex items-center justify-center shrink-0">
                            <x-ui.icon name="sparkles" size="sm" />
                        </div>
                    </div>
                    <p class="text-xl sm:text-2xl font-bold text-text-primary mt-1.5 tracking-tight tabular-nums">
                        Rp {{ number_format($kpis['revenue']['current'], 0, ',', '.') }}
                    </p>

                    <!-- Split Progress Bar (Treatment vs Skincare) -->
                    <div class="mt-2.5 pt-2 border-t border-border/70 space-y-1.5">
                        <div class="w-full bg-surface-muted rounded h-1.5 overflow-hidden flex">
                            <div class="bg-brand-primary h-full" style="width: {{ $kpis['revenue']['treatment_pct'] }}%" title="Treatment: {{ $kpis['revenue']['treatment_pct'] }}%"></div>
                            <div class="bg-brand-secondary h-full" style="width: {{ $kpis['revenue']['product_pct'] }}%" title="Skincare: {{ $kpis['revenue']['product_pct'] }}%"></div>
                        </div>
                        <div class="flex items-center justify-between text-xs text-text-secondary">
                            <span class="truncate">
                                <span class="inline-block w-2 h-2 rounded-full bg-brand-primary mr-0.5"></span>
                                Tindakan: <strong>{{ $kpis['revenue']['treatment_pct'] }}%</strong>
                            </span>
                            <span class="truncate">
                                <span class="inline-block w-2 h-2 rounded-full bg-brand-secondary mr-0.5"></span>
                                Skincare: <strong>{{ $kpis['revenue']['product_pct'] }}%</strong>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-3 pt-2.5 border-t border-border flex items-center justify-between text-xs">
                    @php $growth = $kpis['revenue']['growth']; @endphp
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold {{ $growth['trend'] === 'up' ? 'bg-surface-success text-status-success' : ($growth['trend'] === 'down' ? 'bg-surface-danger text-status-danger' : 'bg-surface-muted text-text-secondary') }}">
                        @if($growth['trend'] === 'up')
                            <x-ui.icon name="arrow-up" size="xs" />
                        @elseif($growth['trend'] === 'down')
                            <x-ui.icon name="arrow-down" size="xs" />
                        @endif
                        {{ $growth['label'] }}
                    </span>
                    <span class="text-text-muted text-xs">
                        Lalu: Rp {{ number_format($kpis['revenue']['previous'], 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <!-- Card 2: Rata-Rata Nilai Transaksi -->
            <div class="rounded-lg border border-border bg-surface-raised p-4 sm:p-5 shadow-none flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-text-secondary truncate">Rata-Rata Nilai Transaksi</span>
                        <div class="h-8 w-8 rounded-md bg-surface-muted text-brand-primary flex items-center justify-center shrink-0">
                            <x-ui.icon name="credit-card" size="sm" />
                        </div>
                    </div>
                    <p class="text-xl sm:text-2xl font-bold text-text-primary mt-1.5 tracking-tight tabular-nums">
                        Rp {{ number_format($kpis['atv']['current'], 0, ',', '.') }}
                    </p>
                    <p class="text-xs text-text-secondary mt-1">
                        Rata-rata omzet per transaksi invoice lunas.
                    </p>
                </div>

                <div class="mt-3 pt-2.5 border-t border-border flex items-center justify-between text-xs">
                    @php $atvGrowth = $kpis['atv']['growth']; @endphp
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold {{ $atvGrowth['trend'] === 'up' ? 'bg-surface-success text-status-success' : ($atvGrowth['trend'] === 'down' ? 'bg-surface-danger text-status-danger' : 'bg-surface-muted text-text-secondary') }}">
                        @if($atvGrowth['trend'] === 'up')
                            <x-ui.icon name="arrow-up" size="xs" />
                        @elseif($atvGrowth['trend'] === 'down')
                            <x-ui.icon name="arrow-down" size="xs" />
                        @endif
                        {{ $atvGrowth['label'] }}
                    </span>
                    <span class="text-text-secondary font-medium text-xs">
                        {{ number_format($kpis['atv']['transactions']) }} Transaksi Lunas
                    </span>
                </div>
            </div>

            <!-- Card 3: Treatment Selesai & Tingkat Penyelesaian -->
            <div class="rounded-lg border border-border bg-surface-raised p-4 sm:p-5 shadow-none flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-text-secondary truncate">Tindakan Selesai</span>
                        <div class="h-8 w-8 rounded-md bg-surface-muted text-text-primary flex items-center justify-center shrink-0">
                            <x-ui.icon name="calendar" size="sm" />
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5 mt-1.5">
                        <p class="text-xl sm:text-2xl font-bold text-text-primary tracking-tight tabular-nums">
                            {{ number_format($kpis['bookings']['current_completed']) }}
                        </p>
                        <span class="text-xs text-text-secondary">
                            / {{ number_format($kpis['bookings']['current_total']) }} booking
                        </span>
                    </div>
                    <p class="text-xs text-text-secondary mt-1">
                        Tingkat penyelesaian layanan: <strong class="text-text-primary font-bold">{{ $kpis['bookings']['completion_rate'] }}%</strong>
                    </p>
                </div>

                <div class="mt-3 pt-2.5 border-t border-border flex items-center justify-between text-xs">
                    @php $aptGrowth = $kpis['bookings']['growth']; @endphp
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold {{ $aptGrowth['trend'] === 'up' ? 'bg-surface-success text-status-success' : ($aptGrowth['trend'] === 'down' ? 'bg-surface-danger text-status-danger' : 'bg-surface-muted text-text-secondary') }}">
                        @if($aptGrowth['trend'] === 'up')
                            <x-ui.icon name="arrow-up" size="xs" />
                        @elseif($aptGrowth['trend'] === 'down')
                            <x-ui.icon name="arrow-down" size="xs" />
                        @endif
                        {{ $aptGrowth['label'] }}
                    </span>
                    <span class="text-text-muted text-xs">
                        Lalu: {{ number_format($kpis['bookings']['previous_completed']) }} selesai
                    </span>
                </div>
            </div>

            <!-- Card 4: Pasien Baru & Sirkulasi Poin Loyalitas -->
            <div class="rounded-lg border border-border bg-surface-raised p-4 sm:p-5 shadow-none flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-text-secondary truncate">Pasien Baru & Loyalitas</span>
                        <div class="h-8 w-8 rounded-md bg-surface-warning text-status-warning flex items-center justify-center shrink-0">
                            <x-ui.icon name="users" size="sm" />
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5 mt-1.5">
                        <p class="text-xl sm:text-2xl font-bold text-text-primary tracking-tight tabular-nums">
                            {{ number_format($kpis['patients']['current']) }}
                        </p>
                        <span class="text-xs text-text-secondary">Pasien Terdaftar</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-text-secondary mt-1">
                        <span>Poin: <strong class="text-status-success">+{{ number_format($kpis['points']['earned']) }}</strong></span>
                        <span>/</span>
                        <span>Klaim: <strong class="text-status-danger">-{{ number_format($kpis['points']['redeemed']) }}</strong></span>
                    </div>
                </div>

                <div class="mt-3 pt-2.5 border-t border-border flex items-center justify-between text-xs">
                    @php $patGrowth = $kpis['patients']['growth']; @endphp
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold {{ $patGrowth['trend'] === 'up' ? 'bg-surface-success text-status-success' : ($patGrowth['trend'] === 'down' ? 'bg-surface-danger text-status-danger' : 'bg-surface-muted text-text-secondary') }}">
                        @if($patGrowth['trend'] === 'up')
                            <x-ui.icon name="arrow-up" size="xs" />
                        @elseif($patGrowth['trend'] === 'down')
                            <x-ui.icon name="arrow-down" size="xs" />
                        @endif
                        {{ $patGrowth['label'] }}
                    </span>
                    <span class="font-semibold text-status-warning bg-surface-warning/70 px-2 py-0.5 rounded text-xs">
                        Rasio Tukar Poin: {{ $loyaltyInsights['redemption_velocity'] }}%
                    </span>
                </div>
            </div>
        </div>

        <!-- 4. Interactive ApexCharts (Kurva Realisasi vs Tolok Ukur Periode Lalu) -->
        <div 
            x-data="analyticsChart({
                categories: {{ json_encode(array_column($trendTimeline, 'label')) }},
                revenueSeries: {{ json_encode(array_column($trendTimeline, 'revenue')) }},
                priorRevenueSeries: {{ json_encode(array_column($trendTimeline, 'prior_revenue')) }},
                bookingSeries: {{ json_encode(array_column($trendTimeline, 'bookings')) }},
                priorBookingSeries: {{ json_encode(array_column($trendTimeline, 'prior_bookings')) }}
            })"
            class="rounded-lg border border-border bg-surface-raised p-4 sm:p-6 shadow-none"
        >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 sm:mb-6">
                <div>
                    <span class="text-xs font-bold text-brand-secondary uppercase tracking-wider block">Wawasan Tren Klinis</span>
                    <h3 class="text-base sm:text-lg font-bold text-text-primary mt-0.5">
                        <span x-show="activeMetric === 'revenue'">Kurva Realisasi Pendapatan vs Periode Sebelumnya</span>
                        <span x-show="activeMetric === 'bookings'" x-cloak>Kurva Tindakan Selesai vs Periode Sebelumnya</span>
                    </h3>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Garis biru solid menunjukkan capaian periode aktif; garis abu-abu putus-putus merupakan tolok ukur periode lalu.
                    </p>
                </div>

                <!-- Metric Toggle Tabs (Revenue vs Bookings) -->
                <div class="flex items-center gap-1 bg-surface-muted p-1 rounded-md border border-border self-start sm:self-auto">
                    <button 
                        type="button" 
                        @click="setMetric('revenue')"
                        :class="activeMetric === 'revenue' ? 'bg-brand-primary text-text-inverse font-bold shadow-none' : 'text-text-secondary hover:text-text-primary font-medium'"
                        class="px-3 py-1.5 rounded text-xs transition cursor-pointer flex items-center gap-1.5 min-h-[34px]"
                    >
                        <x-ui.icon name="sparkles" size="xs" />
                        <span>Pendapatan (Rp)</span>
                    </button>
                    <button 
                        type="button" 
                        @click="setMetric('bookings')"
                        :class="activeMetric === 'bookings' ? 'bg-brand-primary text-text-inverse font-bold shadow-none' : 'text-text-secondary hover:text-text-primary font-medium'"
                        class="px-3 py-1.5 rounded text-xs transition cursor-pointer flex items-center gap-1.5 min-h-[34px]"
                    >
                        <x-ui.icon name="calendar" size="xs" />
                        <span>Tindakan Selesai</span>
                    </button>
                </div>
            </div>

            <!-- Legend Indicator -->
            <div class="flex items-center gap-4 text-xs text-text-secondary mb-3 pb-2 border-b border-border/60">
                <div class="flex items-center gap-1.5">
                    <span class="w-3.5 h-0.5 bg-brand-primary rounded"></span>
                    <span class="font-semibold text-text-primary">Periode Aktif</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-3.5 h-0.5 border-b border-dashed border-text-muted"></span>
                    <span>Periode Lalu (Pembanding)</span>
                </div>
            </div>

            <!-- ApexCharts Mount Target Container -->
            <div class="w-full">
                <div x-ref="chartContainer" class="w-full min-h-[250px] sm:min-h-[300px]"></div>
            </div>
        </div>

        <!-- 5. Pilar 2: Utilisasi Kapasitas & Jam Layanan -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <!-- Sub-Card 1: Status Antrean & Konversi Booking -->
            <div class="rounded-lg border border-border bg-surface-raised p-4 sm:p-6 shadow-none flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3 sm:mb-4">
                        <div>
                            <h3 class="text-sm font-bold text-text-primary">Status Antrean & Konversi Booking</h3>
                            <p class="text-xs text-text-secondary">Distribusi realisasi status seluruh jadwal pelayanan.</p>
                        </div>
                        <span class="text-xs font-bold text-text-primary bg-surface-muted px-2.5 py-1 rounded-md border border-border">
                            {{ $operational['metrics']['total'] }} Total Booking
                        </span>
                    </div>

                    <!-- Status Breakdown Progress -->
                    <div class="space-y-3 pt-1">
                        @php
                            $statusItems = [
                                ['label' => 'Selesai Dilayani', 'count' => $operational['metrics']['completed'], 'bar' => 'bg-status-success', 'text' => 'text-status-success'],
                                ['label' => 'Terkonfirmasi', 'count' => $operational['metrics']['confirmed'], 'bar' => 'bg-brand-primary', 'text' => 'text-text-primary'],
                                ['label' => 'Menunggu Konfirmasi', 'count' => $operational['metrics']['pending'], 'bar' => 'bg-status-warning', 'text' => 'text-status-warning'],
                                ['label' => 'Dibatalkan Pasien', 'count' => $operational['metrics']['cancelled'], 'bar' => 'bg-status-danger', 'text' => 'text-status-danger'],
                                ['label' => 'Ditolak Klinik', 'count' => $operational['metrics']['rejected'], 'bar' => 'bg-surface-muted', 'text' => 'text-text-muted'],
                            ];
                            $tot = max(1, $operational['metrics']['total']);
                        @endphp

                        @foreach($statusItems as $si)
                            @php $pct = round(($si['count'] / $tot) * 100, 1); @endphp
                            <div>
                                <div class="flex justify-between text-xs font-semibold mb-1">
                                    <span class="text-text-secondary">{{ $si['label'] }}</span>
                                    <span class="{{ $si['text'] }} font-mono">{{ $si['count'] }} sesi ({{ $pct }}%)</span>
                                </div>
                                <div class="w-full bg-surface-muted rounded h-2 overflow-hidden">
                                    <div class="{{ $si['bar'] }} h-full rounded transition-all" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Reschedule & Pipeline Summary Footer -->
                <div class="mt-5 pt-3.5 border-t border-border grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 text-xs">
                    <div class="bg-surface-muted/60 p-3 rounded-md border border-border">
                        <span class="text-text-secondary block text-xs">Permintaan Ubah Jadwal:</span>
                        <div class="flex items-baseline gap-1.5 mt-0.5">
                            <span class="font-bold text-text-primary text-sm">{{ $operational['reschedule_count'] }} kali</span>
                            <span class="text-xs font-medium text-status-success">({{ $operational['reschedule_approved'] }} disetujui)</span>
                        </div>
                    </div>
                    <div class="bg-surface-muted/60 p-3 rounded-md border border-border">
                        <span class="text-text-secondary block text-xs">Jadwal Reservasi Mendatang:</span>
                        <div class="flex items-baseline gap-1.5 mt-0.5">
                            <span class="font-bold text-text-primary text-sm">{{ $operational['upcoming_pipeline'] }} booking</span>
                            <span class="text-xs font-medium text-text-secondary">terjadwal mendatang</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sub-Card 2: Pola Hari & Jam Pelayanan Klinik -->
            <div class="rounded-lg border border-border bg-surface-raised p-4 sm:p-6 shadow-none flex flex-col justify-between">
                <div>
                    <!-- Header Kartu -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 sm:mb-6 pb-3 sm:pb-4 border-b border-border/70">
                        <div>
                            <h3 class="text-sm font-bold text-text-primary tracking-tight">Pola Hari & Jam Layanan Klinik</h3>
                            <p class="text-xs text-text-secondary mt-0.5">Analisis dari <span class="font-semibold text-text-primary">{{ $schedules['total_completed_analyzed'] }}</span> tindakan selesai pada periode terpilih.</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 self-start sm:self-auto text-xs font-semibold text-text-primary bg-surface-muted px-2.5 py-1 rounded-md border border-border shrink-0">
                            <svg class="w-3.5 h-3.5 text-text-tertiary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Rerata: <span class="font-bold tabular-nums">{{ $schedules['avg_duration'] }}</span> Menit / Sesi
                        </span>
                    </div>

                    @php
                        $totalAnalyzed = max(1, (int) ($schedules['total_completed_analyzed'] ?? 0));
                        $maxDayCount = max(1, ...array_column($schedules['days'] ?? [], 'count') ?: [1]);
                        $maxHourCount = max(1, ...array_column($schedules['hours'] ?? [], 'count') ?: [1]);
                    @endphp

                    <!-- 2 Kolom Sejajar: Distribusi Hari di Kiri, Jam Sibuk di Kanan -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-7">
                        
                        <!-- Kolom 1: Distribusi Hari Pelayanan -->
                        <div class="flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-secondary">Distribusi Hari</h4>
                                    @if(!empty($schedules['peak_days']))
                                        <span class="text-xs font-semibold text-brand-primary bg-brand-primary/10 border border-brand-primary/20 px-2 py-0.5 rounded-sm inline-flex items-center gap-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-accent"></span>
                                            Tersibuk: {{ implode(' & ', $schedules['peak_days']) }}
                                        </span>
                                    @endif
                                </div>

                                <!-- Spark-Column Chart Canvas -->
                                <div class="pt-6 pb-2">
                                    <!-- Bar Container dengan baseline seragam -->
                                    <div class="h-28 flex items-end justify-between gap-1 sm:gap-2 px-1 border-b border-border/80">
                                        @foreach(($schedules['days'] ?? []) as $day)
                                            @php
                                                $count = (int) ($day['count'] ?? 0);
                                                $heightPct = $maxDayCount > 0 ? round(($count / $maxDayCount) * 100) : 0;
                                                $isPeak = in_array($day['label'], $schedules['peak_days'] ?? [], true) && $count > 0;
                                                $dayShare = round(($count / $totalAnalyzed) * 100);
                                            @endphp
                                            <div class="flex-1 flex flex-col items-center h-full justify-end group relative cursor-default" title="{{ $day['label'] }}: {{ $count }} sesi ({{ $dayShare }}%)">
                                                <!-- Angka Sesi di atas Batang -->
                                                <span class="text-xs font-bold tabular-nums mb-1 transition-transform {{ $isPeak ? 'text-brand-primary font-extrabold' : ($count > 0 ? 'text-text-secondary' : 'text-text-muted') }}">
                                                    {{ $count }}
                                                </span>

                                                <!-- Batang Visual -->
                                                <div class="w-full max-w-[28px] rounded-t-sm transition-all duration-300 {{ $isPeak ? 'bg-brand-primary border-t-2 border-accent shadow-none' : ($count > 0 ? 'bg-brand-primary/30 group-hover:bg-brand-primary/45' : 'bg-surface-muted/80') }}"
                                                     style="height: {{ $count > 0 ? max(12, $heightPct) : 4 }}%;">
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <!-- Label Nama Hari di Bawah Baseline -->
                                    <div class="flex items-center justify-between gap-1 sm:gap-2 px-1 pt-2">
                                        @foreach(($schedules['days'] ?? []) as $day)
                                            @php
                                                $count = (int) ($day['count'] ?? 0);
                                                $isPeak = in_array($day['label'], $schedules['peak_days'] ?? [], true) && $count > 0;
                                            @endphp
                                            <div class="flex-1 text-center">
                                                <span class="block text-xs uppercase tracking-tight {{ $isPeak ? 'font-bold text-brand-primary' : 'font-semibold text-text-secondary' }}">
                                                    {{ $day['short'] ?? substr($day['label'], 0, 3) }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Penanda Kelompok Hari -->
                                <div class="mt-2.5 pt-2 border-t border-border/50 flex items-center justify-between text-xs text-text-tertiary px-1">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand-primary/40"></span>
                                        Sen – Jum: Hari Kerja
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-text-tertiary/40"></span>
                                        Sab – Min: Akhir Pekan
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Kolom 2: Jam Sibuk Operasional -->
                        <div class="flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-secondary">Jam Sibuk Pelayanan</h4>
                                    @if(!empty($schedules['peak_hours']))
                                        <span class="text-xs font-semibold text-brand-primary bg-brand-primary/10 border border-brand-primary/20 px-2 py-0.5 rounded-sm inline-flex items-center gap-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-accent"></span>
                                            Puncak: {{ implode(' & ', $schedules['peak_hours']) }}
                                        </span>
                                    @endif
                                </div>

                                <!-- Daftar Rentang Jam Horizontal -->
                                <div class="space-y-2">
                                    @foreach(($schedules['hours'] ?? []) as $hour)
                                        @php
                                            $count = (int) ($hour['count'] ?? 0);
                                            $isPeakHour = in_array($hour['slot'], $schedules['peak_hours'] ?? [], true) && $count > 0;
                                            $hourPct = $maxHourCount > 0 ? round(($count / $maxHourCount) * 100) : 0;
                                            $hourShare = round(($count / $totalAnalyzed) * 100);
                                        @endphp
                                        <div class="flex items-center gap-2 sm:gap-2.5 rounded-md px-2 py-1.5 transition-colors {{ $isPeakHour ? 'bg-accent/10 border border-accent/30' : 'bg-surface-muted/30 border border-transparent hover:border-border/60' }}">
                                            <!-- Label Slot Waktu -->
                                            <div class="w-20 sm:w-22 shrink-0 flex items-center gap-1">
                                                <span class="text-xs sm:text-xs font-semibold tabular-nums {{ $isPeakHour ? 'text-brand-primary font-bold' : 'text-text-secondary' }}">
                                                    {{ str_replace(' - ', '–', $hour['slot']) }}
                                                </span>
                                            </div>

                                            <!-- Visual Horizontal Bar -->
                                            <div class="flex-1 bg-surface-muted rounded-full h-2 overflow-hidden flex items-center">
                                                <div class="h-full rounded-full transition-all duration-300 {{ $isPeakHour ? 'bg-brand-primary border-r-2 border-accent' : ($count > 0 ? 'bg-brand-primary/45' : 'bg-transparent') }}"
                                                     style="width: {{ $count > 0 ? max(8, $hourPct) : 0 }}%;">
                                                </div>
                                            </div>

                                            <!-- Metrik Sesi & Proporsi -->
                                            <div class="w-20 sm:w-22 text-right shrink-0">
                                                <span class="text-xs sm:text-xs font-mono font-bold tabular-nums {{ $isPeakHour ? 'text-brand-primary' : ($count > 0 ? 'text-text-primary' : 'text-text-muted') }}">
                                                    {{ $count }} <span class="font-sans font-normal text-xs text-text-secondary">sesi</span>
                                                </span>
                                                <span class="text-xs font-mono text-text-tertiary tabular-nums block sm:inline sm:ml-0.5">({{ $hourShare }}%)</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Footer Insight Operasional -->
                    <div class="mt-5 pt-3.5 border-t border-border">
                        <div class="rounded-md border border-border bg-surface-muted/40 p-3 sm:p-3.5 flex items-start gap-2.5">
                            <div class="shrink-0 mt-0.5 text-accent">
                                <svg class="w-4 h-4 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="text-xs text-text-secondary leading-relaxed">
                                <span class="font-bold text-text-primary">Insight Operasional:</span>
                                @if(!empty($schedules['peak_days']) && !empty($schedules['peak_hours']))
                                    Aktivitas klinik tertinggi terpusat pada hari <strong class="text-brand-primary">{{ implode(' & ', $schedules['peak_days']) }}</strong> pada rentang jam <strong class="text-brand-primary">{{ implode(' & ', $schedules['peak_hours']) }}</strong>. Disarankan memastikan kesiapan minimal 2 perawat/terapis dan dokter standby pada slot waktu tersebut guna meminimalkan waktu tunggu pasien.
                                @else
                                    Distribusi aktivitas perawatan masih tersebar merata. Lanjutkan pemantauan pada periode berikutnya untuk menentukan alokasi jadwal terapis dan dokter yang paling efektif.
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Pilar 3: Kinerja Perawatan & Inventori Skincare -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <!-- Top 5 Treatments -->
            <div class="rounded-lg border border-border bg-surface-raised p-4 sm:p-6 shadow-none">
                <div class="flex items-center justify-between mb-3 sm:mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-text-primary">5 Perawatan Medis Paling Populer</h3>
                        <p class="text-xs text-text-secondary">Peringkat tindakan selesai & kontribusi omzet.</p>
                    </div>
                    <span class="text-xs font-bold text-text-primary bg-surface-muted px-2 py-0.5 rounded border border-border">
                        Periode Aktif
                    </span>
                </div>

                <div class="divide-y divide-border-subtle">
                    @forelse($productsAndTreatments['top_treatments'] as $idx => $tt)
                        <div class="py-2.5 sm:py-3 flex items-center justify-between text-xs gap-3">
                            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                                <span class="w-6 h-6 rounded bg-surface-muted text-text-primary font-bold flex items-center justify-center text-xs shrink-0 border border-border">
                                    {{ $idx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <span class="font-bold text-text-primary block truncate">{{ $tt->name }}</span>
                                    <span class="text-text-secondary text-xs truncate block">
                                        {{ $tt->category?->name ?? 'Kategori Umum' }} • Rp {{ number_format($tt->normal_price, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-bold text-text-primary bg-surface-muted px-2 py-0.5 rounded text-xs block border border-border">
                                    {{ $tt->completed_count }} selesai
                                </span>
                                <span class="text-xs text-text-secondary font-mono mt-0.5 block tabular-nums">
                                    Rp {{ number_format($tt->total_revenue ?? 0, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-text-secondary">Belum ada treatment yang selesai pada periode ini.</p>
                    @endforelse
                </div>
            </div>

            <!-- Top 5 Products & Low Stock Radar -->
            <div class="rounded-lg border border-border bg-surface-raised p-4 sm:p-6 shadow-none flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3 sm:mb-4">
                        <div>
                            <h3 class="text-sm font-bold text-text-primary">5 Skincare Terlaris (Kasir POS)</h3>
                            <p class="text-xs text-text-secondary">Produk fisik lunas terbayar di meja kasir.</p>
                        </div>
                        <span class="text-xs font-bold text-status-success bg-surface-success px-2 py-0.5 rounded border border-border-default">
                            Lunas Terbayar
                        </span>
                    </div>

                    <!-- Products List -->
                    <div class="divide-y divide-border-subtle">
                        @forelse($productsAndTreatments['top_products'] as $idx => $tp)
                            <div class="py-2.5 sm:py-3 flex items-center justify-between text-xs gap-3">
                                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                                    <span class="w-6 h-6 rounded bg-surface-muted text-text-primary font-bold flex items-center justify-center text-xs shrink-0 border border-border">
                                        {{ $idx + 1 }}
                                    </span>
                                    <div class="min-w-0">
                                        <span class="font-bold text-text-primary block truncate">{{ $tp['name'] }}</span>
                                        <span class="text-text-secondary text-xs">Rp {{ number_format($tp['price'], 0, ',', '.') }}</span>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-bold text-status-success bg-surface-success px-2 py-0.5 rounded text-xs block border border-border-default">
                                        {{ $tp['total_qty'] }} unit terjual
                                    </span>
                                    <span class="text-xs text-text-secondary font-mono block mt-0.5 tabular-nums">
                                        Rp {{ number_format($tp['total_sales'], 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-text-secondary">Belum ada transaksi produk terbayar pada rentang ini.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Low Stock Alert Radar -->
                @if(count($productsAndTreatments['low_stock_products']) > 0)
                    <div class="mt-4 pt-3 border-t border-border bg-surface-danger/40 p-3 sm:p-3.5 rounded-md border border-border-danger">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-status-danger mb-2">
                            <x-ui.icon name="alert-triangle" size="xs" class="text-status-danger" />
                            <span>Peringatan Stok Menipis (Kondisi Hari Ini)</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap text-xs">
                            @foreach($productsAndTreatments['low_stock_products'] as $lsp)
                                <span class="px-2 py-1 rounded bg-surface-raised border border-border-danger text-text-primary text-xs font-medium shadow-none">
                                    {{ $lsp->name }}: <strong class="text-status-danger font-bold">{{ $lsp->stock }} pcs tersisa</strong>
                                </span>
                            @endforeach
                        </div>
                        <p class="text-xs text-text-secondary mt-2">
                            Rekomendasi tindakan: Koordinasikan pengadaan ulang barang untuk mencegah kekosongan stok.
                        </p>
                    </div>
                @endif
            </div>
        </div>

        <!-- 7. Pilar 4: Retensi Pasien & Ekosistem Loyalitas -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <!-- Member Retention & Booking Composition -->
            <div class="rounded-lg border border-border bg-surface-raised p-4 sm:p-6 shadow-none">
                <h3 class="text-sm font-bold text-text-primary mb-0.5">Retensi Pasien & Komposisi Kunjungan</h3>
                <p class="text-xs text-text-secondary mb-3 sm:mb-4">Tingkat kunjungan berulang member dan rasio pasien terdaftar vs tamu.</p>

                <div class="space-y-3 sm:space-y-4">
                    <!-- Repeat Rate Pod -->
                    <div class="bg-surface-muted/60 p-3.5 sm:p-4 rounded-md border border-border flex items-center justify-between">
                        <div>
                            <span class="text-xs text-text-secondary">Tingkat Pasien Kembali Berulang</span>
                            <p class="text-xl sm:text-2xl font-bold text-text-primary mt-0.5 tabular-nums">
                                {{ $memberInsights['repeat_rate'] }}%
                            </p>
                            <span class="text-xs text-text-secondary mt-0.5 block">
                                {{ $memberInsights['repeat_patients_count'] }} member telah selesai ≥ 2 kali treatment
                            </span>
                        </div>
                        <div class="h-10 w-10 rounded-md bg-surface-muted text-brand-primary flex items-center justify-center shrink-0 border border-border">
                            <x-ui.icon name="sparkles" size="sm" />
                        </div>
                    </div>

                    <!-- Member vs Guest Booking Proportion Bar -->
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1.5">
                            <span class="text-text-primary">Member Terdaftar ({{ $memberInsights['member_bookings'] }})</span>
                            <span class="text-text-secondary">Pasien Tamu ({{ $memberInsights['guest_bookings'] }})</span>
                        </div>
                        <div class="w-full bg-surface-muted rounded h-2.5 overflow-hidden flex">
                            <div class="bg-brand-primary h-full" style="width: {{ $memberInsights['member_booking_pct'] }}%"></div>
                            <div class="bg-brand-secondary/60 h-full" style="width: {{ $memberInsights['guest_booking_pct'] }}%"></div>
                        </div>
                        <div class="flex justify-between text-xs text-text-secondary mt-1.5">
                            <span><strong>{{ $memberInsights['member_booking_pct'] }}%</strong> Akun Member</span>
                            <span><strong>{{ $memberInsights['guest_booking_pct'] }}%</strong> Pasien Tamu</span>
                        </div>
                    </div>

                    <!-- Referral Program Insights -->
                    <div class="pt-3 border-t border-border">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-text-primary">Kinerja Program Referral</span>
                            <span class="text-xs text-text-secondary">Rekomendasi Member</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="bg-surface-muted/60 p-2 sm:p-2.5 rounded border border-border">
                                <span class="text-xs text-text-secondary block">Didaftarkan</span>
                                <span class="text-sm sm:text-base font-bold text-text-primary mt-0.5 block tabular-nums">
                                    {{ $memberInsights['total_referred_members'] }}
                                </span>
                                <span class="text-xs text-text-muted">Member baru</span>
                            </div>

                            <div class="bg-surface-muted/60 p-2 sm:p-2.5 rounded border border-border">
                                <span class="text-xs text-text-secondary block">Transaksi Selesai</span>
                                <span class="text-sm sm:text-base font-bold text-status-success mt-0.5 block tabular-nums">
                                    {{ $memberInsights['completed_referrals'] }}
                                </span>
                                <span class="text-xs text-text-muted">Kunjungan Ke-1</span>
                            </div>

                            <div class="bg-surface-muted/60 p-2 sm:p-2.5 rounded border border-border">
                                <span class="text-xs text-text-secondary block">Poin Cair</span>
                                <span class="text-sm sm:text-base font-bold text-status-warning mt-0.5 block tabular-nums">
                                    {{ number_format($memberInsights['referral_points_awarded']) }}
                                </span>
                                <span class="text-xs text-text-muted">Poin bonus</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tier Distribution & Point Circulation -->
            <div class="rounded-lg border border-border bg-surface-raised p-4 sm:p-6 shadow-none flex flex-col justify-between">
                <div>
                    <h3 class="text-sm font-bold text-text-primary mb-0.5">Distribusi Tier & Sirkulasi Poin</h3>
                    <p class="text-xs text-text-secondary mb-3 sm:mb-4">Komposisi tier keanggotaan dan perputaran poin reward.</p>

                    <!-- Tier Breakdown Progress Bars -->
                    <div class="space-y-2.5 pt-1">
                        @forelse($loyaltyInsights['tier_distribution'] as $td)
                            <div>
                                <div class="flex justify-between text-xs font-semibold mb-1">
                                    <span class="text-text-primary">{{ $td['name'] }} Tier (Min. {{ number_format($td['min_points']) }} Poin)</span>
                                    <span class="text-text-secondary font-mono">{{ number_format($td['count']) }} member ({{ $td['percentage'] }}%)</span>
                                </div>
                                <div class="w-full bg-surface-muted rounded h-2 overflow-hidden">
                                    <div class="bg-brand-primary h-full rounded transition-all" style="width: {{ max(5, $td['percentage']) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-text-secondary">Belum ada tier membership yang dikonfigurasi.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Points Circulation Pod -->
                <div class="mt-4 pt-3.5 border-t border-border">
                    <span class="text-xs font-bold text-text-primary mb-2 block">Peredaran Poin & Cadangan Diskon</span>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-center text-xs">
                        <div class="p-2 sm:p-2.5 bg-surface-success rounded border border-border-default">
                            <span class="text-xs font-bold text-status-success block">Diterbitkan</span>
                            <span class="text-sm sm:text-base font-bold text-status-success mt-0.5 block tabular-nums">
                                +{{ number_format($kpis['points']['earned']) }}
                            </span>
                            <span class="text-xs text-status-success">Poin reward</span>
                        </div>

                        <div class="p-2 sm:p-2.5 bg-surface-danger rounded border border-border-danger">
                            <span class="text-xs font-bold text-status-danger block">Ditukarkan</span>
                            <span class="text-sm sm:text-base font-bold text-status-danger mt-0.5 block tabular-nums">
                                -{{ number_format($kpis['points']['redeemed']) }}
                            </span>
                            <span class="text-xs text-status-danger">Diskon kasir</span>
                        </div>

                        <div class="p-2 sm:p-2.5 bg-surface-muted rounded border border-border col-span-2 sm:col-span-1">
                            <span class="text-xs font-bold text-text-primary block">Poin Beredar</span>
                            <span class="text-sm sm:text-base font-bold text-text-primary mt-0.5 block tabular-nums">
                                {{ number_format($loyaltyInsights['points_in_circulation'] ?? 0) }}
                            </span>
                            <span class="text-xs text-text-muted">Siap ditukar</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 8. Transparansi Data & Batasan Operasional -->
        <div class="rounded-lg border border-dashed border-border bg-surface-raised/80 p-4 sm:p-5 shadow-none">
            <div class="flex items-start gap-2.5 sm:gap-3">
                <div class="w-8 h-8 rounded-md bg-surface-muted text-brand-primary flex items-center justify-center shrink-0 mt-0.5 border border-border">
                    <x-ui.icon name="shield-check" size="sm" />
                </div>
                <div class="text-xs text-text-secondary space-y-1">
                    <h4 class="font-bold text-text-primary text-xs sm:text-sm">Transparansi Data & Ketentuan Analitik Eksekutif</h4>
                    <p class="leading-relaxed">
                        • <strong>Pendapatan Realisasi:</strong> Merupakan total pendapatan kotor dari seluruh invoice treatment dan penjualan produk berstatus lunas. Biaya operasional dan HPP obat/skincare belum dimasukkan dalam kalkulasi ini.
                    </p>
                    <p class="leading-relaxed">
                        • <strong>Rata-Rata Nilai Transaksi:</strong> Dihitung dari rasio total omzet terbayar dibagi akumulasi seluruh invoice lunas (tindakan terjadwal dan transaksi langsung di kasir POS).
                    </p>
                    <p class="leading-relaxed">
                        • <strong>Kehadiran Pasien:</strong> Analisis mencakup konversi selesai, penolakan, dan pembatalan resmi; sistem belum menerapkan penanda khusus <em>no-show</em> (mangkir tanpa kabar).
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Alpine.js + ApexCharts Controller Script -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('analyticsChart', (config) => ({
                activeMetric: 'revenue',
                chart: null,
                categories: config.categories || [],
                revenueSeries: config.revenueSeries || [],
                priorRevenueSeries: config.priorRevenueSeries || [],
                bookingSeries: config.bookingSeries || [],
                priorBookingSeries: config.priorBookingSeries || [],

                init() {
                    this.$nextTick(() => {
                        this.renderChart();
                    });
                },

                renderChart() {
                    const targetEl = this.$refs.chartContainer;
                    if (!targetEl) return;

                    const Apex = window.ApexCharts;
                    if (!Apex) {
                        setTimeout(() => this.renderChart(), 100);
                        return;
                    }

                    if (this.chart) {
                        this.chart.destroy();
                    }

                    const isRevenue = this.activeMetric === 'revenue';
                    const curData = isRevenue ? this.revenueSeries : this.bookingSeries;
                    const priorData = isRevenue ? this.priorRevenueSeries : this.priorBookingSeries;
                    const primaryColor = '#1F3D57'; // Deep Navy
                    const benchmarkColor = '#8FA3B5'; // Slate Taupe

                    const options = {
                        series: [
                            {
                                name: isRevenue ? 'Pendapatan (Periode Ini)' : 'Treatment Selesai (Periode Ini)',
                                data: curData
                            },
                            {
                                name: isRevenue ? 'Pendapatan (Periode Lalu)' : 'Treatment Selesai (Periode Lalu)',
                                data: priorData
                            }
                        ],
                        chart: {
                            type: 'area',
                            height: 300,
                            toolbar: { show: false },
                            zoom: { enabled: false },
                            fontFamily: 'Plus Jakarta Sans, sans-serif',
                            animations: {
                                enabled: true,
                                easing: 'easeinout',
                                speed: 600,
                            }
                        },
                        colors: [primaryColor, benchmarkColor],
                        stroke: {
                            curve: 'smooth',
                            width: [2.5, 2.0],
                            dashArray: [0, 5]
                        },
                        fill: {
                            type: ['gradient', 'solid'],
                            gradient: {
                                shadeIntensity: 1,
                                opacityFrom: 0.35,
                                opacityTo: 0.02,
                                stops: [0, 95, 100]
                            },
                            opacity: [0.35, 0]
                        },
                        dataLabels: { enabled: false },
                        legend: { show: false },
                        grid: {
                            borderColor: '#E8E3D7',
                            strokeDashArray: 4,
                            padding: { left: 8, right: 8, top: 10, bottom: 0 }
                        },
                        xaxis: {
                            categories: this.categories,
                            labels: {
                                style: {
                                    colors: '#5A6F82',
                                    fontSize: '11px',
                                    fontWeight: 500
                                },
                                rotate: 0,
                                hideOverlappingLabels: true
                            },
                            axisBorder: { show: false },
                            axisTicks: { show: false }
                        },
                        yaxis: {
                            labels: {
                                style: {
                                    colors: '#5A6F82',
                                    fontSize: '11px',
                                    fontWeight: 500
                                },
                                formatter: (val) => {
                                    if (isRevenue) {
                                        if (val >= 1000000) return (val / 1000000).toFixed(1) + ' jt';
                                        if (val >= 1000) return (val / 1000).toFixed(0) + ' rb';
                                        return val.toLocaleString('id-ID');
                                    }
                                    return Math.round(val);
                                }
                            }
                        },
                        tooltip: {
                            theme: 'dark',
                            style: {
                                fontSize: '11px',
                                fontFamily: 'Plus Jakarta Sans, sans-serif'
                            },
                            y: {
                                formatter: (val) => {
                                    if (isRevenue) {
                                        return 'Rp ' + Number(val).toLocaleString('id-ID');
                                    }
                                    return val + ' sesi selesai';
                                }
                            }
                        },
                        markers: {
                            size: [3.5, 0],
                            colors: ['#fff'],
                            strokeColors: primaryColor,
                            strokeWidth: 2,
                            hover: { size: 5.5 }
                        }
                    };

                    this.chart = new Apex(targetEl, options);
                    this.chart.render();
                },

                setMetric(metric) {
                    if (this.activeMetric === metric) return;
                    this.activeMetric = metric;
                    this.renderChart();
                }
            }));
        });
    </script>
@endsection
