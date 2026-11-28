@extends('layouts.admin')

@section('content')
<script>
    function testimonialManagerData() {
        return {
            showCreateModal: false,
            showEditModal: false,
            editTestimonial: {
                id: null,
                title: '',
                category: '',
                treatment_id: '',
                rating: 5,
                body: '',
                testimonial_at: '',
                is_published: true,
                is_name_masked: false
            },
            openEdit(t) {
                this.editTestimonial = {
                    id: t.id,
                    title: t.title,
                    category: t.category || '',
                    treatment_id: t.treatment_id || '',
                    rating: t.rating || 5,
                    body: t.body || '',
                    testimonial_at: t.testimonial_at ? t.testimonial_at.slice(0, 10) : '',
                    is_published: Boolean(t.is_published),
                    is_name_masked: Boolean(t.is_name_masked)
                };
                this.showEditModal = true;
            },

            // Custom Confirmation Modal
            confirmModal: {
                open: false,
                title: '',
                message: '',
                submessage: '',
                confirmText: 'Ya, hapus',
                cancelText: 'Batal',
                type: 'danger',
                actionUrl: '',
                method: 'DELETE'
            },
            confirmDeleteTestimonial(id, title) {
                this.confirmModal = {
                    open: true,
                    title: 'Hapus testimoni pasien',
                    message: `Apakah Anda yakin ingin menghapus testimoni "${title}"?`,
                    submessage: 'Testimoni ini akan dihapus secara permanen dan tidak akan ditampilkan lagi pada website klinik.',
                    confirmText: 'Ya, hapus testimoni',
                    cancelText: 'Batal',
                    type: 'danger',
                    actionUrl: '{{ url('admin/testimonials') }}/' + id,
                    method: 'DELETE'
                };
            },
            submitConfirmForm() {
                const form = this.$refs.customConfirmForm;
                form.action = this.confirmModal.actionUrl;
                this.$refs.customConfirmMethod.value = this.confirmModal.method;
                form.submit();
            }
        };
    }
</script>

