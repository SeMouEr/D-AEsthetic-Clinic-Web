@extends('layouts.admin')

@section('content')
    <div x-data="{ 
        createModal: false, 
        editModal: false, 
        editData: { id: '', name: '', email: '', phone: '', role: 'admin', status: 'active' } 
    }" class="space-y-4">
        {{-- Page Header (Guide B3: 22px sans font, primary action on right) --}}
        <x-admin.page-header 
            title="Manajemen Pengguna & Staf Klinik" 
            subtitle="Kelola akun staf operasional, perawat, kasir, dan penanggung jawab medis klinik."
        >
            <x-slot name="actions">
                <x-ui.button 
                    variant="primary" 
                    size="sm" 
                    iconLeft="plus" 
                    @click="createModal = true"
                >
                    Tambah Akun Staf
                </x-ui.button>
            </x-slot>
        </x-admin.page-header>

        {{-- Flash Feedback Alerts (Official Semantic Component) --}}
        @if(session('success'))
            <x-ui.alert variant="success" dismissible>
                {{ session('success') }}
            </x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="danger" dismissible>
                {{ session('error') }}
            </x-ui.alert>
        @endif
        @if($errors->any())
            <x-ui.alert variant="danger" title="Terdapat kesalahan pada isian form:">
                <ul class="list-disc pl-4 space-y-0.5 text-xs">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- Single Unified Panel: Integrated Toolbar + 44px Data Table (Pattern C-05) --}}
        <x-admin.data-table title="Daftar Pengguna Internal" :total="count($adminUsers)" standalone seamless defaultSort="name_asc">
            {{-- Unified Toolbar: Search + Status Filter + Sort + Export (One Bar, No Double Card) --}}
            <x-slot name="toolbar">
                <x-admin.table-filters 
                    searchPlaceholder="Cari nama staf, email..." 
                    :statuses="['Active' => 'Active', 'Inactive' => 'Inactive']"
                    statusPlaceholder="Semua Status"
                    :hasExport="true"
                    :exportUrl="route('admin.users.export')"
                    exportTitle="Unduh Data Akun Staf (Excel .xlsx)"
                    flat
                >
                    <div class="flex items-center gap-1.5">
                        <label class="text-xs font-semibold text-text-secondary whitespace-nowrap">Urutkan:</label>
                        <select 
                            x-model="sortBy" 
                            aria-label="Urutkan data staf"
                            class="px-2.5 py-1.5 h-9 min-h-[36px] rounded-md border border-border-control text-sm text-text-primary bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus transition-all cursor-pointer font-medium"
                        >
                            <option value="name_asc">Nama (A - Z)</option>
                            <option value="name_desc">Nama (Z - A)</option>
                            <option value="status_asc">Role (Peran)</option>
                            <option value="newest">Aktivitas Terbaru</option>
                        </select>
                    </div>
                </x-admin.table-filters>
            </x-slot>

            {{-- Table Header: Sentence Case, 12px/600 text-secondary, No Uppercase Tracking (Guide §6.3) --}}
            <thead>
                <tr class="border-b border-border-default bg-surface-muted/60 text-xs font-semibold text-text-secondary">
                    <th scope="col" class="py-2.5 px-4">Nama lengkap</th>
                    <th scope="col" class="py-2.5 px-4">Email login</th>
                    <th scope="col" class="py-2.5 px-4">No. WhatsApp</th>
                    <th scope="col" class="py-2.5 px-4">Peran hak akses</th>
                    <th scope="col" class="py-2.5 px-4">Status akun</th>
                    <th scope="col" class="py-2.5 px-4">Aktivitas terakhir</th>
                    <th scope="col" class="py-2.5 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            {{-- Table Body: 44px Row Height (py-2.5), Neutral Role Badges, Success Status Badges --}}
            <tbody class="divide-y divide-border-subtle text-xs">
                @forelse($adminUsers as $u)
                    <tr 
                        data-sort-name="{{ $u->name }}"
                        data-sort-status="{{ $u->role }}"
                        data-filter-status="{{ strtolower($u->rawStatus) }}"
                        data-sort-date="{{ \Carbon\Carbon::parse($u->lastActivity)->timestamp }}"
                        class="hover:bg-surface-muted/40 transition-colors h-[44px]"
                    >
                        <td class="py-2.5 px-4 font-semibold text-text-primary">
                            {{ $u->name }}
                        </td>
                        <td class="py-2.5 px-4 text-text-secondary">
                            {{ $u->email }}
                        </td>
                        <td class="py-2.5 px-4 text-text-secondary font-mono text-xs">
                            {{ $u->phone }}
                        </td>
                        <td class="py-2.5 px-4">
                            {{-- Role is not a status: use neutral badge for roles (Component C1) --}}
                            <x-ui.badge variant="neutral" size="sm">
                                {{ $u->role }}
                            </x-ui.badge>
                        </td>
                        <td class="py-2.5 px-4">
                            {{-- Status badge: success for Active, neutral for Inactive (Radius sm) --}}
                            <x-ui.badge :variant="strtolower($u->status) === 'active' ? 'success' : 'neutral'" size="sm">
                                {{ $u->status }}
                            </x-ui.badge>
                        </td>
                        <td class="py-2.5 px-4 text-text-secondary text-xs">
                            {{ $u->lastActivity }}
                        </td>
                        <td class="py-2.5 px-4 text-right whitespace-nowrap">
                            <x-ui.button 
                                variant="ghost" 
                                size="sm" 
                                iconLeft="edit"
                                @click="editData = {
                                    id: {{ $u->id }},
                                    name: {{ Js::from($u->name) }},
                                    email: {{ Js::from($u->email) }},
                                    phone: {{ Js::from($u->phone === '-' ? '' : $u->phone) }},
                                    role: {{ Js::from($u->rawRole) }},
                                    status: {{ Js::from($u->rawStatus) }}
                                }; editModal = true;"
                            >
                                Edit akses
                            </x-ui.button>
                        </td>
                    </tr>
                @empty
                    <x-ui.empty-state 
                        colspan="7"
                        title="Tidak Ada Akun Staf"
                        description="Tidak ada data akun staf klinik yang ditemukan sesuai filter."
                    />
                @endforelse
            </tbody>
        </x-admin.data-table>

        {{-- Modal Tambah Staf Baru (Component Pattern C-07) --}}
        <div 
            x-show="createModal" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-text-primary/40"
            x-cloak
            @keydown.escape.window="createModal = false"
        >
            <div 
                @click.outside="createModal = false"
                class="bg-surface-raised rounded-lg max-w-md w-full p-5 shadow-overlay border border-border-default"
            >
                <div class="flex items-center justify-between pb-3 border-b border-border-default mb-4">
                    <h3 class="font-sans font-semibold text-base text-text-primary">Tambah Akun Staf Baru</h3>
                    <x-ui.icon-button 
                        icon="x" 
                        size="sm" 
                        variant="ghost" 
                        title="Tutup dialog"
                        @click="createModal = false" 
                    />
                </div>

                <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3.5 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Nama lengkap <span class="text-status-danger">*</span></label>
                        <input 
                            type="text" 
                            name="name" 
                            required 
                            placeholder="Contoh: Suster Rina Novita" 
                            class="w-full px-3 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-normal" 
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Email login <span class="text-status-danger">*</span></label>
                        <input 
                            type="email" 
                            name="email" 
                            required 
                            placeholder="staf@daesthetic.com" 
                            class="w-full px-3 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-normal" 
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Nomor WhatsApp (Opsional)</label>
                        <input 
                            type="text" 
                            name="phone" 
                            placeholder="08123456789" 
                            class="w-full px-3 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-normal" 
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Peran hak akses (Role) <span class="text-status-danger">*</span></label>
                        <select 
                            name="role" 
                            required 
                            class="w-full px-2.5 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-medium"
                        >
                            <option value="admin">Admin Operasional (Kasir &amp; Jadwal)</option>
                            <option value="owner">Owner / Supervisor (Akses Penuh &amp; Keuangan)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Kata sandi awal <span class="text-status-danger">*</span></label>
                        <input 
                            type="password" 
                            name="password" 
                            minlength="8" 
                            required 
                            placeholder="Minimal 8 karakter" 
                            class="w-full px-3 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-normal" 
                        />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-border-subtle">
                        <x-ui.button type="button" variant="secondary" size="sm" @click="createModal = false">
                            Batal
                        </x-ui.button>
                        <x-ui.button type="submit" variant="primary" size="sm" iconLeft="plus">
                            Buat Akun Staf
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Akses Staf (Component Pattern C-07) --}}
        <div 
            x-show="editModal" 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-text-primary/40"
            x-cloak
            @keydown.escape.window="editModal = false"
        >
            <div 
                @click.outside="editModal = false"
                class="bg-surface-raised rounded-lg max-w-md w-full p-5 shadow-overlay border border-border-default"
            >
                <div class="flex items-center justify-between pb-3 border-b border-border-default mb-4">
                    <h3 class="font-sans font-semibold text-base text-text-primary">Perbarui Akses Staf</h3>
                    <x-ui.icon-button 
                        icon="x" 
                        size="sm" 
                        variant="ghost" 
                        title="Tutup dialog"
                        @click="editModal = false" 
                    />
                </div>

                <form :action="'{{ url('/admin/users') }}/' + editData.id" method="POST" class="space-y-3.5 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Nama lengkap <span class="text-status-danger">*</span></label>
                        <input 
                            type="text" 
                            name="name" 
                            x-model="editData.name" 
                            required 
                            class="w-full px-3 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-normal" 
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Email login <span class="text-status-danger">*</span></label>
                        <input 
                            type="email" 
                            name="email" 
                            x-model="editData.email" 
                            required 
                            class="w-full px-3 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-normal" 
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Nomor WhatsApp</label>
                        <input 
                            type="text" 
                            name="phone" 
                            x-model="editData.phone" 
                            class="w-full px-3 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-normal" 
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Peran hak akses <span class="text-status-danger">*</span></label>
                            <select 
                                name="role" 
                                x-model="editData.role" 
                                required 
                                class="w-full px-2.5 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-medium"
                            >
                                <option value="admin">Admin</option>
                                <option value="owner">Owner</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Status akun <span class="text-status-danger">*</span></label>
                            <select 
                                name="status" 
                                x-model="editData.status" 
                                required 
                                class="w-full px-2.5 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-medium"
                            >
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Reset kata sandi (Kosongkan jika tetap)</label>
                        <input 
                            type="password" 
                            name="password" 
                            minlength="8" 
                            placeholder="Biarkan kosong jika tetap" 
                            class="w-full px-3 py-1.5 h-9 rounded-md border border-border-control text-sm text-text-primary bg-surface focus:outline-none focus:border-brand-primary font-normal" 
                        />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-border-subtle">
                        <x-ui.button type="button" variant="secondary" size="sm" @click="editModal = false">
                            Batal
                        </x-ui.button>
                        <x-ui.button type="submit" variant="primary" size="sm">
                            Simpan Perubahan
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
