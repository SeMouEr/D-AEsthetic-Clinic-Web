@extends('layouts.admin')

@section('content')
    <x-admin.page-header
        title="Laporan Operasional Klinik"
        subtitle="Tinjau performa operasional dan unduh laporan resmi klinik dalam format Excel (.xlsx) berstempel & rumus otomatis, atau file CSV."
    />

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-danger/30 bg-danger-subtle p-4 text-sm text-danger" role="alert">
            <p class="font-semibold">Periksa kembali filter laporan.</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="mb-6 rounded-lg border border-border-default bg-surface-raised p-5 shadow-none" aria-labelledby="report-period-heading">
        <div class="mb-4 flex flex-col gap-1">
            <h2 id="report-period-heading" class="text-sm font-bold text-text-primary">Periode laporan</h2>
            <p class="text-xs leading-relaxed text-text-secondary">Pilih rentang yang sama untuk ringkasan dan file CSV. Tanggal akhir pada rentang kustom ikut dihitung penuh.</p>
        </div>

        <form method="GET" action="{{ route('admin.reports') }}" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="period" class="mb-1.5 block text-xs font-semibold text-text-secondary">Pilihan periode</label>
                <select
                    id="period"
                    name="period"
                    class="w-full rounded-lg border border-border-default bg-surface-raised px-3 py-2.5 text-sm text-text-primary focus:border-border-default focus:outline-none focus:ring-2 focus:ring-focus/20"
                >
                    <option value="today" @selected($period === 'today')>Hari ini</option>
                    <option value="7_days" @selected($period === '7_days')>7 hari terakhir</option>
                    <option value="month" @selected($period === 'month')>Bulan ini</option>
                    <option value="last_month" @selected($period === 'last_month')>Bulan lalu</option>
                    <option value="year" @selected($period === 'year')>Tahun ini</option>
                    <option value="custom" @selected($period === 'custom')>Periode kustom</option>
                </select>
            </div>

            <div>
                <x-ui.date-picker 
                    id="start_date"
                    name="start_date"
                    label="Dari tanggal"
                    value="{{ $period === 'custom' ? request('start_date') : '' }}"
                    placeholder="Pilih tgl awal"
                    :error="$errors->first('start_date')"
                />
            </div>

            <div>
                <x-ui.date-picker 
                    id="end_date"
                    name="end_date"
                    label="Sampai tanggal"
                    value="{{ $period === 'custom' ? request('end_date') : '' }}"
                    placeholder="Pilih tgl akhir"
                    :error="$errors->first('end_date')"
                />
            </div>

            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-primary px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-primary focus:outline-none focus:ring-2 focus:ring-focus">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path d="M4 7h16M7 4v6m10-6v6M5 11h14v9H5z" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Terapkan
            </button>

            <a href="{{ route('admin.reports') }}" class="inline-flex items-center justify-center rounded-lg border border-border-default px-4 py-2.5 text-sm font-semibold text-text-secondary transition-colors hover:bg-surface-muted">
                Reset
            </a>
        </form>

        <div class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-border-default pt-3 text-xs">
            <span class="font-semibold text-text-secondary">{{ $stats['period_label'] }}</span>
            <span class="text-text-secondary">·</span>
            <span class="text-text-secondary">{{ $startDate->translatedFormat('d M Y') }} – {{ $endDate->translatedFormat('d M Y') }}</span>
        </div>
    </section>

    <section class="mb-6" aria-labelledby="report-summary-heading">
        <div class="mb-3">
            <h2 id="report-summary-heading" class="text-sm font-bold text-text-primary">Ringkasan periode</h2>
            <p class="mt-1 text-xs text-text-secondary">Setiap metrik mengikuti tanggal aktivitas masing-masing, sebagaimana dijelaskan di bawah.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-lg border border-border-default bg-surface-raised p-5 shadow-none">
                <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Pendapatan terbayar</p>
                <p class="mt-1 font-sans text-xl font-bold text-text-primary">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs leading-relaxed text-text-secondary">Pembayaran treatment & produk berdasarkan waktu bayar.</p>
            </article>

            <article class="rounded-lg border border-border-default bg-surface-raised p-5 shadow-none">
                <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Booking</p>
                <p class="mt-1 text-xl font-bold text-text-primary">{{ number_format($stats['total_bookings']) }} booking</p>
                <p class="mt-1 text-xs leading-relaxed text-text-secondary">{{ number_format($stats['completed_bookings']) }} selesai berdasarkan tanggal jadwal treatment.</p>
            </article>

            <article class="rounded-lg border border-border-default bg-surface-raised p-5 shadow-none">
                <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Member baru</p>
                <p class="mt-1 text-xl font-bold text-text-primary">+{{ number_format($stats['new_customers']) }}</p>
                <p class="mt-1 text-xs leading-relaxed text-text-secondary">Dihitung berdasarkan waktu akun dibuat.</p>
            </article>

            <article class="rounded-lg border border-border-default bg-surface-raised p-5 shadow-none">
                <p class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Mutasi & diskon poin</p>
                <p class="mt-1 text-xl font-bold text-warning">+{{ number_format($stats['points_issued']) }} / −{{ number_format($stats['points_redeemed']) }} poin</p>
                <p class="mt-1 text-xs leading-relaxed text-text-secondary">Total potongan: Rp {{ number_format($stats['points_discount_total'] ?? 0, 0, ',', '.') }}.</p>
            </article>
        </div>
    </section>

    <section class="mb-6 rounded-lg border border-border-subtle bg-surface-muted/50 p-5" aria-labelledby="report-export-heading">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[1fr_auto] lg:items-center">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-sm bg-brand-primary/10 px-2.5 py-0.5 text-xs font-semibold text-brand-primary mb-1.5">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Master Ekspor Seluruh Divisi
                </div>
                <h2 id="report-export-heading" class="text-base font-bold text-text-primary">Unduh Rekap Laporan Menyeluruh</h2>
                <p class="mt-1 text-xs leading-relaxed text-text-secondary">Dapatkan rekapitulasi operasional dan finansial klinik secara utuh dalam satu berkas resmi (multi-sheet Excel 7 divisi atau PDF eksekutif bertanda tangan).</p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                {{-- Master Multi-Sheet Excel (.xlsx) Form --}}
                <form method="GET" action="{{ route('admin.reports.export') }}" class="inline-flex">
                    <input type="hidden" name="period" value="{{ $period }}">
                    @if ($period === 'custom')
                        <input type="hidden" name="start_date" value="{{ $startDate->toDateString() }}">
                        <input type="hidden" name="end_date" value="{{ $endDate->toDateString() }}">
                    @endif
                    <input type="hidden" name="type" value="all">
                    <input type="hidden" name="format" value="xlsx">
                    
                    <button type="submit" class="inline-flex w-full sm:w-auto shrink-0 items-center justify-center gap-2 rounded-lg bg-brand-primary px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-primary/90 focus:outline-none focus:ring-2 focus:ring-focus/30" title="Unduh workbook Excel komprehensif 7 lembar kerja (Ringkasan Eksekutif & Seluruh Divisi)">
                        <svg class="h-4 w-4 text-success" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Unduh Excel Menyeluruh (.xlsx)</span>
                    </button>
                </form>

                {{-- Master Executive Report PDF (A4 Lanskap) --}}
                <a 
                    href="{{ route('admin.reports.pdf', array_filter(['type' => 'comprehensive', 'period' => $period, 'start_date' => $period === 'custom' ? $startDate->toDateString() : null, 'end_date' => $period === 'custom' ? $endDate->toDateString() : null])) }}" 
                    target="_blank"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-brand-primary bg-surface-raised px-4 py-2.5 text-sm font-semibold text-brand-primary transition-colors hover:bg-brand-primary hover:text-white focus:outline-none focus:ring-2 focus:ring-focus/30"
                    title="Cetak Laporan Eksekutif Lengkap Resmi Manajemen Berstempel (A4 Lanskap)"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M6 14h12v8H6z" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Cetak PDF Eksekutif</span>
                </a>
            </div>
        </div>
    </section>

    <section aria-labelledby="report-catalog-heading">
        <div class="mb-3">
            <h2 id="report-catalog-heading" class="text-sm font-bold text-text-primary">Katalog & jenis laporan spesifik</h2>
            <p class="mt-1 text-xs text-text-secondary">Pilih laporan divisi langsung untuk mengunduh format PDF resmi berstempel, Excel (.xlsx), atau CSV dengan periode yang sedang aktif.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($reports as $type => $report)
                <article class="flex flex-col rounded-lg border border-border-default bg-surface-raised p-5 shadow-none">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-sm font-bold text-text-primary">{{ $report['name'] }}</h3>
                        <div class="flex items-center gap-1.5 shrink-0">
                            {{-- Dedicated Module PDF --}}
                            <a 
                                href="{{ route('admin.reports.pdf', array_filter(['type' => $type, 'period' => $period, 'start_date' => $period === 'custom' ? $startDate->toDateString() : null, 'end_date' => $period === 'custom' ? $endDate->toDateString() : null])) }}" 
                                target="_blank"
                                class="inline-flex items-center gap-1 rounded border border-border-default bg-surface-raised px-2 py-1 text-xs font-medium text-brand-primary hover:border-brand-primary hover:bg-brand-primary/5 transition-colors"
                                title="Cetak {{ $report['name'] }} format PDF resmi"
                            >
                                <svg class="w-3 h-3 text-danger" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                <span>PDF</span>
                            </a>

                            {{-- Dedicated Module Excel --}}
                            <a 
                                href="{{ route('admin.reports.export', array_filter(['type' => $type, 'period' => $period, 'start_date' => $period === 'custom' ? $startDate->toDateString() : null, 'end_date' => $period === 'custom' ? $endDate->toDateString() : null, 'format' => 'xlsx'])) }}" 
                                class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-semibold text-brand-primary bg-brand-primary/10 hover:bg-brand-primary hover:text-white transition-colors"
                                title="Unduh {{ $report['name'] }} dalam format Excel (.xlsx)"
                            >
                                <svg class="w-3 h-3 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Excel</span>
                            </a>

                            {{-- Dedicated Module CSV --}}
                            <a 
                                href="{{ route('admin.reports.export', array_filter(['type' => $type, 'period' => $period, 'start_date' => $period === 'custom' ? $startDate->toDateString() : null, 'end_date' => $period === 'custom' ? $endDate->toDateString() : null, 'format' => 'csv'])) }}" 
                                class="inline-flex items-center rounded border border-border-default px-2 py-1 text-xs font-medium text-text-secondary hover:bg-surface-muted transition-colors"
                                title="Unduh {{ $report['name'] }} format CSV"
                            >
                                CSV
                            </a>
                        </div>
                    </div>
                    <p class="mt-2 flex-1 text-xs leading-relaxed text-text-secondary">{{ $report['description'] }}</p>
                    <div class="mt-4 border-t border-border-default pt-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-text-secondary">Dasar tanggal</p>
                        <p class="mt-1 text-xs leading-relaxed text-text-secondary">{{ $report['date_basis'] }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endsection
