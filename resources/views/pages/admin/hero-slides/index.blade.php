@extends('layouts.admin')

@section('content')
    <div x-data="{
        confirmModalOpen: false,
        confirmForm: null,
        openDeleteConfirmation(event) {
            this.confirmForm = event.target;
            this.confirmModalOpen = true;
        },
        submitDelete() {
            if (this.confirmForm) {
                this.confirmForm.submit();
            }
        }
    }">
    <x-admin.page-header title="Hero Slider Homepage" subtitle="Kelola foto slide, teks headline, dan banner promosi yang tampil di bagian atas beranda.">
        <x-slot name="actions">
            <x-ui.button 
                href="{{ route('admin.hero-slides.create') }}" 
                variant="primary" 
                size="sm" 
                iconLeft="plus"
            >
                <span>Tambah slide banner</span>
            </x-ui.button>
        </x-slot>
    </x-admin.page-header>

    @if(session('success'))
        <div class="mb-5 flex items-start gap-3 rounded-lg border border-success/30 bg-success-subtle px-4 py-3 text-xs text-success shadow-none font-medium">
            <x-ui.icon name="check-circle" size="xs" class="mt-0.5 shrink-0 text-success" />
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="rounded-lg border border-border-default bg-surface-raised shadow-none overflow-hidden">
        <div class="border-b border-border px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-sans text-base font-bold text-text-primary">Daftar slide banner</h2>
                <p class="mt-0.5 text-xs text-muted">Urutan angka terkecil akan tampil paling awal pada carousel beranda publik.</p>
            </div>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-primary hover:text-brand-primary">
                <span>Lihat pratinjau beranda</span>
                <x-ui.icon name="external-link" size="xs" />
            </a>
        </div>

        <div class="divide-y divide-border-subtle">
            @forelse($slides as $slide)
                <div class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center justify-between transition-colors hover:bg-surface-muted/50">
                    <div class="flex flex-col sm:flex-row gap-4 items-start sm:items-center min-w-0 flex-1">
                        <div class="flex items-center gap-3 shrink-0">
                            <x-ui.sequence-order 
                                :order="$slide->sort_order" 
                                :up-url="route('admin.hero-slides.move-up', $slide)" 
                                :down-url="route('admin.hero-slides.move-down', $slide)" 
                                :is-first="$loop->first" 
                                :is-last="$loop->last" 
                                layout="vertical"
                                :name="$slide->title"
                            />

                            {{-- Image Thumbnail with Rounded Frame --}}
                            <div class="relative h-24 w-36 sm:h-20 sm:w-28 shrink-0 rounded-lg overflow-hidden border border-border bg-surface-muted shadow-none">
                                <img src="{{ $slide->image_url }}" alt="{{ $slide->title }}" class="h-full w-full object-cover" onerror="this.onerror=null;this.src='{{ asset('images/placeholder/hero-slide.jpg') }}';" loading="lazy" decoding="async">
                            </div>
                        </div>

                        {{-- Slide Details --}}
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-sans font-bold text-sm sm:text-base text-text-primary truncate">
                                    {{ $slide->title }} <span class="italic font-normal text-muted">{{ $slide->subtitle }}</span>
                                </h3>
                                <form method="POST" action="{{ route('admin.hero-slides.toggle', $slide) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="cursor-pointer focus:outline-none" title="Klik untuk ubah status tayang">
                                        <x-ui.badge :variant="$slide->is_active ? 'success' : 'neutral'" size="sm">
                                            {{ $slide->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-ui.badge>
                                    </button>
                                </form>
                                @if($slide->promo_badge)
                                    <span class="inline-flex items-center gap-1 rounded-sm bg-surface-muted px-2 py-0.5 text-xs font-bold text-brand-primary border border-border-default">
                                        <x-ui.icon name="tag" size="xs" />
                                        {{ $slide->promo_badge }}
                                    </span>
                                @endif
                            </div>

                            @if($slide->badge)
                                <p class="text-xs font-semibold text-muted">{{ $slide->badge }}</p>
                            @endif

                            @if($slide->description)
                                <p class="text-xs text-muted line-clamp-2 max-w-2xl leading-relaxed">{{ $slide->description }}</p>
                            @endif

                            <div class="flex flex-wrap items-center gap-3 pt-1 text-xs text-muted">
                                @if($slide->cta_text)
                                    <span class="flex items-center gap-1 font-medium">
                                        <x-ui.icon name="arrow-right" size="xs" class="text-brand-primary" />
                                        CTA: <strong class="text-text-primary">{{ $slide->cta_text }}</strong> ({{ $slide->cta_link }})
                                    </span>
                                @endif
                                @if($slide->secondary_cta_text)
                                    <span class="flex items-center gap-1 font-medium text-muted">
                                        &bull; Alt: {{ $slide->secondary_cta_text }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center gap-2 shrink-0 pt-2 lg:pt-0 border-t border-border lg:border-t-0">
                        <x-ui.table-action 
                            type="edit" 
                            href="{{ route('admin.hero-slides.edit', $slide) }}" 
                            label="Ubah"
                        />

                        <form method="POST" action="{{ route('admin.hero-slides.toggle', $slide) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="inline-flex h-8 items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold shadow-none transition cursor-pointer {{ $slide->is_active ? 'border-warning/30 bg-warning-subtle text-warning hover:bg-warning-subtle/80 hover:border-warning/50' : 'border-success/30 bg-success-subtle text-success hover:bg-success-subtle/80 hover:border-success/50' }}" title="{{ $slide->is_active ? 'Nonaktifkan slide ini' : 'Aktifkan slide ini' }}">
                                <x-ui.icon :name="$slide->is_active ? 'eye-off' : 'check'" size="xs" />
                                <span>{{ $slide->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.hero-slides.destroy', $slide) }}" @submit.prevent="openDeleteConfirmation($event)">
                            @csrf @method('DELETE')
                            <x-ui.table-action 
                                type="delete" 
                                typeAttr="submit" 
                            />
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center">
                    <div class="mx-auto w-12 h-12 rounded-lg bg-surface-muted border border-border text-muted flex items-center justify-center mb-3">
                        <x-ui.icon name="sparkles" size="md" />
                    </div>
                    <h3 class="font-sans font-bold text-text-primary text-sm">Belum ada slide banner</h3>
                    <p class="text-xs text-muted mt-1 max-w-sm mx-auto">Halaman beranda akan menampilkan banner default klinik jika belum ada slide banner yang aktif.</p>
                    <div class="mt-4">
                        <x-ui.button variant="primary" size="sm" href="{{ route('admin.hero-slides.create') }}">Tambah slide pertama</x-ui.button>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <div x-show="confirmModalOpen" x-cloak x-transition class="fixed inset-0 z-[100] flex items-center justify-center bg-brand-primary/60 p-4 ">
        <div @click.outside="confirmModalOpen = false" class="w-full max-w-md rounded-lg border border-border bg-surface p-6 shadow-none">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-danger-subtle border border-danger/30 text-danger">
                    <x-ui.icon name="trash" size="md" />
                </div>
                <div>
                    <h3 class="font-sans text-base font-bold text-text-primary">Hapus slide banner?</h3>
                    <p class="mt-1 text-xs leading-relaxed text-muted">Slide banner dan file gambarnya akan dihapus permanen dari sistem.</p>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2.5">
                <button type="button" @click="confirmModalOpen = false" class="rounded-lg border border-border bg-surface-muted px-4 py-2.5 text-xs font-semibold text-text-primary transition hover:bg-surface cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="submitDelete()" class="rounded-lg bg-danger px-4 py-2.5 text-xs font-semibold text-white shadow-none transition hover:bg-danger/90 cursor-pointer">
                    Ya, hapus slide
                </button>
            </div>
        </div>
    </div>
    </div>
@endsection
