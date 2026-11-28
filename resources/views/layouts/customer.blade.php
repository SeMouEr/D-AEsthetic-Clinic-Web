@extends('components.layouts.public')

@push('styles')
{{-- Additional CSS for the customer layout --}}
@endpush

@section('content')
    {{-- Topbar with 5-item Top Navigation on >=768px (Guide §9.2) --}}
    <x-customer.topbar />

    {{-- Main Centered Content Canvas: 720-960px (Guide §9.2 & H-04) --}}
    <div class="bg-surface min-h-[calc(100vh-4rem)]">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-8 w-full min-w-0 pb-24 md:pb-12">
            @yield('page')
        </div>
    </div>

    {{-- Mobile Bottom Navigation (5 items, touch target >= 44x44, label visible, Guide §9.2) --}}
    <div class="md:hidden">
        <div class="fixed inset-x-0 bottom-0 z-30 pointer-events-auto">
            <x-customer.bottom-nav />
        </div>
    </div>

    {{-- Global Customer Testimonial Modal --}}
    <x-customer.testimonial-modal />

    {{-- Global Customer Notification Toast (Polled) --}}
    <div
        x-data="customerNotificationToast()"
        x-init="start()"
        class="pointer-events-none fixed inset-x-4 bottom-[calc(5rem+env(safe-area-inset-bottom,0px))] z-50 flex justify-end sm:inset-x-auto sm:right-6 sm:bottom-6"
        aria-live="polite"
    >
        <template x-if="toast">
            <div
                x-transition:enter="ease-out duration-180"
                x-transition:enter-start="translate-y-2 opacity-0"
                x-transition:enter-end="translate-y-0 opacity-100"
                x-transition:leave="ease-out duration-120"
                x-transition:leave-start="translate-y-0 opacity-100"
                x-transition:leave-end="translate-y-2 opacity-0"
                class="pointer-events-auto w-full max-w-sm rounded-md border border-border-default bg-surface-raised p-4 text-text-primary shadow-overlay"
            >
                <div class="flex items-start gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-sm bg-accent text-brand-primary">
                        <x-ui.icon name="bell" size="sm" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-text-primary" x-text="toast.title"></p>
                        <p class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-text-secondary" x-text="toast.message"></p>
                        <a
                            x-show="toast.action_url"
                            :href="toast.action_url"
                            class="mt-2 inline-flex text-xs font-semibold text-brand-secondary underline underline-offset-2 hover:text-brand-primary"
                        >Lihat detail</a>
                    </div>
                    <button type="button" @click="dismiss()" class="shrink-0 rounded-sm p-1 text-text-tertiary hover:bg-surface-muted hover:text-text-primary transition-colors cursor-pointer" aria-label="Tutup notifikasi">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>
            </div>
        </template>
    </div>

    <script>
        function customerNotificationToast() {
            return {
                toast: null,
                knownIds: new Set(JSON.parse(sessionStorage.getItem('customer_notification_ids') || '[]')),
                timer: null,
                dismissTimer: null,
                start() {
                    this.refresh();
                    this.timer = window.setInterval(() => this.refresh(), 10000);
                },
                refresh() {
                    fetch(@js(route('customer.notifications.poll')), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    })
                        .then(response => response.ok ? response.json() : [])
                        .then(notifications => {
                            const latest = notifications.find(notification => !this.knownIds.has(notification.id));

                            notifications.forEach(notification => this.knownIds.add(notification.id));
                            sessionStorage.setItem('customer_notification_ids', JSON.stringify([...this.knownIds].slice(-50)));

                            if (latest) {
                                this.toast = latest;
                                window.clearTimeout(this.dismissTimer);
                                this.dismissTimer = window.setTimeout(() => this.dismiss(), 7000);
                            }
                        })
                        .catch(() => {});
                },
                dismiss() {
                    this.toast = null;
                },
            };
        }
    </script>
@endsection
