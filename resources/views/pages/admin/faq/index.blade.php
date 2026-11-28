@extends('layouts.admin')

@section('content')
<div x-data="{
    showCreateModal: false,
    showEditModal: false,
    editFaq: {
        id: null,
        title: '',
        body: '',
        category: 'Umum',
        sort_order: 1,
        is_published: true
    },
    openEdit(f) {
        this.editFaq = {
            id: f.id,
            title: f.title,
            body: f.body,
            category: f.category || 'Umum',
            sort_order: f.sort_order || 1,
            is_published: Boolean(f.is_published)
        };
        this.showEditModal = true;
    }
}" class="space-y-6">

    {{-- Page Header --}}
    <x-admin.page-header 
        title="FAQ (Pertanyaan umum)" 
        subtitle="Kelola daftar tanya-jawab umum seputar reservasi, produk, dan program membership."
    >
        <x-slot name="actions">
            <x-ui.button 
                type="button" 
                @click="showCreateModal = true"
                variant="primary"
                size="sm"
                iconLeft="plus"
            >
                <span>Tambah FAQ</span>
            </x-ui.button>
        </x-slot>
    </x-admin.page-header>

    {{-- Feedback Messages --}}
    @if(session('success'))
        <div role="status" class="rounded-lg border border-success/30 bg-success-subtle px-4 py-3 text-xs text-success flex items-center gap-2">
            <x-ui.icon name="check-circle" size="xs" class="text-success shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div role="alert" class="rounded-lg border border-danger/30 bg-danger-subtle px-4 py-3 text-xs text-danger flex items-center gap-2">
            <x-ui.icon name="alert-circle" size="xs" class="text-danger shrink-0" />
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- KPI Strip (C2 Spec: 4 Kolom Terpadu Garis Rambut) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 bg-surface-raised border border-border-default rounded-lg overflow-hidden divide-y sm:divide-y-0 sm:divide-x divide-border-default">
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Total FAQ</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['total'] }}</span>
                <span class="text-xs text-muted">pertanyaan</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Seluruh data tanya-jawab</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Aktif di website</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['published'] }}</span>
                <span class="text-xs text-muted">tayang</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Tampil di portal &amp; publik</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Pertanyaan Masuk</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['pending_questions'] }}</span>
                <span class="text-xs text-muted">masuk</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Dari pengunjung web</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Kategori topik</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['categories_count'] }}</span>
                <span class="text-xs text-muted">topik</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Topik bahasan klinik</span>
        </div>
    </div>

    <div 
        x-data="seamlessTable({ 
            perPage: 10, 
            defaultSort: '{{ $sortBy === 'sort_order' ? 'num_asc' : ($sortBy === 'newest' ? 'newest' : ($sortBy === 'oldest' ? 'oldest' : ($sortBy === 'title_asc' ? 'name_asc' : ($sortBy === 'title_desc' ? 'name_desc' : 'num_asc')))) }}',
            defaultStatus: '{{ $status }}',
            defaultCategory: '{{ $category }}',
            defaultSearch: '{{ $search }}'
        })"
        class="space-y-4"
    >
        {{-- Filter Toolbar (100% Seamless Client-Side) --}}
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 flex flex-wrap items-center gap-3">
            <div class="flex flex-1 flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-40">
                    <x-ui.icon name="search" size="xs" class="absolute left-3 top-2.5 text-muted pointer-events-none" />
                    <input
                        type="search"
                        x-model="searchQuery"
                        placeholder="Cari pertanyaan FAQ..."
                        class="w-full h-9 rounded-md border border-border bg-surface-raised py-2 pl-9 pr-4 text-xs text-text-primary placeholder:text-muted focus:border-foreground focus:outline-none font-normal"
                    />
                </div>
                <select x-model="selectedCategory" class="h-9 rounded-md border border-border bg-surface-raised px-3 text-xs text-text-primary cursor-pointer focus:border-foreground focus:outline-none">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>
                <select x-model="selectedStatus" class="h-9 rounded-md border border-border bg-surface-raised px-3 text-xs text-text-primary cursor-pointer focus:border-foreground focus:outline-none">
                    <option value="">Semua status</option>
                    <option value="incoming">Pertanyaan masuk</option>
                    <option value="published">Ditampilkan</option>
                    <option value="draft">Draf</option>
                </select>
                <select x-model="sortBy" class="h-9 rounded-md border border-border bg-surface-raised px-3 text-xs text-text-primary cursor-pointer focus:border-foreground focus:outline-none">
                    <option value="num_asc">Urutan tampil</option>
                    <option value="newest">Terbaru dibuat</option>
                    <option value="oldest">Terlama dibuat</option>
                    <option value="name_asc">Judul A–Z</option>
                    <option value="name_desc">Judul Z–A</option>
                </select>

                <button 
                    type="button"
                    x-show="searchQuery || (selectedCategory && selectedCategory !== '') || (selectedStatus && selectedStatus !== '') || (sortBy !== 'num_asc')" 
                    @click="resetFilters(); sortBy = 'num_asc';"
                    class="h-9 px-3.5 inline-flex items-center justify-center rounded-md border border-border text-xs font-medium text-muted hover:text-text-primary hover:bg-surface-muted transition-colors touch-manipulation cursor-pointer"
                >
                    Reset
                </button>
            </div>
        </div>

        {{-- FAQs Table --}}
        <x-admin.data-table title="Daftar tanya jawab (FAQ)" :total="count($faqs)" seamless defaultSort="num_asc">
            <thead>
                <tr class="border-b border-border bg-surface-muted text-xs font-semibold text-muted">
                    <th class="py-3.5 px-4 w-28">Urutan</th>
                    <th class="py-3.5 px-4">Pertanyaan</th>
                    <th class="py-3.5 px-4">Kategori</th>
                    <th class="py-3.5 px-4">Jawaban singkat</th>
                    <th class="py-3.5 px-4 whitespace-nowrap">Dibuat</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle font-medium text-xs">
                @forelse($faqs as $f)
                    @php
                        $faqStatus = $f->source === 'public_question' && !$f->is_published ? 'incoming' : ($f->is_published ? 'published' : 'draft');
                    @endphp
                    <tr 
                        data-sort-name="{{ $f->title }}"
                        data-sort-date="{{ $f->created_at?->timestamp }}"
                        data-sort-num="{{ (int) $f->sort_order }}"
                        data-sort-status="{{ $faqStatus }}"
                        data-filter-status="{{ $faqStatus }}"
                        data-filter-category="{{ $f->category }}"
                        class="hover:bg-surface-muted/50 transition-colors"
                    >
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <x-ui.sequence-order 
                            :order="$f->sort_order" 
                            :up-url="route('admin.faq.move-up', $f)" 
                            :down-url="route('admin.faq.move-down', $f)" 
                            :is-first="$loop->first" 
                            :is-last="$loop->last" 
                            layout="horizontal"
                            :name="$f->title"
                        />
                    </td>
                    <td class="py-3.5 px-4 font-bold text-text-primary">
                        {{ $f->title }}
                        @if($f->source === 'public_question')
                            <span class="mt-1 block text-xs font-semibold text-warning">Pertanyaan dari pengunjung</span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-sm text-xs font-semibold bg-surface-muted text-text-primary border border-border whitespace-nowrap">
                            {{ $f->category }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-muted max-w-sm">
                        <p class="line-clamp-2 leading-relaxed {{ blank($f->body) ? 'italic text-warning' : '' }}">{{ $f->body ?: 'Belum dijawab' }}</p>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap text-muted">
                        <span class="block text-xs font-medium text-text-primary">{{ $f->created_at->translatedFormat('d M Y') }}</span>
                        <span class="block text-xs text-muted">{{ $f->created_at->translatedFormat('H:i') }} WIB</span>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-sm text-xs font-semibold border whitespace-nowrap {{ $f->is_published ? 'bg-success-subtle text-success border-success/30' : ($f->source === 'public_question' && blank($f->body) ? 'bg-warning-subtle text-warning border-warning/30' : 'bg-surface-muted text-muted border-border') }}">
                            {{ $f->is_published ? 'Published' : ($f->source === 'public_question' && blank($f->body) ? 'Menunggu jawaban' : 'Draf') }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1.5">
                            <x-ui.table-action 
                                type="edit" 
                                @click="openEdit({{ json_encode($f) }})" 
                            />

                            <form action="{{ route('admin.faq.toggle', $f) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit" 
                                    @disabled(! $f->is_published && blank($f->body))
                                    class="inline-flex h-8 items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold shadow-none transition cursor-pointer disabled:cursor-not-allowed disabled:opacity-50 {{ $f->is_published ? 'border-warning/30 bg-warning-subtle text-warning hover:bg-warning-subtle/80 hover:border-warning/50' : 'border-success/30 bg-success-subtle text-success hover:bg-success-subtle/80 hover:border-success/50' }}"
                                    title="{{ ! $f->is_published && blank($f->body) ? 'Tambahkan jawaban melalui tombol edit terlebih dahulu' : ($f->is_published ? 'Nonaktifkan dan jadikan draf' : 'Aktifkan dan publikasikan FAQ') }}"
                                >
                                    <x-ui.icon :name="$f->is_published ? 'eye-off' : 'check'" size="xs" />
                                    <span>{{ ! $f->is_published && blank($f->body) ? 'Jawab dulu' : ($f->is_published ? 'Nonaktifkan' : 'Aktifkan') }}</span>
                                </button>
                            </form>

                            <form action="{{ route('admin.faq.destroy', $f) }}" method="POST" class="inline" data-confirm-variant="danger" data-confirm="Hapus FAQ ini?">
                                @csrf
                                @method('DELETE')
                                <x-ui.table-action 
                                    type="delete" 
                                    typeAttr="submit" 
                                    title="Hapus FAQ ini" 
                                />
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-ui.empty-state 
                            icon="help-circle" 
                            title="Belum ada FAQ" 
                            description="Tambahkan pertanyaan yang sering diajukan pasien beserta jawabannya." 
                            actionText="Tambah FAQ"
                            actionClick="showCreateModal = true"
                        />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.data-table>
    </div>

    {{-- MODAL TAMBAH FAQ --}}
    <div 
        x-show="showCreateModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.outside="showCreateModal = false"
            class="bg-surface-raised rounded-lg max-w-lg w-full p-6 shadow-overlay border border-border-default space-y-4"
        >
            <div class="flex items-center justify-between border-b border-border-default pb-3">
                <h3 class="font-sans text-base font-bold text-text-primary">Tambah FAQ baru</h3>
                <button type="button" @click="showCreateModal = false" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition-colors cursor-pointer" aria-label="Tutup modal">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <form action="{{ route('admin.faq.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Pertanyaan *</label>
                    <input type="text" name="title" required placeholder="Contoh: Bagaimana cara booking jadwal dokter?" class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary placeholder:text-text-muted focus:outline-none focus:border-brand-primary" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Kategori topik *</label>
                    <select name="category" required class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary cursor-pointer focus:outline-none focus:border-brand-primary">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-text-secondary">Urutan tampil diatur otomatis; gunakan tombol panah Naik/Turun pada daftar FAQ untuk menggeser posisi.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Jawaban lengkap *</label>
                    <textarea name="body" required rows="4" placeholder="Tuliskan jawaban yang jelas dan informatif..." class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary placeholder:text-text-muted focus:outline-none focus:border-brand-primary"></textarea>
                </div>

                <div class="pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer">
                        <input type="checkbox" name="is_published" value="1" checked class="rounded border-border-control text-brand-primary accent-brand-primary cursor-pointer" />
                        <span>Langsung publikasikan di website</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2.5 pt-4 border-t border-border-default">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-lg text-xs font-semibold text-text-secondary hover:bg-surface-muted transition cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary-hover transition shadow-none cursor-pointer">Simpan FAQ</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL EDIT FAQ --}}
    <div 
        x-show="showEditModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.outside="showEditModal = false"
            class="bg-surface-raised rounded-lg max-w-lg w-full p-6 shadow-overlay border border-border-default space-y-4"
        >
            <div class="flex items-center justify-between border-b border-border-default pb-3">
                <h3 class="font-sans text-base font-bold text-text-primary">Edit FAQ</h3>
                <button type="button" @click="showEditModal = false" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition-colors cursor-pointer" aria-label="Tutup modal">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <form :action="'/admin/faq/' + editFaq.id" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Pertanyaan *</label>
                    <input type="text" name="title" x-model="editFaq.title" required class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary focus:outline-none focus:border-brand-primary" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Kategori topik *</label>
                    <select name="category" x-model="editFaq.category" required class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary cursor-pointer focus:outline-none focus:border-brand-primary">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-text-secondary">Gunakan tombol panah Naik/Turun pada daftar FAQ untuk mengatur urutan tampilan.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Jawaban lengkap *</label>
                    <textarea name="body" x-model="editFaq.body" required rows="4" class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary focus:outline-none focus:border-brand-primary"></textarea>
                </div>

                <div class="pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer">
                        <input type="checkbox" name="is_published" value="1" x-model="editFaq.is_published" class="rounded border-border-control text-brand-primary accent-brand-primary cursor-pointer" />
                        <span>Status publikasi (Published)</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2.5 pt-4 border-t border-border-default">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-lg text-xs font-semibold text-text-secondary hover:bg-surface-muted transition cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary-hover transition shadow-none cursor-pointer">Perbarui FAQ</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
