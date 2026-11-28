@extends('layouts.customer')

@section('page')
    <div x-data="seamlessTable({ perPage: 10, defaultSort: 'newest' })" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-text-primary">Notifikasi</h1>
                <p class="text-sm text-text-secondary mt-1">Pemberitahuan terbaru untukmu.</p>
            </div>

            @if(count($notifications) > 0)
                <div class="flex items-center gap-1.5 self-start sm:self-auto">
                    <label class="text-xs font-semibold text-text-secondary whitespace-nowrap">Urutkan:</label>
                    <select x-model="sortBy" class="px-2.5 py-1.5 rounded-md border border-border-default bg-surface-raised text-text-primary text-xs focus:outline-none focus:ring-2 focus:ring-focus font-medium cursor-pointer shadow-none">
                        <option value="newest">Waktu (Terbaru)</option>
                        <option value="oldest">Waktu (Terlama)</option>
                    </select>
                </div>
            @endif
        </div>

        <div data-seamless-container class="space-y-3">
            @forelse($notifications as $notif)
                <div data-seamless-item data-sort-date="{{ $notif->created_at?->timestamp }}">
                    <x-customer.notification-item :notification="$notif" />
                </div>
            @empty
                <div class="text-center py-12 text-text-secondary">
                    <x-ui.icon name="bell-off" size="lg" class="mx-auto mb-3" />
                    <p class="text-sm">Belum ada notifikasi.</p>
                </div>
            @endforelse
        </div>

        {{-- Seamless Pagination --}}
        <x-admin.seamless-pagination />
    </div>
@endsection
