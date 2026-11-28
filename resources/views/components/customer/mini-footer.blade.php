<footer class="w-full pt-6 pb-[calc(6.5rem+env(safe-area-inset-bottom,0px))] lg:pb-6 px-4 text-center text-xs text-text-secondary border-t border-border-default bg-surface-raised/60">
    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
        <p class="text-text-secondary">
            &copy; {{ date('Y') }} <strong class="text-brand-primary font-semibold">{{ $clinicContact['name'] ?? "D'AEsthetic Clinic by dr. Eny" }}</strong>. Akun Pasien Terverifikasi.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3 text-text-secondary font-medium">
            <a href="{{ route('home') }}" class="hover:text-brand-primary transition-colors">Website Utama</a>
            <span class="text-border-control">&bull;</span>
            <a href="{{ route('faq.index') }}" class="hover:text-brand-primary transition-colors">Bantuan & FAQ</a>
            <span class="text-border-control">&bull;</span>
            <a href="{{ \App\Support\WhatsAppHelper::generalInquiryUrl() }}" target="_blank" rel="noopener noreferrer" class="hover:text-brand-primary transition-colors">Chat Admin Klinik</a>
        </div>
    </div>
</footer>
