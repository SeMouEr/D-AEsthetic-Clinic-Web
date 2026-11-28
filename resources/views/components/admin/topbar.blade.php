@props(['title' => 'Dashboard', 'subtitle' => null])

<header class="h-16 shrink-0 bg-surface-raised border-b border-border-default px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30 transition-colors">
    <div class="flex items-center gap-3 sm:gap-4 min-w-0">
        <!-- Sidebar Toggle (Mobile & Desktop) -->
        <button 
            type="button" 
            @click="toggleSidebar()" 
            class="min-w-[44px] min-h-[44px] flex items-center justify-center text-text-primary hover:bg-surface-muted rounded-md transition-colors cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
            :title="sidebarOpen ? 'Sembunyikan menu sidebar' : 'Tampilkan menu sidebar'"
            :aria-label="sidebarOpen ? 'Sembunyikan menu sidebar' : 'Buka menu sidebar'"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>

        <!-- Breadcrumb Navigation -->
        <div class="hidden sm:block min-w-0">
            <x-admin.breadcrumb />
        </div>
    </div>

    <!-- Right Controls: Role Badge, Fullscreen, Notifications, Profile, Logout -->
    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
        <!-- Role Badge (Hidden on mobile <640px) -->
        @if(auth()->check() && auth()->user()->isOwner())
            <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-sm text-xs font-semibold bg-surface-raised text-brand-primary border border-border-default whitespace-nowrap">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-accent shrink-0"></span>
                <span>Mode Owner</span>
            </span>
        @elseif(auth()->check() && auth()->user()->isKaryawan())
            <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-sm text-xs font-semibold bg-surface-muted text-text-primary border border-border-default whitespace-nowrap">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-primary shrink-0"></span>
                <span>Karyawan KPI</span>
            </span>
        @else
            <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-sm text-xs font-semibold bg-surface-muted text-text-primary border border-border-default whitespace-nowrap">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-primary shrink-0"></span>
                <span>Staf Admin</span>
            </span>
        @endif

        @if(request()->routeIs('kpi.*'))
            {{-- Panduan KPI Guide Button --}}
            <button
                type="button"
                id="kpi-guide-button"
                x-data
                @click="$dispatch('open-drawer', { id: 'kpi-guide' })"
                onclick="window.dispatchEvent(new CustomEvent('open-drawer', { detail: { id: 'kpi-guide' } }))"
                class="min-w-[44px] min-h-[44px] flex items-center justify-center p-2 text-text-secondary hover:text-text-primary hover:bg-surface-muted rounded-md transition-colors cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                title="Panduan Penggunaan Modul KPI"
                aria-label="Buka panduan penggunaan modul KPI"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
            </button>
        @endif

        <!-- Fullscreen Toggle Button (Hidden on mobile <640px) -->
        <div 
            x-data="{
                isFullscreen: false,
                toggle() {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen().then(() => {
                            this.isFullscreen = true;
                        }).catch(err => {
                            console.warn('Fullscreen request failed:', err);
                        });
                    } else {
                        if (document.exitFullscreen) {
                            document.exitFullscreen().then(() => {
                                this.isFullscreen = false;
                            });
                        }
                    }
                },
                init() {
                    document.addEventListener('fullscreenchange', () => {
                        this.isFullscreen = !!document.fullscreenElement;
                    });
                }
            }"
            class="hidden sm:flex items-center"
        >
            <button 
                type="button" 
                @click="toggle()" 
                class="p-2 text-text-secondary hover:text-text-primary hover:bg-surface-muted rounded-md transition-colors cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                :title="isFullscreen ? 'Keluar Layar Penuh (Esc)' : 'Tampilan Layar Penuh (Fullscreen)'"
                aria-label="Toggle Fullscreen"
            >
                <svg 
                    x-show="!isFullscreen" 
                    class="w-5 h-5" 
                    fill="none" 
                    stroke="currentColor" 
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
                </svg>
                <svg 
                    x-show="isFullscreen" 
                    x-cloak 
                    class="w-5 h-5 text-brand-secondary" 
                    fill="none" 
                    stroke="currentColor" 
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 4v4H5m4 0L4 3m11 1v4h4m-4 0l5-5M9 20v-4H5m4 0l-5 5m11-1v-4h4m-4 0l5 5"></path>
                </svg>
            </button>
        </div>

        <!-- Notifications Summary (Only for Admin & Owner) -->
        @if(auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isOwner()))
        <div
            x-data="{
                open: false,
                notifications: @js($newAdminNotifications->map(fn ($notification): array => [
                    'id' => $notification->id,
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'type' => $notification->type,
                    'action_url' => $notification->action_url ?? route('admin.notifications'),
                ])->values()),
                popup: null,
                initialized: false,
                init() {
                    this.refreshNotifications(true);
                    this.refreshStatus();
                    window.setInterval(() => this.refreshNotifications(), 15000);
                    window.setInterval(() => this.refreshStatus(), 10000);
                    window.addEventListener('admin-notifications-updated', () => {
                        this.refreshNotifications();
                        this.refreshStatus();
                    });
                },
                refreshNotifications(isInitialLoad = false) {
                    fetch('{{ route('admin.notifications.poll') }}', {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error(`Notification refresh failed with status ${response.status}`);
                            }
                            return response.json();
                        })
                        .then(notifications => {
                            const previousIds = new Set(this.notifications.map(notification => String(notification.id)));
                            this.notifications = notifications;

                            if (!isInitialLoad && this.initialized) {
                                const newBooking = notifications.find(notification => notification.type === 'admin_booking' && !previousIds.has(String(notification.id)));

                                if (newBooking) {
                                    this.showBookingPopup(newBooking);
                                }
                            }

                            this.initialized = true;
                        })
                        .catch(error => console.error('Unable to refresh admin notifications:', error));
                },
                showBookingPopup(notification) {
                    this.popup = notification;
                },
                closePopup() {
                    this.popup = null;
                },
                refreshStatus() {
                    fetch('{{ route('admin.notifications.status') }}', {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                    })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error(`Admin status refresh failed with status ${response.status}`);
                            }
                            return response.json();
                        })
                        .then(status => {
                            window.dispatchEvent(new CustomEvent('admin-live-status', { detail: status }));
                        })
                        .catch(error => console.error('Unable to refresh admin status:', error));
                },
            }"
            class="relative shrink-0"
        >
            <button
                type="button"
                @click="open = !open"
                @click.outside="open = false"
                class="relative rounded-md min-w-[44px] min-h-[44px] flex items-center justify-center text-text-secondary transition-colors hover:bg-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                title="Notifikasi baru"
                aria-label="Buka ringkasan notifikasi baru"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                </svg>
                <span x-show="notifications.length > 0" x-cloak class="absolute right-2.5 top-2.5 flex h-2 w-2 rounded-full bg-brand-accent ring-2 ring-surface-raised"></span>
            </button>

            <!-- Dropdown Menu -->
            <div
                x-show="open"
                x-cloak
                x-transition:enter="ease-out duration-120"
                x-transition:enter-start="opacity-0 translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="ease-out duration-120"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-1"
                class="absolute right-0 top-12 z-50 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-md border border-border-default bg-surface-raised shadow-overlay"
            >
                <div class="flex items-center justify-between border-b border-border-subtle bg-surface px-4 py-3">
                    <div>
                        <p class="text-xs font-bold text-text-primary">Notifikasi baru</p>
                        <p class="mt-0.5 text-xs text-text-secondary"><span x-text="notifications.length"></span> perlu ditinjau</p>
                    </div>
                    <span class="rounded-sm bg-surface-muted px-2 py-0.5 text-xs font-medium text-text-secondary border border-border-subtle">Ringkas</span>
                </div>
                <div class="max-h-80 overflow-y-auto divide-y divide-border-subtle">
                    <template x-for="notification in notifications" :key="notification.action_url + notification.title">
                        <a :href="notification.action_url" class="flex gap-3 px-4 py-3 transition hover:bg-surface-muted">
                            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-sm bg-surface text-brand-primary border border-border-subtle">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-xs font-semibold text-text-primary" x-text="notification.title"></span>
                                <span class="mt-0.5 block line-clamp-2 text-xs leading-relaxed text-text-secondary" x-text="notification.message"></span>
                            </span>
                        </a>
                    </template>
                    <div x-show="notifications.length === 0" class="px-4 py-8 text-center text-xs text-text-secondary">Tidak ada notifikasi baru.</div>
                </div>
                <a href="{{ route('admin.notifications') }}" class="block border-t border-border-subtle bg-surface px-4 py-2.5 text-center text-xs font-medium text-brand-primary transition hover:bg-surface-muted">Lihat semua notifikasi</a>
            </div>

            <!-- Booking Alert Pop-in Toast -->
            <div
                x-show="popup"
                x-cloak
                x-transition:enter="ease-out duration-180"
                x-transition:enter-start="translate-y-2 opacity-0"
                x-transition:enter-end="translate-y-0 opacity-100"
                x-transition:leave="ease-out duration-120"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed right-4 top-20 z-[60] w-[min(24rem,calc(100vw-2rem))] overflow-hidden rounded-md border border-border-default bg-surface-raised shadow-overlay"
                role="status"
                aria-live="polite"
            >
                <div class="flex items-start gap-3 border-b border-border-subtle bg-surface-muted px-4 py-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-sm bg-brand-accent text-brand-primary">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V6a4 4 0 018 0v1m-9 0h10a2 2 0 012 2v8a2 2 0 01-2 2H7a2 2 0 01-2-2V9a2 2 0 012-2zM9 12h.01M12 12h.01M15 12h.01" /></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-text-primary" x-text="popup?.title"></p>
                        <p class="mt-1 text-xs leading-relaxed text-text-secondary" x-text="popup?.message"></p>
                    </div>
                </div>
                <a :href="popup?.action_url" @click="closePopup()" class="block bg-surface px-4 py-2.5 text-center text-xs font-semibold text-brand-primary transition hover:bg-surface-muted">Lihat detail booking &rarr;</a>
            </div>
        </div>
        @endif

        <!-- Profile Link (Routes Karyawan to KPI Password Page, Admin/Owner to Admin Profile) -->
        <a 
            href="{{ auth()->user()?->isKaryawan() ? route('kpi.password') : route('admin.profile') }}" 
            class="flex items-center gap-2 pl-2 border-l border-border-subtle hover:opacity-90 transition-opacity group cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus rounded-sm"
            title="Pengaturan Profil Akun Saya"
        >
            @if(auth()->user()?->avatar)
                <img 
                    src="{{ auth()->user()->avatar }}" 
                    alt="{{ auth()->user()->name }}" 
                    class="w-8 h-8 rounded-full object-cover border border-border-default shrink-0" loading="lazy" decoding="async"
                />
            @else
                <div class="w-8 h-8 rounded-full {{ auth()->user()?->isOwner() ? 'bg-surface-raised text-brand-primary border border-border-default' : 'bg-brand-primary text-text-inverse' }} flex items-center justify-center font-semibold text-xs shrink-0">
                    <span>{{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 1)) }}</span>
                </div>
            @endif
            <div class="hidden sm:block text-left">
                <p class="text-xs font-semibold text-text-primary leading-tight truncate max-w-[120px]">{{ auth()->user()?->name ?? 'Staf Admin' }}</p>
                <p class="text-xs text-text-secondary capitalize">{{ auth()->user()?->isOwner() ? 'Owner' : (auth()->user()?->isKaryawan() ? 'Staf KPI' : 'Staf Admin') }}</p>
            </div>
        </a>

        <!-- Logout Button -->
        <form method="POST" action="{{ route('logout') }}" class="inline pl-1">
            @csrf
            <button 
                type="submit" 
                class="inline-flex items-center gap-1.5 px-3 py-1.5 min-h-[36px] text-xs font-semibold text-text-primary hover:bg-surface-muted bg-surface-raised border border-border-default rounded-md transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                title="Keluar dari akun"
            >
                <svg class="w-3.5 h-3.5 text-text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span class="hidden md:inline">Keluar</span>
            </button>
        </form>
    </div>
</header>

<script>
    window.addEventListener('admin-live-status', function (event) {
        const pending = Number(event.detail?.pending_bookings ?? 0);
        const badge = document.querySelector('[data-admin-pending-bookings]');
        const pendingMetric = document.querySelector('[data-admin-booking-metric="pending"]');

        if (pendingMetric) {
            pendingMetric.textContent = String(pending);
        }

        if (badge) {
            badge.textContent = pending > 99 ? '99+' : String(pending);
            badge.title = `${pending} booking pending`;
            badge.classList.toggle('hidden', pending === 0);
        }

        if (typeof event.detail?.unread_notifications !== 'undefined') {
            const unread = Number(event.detail.unread_notifications);
            document.querySelectorAll('[data-admin-notification-badge]').forEach(el => {
                el.textContent = unread > 99 ? '99+' : String(unread);
                el.classList.toggle('hidden', unread === 0);
            });
        }
    });
</script>
