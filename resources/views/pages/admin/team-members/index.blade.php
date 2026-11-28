@extends('layouts.admin')

@section('content')
<script>
    function teamMemberManagerData() {
        return {
            confirmModal: {
                open: false,
                title: '',
                message: '',
                submessage: '',
                confirmText: 'Ya, Hapus',
                cancelText: 'Batal',
                type: 'danger',
                actionUrl: '',
                method: 'DELETE'
            },
            confirmDeleteMember(id, name) {
                this.confirmModal = {
                    open: true,
                    title: 'Hapus Profil Tim / Dokter',
                    message: `Apakah Anda yakin ingin menghapus profil "${name}"?`,
                    submessage: 'Profil ini akan dihapus permanen dari sistem dan tidak akan ditampilkan lagi pada halaman Tentang Kami.',
                    confirmText: 'Ya, Hapus Profil',
                    cancelText: 'Batal',
                    type: 'danger',
                    actionUrl: '{{ url('admin/team-members') }}/' + id,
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

<div x-data="teamMemberManagerData()" class="space-y-6">
    <x-admin.page-header title="Tim & Dokter" subtitle="Kelola profil dokter dan beautician yang tampil pada halaman Tentang Klinik.">
        <x-slot name="actions">
            <x-ui.button variant="primary" size="sm" href="{{ route('admin.team-members.create') }}" icon-left="user">Tambah Profil</x-ui.button>
        </x-slot>
    </x-admin.page-header>

    @if(session('success'))
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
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
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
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

    <div class="rounded-lg border border-border-default bg-surface-raised shadow-none">
        <div class="border-b border-border-default px-5 py-4">
            <h2 class="font-sans text-lg font-bold text-text-primary">Profil yang dikelola</h2>
            <p class="mt-1 text-xs text-text-secondary">Profil dokter dan beautician aktif akan langsung muncul di halaman Tentang setelah disimpan.</p>
        </div>

        <div class="divide-y divide-border-subtle">
            @forelse($members as $member)
                <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                    <div class="flex items-center gap-3 shrink-0">
                        <x-ui.sequence-order 
                            :order="$member->sort_order" 
                            :up-url="route('admin.team-members.move-up', $member)" 
                            :down-url="route('admin.team-members.move-down', $member)" 
                            :is-first="$loop->first" 
                            :is-last="$loop->last" 
                            layout="vertical"
                            :name="$member->name"
                        />
                        <img src="{{ $member->photo_url ?: asset('images/placeholder/doctor.jpg') }}" alt="{{ $member->name }}" class="h-16 w-16 rounded-lg border border-border-default object-cover" onerror="this.onerror=null;this.src='{{ asset('images/placeholder/doctor.jpg') }}';" loading="lazy" decoding="async">
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-semibold text-text-primary">{{ $member->name }}</h3>
                            <x-ui.badge :variant="$member->is_active ? 'success' : 'neutral'" size="sm">{{ $member->is_active ? 'Tampil' : 'Disembunyikan' }}</x-ui.badge>
                            <x-ui.badge variant="secondary" size="sm">{{ ucfirst($member->member_type) }}</x-ui.badge>
                        </div>
                        <p class="mt-1 text-xs font-medium text-text-secondary">{{ $member->role }}</p>
                        @if(!empty($member->specialties))
                            <p class="mt-1 text-xs text-text-secondary">{{ implode(' · ', $member->specialties) }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <x-ui.table-action 
                            type="edit" 
                            href="{{ route('admin.team-members.edit', $member) }}" 
                        />
                        <form method="POST" action="{{ route('admin.team-members.toggle', $member) }}">
                            @csrf
                            @method('PATCH')
                            <button 
                                type="submit" 
                                class="inline-flex h-8 items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold shadow-none transition cursor-pointer {{ $member->is_active ? 'border-warning/30 bg-warning-subtle text-warning hover:bg-warning-subtle/80 hover:border-warning/50' : 'border-success/30 bg-success-subtle text-success hover:bg-success-subtle/80 hover:border-success/50' }}"
                                title="{{ $member->is_active ? 'Sembunyikan profil ini' : 'Tampilkan profil ini' }}"
                            >
                                <x-ui.icon :name="$member->is_active ? 'eye-off' : 'check'" size="xs" />
                                <span>{{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                            </button>
                        </form>
                        <x-ui.table-action 
                            type="delete" 
                            @click="confirmDeleteMember({{ $member->id }}, '{{ addslashes($member->name) }}')" 
                            title="Hapus profil tim ini" 
                        />
                    </div>
                </div>
            @empty
                <div class="col-span-full">
                    <x-ui.empty-state 
                        icon="users" 
                        title="Belum ada anggota tim" 
                        description="Tambahkan profil dokter atau beautician untuk ditampilkan pada halaman profil klinik." 
                        actionText="Tambah Anggota Tim"
                        actionUrl="{{ route('admin.team-members.create') }}"
                    />
                </div>
            @endforelse
        </div>
    </div>

    {{-- MODAL KONFIRMASI HAPUS TIM / DOKTER --}}
    <div 
        x-show="confirmModal.open" 
        x-cloak 
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[120] overflow-y-auto bg-brand-primary/60 flex items-center justify-center p-4"
    >
        <div 
            @click.away="confirmModal.open = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-none max-w-md w-full overflow-hidden p-6 text-center space-y-4 relative"
        >
            <div class="mx-auto w-14 h-14 rounded-lg flex items-center justify-center shadow-none bg-danger-subtle border border-danger/30 text-danger">
                <x-ui.icon name="trash" size="lg" />
            </div>

            <div class="space-y-1.5">
                <h3 class="text-lg font-sans font-bold text-text-primary" x-text="confirmModal.title"></h3>
                <p class="text-xs font-semibold text-text-primary leading-relaxed" x-text="confirmModal.message"></p>
            </div>

            <div class="p-3.5 rounded-lg border border-border-default bg-surface-muted text-left text-xs text-text-secondary flex items-start gap-2.5">
                <x-ui.icon name="alert-circle" size="xs" class="text-text-secondary shrink-0 mt-0.5" />
                <span x-text="confirmModal.submessage" class="leading-relaxed"></span>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button 
                    type="button" 
                    @click="confirmModal.open = false" 
                    class="flex-1 px-4 py-2.5 rounded-lg text-xs font-semibold text-text-secondary bg-surface-muted hover:bg-surface-muted transition-colors cursor-pointer"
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
