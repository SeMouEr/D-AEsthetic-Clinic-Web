@props([
    'group' => 'evaluasi',
])

@if(auth()->user()?->isOwner())
    @php
        $tabs = match ($group) {
            'evaluasi' => [
                [
                    'step' => '1',
                    'label' => 'Persetujuan Staf',
                    'desc' => 'Setujui / koreksi angka staf',
                    'url' => route('kpi.kelola.verifikasi'),
                    'active' => request()->routeIs('kpi.kelola.verifikasi'),
                ],
                [
                    'step' => '2',
                    'label' => 'Isi Indikator Klinik',
                    'desc' => 'Isi sekaligus indikator Owner',
                    'url' => route('kpi.kelola.monitoring'),
                    'active' => request()->routeIs('kpi.kelola.monitoring'),
                ],
                [
                    'step' => '3',
                    'label' => 'Cek Lembar Unit & Staf',
                    'desc' => 'Tinjau lembar tiap unit/terapis',
                    'url' => route('kpi.sheet'),
                    'active' => request()->routeIs('kpi.sheet'),
                ],
                [
                    'step' => '4',
                    'label' => 'Omzet Bulanan Unit',
                    'desc' => 'Rekap pendapatan per bulan',
                    'url' => route('kpi.revenue'),
                    'active' => request()->routeIs('kpi.revenue'),
                ],
            ],
            'hasil' => [
                [
                    'step' => '1',
                    'label' => 'Rapor & Peringkat Unit',
                    'desc' => 'Skor 6 unit & individu Beautician',
                    'url' => route('kpi.kelola.rekap'),
                    'active' => request()->routeIs('kpi.kelola.rekap'),
                ],
                [
                    'step' => '2',
                    'label' => 'Kelola Reward, Bonus & PDF',
                    'desc' => 'Tunjangan, bonus tim, & cetak laporan',
                    'url' => route('kpi.kelola.reward'),
                    'active' => request()->routeIs('kpi.kelola.reward'),
                ],
            ],
            'pengaturan' => [
                [
                    'step' => '1',
                    'label' => 'Tahun & Target Utama',
                    'desc' => 'Target omzet & kunjungan tahunan',
                    'url' => route('kpi.kelola.periode'),
                    'active' => request()->routeIs('kpi.kelola.periode'),
                ],
                [
                    'step' => '2',
                    'label' => 'Staf & Unit Kerja',
                    'desc' => 'Akun staf, 6 unit, & plafon jabatan',
                    'url' => route('kpi.kelola.karyawan'),
                    'active' => request()->routeIs('kpi.kelola.karyawan', 'kpi.kelola.unit'),
                ],
                [
                    'step' => '3',
                    'label' => 'Indikator & Porsi Target',
                    'desc' => 'Bobot indikator & pembagian unit',
                    'url' => route('kpi.kelola.indikator'),
                    'active' => request()->routeIs('kpi.kelola.indikator', 'kpi.kelola.distribusi'),
                ],
                [
                    'step' => '4',
                    'label' => 'Aturan Nilai & Dokumen',
                    'desc' => 'Batas predikat & identitas cetak',
                    'url' => route('kpi.kelola.setting'),
                    'active' => request()->routeIs('kpi.kelola.setting'),
                ],
            ],
            default => [],
        };

        $groupTitle = match ($group) {
            'evaluasi' => 'Alur Evaluasi Triwulan',
            'hasil' => 'Rapor Capaian & Pembagian Reward',
            'pengaturan' => 'Urutan Pengaturan Awal Tahun',
            default => 'Alur Kerja Owner',
        };
    @endphp

    <div class="rounded-lg border border-border-default bg-surface-raised p-3 sm:p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">
                {{ $groupTitle }}
            </span>
            <a href="{{ route('kpi.dashboard') }}" class="text-xs font-semibold text-link hover:underline">
                Kembali ke Pusat Kendali KPI
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 {{ count($tabs) >= 4 ? 'xl:grid-cols-4' : 'xl:grid-cols-2' }} gap-2">
            @foreach($tabs as $tab)
                <a
                    href="{{ $tab['url'] }}"
                    class="flex items-start gap-2.5 rounded-md border p-2.5 sm:p-3 min-h-[44px] transition-colors {{ $tab['active'] ? 'border-brand-primary bg-brand-primary text-text-inverse' : 'border-border-default bg-surface hover:bg-surface-muted text-text-primary' }}"
                    @if($tab['active']) aria-current="step" @endif
                >
                    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-sm font-mono text-xs font-bold tabular-nums {{ $tab['active'] ? 'bg-surface-raised text-brand-primary' : 'bg-brand-primary/10 text-brand-primary' }}">
                        {{ $tab['step'] }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-bold leading-snug {{ $tab['active'] ? 'text-text-inverse' : 'text-text-primary' }}">
                            {{ $tab['label'] }}
                        </p>
                        <p class="text-xs leading-snug mt-0.5 {{ $tab['active'] ? 'text-text-inverse/80' : 'text-text-secondary' }}">
                            {{ $tab['desc'] }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>

        @if($group === 'pengaturan' && request()->routeIs('kpi.kelola.karyawan', 'kpi.kelola.unit'))
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-border-subtle">
                <span class="text-xs font-semibold text-text-secondary mr-1">Sub-menu Langkah 2:</span>
                <a
                    href="{{ route('kpi.kelola.karyawan') }}"
                    class="inline-flex items-center px-3 py-1.5 min-h-[40px] rounded-md text-xs font-semibold border transition-colors {{ request()->routeIs('kpi.kelola.karyawan') ? 'bg-brand-primary/10 border-brand-primary text-brand-primary font-bold' : 'bg-surface border-border-default text-text-secondary hover:text-text-primary' }}"
                >
                    Daftar Akun Staf KPI
                </a>
                <a
                    href="{{ route('kpi.kelola.unit') }}"
                    class="inline-flex items-center px-3 py-1.5 min-h-[40px] rounded-md text-xs font-semibold border transition-colors {{ request()->routeIs('kpi.kelola.unit') ? 'bg-brand-primary/10 border-brand-primary text-brand-primary font-bold' : 'bg-surface border-border-default text-text-secondary hover:text-text-primary' }}"
                >
                    Daftar 6 Unit Kerja
                </a>
            </div>
        @endif

        @if($group === 'pengaturan' && request()->routeIs('kpi.kelola.indikator', 'kpi.kelola.distribusi'))
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-border-subtle">
                <span class="text-xs font-semibold text-text-secondary mr-1">Sub-menu Langkah 3:</span>
                <a
                    href="{{ route('kpi.kelola.indikator') }}"
                    class="inline-flex items-center px-3 py-1.5 min-h-[40px] rounded-md text-xs font-semibold border transition-colors {{ request()->routeIs('kpi.kelola.indikator') ? 'bg-brand-primary/10 border-brand-primary text-brand-primary font-bold' : 'bg-surface border-border-default text-text-secondary hover:text-text-primary' }}"
                >
                    Daftar Indikator &amp; Bobot (100%)
                </a>
                <a
                    href="{{ route('kpi.kelola.distribusi') }}"
                    class="inline-flex items-center px-3 py-1.5 min-h-[40px] rounded-md text-xs font-semibold border transition-colors {{ request()->routeIs('kpi.kelola.distribusi') ? 'bg-brand-primary/10 border-brand-primary text-brand-primary font-bold' : 'bg-surface border-border-default text-text-secondary hover:text-text-primary' }}"
                >
                    Pembagian Porsi Unit &amp; Saling Bantu
                </a>
            </div>
        @endif
    </div>
@endif