<div x-data="testimonialManagerData()" class="space-y-6">

    {{-- Page Header --}}
    <x-admin.page-header 
        title="Moderasi ulasan & testimoni" 
        subtitle="Kurasi ulasan nyata pasien klinik sebelum ditampilkan pada halaman publik klinik."
    >
        <x-slot name="actions">
            <x-ui.button 
                type="button" 
                @click="showCreateModal = true"
                variant="primary"
                size="sm"
                iconLeft="plus"
            >
                <span>Input testimoni manual</span>
            </x-ui.button>
        </x-slot>
    </x-admin.page-header>

    {{-- Feedback Messages --}}
    @if(session('success'))
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-transition 
            class="rounded-lg border border-success/30 bg-success-subtle p-4 shadow-none flex items-center justify-between gap-3 text-xs"
        >
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-success-subtle text-success flex items-center justify-center shrink-0 shadow-none">
                    <x-ui.icon name="check" size="sm" />
                </div>
                <div>
                    <h4 class="font-bold text-success text-xs">Berhasil</h4>
                    <p class="text-success mt-0.5 leading-relaxed">{{ session('success') }}</p>
                </div>
            </div>
            <button 
                type="button" 
                @click="show = false" 
                class="w-7 h-7 rounded-lg text-success hover:bg-success-subtle/80 flex items-center justify-center transition-colors cursor-pointer"
                title="Tutup notifikasi"
            >
                <x-ui.icon name="x" size="xs" />
            </button>
        </div>
    @endif

    @if(session('error'))
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-transition 
            class="rounded-lg border border-danger/30 bg-danger-subtle p-4 shadow-none flex items-center justify-between gap-3 text-xs"
        >
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-danger-subtle text-danger flex items-center justify-center shrink-0 shadow-none">
                    <x-ui.icon name="alert-triangle" size="sm" />
                </div>
                <div>
                    <h4 class="font-bold text-danger text-xs">Perhatian</h4>
                    <p class="text-danger mt-0.5 leading-relaxed">{{ session('error') }}</p>
                </div>
            </div>
            <button 
                type="button" 
                @click="show = false" 
                class="w-7 h-7 rounded-lg text-danger hover:bg-danger-subtle/80 flex items-center justify-center transition-colors cursor-pointer"
                title="Tutup notifikasi"
            >
                <x-ui.icon name="x" size="xs" />
            </button>
        </div>
    @endif

    {{-- KPI Strip (C2 Spec: 4 Kolom Terpadu Garis Rambut) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 bg-surface-raised border border-border-default rounded-lg overflow-hidden divide-y sm:divide-y-0 sm:divide-x divide-border-default">
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Total testimoni</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['total'] }}</span>
                <span class="text-xs text-muted">ulasan</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Seluruh ulasan terdata</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Menunggu review</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums {{ $stats['pending'] > 0 ? 'text-warning' : 'text-text-primary' }}">{{ $stats['pending'] }}</span>
                <span class="text-xs text-muted">pending</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Perlu moderasi admin</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Telah disetujui</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['approved'] }}</span>
                <span class="text-xs text-muted">tayang</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Tampil di beranda &amp; publik</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Rata-rata rating</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['average_rating'] }} / 5.0</span>
                <span class="text-xs text-muted">bintang</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Indeks kepuasan pasien</span>
        </div>
    </div>

    {{-- Filter Toolbar --}}
    <div class="bg-surface-raised border border-border-default rounded-lg p-4 flex flex-col gap-3">
        <form action="{{ route('admin.testimonials.index') }}" method="GET" class="flex-1 flex flex-col sm:flex-row items-center gap-3">
            <input type="hidden" name="source" value="{{ $source }}">
            <div class="relative w-full sm:w-80">
                <x-ui.icon name="search" size="xs" class="absolute left-3 top-2.5 text-muted pointer-events-none" />
                <input 
                    type="search" 
                    name="search" 
                    value="{{ $search }}" 
                    placeholder="Cari nama pasien atau kata kunci..." 
                    class="w-full h-9 rounded-md border border-border bg-surface-raised py-2 pl-9 pr-4 text-xs text-text-primary placeholder:text-muted focus:border-foreground focus:outline-none"
                />
            </div>

            <div class="flex items-center gap-1.5 overflow-x-auto w-full sm:w-auto">
                <a href="{{ route('admin.testimonials.index', ['status' => 'all', 'source' => $source, 'search' => $search]) }}" class="px-3 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap transition-colors {{ $status === 'all' ? 'bg-foreground text-text-inverse' : 'bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted' }}">Semua</a>
                <a href="{{ route('admin.testimonials.index', ['status' => 'pending', 'source' => $source, 'search' => $search]) }}" class="px-3 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap transition-colors {{ $status === 'pending' ? 'bg-foreground text-text-inverse' : 'bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted' }}">Perlu review ({{ $stats['pending'] }})</a>
                <a href="{{ route('admin.testimonials.index', ['status' => 'approved', 'source' => $source, 'search' => $search]) }}" class="px-3 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap transition-colors {{ $status === 'approved' ? 'bg-foreground text-text-inverse' : 'bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted' }}">Disetujui ({{ $stats['approved'] }})</a>
            </div>
        </form>
        <div class="flex flex-wrap items-center gap-1.5 border-t border-border pt-3">
            <span class="mr-1 text-xs font-semibold text-muted">Asal ulasan:</span>
            <a href="{{ route('admin.testimonials.index', ['status' => $status, 'source' => 'all', 'search' => $search]) }}" class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors {{ $source === 'all' ? 'bg-foreground text-text-inverse font-semibold' : 'bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted' }}">Semua</a>
            <a href="{{ route('admin.testimonials.index', ['status' => $status, 'source' => 'manual', 'search' => $search]) }}" class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors {{ $source === 'manual' ? 'bg-foreground text-text-inverse font-semibold' : 'bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted' }}">Input admin ({{ $stats['manual'] }})</a>
            <a href="{{ route('admin.testimonials.index', ['status' => $status, 'source' => 'public', 'search' => $search]) }}" class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors {{ $source === 'public' ? 'bg-foreground text-text-inverse font-semibold' : 'bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted' }}">Pengunjung website ({{ $stats['public'] }})</a>
            <a href="{{ route('admin.testimonials.index', ['status' => $status, 'source' => 'member', 'search' => $search]) }}" class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors {{ $source === 'member' ? 'bg-foreground text-text-inverse font-semibold' : 'bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted' }}">Member ({{ $stats['member'] }})</a>
            <a href="{{ route('admin.testimonials.index', ['status' => $status, 'source' => 'verified', 'search' => $search]) }}" class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors {{ $source === 'verified' ? 'bg-foreground text-text-inverse font-semibold' : 'bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted' }}">Treatment selesai ({{ $stats['verified'] }})</a>
        </div>
    </div>

    {{-- Testimonials Table --}}
    <x-admin.data-table title="Daftar testimoni pasien" :total="count($testimonials)" standalone seamless defaultSort="newest">
        <x-slot name="headerActions">
            <div class="flex items-center gap-1.5">
                <label class="text-xs font-semibold text-muted whitespace-nowrap">Urutkan:</label>
                <select x-model="sortBy" class="px-2.5 py-1.5 rounded-md border border-border bg-surface text-text-primary text-xs focus:outline-none focus:border-foreground font-medium cursor-pointer">
                    <option value="newest">Waktu (Terbaru)</option>
                    <option value="oldest">Waktu (Terlama)</option>
                    <option value="num_desc">Rating tertinggi (Bintang 5)</option>
                    <option value="num_asc">Rating terendah</option>
                    <option value="name_asc">Nama pasien (A - Z)</option>
                    <option value="name_desc">Nama pasien (Z - A)</option>
                </select>
            </div>
        </x-slot>
        <thead>
            <tr class="border-b border-border bg-surface-muted text-xs font-semibold text-muted">
                <th class="py-3.5 px-4">Nama pasien</th>
                <th class="py-3.5 px-4">Asal ulasan</th>
                <th class="py-3.5 px-4">Waktu testimoni</th>
                <th class="py-3.5 px-4">Layanan terkait</th>
                <th class="py-3.5 px-4">Rating</th>
                <th class="py-3.5 px-4">Isi testimoni</th>
                <th class="py-3.5 px-4">Status publikasi</th>
                <th class="py-3.5 px-4 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border-subtle font-medium text-xs">
            @forelse($testimonials as $t)
                <tr 
                    data-sort-date="{{ ($t->testimonial_at ?? $t->created_at)?->timestamp }}"
                    data-sort-name="{{ $t->title }}"
                    data-sort-num="{{ $t->rating }}"
                    data-sort-status="{{ $t->is_published ? 'published' : 'pending' }}"
                    class="hover:bg-surface-muted/50 transition-colors"
                >
                    <td class="py-3.5 px-4 font-bold text-text-primary whitespace-nowrap">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-full bg-surface-muted border border-border text-text-primary flex items-center justify-center font-bold text-xs uppercase shrink-0">
                                {{ substr($t->title, 0, 1) }}
                            </span>
                            <span>{{ $t->title }}</span>
                        </div>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        @php
                            $sourceClasses = match ($t->source) {
                                'admin' => 'bg-surface-muted text-text-primary border-border-default',
                                'public' => 'bg-surface-info text-brand-primary border-border-info',
                                'member' => 'bg-surface-info text-brand-primary border-border-info',
                                default => 'bg-surface-muted text-text-secondary border-border-default',
                            };
                        @endphp
                        <span class="inline-flex rounded-sm border px-2 py-0.5 text-xs font-semibold {{ $sourceClasses }}">{{ $t->source_label }}</span>
                        @if($t->is_treatment_verified)
                            <span class="mt-1 inline-flex items-center gap-1 rounded-sm bg-surface-success px-2 py-0.5 text-xs font-semibold text-success border border-border-success">
                                <x-ui.icon name="check" size="xs" />
                                <span>Treatment selesai</span>
                            </span>
                        @elseif($t->source === 'member')
                            <span class="mt-1 block text-xs text-muted">Belum terverifikasi</span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap text-muted">
                        {{ ($t->testimonial_at ?? $t->created_at)?->translatedFormat('d M Y, H:i') ?? '-' }}
                    </td>
                    <td class="py-3.5 px-4 text-text-primary whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-sm text-xs font-semibold bg-surface-muted text-text-primary border border-border whitespace-nowrap">
                            {{ $t->treatment?->name ?: ($t->category ?: 'Perawatan umum') }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <div class="flex items-center text-warning">
                            @for($i = 1; $i <= 5; $i++)
                                <svg class="w-3.5 h-3.5 {{ $i <= $t->rating ? 'fill-current' : 'text-border-default fill-current' }}" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                            @endfor
                            <span class="ml-1 text-text-primary font-bold text-xs">({{ $t->rating }})</span>
                        </div>
                    </td>
                    <td class="py-3.5 px-4 text-muted max-w-xs">
                        <p class="line-clamp-3 leading-relaxed">"{{ $t->body }}"</p>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap space-y-1">
                        @if($t->is_published)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-sm text-xs font-bold bg-success-subtle text-success border border-success/30">
                                <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                                Disetujui
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-sm text-xs font-bold bg-warning-subtle text-warning border border-warning/30">
                                Menunggu review
                            </span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1.5">
                            <x-ui.table-action 
                                type="edit" 
                                @click="openEdit({{ json_encode($t) }})" 
                            />

                            <form action="{{ route('admin.testimonials.toggle', $t) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <button 
                                    type="submit" 
                                    class="inline-flex h-7 items-center gap-1.5 rounded-md border px-2.5 text-xs font-semibold shadow-none transition cursor-pointer {{ $t->is_published ? 'border-warning/30 bg-warning-subtle text-warning hover:bg-warning-subtle/80 hover:border-warning/50' : 'border-success/30 bg-success-subtle text-success hover:bg-success-subtle/80 hover:border-success/50' }}"
                                    title="{{ $t->is_published ? 'Nonaktifkan dan sembunyikan testimoni' : 'Aktifkan dan setujui testimoni' }}"
                                >
                                    <x-ui.icon :name="$t->is_published ? 'eye-off' : 'check'" size="xs" />
                                    <span>{{ $t->is_published ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                </button>
                            </form>

                            <x-ui.table-action 
                                type="delete" 
                                @click="confirmDeleteTestimonial({{ $t->id }}, '{{ addslashes($t->title) }}')" 
                                title="Hapus testimoni ini" 
                            />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <x-ui.empty-state 
                            icon="star" 
                            title="Belum ada testimoni" 
                            description="Belum ada ulasan pasien yang masuk atau disetujui untuk ditampilkan." 
                            actionText="Input testimoni manual"
                            actionClick="showCreateModal = true"
                        />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.data-table>

    {{-- MODAL INPUT TESTIMONI MANUAL --}}
    <div 
        x-show="showCreateModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.outside="showCreateModal = false"
            class="bg-surface-raised rounded-lg max-h-[90vh] max-w-lg w-full overflow-y-auto p-6 shadow-overlay border border-border-default space-y-4 text-text-primary"
        >
            <div class="flex items-center justify-between border-b border-border-default pb-3.5">
                <div>
                    <h3 class="font-bold text-base text-text-primary">Input testimoni pasien manual</h3>
                    <p class="text-xs text-text-secondary mt-0.5">Hanya masukkan ulasan nyata dari pasien dengan persetujuan nama & ulasan.</p>
                </div>
                <button 
                    type="button" 
                    @click="showCreateModal = false" 
                    class="h-8 w-8 flex items-center justify-center rounded-md text-text-muted hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                    title="Tutup dialog"
                >
                    <x-ui.icon name="x" size="sm" />
                </button>
            </div>

            <form action="{{ route('admin.testimonials.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Nama pasien *</label>
                    <input type="text" name="title" required placeholder="Contoh: Nadia Putri" class="w-full rounded-md border border-border-control bg-surface p-2.5 text-xs text-text-primary placeholder:text-text-muted focus:outline-none focus:border-brand-primary" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Treatment / layanan terkait</label>
                    <select name="treatment_id" class="w-full rounded-md border border-border-control bg-surface p-2.5 text-xs text-text-primary cursor-pointer focus:outline-none focus:border-brand-primary">
                        <option value="">Pilih treatment</option>
                        @foreach($treatments as $treatment)
                            <option value="{{ $treatment->id }}">{{ $treatment->name }}{{ $treatment->status !== 'active' ? ' (Arsip)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-ui.date-picker 
                        name="testimonial_at"
                        label="Tanggal testimoni"
                        required
                        max="today"
                        mode="past"
                        value="{{ now()->format('Y-m-d') }}"
                    />
                    <p class="mt-1 text-xs text-text-muted">Atur tanggal pasien menyampaikan ulasan.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Rating kepuasan *</label>
                    <select name="rating" required class="w-full rounded-md border border-border-control bg-surface p-2.5 text-xs text-text-primary cursor-pointer focus:outline-none focus:border-brand-primary">
                        <option value="5">5 Bintang (Sangat Puas)</option>
                        <option value="4">4 Bintang (Puas)</option>
                        <option value="3">3 Bintang (Cukup)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Isi testimoni / ulasan *</label>
                    <textarea name="body" required rows="3" placeholder="Tuliskan ulasan pasien..." class="w-full rounded-md border border-border-control bg-surface p-2.5 text-xs text-text-primary placeholder:text-text-muted focus:outline-none focus:border-brand-primary"></textarea>
                </div>

                <div class="flex items-center gap-4 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer">
                        <input type="checkbox" name="is_published" value="1" checked class="rounded text-brand-primary accent-brand-primary cursor-pointer" />
                        <span>Langsung terbitkan (Disetujui)</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer">
                        <input type="checkbox" name="is_name_masked" value="1" class="rounded text-brand-primary accent-brand-primary cursor-pointer" />
                        <span>Samarkan nama di publik</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2.5 pt-4 border-t border-border-default">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-md text-xs font-semibold text-text-muted hover:bg-surface-muted transition cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover transition shadow-none cursor-pointer">Simpan testimoni</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL EDIT TESTIMONI --}}
    <div 
        x-show="showEditModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.outside="showEditModal = false"
            class="bg-surface-raised rounded-lg max-w-lg w-full p-6 shadow-overlay border border-border-default space-y-4 text-text-primary"
        >
            <div class="flex items-center justify-between border-b border-border-default pb-3.5">
                <div>
                    <h3 class="font-bold text-base text-text-primary">Edit testimoni pasien</h3>
                    <p class="text-xs text-text-secondary mt-0.5">Perbarui ulasan atau status publikasi testimoni.</p>
                </div>
                <button 
                    type="button" 
                    @click="showEditModal = false" 
                    class="h-8 w-8 flex items-center justify-center rounded-md text-text-muted hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                    title="Tutup dialog"
                >
                    <x-ui.icon name="x" size="sm" />
                </button>
            </div>

            <form :action="'/admin/testimonials/' + editTestimonial.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Nama pasien *</label>
                    <input type="text" name="title" x-model="editTestimonial.title" required class="w-full rounded-md border border-border-control bg-surface p-2.5 text-xs text-text-primary focus:outline-none focus:border-brand-primary" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Treatment / layanan terkait</label>
                    <select name="treatment_id" x-model="editTestimonial.treatment_id" class="w-full rounded-md border border-border-control bg-surface p-2.5 text-xs text-text-primary cursor-pointer focus:outline-none focus:border-brand-primary">
                        <option value="">Tanpa treatment</option>
                        @foreach($treatments as $treatment)
                            <option value="{{ $treatment->id }}">{{ $treatment->name }}{{ $treatment->status !== 'active' ? ' (Arsip)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Rating kepuasan *</label>
                    <select name="rating" x-model="editTestimonial.rating" required class="w-full rounded-md border border-border-control bg-surface p-2.5 text-xs text-text-primary cursor-pointer focus:outline-none focus:border-brand-primary">
                        <option value="5">5 Bintang (Sangat Puas)</option>
                        <option value="4">4 Bintang (Puas)</option>
                        <option value="3">3 Bintang (Cukup)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Isi testimoni / ulasan *</label>
                    <textarea name="body" x-model="editTestimonial.body" required rows="3" class="w-full rounded-md border border-border-control bg-surface p-2.5 text-xs text-text-primary focus:outline-none focus:border-brand-primary"></textarea>
                </div>

                <div>
                    <x-ui.date-picker 
                        name="testimonial_at"
                        label="Tanggal testimoni"
                        model="editTestimonial.testimonial_at"
                        required
                        max="today"
                        mode="past"
                    />
                </div>

                <div class="flex items-center gap-4 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer">
                        <input type="checkbox" name="is_published" value="1" x-model="editTestimonial.is_published" class="rounded border-border-control text-brand-primary accent-brand-primary cursor-pointer" />
                        <span>Status publikasi (Disetujui)</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer">
                        <input type="checkbox" name="is_name_masked" value="1" x-model="editTestimonial.is_name_masked" class="rounded border-border-control text-brand-primary accent-brand-primary cursor-pointer" />
                        <span>Samarkan nama di publik</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2.5 pt-4 border-t border-border-default">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-lg text-xs font-semibold text-text-secondary hover:bg-surface-muted transition cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary-hover transition shadow-none cursor-pointer">Perbarui testimoni</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL KONFIRMASI HAPUS TESTIMONI --}}
    <div 
        x-show="confirmModal.open" 
        x-cloak 
        x-transition 
        class="fixed inset-0 z-[120] overflow-y-auto bg-brand-primary/60 flex items-center justify-center p-4"
    >
        <div 
            @click.away="confirmModal.open = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full overflow-hidden p-6 text-center space-y-4 relative"
        >
            <div class="mx-auto w-14 h-14 rounded-lg flex items-center justify-center shadow-none bg-danger-subtle border border-danger/30 text-danger">
                <x-ui.icon name="trash" size="lg" />
            </div>

            <div class="space-y-1.5">
                <h3 class="text-base font-sans font-bold text-text-primary" x-text="confirmModal.title"></h3>
                <p class="text-xs font-semibold text-text-primary leading-relaxed" x-text="confirmModal.message"></p>
            </div>

            <div class="p-3.5 rounded-lg border border-border bg-surface-muted text-left text-xs text-muted flex items-start gap-2.5">
                <x-ui.icon name="alert-circle" size="xs" class="text-muted shrink-0 mt-0.5" />
                <span x-text="confirmModal.submessage" class="leading-relaxed"></span>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button 
                    type="button" 
                    @click="confirmModal.open = false" 
                    class="flex-1 px-4 py-2.5 rounded-lg text-xs font-semibold text-text-primary border border-border bg-surface hover:bg-surface-muted transition-colors cursor-pointer"
                >
                    <span x-text="confirmModal.cancelText"></span>
                </button>
                <button 
                    type="button" 
                    @click="submitConfirmForm()" 
                    class="flex-1 px-4 py-2.5 rounded-lg text-xs font-semibold text-white shadow-none transition-colors cursor-pointer flex items-center justify-center gap-1.5 bg-danger hover:bg-danger/90"
                >
                    <x-ui.icon name="trash" size="xs" />
                    <span x-text="confirmModal.confirmText"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Hidden Form for Dynamic Programmatic Submissions -->
    <form 
        x-ref="customConfirmForm" 
        method="POST" 
        action="" 
        class="hidden"
    >
        @csrf
        <input type="hidden" name="_method" x-ref="customConfirmMethod" value="POST">
    </form>
</div>
@endsection
