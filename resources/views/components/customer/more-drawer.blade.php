@php
    $unreadCustomerNotifications = auth()->user()?->notifications()->whereNull('read_at')->count() ?? 0;
@endphp

<div 
    x-cloak
    class="lg:hidden"
>
    {{-- Full-screen Backdrop: covers entire viewport (top to bottom, including header & announcement bar) --}}
    <div 
        x-show="moreMenuOpen" 
        x-transition:enter="transition-opacity ease-out duration-250"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[100] bg-text-primary/40 " 
        @click="moreMenuOpen = false"
        aria-hidden="true"
    ></div>

    {{-- Mobile Bottom Sheet: Slides up flush from viewport bottom edge --}}
    <div 
        x-show="moreMenuOpen" 
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="translate-y-full"
        x-transition:enter-end="translate-y-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="translate-y-0"
        x-transition:leave-end="translate-y-full"
        class="fixed inset-x-0 bottom-0 z-[101] w-full bg-surface-raised rounded-t-lg shadow-none flex flex-col max-h-[85vh] overflow-hidden"
    >
        {{-- Drag Handle --}}
        <div class="flex justify-center pt-3 pb-2 cursor-pointer touch-none" @click="moreMenuOpen = false">
            <div class="w-10 h-1 rounded-full bg-border-default"></div>
        </div>

        {{-- Header --}}
        <div class="px-5 pb-3 flex items-center justify-between">
            <h2 class="text-xs font-bold text-text-muted uppercase tracking-widest px-1">Menu Lainnya</h2>
            <button 
                type="button" 
                @click="moreMenuOpen = false" 
                class="p-1.5 -mr-1 text-text-muted hover:text-text-primary rounded-lg hover:bg-surface-muted transition-colors cursor-pointer"
                aria-label="Tutup Menu"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        
        {{-- Scrollable Content Body --}}
        <div class="px-5 overflow-y-auto overscroll-contain pb-[calc(1.5rem+env(safe-area-inset-bottom,0px))]">
            <nav class="grid grid-cols-3 gap-2.5 mb-5">
                {{-- Profile --}}
                <a href="{{ route('customer.profile') }}" @click="moreMenuOpen = false" 
                   class="flex flex-col items-center gap-1.5 p-3 rounded-lg border transition-colors {{ request()->routeIs('customer.profile') ? 'bg-accent-subtle border-border-default text-brand-primary' : 'border-border-default bg-surface-muted text-text-secondary hover:bg-surface-muted' }}"
                >
                    <svg class="w-6 h-6" fill="{{ request()->routeIs('customer.profile') ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span class="text-xs font-semibold">Profile</span>
                </a>

                {{-- Points --}}
                <a href="{{ route('customer.points') }}" @click="moreMenuOpen = false"
                   class="flex flex-col items-center gap-1.5 p-3 rounded-lg border transition-colors {{ request()->routeIs('customer.points') ? 'bg-accent-subtle border-border-default text-brand-primary' : 'border-border-default bg-surface-muted text-text-secondary hover:bg-surface-muted' }}"
                >
                    <svg class="w-6 h-6" fill="{{ request()->routeIs('customer.points') ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                    <span class="text-xs font-semibold">Poin</span>
                </a>

                {{-- Notifications --}}
                <a href="{{ route('customer.notifications') }}" @click="moreMenuOpen = false"
                   class="flex flex-col items-center gap-1.5 p-3 rounded-lg border transition-colors {{ request()->routeIs('customer.notifications') ? 'bg-accent-subtle border-border-default text-brand-primary' : 'border-border-default bg-surface-muted text-text-secondary hover:bg-surface-muted' }}"
                >
                    <svg class="w-6 h-6" fill="{{ request()->routeIs('customer.notifications') ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <span class="relative text-xs font-semibold">
                        Notifikasi
                        @if ($unreadCustomerNotifications > 0)
                            <span class="absolute -right-3 -top-1 h-2 w-2 rounded-full bg-brand-accent ring-2 ring-white" title="Ada notifikasi baru"></span>
                        @endif
                    </span>
                </a>

                {{-- Catalog --}}
                <a href="{{ route('customer.catalog') }}" @click="moreMenuOpen = false"
                   class="flex flex-col items-center gap-1.5 p-3 rounded-lg border transition-colors {{ request()->routeIs('customer.catalog*') ? 'bg-accent-subtle border-border-default text-brand-primary' : 'border-border-default bg-surface-muted text-text-secondary hover:bg-surface-muted' }}"
                >
                    <svg class="w-6 h-6" fill="{{ request()->routeIs('customer.catalog*') ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span class="text-xs font-semibold">Katalog</span>
                </a>

                {{-- Security --}}
                <a href="{{ route('account.security') }}" @click="moreMenuOpen = false"
                   class="flex flex-col items-center gap-1.5 p-3 rounded-lg border transition-colors {{ request()->routeIs('account.security*') ? 'bg-accent-subtle border-border-default text-brand-primary' : 'border-border-default bg-surface-muted text-text-secondary hover:bg-surface-muted' }}"
                >
                    <svg class="w-6 h-6" fill="{{ request()->routeIs('account.security*') ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    <span class="text-xs font-semibold">Keamanan</span>
                </a>

                {{-- WhatsApp --}}
                <a href="https://wa.me/{{ $clinicContact['whatsapp'] }}" target="_blank" rel="noopener noreferrer" @click="moreMenuOpen = false"
                   class="flex flex-col items-center gap-1.5 p-3 rounded-lg border border-success/30 bg-success-subtle text-success hover:bg-success-subtle/80 transition-colors"
                >
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.301-.15-1.78-.878-2.056-.979-.275-.1-.476-.15-.676.15-.2.301-.777.979-.953 1.18-.175.2-.351.226-.652.075-.3-.15-1.267-.467-2.414-1.488-.893-.796-1.496-1.78-1.672-2.08-.175-.301-.019-.464.132-.614.136-.135.301-.351.451-.527.151-.175.201-.301.301-.502.1-.2.05-.376-.025-.526-.075-.15-.676-1.631-.927-2.233-.244-.587-.492-.507-.676-.516l-.576-.01c-.2 0-.526.075-.802.376-.275.301-1.052 1.028-1.052 2.508 0 1.48 1.077 2.909 1.228 3.109.15.2 2.12 3.238 5.136 4.542.717.311 1.277.497 1.713.636.72.229 1.376.197 1.895.12.578-.087 1.78-.727 2.03-1.43.251-.703.251-1.305.176-1.43-.075-.126-.276-.201-.577-.352M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2"/></svg>
                    <span class="text-xs font-semibold">WhatsApp</span>
                </a>
            </nav>

            {{-- Logout --}}
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button 
                    type="submit" 
                    class="w-full flex items-center justify-center gap-2 px-4 py-3 rounded-lg border border-danger/30 bg-danger-subtle text-danger hover:bg-danger-subtle/80 font-semibold text-sm transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Keluar dari Akun
                </button>
            </form>
        </div>
    </div>
</div>
