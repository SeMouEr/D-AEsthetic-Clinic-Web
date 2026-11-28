@extends('layouts.admin')

@section('content')
@php
    $initialUnreadMap = [];
    foreach ($adminNotifs as $n) {
        $initialUnreadMap[$n->id] = (bool) $n->unread;
    }
@endphp

<div 
    x-data="adminNotifications({
        unreadCount: {{ $unreadCount ?? 0 }},
        readCount: {{ $readCount ?? 0 }},
        totalCount: {{ $totalCount ?? 0 }},
        filter: '{{ $filter ?? 'all' }}',
        markAllUrl: '{{ route('admin.notifications.mark-read') }}',
        csrfToken: '{{ csrf_token() }}',
        initialUnreadMap: @js($initialUnreadMap)
    })"
    class="max-w-4xl mx-auto space-y-5 pb-16"
>
    {{-- Page Header --}}
    <x-admin.page-header 
        title="Pusat Notifikasi Operasional" 
        subtitle="Semua aktivitas operasional tersimpan di sini agar mudah ditinjau dan ditindaklanjuti."
    >
        <x-slot name="actions">
            <div class="flex items-center">
                <template x-if="unreadCount > 0">
                    <form method="POST" action="{{ route('admin.notifications.mark-read') }}" @submit.prevent="markAllAsRead">
                        @csrf
                        <button
                            type="submit"
                            :disabled="isMarkingAll"
                            class="inline-flex items-center gap-2 px-3.5 py-1.5 h-9 rounded-md border border-border-default bg-surface hover:bg-surface-muted text-text-primary text-xs font-semibold shadow-none transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                            title="Tandai semua notifikasi telah dibaca"
                        >
                            <svg x-show="!isMarkingAll" class="w-4 h-4 text-status-success" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                            <svg x-show="isMarkingAll" class="w-4 h-4 animate-spin text-text-muted" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="isMarkingAll ? 'Memproses...' : `Tandai semua telah dibaca (${unreadCount})`">
                                Tandai semua telah dibaca ({{ $unreadCount }})
                            </span>
                        </button>
                    </form>
                </template>
                <template x-if="unreadCount === 0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 h-9 rounded-md text-xs font-medium text-text-muted bg-surface-muted border border-border-default select-none">
                        <svg class="w-3.5 h-3.5 text-status-success" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        Semua telah dibaca
                    </span>
                </template>
            </div>
        </x-slot>
    </x-admin.page-header>

    {{-- Seamless Live Feedback Banner (Instant AJAX Response, No Reload) --}}
    <div 
        x-show="feedback" 
        x-cloak 
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        class="flex items-center justify-between gap-3 rounded-lg border border-status-success/20 bg-status-success/10 px-4 py-3 text-xs font-semibold text-text-primary shadow-none"
    >
        <div class="flex items-center gap-3">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-status-success text-white">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
            </span>
            <span x-text="feedback"></span>
        </div>
        <button type="button" @click="feedback = null" class="text-text-muted hover:text-text-primary p-1 cursor-pointer">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    @if(session('success'))
        <div x-show="!feedback" class="flex items-center gap-3 rounded-lg border border-status-success/20 bg-status-success/10 px-4 py-3 text-xs font-semibold text-text-primary shadow-none">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-status-success text-white">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
            </span>
            {{ session('success') }}
        </div>
    @endif

    <div x-data="seamlessTable({ perPage: 10, defaultSort: 'newest' })" class="w-full space-y-4">
        {{-- Toolbar: Status Tabs & Sorter --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-surface-raised p-2 sm:p-2.5 rounded-lg border border-border-default shadow-none">
            {{-- Filter Tabs --}}
            <div class="flex items-center gap-1 overflow-x-auto">
                <a 
                    href="{{ route('admin.notifications', ['filter' => 'all']) }}" 
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold transition-colors {{ ($filter ?? 'all') === 'all' ? 'bg-brand-primary text-white' : 'text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}"
                >
                    <span>Semua</span>
                    <span class="px-1.5 py-0.2 rounded-sm text-xs tabular-nums {{ ($filter ?? 'all') === 'all' ? 'bg-white/20 text-white' : 'bg-surface-muted text-text-secondary' }}" x-text="totalCount">{{ $totalCount ?? count($adminNotifs) }}</span>
                </a>
                <a 
                    href="{{ route('admin.notifications', ['filter' => 'unread']) }}" 
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold transition-colors {{ ($filter ?? '') === 'unread' ? 'bg-brand-primary text-white' : 'text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}"
                >
                    <span>Belum Dibaca</span>
                    <span 
                        class="px-1.5 py-0.2 rounded-sm text-xs tabular-nums transition-colors"
                        :class="unreadCount > 0 ? (filter === 'unread' ? 'bg-brand-accent text-brand-primary font-bold' : 'bg-brand-accent/30 text-brand-primary font-bold') : 'bg-surface-muted text-text-secondary'"
                        x-text="unreadCount"
                    >{{ $unreadCount ?? 0 }}</span>
                </a>
                <a 
                    href="{{ route('admin.notifications', ['filter' => 'read']) }}" 
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold transition-colors {{ ($filter ?? '') === 'read' ? 'bg-brand-primary text-white' : 'text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}"
                >
                    <span>Sudah Dibaca</span>
                    <span class="px-1.5 py-0.2 rounded-sm text-xs tabular-nums {{ ($filter ?? '') === 'read' ? 'bg-white/20 text-white' : 'bg-surface-muted text-text-secondary' }}" x-text="readCount">{{ $readCount ?? 0 }}</span>
                </a>
            </div>

            {{-- Item Counter & Sort --}}
            <div class="flex items-center justify-between sm:justify-end gap-3 text-xs text-text-secondary px-1 sm:px-0">
                <span class="hidden md:inline">
                    Menampilkan <strong class="text-text-primary font-bold" x-text="startItem"></strong> - <strong class="text-text-primary font-bold" x-text="endItem"></strong> dari <strong class="text-text-primary font-bold" x-text="totalItems">{{ count($adminNotifs) }}</strong>
                </span>
                <div class="flex items-center gap-1.5">
                    <label class="text-xs font-semibold text-text-secondary whitespace-nowrap">Urutkan:</label>
                    <select x-model="sortBy" class="px-2.5 py-1 rounded-md border border-border-default bg-surface text-text-primary text-xs focus:outline-none focus:ring-1 focus:ring-brand-primary font-medium cursor-pointer">
                        <option value="newest">Terbaru</option>
                        <option value="oldest">Terlama</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Notification Cards List --}}
        <div data-seamless-container class="space-y-2.5">
            @forelse($adminNotifs as $notif)
                <div 
                    data-seamless-item 
                    data-sort-date="{{ $loop->index }}" 
                    x-show="filter !== 'unread' || isUnread({{ $notif->id }})"
                    class="group flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 rounded-lg p-4 shadow-none transition-all"
                    :class="isUnread({{ $notif->id }}) ? 'border-y border-r border-border-default border-l-4 border-l-brand-accent bg-surface-raised' : 'border border-border-default bg-surface-muted/30'"
                >
                    {{-- Left Content --}}
                    <div class="flex items-start gap-3.5 flex-1 min-w-0">
                        <div 
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg transition-colors"
                            :class="isUnread({{ $notif->id }}) ? 'bg-brand-primary/10 text-brand-primary ring-1 ring-brand-primary/20' : 'bg-surface-muted text-text-muted'"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h4 
                                    class="text-sm transition-colors"
                                    :class="isUnread({{ $notif->id }}) ? 'font-bold text-text-primary' : 'font-medium text-text-secondary'"
                                >{{ $notif->title }}</h4>
                                <span 
                                    x-show="isUnread({{ $notif->id }})" 
                                    class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-bold uppercase tracking-wider bg-brand-accent text-brand-primary"
                                >Baru</span>
                            </div>
                            <p 
                                class="mt-1 text-xs leading-relaxed transition-colors"
                                :class="isUnread({{ $notif->id }}) ? 'text-text-secondary' : 'text-muted'"
                            >{{ $notif->desc }}</p>
                            <span class="mt-2 block text-xs text-muted">{{ $notif->time }}</span>
                        </div>
                    </div>

                    {{-- Actions (Right Side) --}}
                    <div class="flex items-center gap-2 self-end sm:self-center shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-border-subtle w-full sm:w-auto justify-end">
                        {{-- Mark One Read Button (Only for Unread) --}}
                        <template x-if="isUnread({{ $notif->id }})">
                            <form method="POST" action="{{ $notif->read_url }}" class="inline" @submit.prevent="markOneAsRead({{ $notif->id }}, '{{ $notif->read_url }}')">
                                @csrf
                                <button 
                                    type="submit" 
                                    :disabled="markingIds[{{ $notif->id }}]"
                                    title="Tandai sudah dibaca"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 h-8 rounded-md border border-border-default bg-surface hover:bg-surface-muted text-text-secondary hover:text-text-primary text-xs font-medium transition-colors cursor-pointer disabled:opacity-50"
                                >
                                    <svg x-show="!markingIds[{{ $notif->id }}]" class="w-3.5 h-3.5 text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <svg x-show="markingIds[{{ $notif->id }}]" class="w-3.5 h-3.5 animate-spin text-text-muted" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span class="hidden sm:inline" x-text="markingIds[{{ $notif->id }}] ? 'Memproses...' : 'Tandai dibaca'">Tandai dibaca</span>
                                </button>
                            </form>
                        </template>

                        {{-- Action Link (Routes to open_url which marks as read and redirects) --}}
                        <a 
                            href="{{ $notif->unread ? $notif->open_url : $notif->route }}" 
                            class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md px-3 py-1.5 h-8 text-xs shadow-none transition-colors"
                            :class="isUnread({{ $notif->id }}) ? 'bg-brand-primary hover:bg-brand-primary-hover text-white font-semibold' : 'border border-border-default bg-surface hover:bg-surface-muted text-text-secondary hover:text-text-primary font-medium'"
                        >
                            <span>Buka Tindakan</span>
                            <svg class="w-3 h-3" :class="isUnread({{ $notif->id }}) ? 'text-white' : 'text-text-muted'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>
                    </div>
                </div>
            @empty
                <div class="rounded-lg border border-dashed border-border-default bg-surface-raised px-6 py-16 text-center shadow-none">
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-lg bg-surface-muted text-text-secondary">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-text-primary">
                        @if(($filter ?? 'all') === 'unread')
                            Tidak ada notifikasi yang belum dibaca
                        @elseif(($filter ?? 'all') === 'read')
                            Belum ada riwayat notifikasi yang telah dibaca
                        @else
                            Belum ada notifikasi operasional
                        @endif
                    </h3>
                    <p class="mt-1 text-xs text-text-secondary">Aktivitas baru seperti reservasi dan testimoni akan tersinkronisasi di sini.</p>
                </div>
            @endforelse

            {{-- Dynamic Empty State when on 'unread' tab and all are marked read via AJAX --}}
            <div 
                x-show="filter === 'unread' && unreadCount === 0" 
                x-cloak
                class="rounded-lg border border-dashed border-border-default bg-surface-raised px-6 py-16 text-center shadow-none"
            >
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-lg bg-surface-muted text-text-secondary">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-text-primary">Tidak ada notifikasi yang belum dibaca</h3>
                <p class="mt-1 text-xs text-text-secondary">Semua notifikasi operasional telah Anda tandai sebagai dibaca.</p>
            </div>
        </div>

        {{-- Seamless Pagination --}}
        @if(count($adminNotifs) > 10)
            <x-admin.seamless-pagination />
        @endif
    </div>
</div>

<script>
    function adminNotifications(config) {
        return {
            unreadCount: Number(config.unreadCount || 0),
            readCount: Number(config.readCount || 0),
            totalCount: Number(config.totalCount || 0),
            filter: config.filter || 'all',
            markAllUrl: config.markAllUrl,
            csrfToken: config.csrfToken,
            isMarkingAll: false,
            markingIds: {},
            unreadMap: config.initialUnreadMap || {},
            feedback: null,
            feedbackTimeout: null,

            isUnread(id) {
                return !!this.unreadMap[id];
            },

            showFeedback(msg) {
                this.feedback = msg;
                if (this.feedbackTimeout) {
                    clearTimeout(this.feedbackTimeout);
                }
                this.feedbackTimeout = setTimeout(() => {
                    this.feedback = null;
                }, 4000);
            },

            async markAllAsRead() {
                if (this.isMarkingAll || this.unreadCount <= 0) {
                    return;
                }
                this.isMarkingAll = true;

                try {
                    const response = await fetch(this.markAllUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                    });

                    if (!response.ok) {
                        throw new Error('Gagal menandai notifikasi');
                    }

                    const data = await response.json();

                    // Instantly mark all items in local map as read
                    Object.keys(this.unreadMap).forEach(id => {
                        this.unreadMap[id] = false;
                    });

                    this.unreadCount = 0;
                    this.readCount = this.totalCount;

                    this.showFeedback(data.message || 'Seluruh notifikasi ditandai sebagai telah dibaca.');

                    // Dispatch global live events for topbar & sidebar
                    window.dispatchEvent(new CustomEvent('admin-notifications-updated'));
                    window.dispatchEvent(new CustomEvent('admin-live-status', {
                        detail: { unread_notifications: 0 }
                    }));
                } catch (err) {
                    console.error('Error marking all notifications read:', err);
                    this.showFeedback('Terjadi kendala saat menandai notifikasi.');
                } finally {
                    this.isMarkingAll = false;
                }
            },

            async markOneAsRead(id, url) {
                if (this.markingIds[id]) {
                    return;
                }
                this.markingIds[id] = true;

                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                    });

                    if (!response.ok) {
                        throw new Error('Gagal menandai notifikasi');
                    }

                    const data = await response.json();

                    // Update single item
                    this.unreadMap[id] = false;

                    if (typeof data.unread_count !== 'undefined') {
                        this.unreadCount = Number(data.unread_count);
                    } else {
                        this.unreadCount = Math.max(0, this.unreadCount - 1);
                    }

                    this.readCount = Math.min(this.totalCount, this.readCount + 1);

                    this.showFeedback(data.message || 'Notifikasi ditandai sebagai telah dibaca.');

                    // Dispatch global live events for topbar & sidebar
                    window.dispatchEvent(new CustomEvent('admin-notifications-updated'));
                    window.dispatchEvent(new CustomEvent('admin-live-status', {
                        detail: { unread_notifications: this.unreadCount }
                    }));
                } catch (err) {
                    console.error(`Error marking notification #${id} read:`, err);
                    this.showFeedback('Terjadi kendala saat menandai notifikasi.');
                } finally {
                    this.markingIds[id] = false;
                }
            }
        };
    }
</script>
@endsection
