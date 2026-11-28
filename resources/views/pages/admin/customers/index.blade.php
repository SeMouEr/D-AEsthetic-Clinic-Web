@extends('layouts.admin')

@section('content')
    <div x-data="seamlessTable({ perPage: 10, defaultSort: 'newest' })" class="space-y-6">
        <x-admin.page-header 
            title="Data Customer & Pasien" 
            subtitle="Kelola database pasien klinik, riwayat kunjungan, catatan alergi klinis, dan tier membership."
        />

        <x-admin.table-filters 
            searchPlaceholder="Cari nama pasien, no telp, email, nomor member..." 
            :statuses="['Active', 'Inactive']"
            :hasExport="true"
            :exportUrl="route('admin.customers.export')"
            exportTitle="Unduh Data Customer & Pasien (Excel .xlsx)"
            :sortOptions="[
                'newest' => 'Terbaru',
                'oldest' => 'Terlama',
                'name_asc' => 'Nama Pasien (A - Z)',
                'name_desc' => 'Nama Pasien (Z - A)',
                'num_desc' => 'Poin Terbanyak',
                'num_asc' => 'Poin Paling Sedikit'
            ]"
        >
            <select x-model="selectedTier" class="px-3 py-2 min-h-[40px] rounded-lg border border-border-default text-base sm:text-xs text-text-primary bg-surface-muted/50 focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus/20 font-medium cursor-pointer">
                <option value="">Semua Tier</option>
                <option value="Bronze">Bronze</option>
                <option value="Silver">Silver</option>
                <option value="Gold">Gold</option>
            </select>
        </x-admin.table-filters>

        <x-admin.data-table title="Database Customer D'AEsthetic" :total="count($adminCustomers)" seamless tableClass="block md:table w-full">
            <thead class="hidden md:table-header-group">
                <tr class="border-b border-border-default bg-surface-muted/70 text-xs font-semibold text-text-secondary uppercase tracking-wider">
                    <th class="py-3.5 px-4">Nama Customer</th>
                    <th class="py-3.5 px-4">Kontak (WhatsApp & Email)</th>
                    <th class="py-3.5 px-4">Membership Tier</th>
                    <th class="py-3.5 px-4">Poin Tersedia</th>
                    <th class="py-3.5 px-4">Treatment Terakhir</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle font-medium block md:table-row-group">
                @forelse($adminCustomers as $c)
                    <tr 
                        data-sort-name="{{ $c->name }}"
                        data-sort-num="{{ $c->availablePoints }}"
                        data-sort-status="{{ $c->status }}"
                        data-filter-tier="{{ $c->tier }}"
                        class="block md:table-row p-3.5 sm:p-4 md:p-0 hover:bg-surface-muted/50 transition-colors border-b border-border md:border-b-0 space-y-1.5 md:space-y-0"
                    >
                        <td class="block md:table-cell py-1 md:py-3.5 px-0 md:px-4">
                            <p class="font-bold text-text-primary leading-tight text-sm md:text-xs">{{ $c->name }}</p>
                            <span class="text-xs font-mono text-text-secondary">{{ $c->memberId }}</span>
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-xs mr-3 md:mr-0">
                            <p class="text-text-primary font-medium">{{ $c->phone }}</p>
                            <span class="text-xs text-text-secondary">{{ $c->email }}</span>
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-xs mr-3 md:mr-0">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-warning-subtle text-warning border border-warning/30">
                                {{ $c->tier }} Member
                            </span>
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-xs mr-3 md:mr-0">
                            <span class="font-bold text-text-primary">{{ number_format($c->availablePoints) }}</span>
                            <span class="text-xs text-text-secondary">Poin</span>
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-text-secondary text-xs mr-3 md:mr-0">
                            {{ $c->lastTreatment }}
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-xs mr-3 md:mr-0">
                            <x-admin.status-badge :status="$c->status" />
                        </td>
                        <td class="block md:table-cell py-1.5 md:py-3.5 px-0 md:px-4 text-left md:text-right whitespace-nowrap pt-2 md:pt-3.5 border-t border-border/40 md:border-t-0">
                            <div class="flex items-center md:justify-end gap-1.5 flex-wrap">
                                <x-ui.table-action 
                                    type="view" 
                                    :href="route('admin.customers.show', $c->id)" 
                                    title="Detail Pasien" 
                                />
                                <x-ui.table-action 
                                    type="whatsapp" 
                                    :href="'https://wa.me/' . \App\Support\WhatsAppHelper::formatPhone((string)$c->phone)" 
                                    title="Chat Pasien" 
                                />
                                <x-ui.table-action 
                                    type="edit" 
                                    :href="route('admin.customers.show', $c->id)" 
                                    title="Edit Data" 
                                />
                                @if(auth()->user()?->isOwner())
                                    <x-ui.table-action 
                                        type="toggle" 
                                        :action="route('admin.customers.toggle-status', $c->id)" 
                                        method="PATCH"
                                        :active="$c->status === 'Active'"
                                        :confirm="$c->status === 'Active' ? 'Nonaktifkan akun customer ini? Riwayat treatment dan poin tetap tersimpan.' : 'Aktifkan kembali akun customer ini?'"
                                        :confirmTitle="$c->status === 'Active' ? 'Nonaktifkan Customer?' : 'Aktifkan Customer?'"
                                        :confirmVariant="$c->status === 'Active' ? 'warning' : 'success'"
                                        :title="$c->status === 'Active' ? 'Nonaktifkan' : 'Aktifkan'"
                                    />
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="block md:table-row">
                        <td colspan="7" class="block md:table-cell">
                            <x-ui.empty-state 
                                icon="user-x" 
                                title="Tidak ada data customer" 
                                description="Belum ada data pasien atau customer terdaftar yang cocok dengan filter." 
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.data-table>
    </div>
@endsection
