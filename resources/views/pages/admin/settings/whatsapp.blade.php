@extends('layouts.admin')

@section('content')
<div 
    x-data="whatsappTemplateManager({
        initialTemplates: {{ json_encode($templates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }},
        definitions: {{ json_encode($definitions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }},
        defaults: {{ json_encode($defaults, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }},
        clinicWhatsapp: '{{ $clinicWhatsapp }}',
        activeTab: 'wa_template_customer_receipt'
    })"
    class="space-y-6 max-w-7xl mx-auto"
>
    <!-- Page Header -->
    <x-admin.page-header 
        title="Kustomisasi Auto-Text WhatsApp" 
        subtitle="Kelola format pesan otomatis untuk resi booking pasien, konfirmasi jadwal oleh admin, penolakan, konsultasi, dan pemesanan produk."
    >
        <x-slot name="actions">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button 
                    variant="secondary" 
                    size="sm" 
                    href="{{ route('admin.settings') }}" 
                    iconLeft="settings"
                >
                    Pengaturan Umum
                </x-ui.button>
                <x-ui.button 
                    variant="danger" 
                    size="sm" 
                    @click="showResetAllModal = true" 
                    iconLeft="rotate-ccw"
                >
                    Reset Semua Format
                </x-ui.button>
                <x-ui.badge variant="neutral" size="md" icon="shield-check">
                    Akses Khusus Owner
                </x-ui.badge>
            </div>
        </x-slot>
    </x-admin.page-header>

    <!-- Flash Alerts -->
    @if(session('success'))
        <div class="p-4 bg-surface-success border border-border-success text-status-success rounded-lg text-xs sm:text-sm font-medium flex items-center gap-2 shadow-none">
            <x-ui.icon name="check-circle" size="sm" class="text-status-success shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-surface-danger border border-border-danger text-status-danger rounded-lg text-xs sm:text-sm font-medium flex items-center gap-2 shadow-none">
            <x-ui.icon name="alert-triangle" size="sm" class="text-status-danger shrink-0" />
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="p-4 bg-surface-danger border border-border-danger text-status-danger rounded-lg text-xs sm:text-sm font-medium space-y-1 shadow-none">
            <div class="font-bold flex items-center gap-1.5">
                <x-ui.icon name="alert-triangle" size="sm" class="text-status-danger" />
                <span>Mohon periksa kembali formulir:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 pl-2 text-status-danger text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- System Info & Device-Safety Tip Banner -->
    <div class="bg-surface-muted rounded-lg p-5 sm:p-6 text-text-primary border border-border-default shadow-none">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1.5 max-w-3xl">
                <div class="flex items-center gap-2">
                    <x-ui.badge variant="success" size="sm">
                        100% Kompatibel Semua Perangkat
                    </x-ui.badge>
                    <span class="text-xs text-text-secondary">• Bebas Karakter Rusak</span>
                </div>
                <h3 class="text-base sm:text-lg font-sans font-bold text-text-primary">
                    Panduan Mudah Pengaturan Auto-Text WhatsApp
                </h3>
                <p class="text-xs text-text-secondary leading-relaxed">
                    Klik pada chip variabel dinamis (<code class="bg-surface-raised px-1 py-0.5 rounded text-brand-primary font-mono text-xs border border-border-default">{kode_booking}</code>, <code class="bg-surface-raised px-1 py-0.5 rounded text-brand-primary font-mono text-xs border border-border-default">{nama_pasien}</code>, dll.) untuk menyisipkannya langsung di kursor. Sistem secara otomatis mengganti variabel tersebut dengan data riil saat pasien atau staf mengirim pesan.
                </p>
            </div>
            <div class="flex sm:flex-col items-center sm:items-end justify-between shrink-0 gap-2 pt-3 sm:pt-0 border-t sm:border-t-0 border-border-default">
                <div class="text-xs text-text-secondary">Nomor WhatsApp Admin:</div>
                <div class="font-mono font-bold text-brand-primary text-xs sm:text-sm bg-surface-raised px-3 py-1.5 rounded-md border border-border-default" x-text="clinicPhone">
                    {{ $clinicWhatsapp }}
                </div>
            </div>
        </div>
    </div>

    <!-- Main Form -->
    <form method="POST" action="{{ route('admin.settings.whatsapp.update') }}" class="space-y-6">
        @csrf

        <!-- Template Selector Tabs -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-2 shadow-none">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-1.5">
                <template x-for="(def, key) in definitions" :key="key">
                    <button 
                        type="button" 
                        @click="activeTab = key"
                        :class="activeTab === key 
                            ? 'bg-brand-primary text-text-inverse font-bold border-brand-primary shadow-none' 
                            : 'bg-surface-muted hover:bg-surface-muted/80 text-text-primary font-medium border-border-subtle'"
                        class="px-3 py-2.5 rounded-md text-xs transition-colors text-left flex flex-col justify-between min-h-[58px] cursor-pointer border focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    >
                        <span class="text-xs opacity-80 " x-text="def.category"></span>
                        <span class="text-xs truncate font-semibold mt-0.5" x-text="def.title"></span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Active Template Workspace (Split Editor & Live Preview) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Left Column: Template Editor & Dynamic Variable Picker (7 cols) -->
            <div class="lg:col-span-7 space-y-6">
                <div class="bg-surface-raised rounded-lg border border-border-default p-5 sm:p-6 shadow-none space-y-5">
                    
                    <!-- Header Info of Selected Template -->
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 pb-4 border-b border-border-subtle">
                        <div>
                            <div class="flex items-center gap-2">
                                <x-ui.badge variant="accent" size="sm">
                                    <span x-text="currentDef.category"></span>
                                </x-ui.badge>
                                <span class="text-xs font-mono text-text-muted" x-text="activeTab"></span>
                            </div>
                            <h3 class="text-base sm:text-lg font-sans font-bold text-text-primary mt-1" x-text="currentDef.title"></h3>
                            <p class="text-xs text-text-secondary mt-1" x-text="currentDef.description"></p>
                        </div>

                        <!-- Reset This Template Button -->
                        <x-ui.button 
                            variant="secondary" 
                            size="sm" 
                            @click="resetSingleTemplate(activeTab)"
                            iconLeft="rotate-ccw"
                            title="Kembalikan template ini ke format standar"
                        >
                            Reset Format Ini
                        </x-ui.button>
                    </div>

                    <!-- Dynamic Variables Chips Card -->
                    <div class="bg-surface-muted rounded-lg border border-border-default p-4 space-y-2.5 shadow-none">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-text-primary flex items-center gap-1.5">
                                <x-ui.icon name="sparkles" size="xs" class="text-brand-primary" />
                                <span>Variabel Dinamis (Klik untuk Sisipkan):</span>
                            </span>
                            <span class="text-xs text-text-muted">Otomatis masuk ke kursor teks</span>
                        </div>

                        <!-- Clickable Chips -->
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(desc, varName) in currentDef.variables" :key="varName">
                                <button 
                                    type="button" 
                                    @click="insertVariable(varName)"
                                    class="group inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-mono bg-surface-raised hover:bg-surface-muted text-text-primary border border-border-default transition-colors cursor-pointer shadow-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                                    :title="desc"
                                >
                                    <span class="text-brand-primary font-bold">+</span>
                                    <span x-text="'{' + varName + '}'"></span>
                                </button>
                            </template>
                        </div>
                        <p class="text-xs text-text-secondary pt-1">
                            Arahkan kursor pada chip untuk melihat penjelasan variabel. Setiap tag akan diganti dengan data riil transaksi secara otomatis.
                        </p>
                    </div>

                    <!-- Textarea Message Editor -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs font-semibold text-text-primary">
                            <label :for="'editor_' + activeTab" class="flex items-center gap-1.5">
                                <span>Isi Pesan Template:</span>
                            </label>
                            <div class="flex items-center gap-2 text-xs text-text-muted font-normal">
                                <span x-text="(templates[activeTab] || '').length + ' karakter'"></span>
                                <span>•</span>
                                <span x-text="((templates[activeTab] || '').split('\n').length) + ' baris'"></span>
                            </div>
                        </div>

                        <!-- Hidden inputs for non-active tabs to ensure all are submitted -->
                        <template x-for="(content, key) in templates" :key="key">
                            <input type="hidden" :name="key" :value="content" x-show="activeTab !== key">
                        </template>

                        <!-- Active textarea editor -->
                        <div class="relative">
                            <textarea 
                                :id="'editor_' + activeTab"
                                :name="activeTab"
                                x-ref="activeTextarea"
                                x-model="templates[activeTab]"
                                rows="14"
                                required
                                class="w-full px-4 py-3 rounded-md border border-border-default bg-surface-raised font-mono text-xs sm:text-sm leading-relaxed text-text-primary focus:ring-2 focus:ring-focus focus:border-border-strong transition-colors shadow-none"
                                placeholder="Tuliskan format template pesan..."
                            ></textarea>
                        </div>

                        <!-- WhatsApp Markdown Styling Tips -->
                        <div class="flex flex-wrap items-center gap-3 pt-2 text-xs text-text-secondary">
                            <span class="font-semibold text-text-primary">Format WhatsApp:</span>
                            <span><code>*tebal*</code> untuk <strong>tebal</strong></span>
                            <span>•</span>
                            <span><code>_miring_</code> untuk <em>miring</em></span>
                            <span>•</span>
                            <span><code>~coret~</code> untuk <del>coret</del></span>
                            <span>•</span>
                            <span><code>```monospace```</code> untuk font kode</span>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Right Column: Real-time Smartphone WhatsApp Mockup Preview (5 cols) -->
            <div class="lg:col-span-5 space-y-4">
                
                <!-- Mockup Card Container -->
                <div class="bg-surface-raised rounded-lg border border-border-default p-5 shadow-none space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-border-subtle">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-status-success"></span>
                            <h4 class="text-xs font-bold text-text-primary ">Live WhatsApp Preview</h4>
                        </div>
                        <button 
                            type="button" 
                            @click="copyRenderedText()"
                            class="text-xs font-semibold text-brand-primary hover:underline inline-flex items-center gap-1 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus rounded-sm"
                        >
                            <x-ui.icon name="copy" size="xs" />
                            <span x-text="copied ? 'Tersalin!' : 'Salin Pratinjau'"></span>
                        </button>
                    </div>

                    <!-- Smartphone Device Shell (Functional preview without skeuomorphic shadows) -->
                    <div class="rounded-lg border border-border-default bg-surface-muted overflow-hidden relative shadow-none">
                        
                        <!-- WhatsApp Header Bar -->
                        <div class="bg-brand-primary text-text-inverse px-4 py-3 flex items-center justify-between">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-full bg-surface-raised/20 flex items-center justify-center text-text-inverse shrink-0 font-bold text-xs">
                                    DA
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold truncate leading-tight">D'AEsthetic Clinic Admin</div>
                                    <div class="text-xs text-text-inverse/80 leading-tight">online • Resmi</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 text-text-inverse/80">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/></svg>
                            </div>
                        </div>

                        <!-- Date Badge inside chat -->
                        <div class="flex justify-center my-3">
                            <span class="bg-surface-raised text-xs font-semibold text-text-secondary px-3 py-1 rounded-md border border-border-default shadow-none">
                                HARI INI
                            </span>
                        </div>

                        <!-- Chat Message Area -->
                        <div class="p-3.5 space-y-3 min-h-[380px] max-h-[480px] overflow-y-auto">
                            <!-- WhatsApp Message Bubble -->
                            <div class="flex justify-end">
                                <div class="bg-surface-raised text-text-primary rounded-lg p-3 sm:p-3.5 max-w-[92%] relative text-xs leading-relaxed space-y-1 select-text border border-border-default shadow-none">
                                    <!-- Rendered HTML Content with Sample Data Replacement -->
                                    <div 
                                        class="whitespace-pre-wrap break-words font-sans text-xs leading-relaxed"
                                        x-html="getRenderedPreviewHtml()"
                                    ></div>

                                    <!-- WhatsApp Timestamp & Double Tick -->
                                    <div class="flex items-center justify-end gap-1 pt-1 text-xs text-text-muted font-mono">
                                        <span>10:30</span>
                                        <svg class="w-3.5 h-3.5 text-brand-primary" viewBox="0 0 16 15" fill="none">
                                            <path d="M15.01 3.316l-7.794 8.636-4.226-4.218.88-.88 3.346 3.339 6.914-7.657.88.78z" fill="currentColor"/>
                                            <path d="M11.51 3.316l-7.794 8.636-4.226-4.218.88-.88 3.346 3.339 6.914-7.657.88.78z" fill="currentColor"/>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- WhatsApp Input Bar Mockup -->
                        <div class="bg-surface-muted px-3 py-2 flex items-center gap-2 border-t border-border-default">
                            <div class="w-6 h-6 rounded-sm text-text-secondary flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div class="flex-1 bg-surface-raised rounded-md px-3 py-1.5 text-xs text-text-muted border border-border-default">
                                Ketik pesan...
                            </div>
                            <div class="w-7 h-7 rounded-md bg-brand-primary text-text-inverse flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                            </div>
                        </div>

                    </div>

                    <!-- Test Link CTA -->
                    <div class="pt-2">
                        <x-ui.button 
                            variant="whatsapp" 
                            size="md" 
                            :href="\App\Support\WhatsAppHelper::generalInquiryUrl()" 
                            x-bind:href="getTestUrl()"
                            target="_blank" 
                            rel="noopener noreferrer"
                            iconLeft="whatsapp"
                            class="w-full"
                        >
                            Uji Coba Kirim ke WhatsApp Admin
                        </x-ui.button>
                        <p class="text-xs text-center text-text-muted mt-1.5">
                            Membuka WhatsApp web/app dengan teks hasil pratinjau sampel.
                        </p>
                    </div>

                </div>

                <!-- Synchronized Settings Info Box -->
                <div class="bg-surface-raised rounded-lg border border-border-default p-5 shadow-none space-y-3">
                    <h4 class="text-xs font-bold text-text-primary flex items-center gap-2">
                        <x-ui.icon name="phone" size="xs" class="text-brand-primary" />
                        <span>Nomor WhatsApp Resmi Klinik</span>
                    </h4>
                    <div class="rounded-md border border-border-default bg-surface-muted/60 px-3.5 py-2.5 flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-bold text-text-primary">{{ $clinicWhatsapp ?: 'Belum diatur' }}</span>
                        <span class="text-xs font-medium text-text-secondary">Terpusat</span>
                    </div>
                    <p class="text-xs text-text-muted leading-relaxed">
                        Semua tautan pesan otomatis diarahkan ke nomor resmi klinik pada Pengaturan Umum.
                    </p>
                    <a
                        href="{{ route('admin.settings') }}"
                        class="inline-flex min-h-[40px] w-full items-center justify-center gap-1.5 rounded-md border border-border-default bg-surface px-3 py-2 text-xs font-semibold text-brand-primary hover:bg-surface-muted transition-colors"
                    >
                        <span>Ubah di Pengaturan Klinik</span>
                        <x-ui.icon name="arrow-right" size="xs" />
                    </a>
                </div>

            </div>

        </div>

        <!-- Sticky Floating Save Bar -->
        <div class="sticky bottom-4 z-20 bg-surface-raised rounded-lg border border-border-default p-4 shadow-overlay flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-md bg-brand-accent text-brand-primary flex items-center justify-center shrink-0 border border-border-default/40">
                    <x-ui.icon name="check" size="sm" />
                </div>
                <div>
                    <h5 class="text-xs font-bold text-text-primary">Simpan Konfigurasi Auto-Text</h5>
                    <p class="text-xs text-text-secondary">Perubahan akan langsung aktif untuk semua pasien dan admin klinik.</p>
                </div>
            </div>

            <div class="flex items-center gap-2 self-end sm:self-auto">
                <x-ui.button 
                    variant="ghost" 
                    size="md" 
                    href="{{ route('admin.settings.whatsapp') }}"
                >
                    Batalkan
                </x-ui.button>
                <x-ui.button 
                    variant="primary" 
                    size="md" 
                    type="submit" 
                    iconLeft="save"
                >
                    Simpan Seluruh Template
                </x-ui.button>
            </div>
        </div>

    </form>

    <!-- Modal: Reset All Templates Confirmation -->
    <div 
        x-show="showResetAllModal" 
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-text-primary/40"
    >
        <div 
            @click.away="showResetAllModal = false"
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-6 space-y-4"
        >
            <div class="w-12 h-12 rounded-md bg-surface-danger text-status-danger flex items-center justify-center border border-border-danger">
                <x-ui.icon name="alert-triangle" size="md" />
            </div>

            <div class="space-y-1">
                <h4 class="text-base font-sans font-bold text-text-primary">Reset Seluruh Template ke Standar?</h4>
                <p class="text-xs text-text-secondary leading-relaxed">
                    Tindakan ini akan mengembalikan semua 6 template pesan WhatsApp ke teks bawaan sistem. Seluruh perubahan kustom Anda akan digantikan dengan format standar klinik.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.settings.whatsapp.reset') }}" class="pt-2 flex items-center justify-end gap-2">
                @csrf
                <input type="hidden" name="template_key" value="all">
                <x-ui.button 
                    variant="secondary" 
                    size="sm" 
                    type="button" 
                    @click="showResetAllModal = false"
                >
                    Batal
                </x-ui.button>
                <x-ui.button 
                    variant="danger" 
                    size="sm" 
                    type="submit"
                >
                    Ya, Reset Semua Format
                </x-ui.button>
            </form>
        </div>
    </div>

</div>

<!-- Alpine Component Logic -->
<script>
function whatsappTemplateManager(config) {
    return {
        templates: config.initialTemplates || {},
        definitions: config.definitions || {},
        defaults: config.defaults || {},
        clinicPhone: config.clinicWhatsapp || '{{ $clinicWhatsapp }}',
        activeTab: config.activeTab || 'wa_template_customer_receipt',
        showResetAllModal: false,
        copied: false,

        get currentDef() {
            return this.definitions[this.activeTab] || {
                title: this.activeTab,
                category: 'Umum',
                description: '',
                variables: {},
                sample_data: {}
            };
        },

        insertVariable(varName) {
            const textarea = this.$refs.activeTextarea;
            if (!textarea) return;

            const tag = '{' + varName + '}';
            const start = textarea.selectionStart ?? (this.templates[this.activeTab] || '').length;
            const end = textarea.selectionEnd ?? start;
            const current = this.templates[this.activeTab] || '';

            const updated = current.substring(0, start) + tag + current.substring(end);
            this.templates[this.activeTab] = updated;

            this.$nextTick(() => {
                textarea.focus();
                const newPos = start + tag.length;
                textarea.setSelectionRange(newPos, newPos);
            });
        },

        resetSingleTemplate(key) {
            if (this.defaults[key]) {
                if (confirm('Kembalikan template ini ke format standar bawaan?')) {
                    this.templates[key] = this.defaults[key];
                }
            }
        },

        getRenderedCleanText() {
            const raw = this.templates[this.activeTab] || '';
            const sampleData = this.currentDef.sample_data || {};
            let replaced = raw;

            Object.entries(sampleData).forEach(([tag, val]) => {
                const regex = new RegExp('\\{' + tag + '\\}', 'g');
                replaced = replaced.replace(regex, val);
            });

            return replaced;
        },

        getRenderedPreviewHtml() {
            let text = this.getRenderedCleanText();

            // Escape standard HTML characters to prevent XSS
            text = text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');

            // Parse WhatsApp Markdown:
            // 1. *bold* -> <strong>
            text = text.replace(/\*([^*\n]+)\*/g, '<strong class="font-bold text-text-primary">$1</strong>');
            // 2. _italic_ -> <em>
            text = text.replace(/_([^_\n]+)_/g, '<em class="italic opacity-90">$1</em>');
            // 3. ~strike~ -> <del>
            text = text.replace(/~([^~\n]+)~/g, '<del class="line-through opacity-70">$1</del>');
            // 4. `monospace` -> <code>
            text = text.replace(/`([^`\n]+)`/g, '<code class="bg-surface-muted px-1 py-0.5 rounded text-xs font-mono">$1</code>');

            return text;
        },

        formatInternationalPhone(raw) {
            let cleaned = (raw || '').replace(/[^0-9]/g, '');
            if (cleaned.startsWith('0')) {
                cleaned = '62' + cleaned.substring(1);
            } else if (cleaned.startsWith('8')) {
                cleaned = '62' + cleaned;
            }
            if (!cleaned) {
                cleaned = '6282322999336';
            }
            return cleaned;
        },

        getTestUrl() {
            const text = this.getRenderedCleanText();
            const phone = this.formatInternationalPhone(this.clinicPhone);
            return 'https://wa.me/' + phone + '?text=' + encodeURIComponent(text);
        },

        copyRenderedText() {
            const text = this.getRenderedCleanText();
            navigator.clipboard.writeText(text).then(() => {
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2500);
            });
        }
    };
}
</script>
@endsection
