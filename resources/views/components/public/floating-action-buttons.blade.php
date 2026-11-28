@props([
    'url' => null,
])

@php
    $whatsappUrl = $url ?? \App\Support\WhatsAppHelper::generalInquiryUrl();
    $isCustomerPortal = request()->routeIs('customer.*') || request()->routeIs('account.*');
@endphp

<div 
    x-data="{ 
        showScrollTop: false,
        onScroll() {
            this.showScrollTop = (window.pageYOffset || document.documentElement.scrollTop) > 300;
        },
        scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
    }"
    x-init="onScroll()"
    @scroll.window.passive="onScroll()"
    class="fixed {{ $isCustomerPortal ? 'bottom-[calc(6rem+env(safe-area-inset-bottom,0px))] lg:bottom-6' : 'bottom-[max(1rem,calc(0.75rem+env(safe-area-inset-bottom,0px)))] sm:bottom-6' }} right-3 sm:right-6 z-40 flex flex-col items-end gap-2 sm:gap-3 pointer-events-none print:hidden select-none transition-all duration-300"
    aria-label="Aksi Cepat Halaman"
>
    {{-- Scroll To Top Button --}}
    <button
        type="button"
        x-cloak
        x-show="showScrollTop"
        @click="scrollToTop()"
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="opacity-0 translate-y-4 scale-75"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 scale-75"
        class="group pointer-events-auto relative flex h-10 w-10 sm:h-12 sm:w-12 items-center justify-center rounded-full bg-surface-raised text-brand-primary shadow-overlay border border-border-default transition-colors duration-fast hover:bg-surface-muted cursor-pointer focus:outline-none focus:ring-2 focus:ring-focus"
        aria-label="Kembali ke atas"
        title="Kembali ke atas"
    >
        <x-ui.icon name="arrow-up" size="sm" class="sm:hidden" />
        <x-ui.icon name="arrow-up" size="md" class="hidden sm:inline-block" />
        
        {{-- Tooltip Desktop (Guide §14: Minimal 12px) --}}
        <span class="pointer-events-none absolute right-full mr-3 whitespace-nowrap rounded-md bg-surface-inverse border border-border-on-dark px-2.5 py-1 text-xs font-medium text-on-dark opacity-0 shadow-overlay transition-opacity duration-200 group-hover:opacity-100 hidden sm:block">
            Kembali ke atas
        </span>
    </button>

    {{-- WhatsApp Floating Button --}}
    @if(!empty($whatsappUrl) && $whatsappUrl !== '#')
        <a
            href="{{ $whatsappUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            class="group pointer-events-auto relative flex items-center justify-center rounded-full bg-whatsapp text-white shadow-overlay transition-colors duration-fast hover:bg-whatsapp-hover focus:outline-none focus:ring-2 focus:ring-success/30 p-2.5 sm:p-3.5 min-h-[44px] min-w-[44px]"
            aria-label="Chat WhatsApp D'AEsthetic Clinic"
        >
            {{-- Pulsing Indicator / Online Status --}}
            <span class="absolute -top-1 -right-1 flex h-3.5 w-3.5">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-success opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-success border-2 border-white"></span>
            </span>

            {{-- WhatsApp SVG Icon --}}
            <svg 
                class="h-6 w-6 sm:h-7 sm:w-7 fill-current shrink-0 transition-transform duration-300 group-" 
                viewBox="0 0 24 24" 
                xmlns="http://www.w3.org/2000/svg"
            >
                <path d="M17.472 14.382c-.301-.15-1.78-.878-2.056-.979-.275-.1-.476-.15-.676.15-.2.301-.777.979-.953 1.18-.175.2-.351.226-.652.075-.3-.15-1.267-.467-2.414-1.488-.893-.796-1.496-1.78-1.672-2.08-.175-.301-.019-.464.132-.614.136-.135.301-.351.451-.527.151-.175.201-.301.301-.502.1-.2.05-.376-.025-.526-.075-.15-.676-1.631-.927-2.233-.244-.587-.492-.507-.676-.516l-.576-.01c-.2 0-.526.075-.802.376-.275.301-1.052 1.028-1.052 2.508 0 1.48 1.077 2.909 1.228 3.109.15.2 2.12 3.238 5.136 4.542.717.311 1.277.497 1.713.636.72.229 1.376.197 1.895.12.578-.087 1.78-.727 2.03-1.43.251-.703.251-1.305.176-1.43-.075-.126-.276-.201-.577-.352M12.004 21.996h-.002c-1.8 0-3.567-.484-5.111-1.4l-.366-.217-3.799.996 1.014-3.702-.238-.379c-1.008-1.604-1.54-3.468-1.54-5.38 0-5.518 4.49-10.008 10.01-10.008 2.674 0 5.188 1.042 7.078 2.933 1.89 1.891 2.93 4.406 2.93 7.08-.002 5.519-4.492 10.008-10.01 10.008m0-21.996C5.384 0 0 5.385 0 12.004c0 2.112.551 4.174 1.597 5.986L0 24l6.177-1.569c1.745.952 3.714 1.455 5.827 1.455 6.624 0 12.008-5.385 12.008-12.005C24.012 5.385 18.627 0 12.004 0z" />
            </svg>

            {{-- Desktop Hover Pill Label --}}
            <span class="max-w-0 overflow-hidden whitespace-nowrap font-medium text-xs sm:text-sm transition-all duration-300 ease-out group-hover:max-w-xs group-hover:pl-2.5 hidden sm:inline-block">
                Chat WhatsApp
            </span>
        </a>
    @endif
</div>
