<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Design System Showcase — D'AEsthetic Clinic by dr. Eny</title>
    @fonts(['body', 'display'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface text-text-primary font-sans selection:bg-info-subtle min-h-screen">

    <!-- Top Sticky Header for Design System Navigation -->
    <header class="sticky top-0 z-50 bg-surface-inverse text-text-inverse border-b border-border-default shadow-none">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-brand-accent text-text-primary flex items-center justify-center font-display font-bold text-base">
                    D
                </div>
                <div>
                    <h1 class="font-display font-bold text-base text-text-inverse leading-none">D'AEsthetic Design System</h1>
                    <span class="text-xs text-brand-accent font-mono tracking-wide">Phase 1 Frontend Foundations &bull; 60–30–10 Palette</span>
                </div>
            </div>
            
            <div class="flex items-center gap-3">
                <x-ui.badge variant="accent" size="sm" icon="sparkles">Phase 1 Complete</x-ui.badge>
                <a href="#brand-colors" class="text-xs text-text-muted hover:text-white transition-colors">Documentation</a>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-16">

        <!-- Intro Banner -->
        <div class="bg-surface-inverse text-text-inverse p-8 rounded-lg border border-border-default/60 shadow-none flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="flex items-center gap-2">
                    <x-ui.badge variant="accent" size="sm">Brand System Approved</x-ui.badge>
                    <span class="text-xs text-text-muted font-mono">Laravel 13 + Blade + Tailwind CSS</span>
                </div>
                <h2 class="font-display text-3xl font-bold text-text-inverse">D'AEsthetic Clinic Design System</h2>
                <p class="text-xs text-text-muted leading-relaxed">
                    Sistem Desain Frontend lengkap yang menjadi fondasi visual konsisten untuk Public Website, Customer Portal, Operational Admin Dashboard, dan Owner Executive Console.
                </p>
            </div>
            <div class="bg-surface/10 p-4 rounded-lg border border-border-subtle/20 shrink-0 text-xs text-center space-y-1">
                <span class="text-brand-accent font-bold block text-sm">Approachable Luxury</span>
                <span class="text-text-muted block text-xs">Clean &bull; Soft &bull; Minimal &bull; Medical Beauty</span>
            </div>
        </div>

        <!-- 01 BRAND COLORS & 60-30-10 RULE -->
        <section id="01-colors" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">01 Brand Colors & Color System</h3>
                <span class="text-xs font-mono text-text-secondary">Approached with 60–30–10 Balance</span>
            </div>

            <!-- 60-30-10 Concept Bar -->
            <div class="bg-surface-muted p-6 rounded-lg border border-border-default space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Visual Proportion Rule (60% Surface — 30% Identity — 10% Accent)</h4>
                <div class="h-8 rounded-md overflow-hidden flex font-mono text-xs font-bold text-white shadow-none">
                    <div class="w-[60%] bg-surface text-text-primary border-r border-border-default flex items-center justify-center px-2">60% Warm Ivory Surface</div>
                    <div class="w-[30%] bg-brand-primary flex items-center justify-center px-2">30% Primary Navy & Blue</div>
                    <div class="w-[10%] bg-brand-accent flex items-center justify-center px-2">10% Peach Accent</div>
                </div>
            </div>

            <!-- 6 Main Semantic Color Groups -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

                <!-- 1. Surfaces (Ivory Paper Canvas) -->
                <div class="bg-surface-raised p-5 rounded-lg border border-border-default space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-sm text-text-primary">1. Surfaces (Canvas)</h4>
                        <span class="text-xs font-mono text-text-secondary">60% Visual Area</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs font-mono">
                        <div class="p-2.5 rounded-md bg-surface border border-border-default text-text-primary">
                            <span class="font-bold block">bg-surface</span>
                            <span>#FEFBF2 (Ivory)</span>
                        </div>
                        <div class="p-2.5 rounded-md bg-surface-raised border border-border-default text-text-primary">
                            <span class="font-bold block">bg-surface-raised</span>
                            <span>#FFFFFF (White)</span>
                        </div>
                        <div class="p-2.5 rounded-md bg-surface-muted border border-border-default text-text-primary">
                            <span class="font-bold block">bg-surface-muted</span>
                            <span>#F5F1E6 (Muted)</span>
                        </div>
                        <div class="p-2.5 rounded-md bg-surface-inverse border border-brand-primary text-text-inverse">
                            <span class="font-bold block">bg-surface-inverse</span>
                            <span>#1F3D57 (Navy)</span>
                        </div>
                    </div>
                </div>

                <!-- 2. Brand Identity & Interactive -->
                <div class="bg-surface-raised p-5 rounded-lg border border-border-default space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-sm text-text-primary">2. Brand & Interactive</h4>
                        <span class="text-xs font-mono text-text-secondary">30% Authority Ink</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs font-mono">
                        <div class="p-2.5 rounded-md bg-brand-primary text-text-inverse">
                            <span class="font-bold block">brand-primary</span>
                            <span>#1F3D57 (Navy)</span>
                        </div>
                        <div class="p-2.5 rounded-md bg-brand-secondary text-text-inverse">
                            <span class="font-bold block">brand-secondary</span>
                            <span>#2C5070 (Slate)</span>
                        </div>
                        <div class="p-2.5 rounded-md bg-selection border border-info-solid/40 text-brand-primary">
                            <span class="font-bold block">bg-selection</span>
                            <span>#ECEDF6 (Info)</span>
                        </div>
                        <div class="p-2.5 rounded-md bg-info-solid text-brand-primary">
                            <span class="font-bold block">info-solid</span>
                            <span>#9299CB (Periwinkle)</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Peach Conversion Accent -->
                <div class="bg-surface-raised p-5 rounded-lg border border-border-default space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-sm text-text-primary">3. Peach Stabilo Accent</h4>
                        <span class="text-xs font-mono text-text-secondary">Max 10% (Navy Ink)</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-xs font-mono">
                        <div class="p-2.5 rounded-md bg-accent border border-border-default text-brand-primary">
                            <span class="font-bold block">bg-accent</span>
                            <span>#F7AD8E</span>
                        </div>
                        <div class="p-2.5 rounded-md bg-accent-hover border border-border-default text-brand-primary">
                            <span class="font-bold block">accent-hover</span>
                            <span>#F29571</span>
                        </div>
                        <div class="p-2.5 rounded-md bg-accent-subtle border border-accent/40 text-brand-primary">
                            <span class="font-bold block">accent-subtle</span>
                            <span>#FDE9DF</span>
                        </div>
                    </div>
                </div>

                <!-- 4. Typography Inks -->
                <div class="bg-surface-raised p-5 rounded-lg border border-border-default space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-sm text-text-primary">4. Typography Inks</h4>
                        <span class="text-xs font-mono text-text-secondary">WCAG AAA/AA</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs font-mono">
                        <div class="p-2 rounded-md bg-surface border border-border-subtle text-text-primary">
                            <span class="font-bold block">text-text-primary</span>
                            <span>#1F3D57 (12.8:1)</span>
                        </div>
                        <div class="p-2 rounded-md bg-surface border border-border-subtle text-text-secondary">
                            <span class="font-bold block">text-text-secondary</span>
                            <span>#4A6074 (6.3:1)</span>
                        </div>
                        <div class="p-2 rounded-md bg-surface border border-border-subtle text-text-tertiary">
                            <span class="font-bold block">text-text-tertiary</span>
                            <span>#6B6046 (6.0:1)</span>
                        </div>
                        <div class="p-2 rounded-md bg-surface border border-border-subtle text-text-link">
                            <span class="font-bold block">text-text-link</span>
                            <span>#2C5070 (Link)</span>
                        </div>
                    </div>
                </div>

                <!-- 5. Borders & Hairlines -->
                <div class="bg-surface-raised p-5 rounded-lg border border-border-default space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-sm text-text-primary">5. Structural Borders</h4>
                        <span class="text-xs font-mono text-text-secondary">1px Warm Taupe</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs font-mono">
                        <div class="p-2 rounded-md bg-surface border-2 border-border-subtle text-text-primary">
                            <span class="font-bold block">border-subtle</span>
                            <span>#E7E1D0 (Hairline)</span>
                        </div>
                        <div class="p-2 rounded-md bg-surface border-2 border-border-default text-text-primary">
                            <span class="font-bold block">border-default</span>
                            <span>#CFC7B0 (Card/Table)</span>
                        </div>
                        <div class="p-2 rounded-md bg-surface border-2 border-border-control text-text-primary">
                            <span class="font-bold block">border-control</span>
                            <span>#908361 (Inputs)</span>
                        </div>
                        <div class="p-2 rounded-md bg-surface border-2 border-border-strong text-text-primary">
                            <span class="font-bold block">border-strong</span>
                            <span>#1F3D57 (Active)</span>
                        </div>
                    </div>
                </div>

                <!-- 6. Membership Tier Tokens -->
                <div class="bg-surface-raised p-5 rounded-lg border border-border-default space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-bold text-sm text-text-primary">6. Membership Tiers</h4>
                        <span class="text-xs font-mono text-text-secondary">Bronze / Silver / Gold</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-xs font-mono">
                        <div class="p-2.5 rounded-md bg-warning-subtle border border-tier-bronze/40 text-tier-bronze">
                            <span class="font-bold block">tier-bronze</span>
                            <span>#B5502A</span>
                        </div>
                        <div class="p-2.5 rounded-md bg-surface-muted border border-tier-silver/50 text-text-secondary">
                            <span class="font-bold block">tier-silver</span>
                            <span>#8A96A3</span>
                        </div>
                        <div class="p-2.5 rounded-md bg-accent-subtle border border-tier-gold/50 text-brand-primary">
                            <span class="font-bold block">tier-gold</span>
                            <span>#908361</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Semantic Colors Summary -->
            <div class="bg-surface-muted p-5 rounded-lg border border-border-default space-y-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Semantic Status Tokens (Success, Warning, Danger, Info)</h4>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="p-3 bg-success-subtle border border-success/30 rounded-md text-xs text-success">
                        <span class="font-bold block">Success (#2F6B4F)</span>
                        <span class="font-mono text-xs">bg-success-subtle / text-success</span>
                    </div>
                    <div class="p-3 bg-warning-subtle border border-warning/30 rounded-md text-xs text-warning">
                        <span class="font-bold block">Warning (#8A5A00)</span>
                        <span class="font-mono text-xs">bg-warning-subtle / text-warning</span>
                    </div>
                    <div class="p-3 bg-danger-subtle border border-danger/30 rounded-md text-xs text-danger">
                        <span class="font-bold block">Danger (#A63D3D)</span>
                        <span class="font-mono text-xs">bg-danger-subtle / text-danger</span>
                    </div>
                    <div class="p-3 bg-info-subtle border border-info-solid/40 rounded-md text-xs text-brand-primary">
                        <span class="font-bold block">Info (#1F3D57)</span>
                        <span class="font-mono text-xs">bg-info-subtle / text-brand-primary</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- 02 TYPOGRAPHY SYSTEM -->
        <section id="02-typography" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">02 Typography System</h3>
                <span class="text-xs font-mono text-text-secondary">Display: Cormorant Garamond &bull; Body/UI: Plus Jakarta Sans</span>
            </div>

            <div class="bg-surface-muted p-6 rounded-lg border border-border-default space-y-6">
                <!-- Display XL -->
                <div class="border-b border-border-default pb-4">
                    <span class="text-xs font-mono uppercase text-text-secondary block mb-1">Display XL &bull; Cormorant Garamond 48px / 1.1</span>
                    <h1 class="font-display text-5xl font-bold text-text-primary leading-tight">
                        Clean & Modern Medical Beauty
                    </h1>
                </div>

                <!-- Display LG -->
                <div class="border-b border-border-default pb-4">
                    <span class="text-xs font-mono uppercase text-text-secondary block mb-1">Display LG &bull; Cormorant Garamond 36px / 1.2</span>
                    <h2 class="font-display text-4xl font-bold text-text-primary">
                        Perawatan Peremajaan Kulit Terpercaya
                    </h2>
                </div>

                <!-- Headings -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-b border-border-default pb-4">
                    <div>
                        <span class="text-xs font-mono uppercase text-text-secondary block mb-1">Heading H1 &bull; Plus Jakarta Sans 30px / Bold</span>
                        <h1 class="font-sans text-3xl font-bold text-text-primary">Treatment Estetika Medis</h1>
                    </div>
                    <div>
                        <span class="text-xs font-mono uppercase text-text-secondary block mb-1">Heading H2 &bull; Plus Jakarta Sans 24px / SemiBold</span>
                        <h2 class="font-sans text-2xl font-semibold text-text-primary">Katalog Layanan Unggulan</h2>
                    </div>
                    <div>
                        <span class="text-xs font-mono uppercase text-text-secondary block mb-1">Heading H3 &bull; Plus Jakarta Sans 20px / SemiBold</span>
                        <h3 class="font-sans text-xl font-semibold text-text-primary">Jadwal Operasional Klinik</h3>
                    </div>
                    <div>
                        <span class="text-xs font-mono uppercase text-text-secondary block mb-1">Heading H4 &bull; Plus Jakarta Sans 16px / SemiBold</span>
                        <h4 class="font-sans text-base font-semibold text-text-primary">Detail Reservasi Treatment</h4>
                    </div>
                </div>

                <!-- Body & Metadata -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <span class="text-xs font-mono uppercase text-text-secondary block mb-1">Body Large &bull; 16px</span>
                        <p class="text-base text-text-primary leading-relaxed">
                            Kami memberikan konsultasi dokter pribadi untuk memastikan kulit Anda mendapatkan penanganan medis terbaik.
                        </p>
                    </div>
                    <div>
                        <span class="text-xs font-mono uppercase text-text-secondary block mb-1">Body Regular &bull; 14px</span>
                        <p class="text-sm text-text-primary leading-relaxed">
                            Hydra Facial Deluxe mengombinasikan pembersihan mendalam, eksfoliasi lembut, serta hidrasi serum konsentrasi tinggi.
                        </p>
                    </div>
                    <div>
                        <span class="text-xs font-mono uppercase text-text-secondary block mb-1">Body Small & Caption &bull; 12px / 11px</span>
                        <p class="text-xs text-text-secondary leading-relaxed">
                            * Syarat dan ketentuan promo berlaku untuk member aktif tier Silver ke atas.
                        </p>
                        <span class="text-xs font-semibold uppercase tracking-wider text-text-primary block mt-2">Overline &bull; Uppercase Tracking Wide</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- 03 SPACING & BORDER RADIUS & SHADOW SYSTEM -->
        <section id="03-spacing" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">03 Spacing, Radius & Subtle Shadows</h3>
                <span class="text-xs font-mono text-text-secondary">Standardized Layout Math</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <!-- Spacing Scales -->
                <div class="bg-surface-muted p-5 rounded-lg border border-border-default space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Spacing Tokens</h4>
                    <div class="space-y-2 text-xs font-mono text-text-secondary">
                        <div class="flex items-center gap-3">
                            <div class="w-2 h-4 bg-brand-accent"></div>
                            <span>4px - Micro spacing</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-4 h-4 bg-brand-accent"></div>
                            <span>8px - Micro element</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-6 h-4 bg-brand-accent"></div>
                            <span>12-16px - Element spacing</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-4 bg-brand-accent"></div>
                            <span>20-24px - Component padding</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-4 bg-brand-accent"></div>
                            <span>32-48px - Internal section</span>
                        </div>
                    </div>
                </div>

                <!-- Radius System -->
                <div class="bg-surface-muted p-5 rounded-lg border border-border-default space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Border Radius Tokens (4 / 8 / 12px)</h4>
                    <div class="grid grid-cols-2 gap-3 text-xs text-text-primary text-center font-medium">
                        <div class="p-3 border border-border-default rounded-sm bg-surface-raised">rounded-sm (4px • Badge/Chip)</div>
                        <div class="p-3 border border-border-default rounded-md bg-surface-raised">rounded-md (8px • Button/Input)</div>
                        <div class="p-3 border border-border-default rounded-lg bg-surface-raised">rounded-lg (12px • Card/Modal)</div>
                        <div class="p-3 border border-border-default rounded-full bg-surface-raised">rounded-full (Avatar/Dot Only)</div>
                    </div>
                </div>

                <!-- Elevation & Shadow Policy -->
                <div class="bg-surface-muted p-5 rounded-lg border border-border-default space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Elevation & Shadow Discipline</h4>
                    <div class="space-y-3 text-xs text-text-primary">
                        <div class="p-2.5 bg-surface-raised rounded-md shadow-none border border-border-default">
                            <span class="font-bold">shadow-none</span> — Seluruh Card, Tabel & Container Statis (1px Border)
                        </div>
                        <div class="p-2.5 bg-surface-raised rounded-md shadow-overlay border border-border-default">
                            <span class="font-bold">shadow-overlay</span> — Khusus Modal, Drawer, Dropdown & Toast
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <!-- 04 BUTTON SYSTEM -->
        <section id="04-buttons" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">04 Button System Component</h3>
                <span class="text-xs font-mono text-text-secondary">&lt;x-ui.button&gt;</span>
            </div>

            <div class="bg-surface-muted p-6 rounded-lg border border-border-default space-y-6">
                <!-- Variants Matrix -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Button Variants</h4>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-ui.button variant="primary">Primary Navy</x-ui.button>
                        <x-ui.button variant="secondary">Secondary Blue</x-ui.button>
                        <x-ui.button variant="accent">Peach Accent</x-ui.button>
                        <x-ui.button variant="outline">Outline</x-ui.button>
                        <x-ui.button variant="secondary">Soft Periwinkle</x-ui.button>
                        <x-ui.button variant="ghost">Ghost</x-ui.button>
                        <x-ui.button variant="whatsapp" iconLeft="whatsapp">WhatsApp Order</x-ui.button>
                        <x-ui.button variant="success">Success</x-ui.button>
                        <x-ui.button variant="danger">Danger</x-ui.button>
                    </div>
                </div>

                <!-- Sizes & Icons -->
                <div class="space-y-3 border-t border-border-default pt-5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Sizes & Icon States</h4>
                    <div class="flex flex-wrap items-center gap-4">
                        <x-ui.button variant="primary" size="sm" iconLeft="sparkles">Small (sm)</x-ui.button>
                        <x-ui.button variant="primary" size="md" iconLeft="calendar">Medium (md)</x-ui.button>
                        <x-ui.button variant="primary" size="lg" iconRight="arrow-right">Large (lg)</x-ui.button>
                        <x-ui.button variant="outline" size="md" iconOnly iconLeft="heart" title="Favorit" />
                        <x-ui.button variant="secondary" size="md" loading>Memproses</x-ui.button>
                        <x-ui.button variant="primary" size="md" disabled>Disabled State</x-ui.button>
                    </div>
                </div>
            </div>
        </section>

        <!-- 05 FORM COMPONENTS -->
        <section id="05-forms" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">05 Form Input Components</h3>
                <span class="text-xs font-mono text-text-secondary">&lt;x-ui.input&gt; &bull; &lt;x-ui.select&gt; &bull; &lt;x-ui.textarea&gt;</span>
            </div>

            <div class="bg-surface-muted p-6 rounded-lg border border-border-default space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                    <!-- Text & Email Inputs -->
                    <x-ui.input 
                        label="Nama Lengkap Customer" 
                        placeholder="Contoh: Siti Rahma" 
                        iconLeft="user" 
                        required 
                        helper="Sesuai nama identitas KTP/Paspor." 
                    />

                    <x-ui.input 
                        label="Nomor WhatsApp" 
                        placeholder="081234567890" 
                        prefix="+62" 
                        required 
                        helper="Digunakan untuk konfirmasi reservasi." 
                    />

                    <x-ui.input 
                        label="Email Terdaftar" 
                        type="email" 
                        placeholder="nama@email.com" 
                        iconLeft="mail" 
                        success 
                        helper="Email terverifikasi." 
                    />

                    <!-- Select Component -->
                    <x-ui.select 
                        label="Pilih Treatment Estetika" 
                        required
                        :options="[
                            'hydra-facial' => 'Hydra Facial Deluxe — Rp 350.000',
                            'prp-rejuv' => 'PRP Skin Rejuvenation — Rp 750.000',
                            'acne-peeling' => 'Acne Clearing Chemical Peel — Rp 400.000',
                        ]"
                    />

                    <!-- Date & Time Picker inputs -->
                    <x-ui.date-picker 
                        label="Tanggal Booking Perawatan" 
                        name="demo_date"
                        placeholder="Pilih tanggal kunjungan..."
                        required 
                    />

                    <x-ui.time-picker 
                        label="Jam Kedatangan (Slot Operasional Klinik)" 
                        name="demo_time"
                        value="10:00" 
                        required 
                    />

                </div>

                <!-- Textarea & Validation State -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-border-default pt-5">
                    <x-ui.textarea 
                        label="Catatan Keluhan Kulit / Alergi" 
                        placeholder="Jelaskan riwayat alergi obat, skincare yang sedang dipakai, atau keluhan khusus..." 
                        helper="Catatan ini hanya dapat dilihat oleh dokter & admin medis." 
                    />

                    <x-ui.input 
                        label="Input dengan State Error Validation" 
                        value="123" 
                        error="Nomor telepon WhatsApp tidak valid. Format harus diawali 08." 
                    />
                </div>

                <!-- Checkbox, Radio, Toggle & File Upload -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 border-t border-border-default pt-5">
                    <div class="space-y-3">
                        <span class="block text-xs font-semibold uppercase tracking-wider text-text-primary">Checkbox & Radio</span>
                        <x-ui.checkbox label="Saya menyetujui syarat & ketentuan reservasi klinik." checked />
                        <x-ui.radio name="gender" value="p" label="Wanita" checked />
                        <x-ui.radio name="gender" value="l" label="Pria" />
                    </div>

                    <div class="space-y-3">
                        <span class="block text-xs font-semibold uppercase tracking-wider text-text-primary">Toggle Switch</span>
                        <x-ui.toggle label="Kirim Notifikasi via WhatsApp" helper="Terima pengingat H-1 reservasi" checked />
                        <x-ui.toggle label="Gunakan Poin Penuh" helper="Tukar otomatis saat pembayaran" />
                    </div>

                    <x-ui.file-upload label="Upload Foto Profil / Kondisi Kulit" />
                </div>
            </div>
        </section>

        <!-- 06 CARD SYSTEM SHOWCASE -->
        <section id="06-cards" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">06 Card System Component</h3>
                <span class="text-xs font-mono text-text-secondary">&lt;x-ui.card&gt; Variants</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <!-- Treatment Card -->
                <x-ui.card 
                    variant="treatment"
                    title="Hydra Facial Deluxe"
                    subtitle="Pembersihan komedo mendalam, eksfoliasi sel kulit mati, serta hidrasi serum vitamin C konsentrasi tinggi."
                    price="500000"
                    promoPrice="399000"
                    badge="BEST SELLER"
                    badgeVariant="peach"
                    points="150"
                />

                <!-- Product Card -->
                <x-ui.card 
                    variant="product"
                    title="Glow & Barrier Serum 30ml"
                    category="Skincare Medis"
                    price="185000"
                    points="50"
                />

                <!-- Digital Membership Card -->
                <x-ui.card 
                    variant="membership"
                    memberName="Siti Rahma"
                    memberId="DAE-M-008219"
                    memberTier="Gold"
                    points="3450"
                />

            </div>
        </section>

        <!-- 07 BADGES & 08 STATUS SYSTEM SHOWCASE -->
        <section id="07-badges" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">07 Badges & 08 Status Indicators</h3>
                <span class="text-xs font-mono text-text-secondary">&lt;x-ui.badge&gt;</span>
            </div>

            <div class="bg-surface-muted p-6 rounded-lg border border-border-default space-y-6">

                <!-- Membership Tiers -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Membership Tiers</h4>
                    <div class="flex flex-wrap gap-3">
                        <x-ui.badge variant="bronze" icon="award">Bronze (0 Point)</x-ui.badge>
                        <x-ui.badge variant="silver" icon="award">Silver (1.000 Point)</x-ui.badge>
                        <x-ui.badge variant="gold" icon="award">Gold (3.000 Point - Tertinggi)</x-ui.badge>
                    </div>
                </div>

                <!-- Booking Statuses -->
                <div class="space-y-3 border-t border-border-default pt-5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Booking Statuses</h4>
                    <div class="flex flex-wrap gap-3">
                        <x-ui.badge variant="warning" icon="clock">Pending Approval</x-ui.badge>
                        <x-ui.badge variant="secondary" icon="check">Confirmed</x-ui.badge>
                        <x-ui.badge variant="success" icon="shield-check">Completed</x-ui.badge>
                        <x-ui.badge variant="danger" icon="x">Cancelled</x-ui.badge>
                        <x-ui.badge variant="neutral" icon="alert-circle">Rejected</x-ui.badge>
                    </div>
                </div>

                <!-- Payment & Promo Statuses -->
                <div class="space-y-3 border-t border-border-default pt-5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Payment & Promo Statuses</h4>
                    <div class="flex flex-wrap gap-3">
                        <x-ui.badge variant="success" icon="check">Paid</x-ui.badge>
                        <x-ui.badge variant="danger" icon="alert-circle">Unpaid</x-ui.badge>
                        <x-ui.badge variant="neutral" icon="tag">Promo Aktif</x-ui.badge>
                        <x-ui.badge variant="neutral" icon="check">Poin Ditukar</x-ui.badge>
                        <x-ui.badge variant="warning" icon="clock">Expired</x-ui.badge>
                    </div>
                </div>

            </div>
        </section>

        <!-- 09 TABLE SYSTEM SHOWCASE -->
        <section id="09-tables" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">09 Table System Component</h3>
                <span class="text-xs font-mono text-text-secondary">&lt;x-ui.table&gt; Operational Data Table</span>
            </div>

            <x-ui.table 
                :headers="['Booking Code', 'Nama Customer', 'Treatment', 'Tanggal & Jam', 'Status', 'Pembayaran']"
                :rows="[
                    [
                        'data' => [
                            '<span class=\'font-mono font-bold text-text-primary tabular-nums\'>TRX-20260915-0001</span>',
                            '<div class=\'flex items-center gap-2\'><span class=\'font-semibold text-text-primary\'>Siti Rahma</span><span class=\'text-xs text-text-secondary font-mono\'>[Gold]</span></div>',
                            'Hydra Facial Deluxe',
                            '<span class=\'tabular-nums\'>15 Sep 2026 &bull; 10:30</span>',
                            '<span class=\'inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold bg-info-subtle text-brand-primary border border-info-solid/40\'>Confirmed</span>',
                            '<span class=\'inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold bg-success-subtle text-success border border-success/30\'>Paid</span>',
                        ]
                    ],
                    [
                        'data' => [
                            '<span class=\'font-mono font-bold text-text-primary tabular-nums\'>TRX-20260915-0002</span>',
                            '<div class=\'flex items-center gap-2\'><span class=\'font-semibold text-text-primary\'>Budi Santoso</span><span class=\'text-xs text-text-secondary font-mono\'>[Bronze]</span></div>',
                            'PRP Skin Rejuvenation',
                            '<span class=\'tabular-nums\'>15 Sep 2026 &bull; 13:00</span>',
                            '<span class=\'inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold bg-warning-subtle text-warning border border-warning/30\'>Pending</span>',
                            '<span class=\'inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold bg-danger-subtle text-danger border border-danger/30\'>Unpaid</span>',
                        ]
                    ],
                    [
                        'data' => [
                            '<span class=\'font-mono font-bold text-text-primary tabular-nums\'>TRX-20260914-0003</span>',
                            '<div class=\'flex items-center gap-2\'><span class=\'font-semibold text-text-primary\'>Anisa Fitri</span><span class=\'text-xs text-text-secondary font-mono\'>[Silver]</span></div>',
                            'Acne Clearing Peel',
                            '<span class=\'tabular-nums\'>14 Sep 2026 &bull; 15:30</span>',
                            '<span class=\'inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold bg-success-subtle text-success border border-success/30\'>Completed</span>',
                            '<span class=\'inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold bg-success-subtle text-success border border-success/30\'>Paid</span>',
                        ]
                    ],
                ]"
            />
        </section>

        <!-- 10 LAYOUT SYSTEM PREVIEW -->
        <section id="10-layouts" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">10 Layout System Templates</h3>
                <span class="text-xs font-mono text-text-secondary">Public, Customer, Admin & Owner Layouts</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-surface-muted p-4 rounded-lg border border-border-default text-center space-y-2">
                    <x-ui.badge variant="primary" size="sm">PUBLIC WEBSITE</x-ui.badge>
                    <h5 class="font-bold text-xs text-text-primary">Spacious & Editorial</h5>
                    <p class="text-xs text-text-secondary">Navbar, Hero Banner, Treatment Catalog, CTA WhatsApp.</p>
                </div>
                <div class="bg-surface-muted p-4 rounded-lg border border-border-default text-center space-y-2">
                    <x-ui.badge variant="secondary" size="sm">CUSTOMER PORTAL</x-ui.badge>
                    <h5 class="font-bold text-xs text-text-primary">Friendly & Personal</h5>
                    <p class="text-xs text-text-secondary">Sidebar, Booking Status, Digital ID Card, Rewards.</p>
                </div>
                <div class="bg-surface-muted p-4 rounded-lg border border-border-default text-center space-y-2">
                    <x-ui.badge variant="neutral" size="sm">ADMIN DASHBOARD</x-ui.badge>
                    <h5 class="font-bold text-xs text-text-primary">Operational & Dense</h5>
                    <p class="text-xs text-text-secondary">Booking Approval, Point Ledger, Clinical Notes, Reports.</p>
                </div>
                <div class="bg-surface-muted p-4 rounded-lg border border-border-default text-center space-y-2">
                    <x-ui.badge variant="accent" size="sm">OWNER DASHBOARD</x-ui.badge>
                    <h5 class="font-bold text-xs text-text-primary">Executive Analytics</h5>
                    <p class="text-xs text-text-secondary">Revenue Trends, Audit Log, User Management, Analytics.</p>
                </div>
            </div>
        </section>

        <!-- 11 FEEDBACK & ALERTS -->
        <section id="11-feedback" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">11 Feedback & Alert Components</h3>
                <span class="text-xs font-mono text-text-secondary">&lt;x-ui.alert&gt; &bull; &lt;x-ui.toast&gt;</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-3">
                    <x-ui.alert type="info" title="Info Reservasi">
                        Jam operasional klinik adalah pukul 10:00 - 18:00 WIB setiap hari.
                    </x-ui.alert>
                    <x-ui.alert type="success" title="Pembayaran Berhasil">
                        Transaksi booking TRX-20260915-0001 telah berhasil dikonfirmasi.
                    </x-ui.alert>
                    <x-ui.alert type="warning" title="Peringatan Masa Berlaku Poin">
                        Sebanyak 1.200 poin Anda akan kedaluwarsa pada 31 Desember 2026.
                    </x-ui.alert>
                    <x-ui.alert type="danger" title="Reservasi Dibatalkan">
                        Permintaan pembatalan booking telah disetujui oleh admin.
                    </x-ui.alert>
                </div>

                <div class="space-y-4 bg-surface-muted p-5 rounded-lg border border-border-default">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Toast Notifications Visual</h4>
                    <x-ui.toast type="success" title="Poin Berhasil Ditambahkan" message="+150 Point ditambahkan dari Treatment Hydra Facial" />
                    <x-ui.toast type="warning" title="Poin Segera Kadaluwarsa" message="50 Poin loyalty Anda tersisa 3 hari lagi" />
                </div>
            </div>
        </section>

        <!-- 12 MODAL & 14 AVATAR SHOWCASE -->
        <section id="12-modal" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">12 Modal Overlay & 14 User Avatars</h3>
                <span class="text-xs font-mono text-text-secondary">&lt;x-ui.modal&gt; &bull; &lt;x-ui.avatar&gt;</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Avatars showcase -->
                <div class="bg-surface-muted p-5 rounded-lg border border-border-default space-y-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">User Avatars (With Initials & Status)</h4>
                    <div class="flex items-center gap-4">
                        <x-ui.avatar name="dr. Eny" size="xl" status="online" />
                        <x-ui.avatar name="Siti Rahma" size="lg" status="busy" />
                        <x-ui.avatar name="Admin Cynthia" size="md" status="online" />
                        <x-ui.avatar name="Budi Santoso" size="sm" />
                    </div>
                </div>

                <!-- Modal Preview Card -->
                <div class="bg-surface-muted p-5 rounded-lg border border-border-default space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Modal Preview Trigger</h4>
                    <p class="text-xs text-text-secondary">Modal standar dilengkapi backdrop Navy 40%, shadow-overlay, header clean, dan action button.</p>
                    <x-ui.button variant="primary" size="sm" iconLeft="sparkles">
                        Preview Modal Confirmation
                    </x-ui.button>
                </div>
            </div>
        </section>

        <!-- 15 ICON SYSTEM SHOWCASE -->
        <section id="15-icons" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">15 Icon System Library (Lucide Icons)</h3>
                <span class="text-xs font-mono text-text-secondary">&lt;x-ui.icon&gt;</span>
            </div>

            <div class="bg-surface-muted p-6 rounded-lg border border-border-default">
                <div class="grid grid-cols-4 sm:grid-cols-8 md:grid-cols-12 gap-4 text-center">
                    @foreach(['sparkles', 'calendar', 'clock', 'user', 'phone', 'whatsapp', 'star', 'heart', 'shopping-bag', 'shield-check', 'award', 'gift', 'tag', 'credit-card', 'grid', 'trending-up', 'users', 'search', 'filter', 'check', 'x', 'info', 'alert-triangle', 'lock'] as $ic)
                        <div class="p-3 bg-surface border border-border-default rounded-md flex flex-col items-center gap-1.5 hover:border-border-default transition-colors">
                            <x-ui.icon :name="$ic" size="md" class="text-text-primary" />
                            <span class="text-xs font-mono text-text-secondary truncate w-full">{{ $ic }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- 16 LOADING & 17 EMPTY STATES -->
        <section id="16-loading" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">16 Lazy Loading, Skeleton & 17 Empty State</h3>
                <span class="text-xs font-mono text-text-secondary">Editorial Progressive Reveal & Skeleton</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <!-- Skeleton Loader -->
                <div class="bg-surface-raised p-5 rounded-lg border border-border-default space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Editorial Skeleton Loader</h4>
                    <div class="space-y-3">
                        <x-ui.skeleton variant="card" class="h-32" />
                        <x-ui.skeleton variant="title" />
                        <x-ui.skeleton variant="text" :lines="2" />
                    </div>
                </div>

                <!-- Progressive Lazy Image -->
                <div class="bg-surface-raised p-5 rounded-lg border border-border-default space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-text-primary">Lazy Image (Warm Sand Placeholder)</h4>
                    <x-ui.lazy-image
                        src="/images/placeholder/treatment.jpg"
                        alt="Contoh Lazy Image"
                        aspect="aspect-4/3"
                        rounded="rounded-md"
                        class="border border-border-subtle"
                    />
                    <p class="text-xs text-text-secondary">Otomatis menampilkan kerangka Warm Sand (<code>#F5F1E6</code>) saat mengunduh dan transisi halus <code>180ms</code> tanpa pergeseran tata letak (CLS = 0).</p>
                </div>

                <!-- Empty State -->
                <div class="bg-surface-raised p-6 rounded-lg border border-border-default text-center space-y-3 flex flex-col items-center justify-center">
                    <div class="w-12 h-12 rounded-full bg-surface-muted text-text-secondary flex items-center justify-center border border-border-subtle">
                        <x-ui.icon name="calendar" size="lg" />
                    </div>
                    <h5 class="font-bold text-sm text-text-primary">Belum Ada Booking</h5>
                    <p class="text-xs text-text-secondary max-w-xs">Anda belum memiliki jadwal reservasi treatment. Silakan pilih treatment favorit Anda.</p>
                    <x-ui.button variant="accent" size="sm" iconLeft="sparkles">
                        Reservasi Sekarang
                    </x-ui.button>
                </div>

            </div>
        </section>

        <!-- 18 MEMBERSHIP & 19 BOOKING & 20 TREATMENT SPECIALIZED COMPONENTS -->
        <section id="18-specialized" class="space-y-6 scroll-mt-20">
            <div class="border-b border-border-default pb-3 flex items-baseline justify-between">
                <h3 class="font-display text-2xl font-bold text-text-primary">18 Membership & 19 Booking & 20 Treatment Components</h3>
                <span class="text-xs font-mono text-text-secondary">Domain Specialized UI</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <!-- Tier Progression Bar -->
                <div class="bg-surface-muted p-5 rounded-lg border border-border-default space-y-3">
                    <div class="flex justify-between text-xs font-bold">
                        <span>Progres Tier Gold</span>
                        <span class="text-brand-accent">2.100 / 3.000 Poin</span>
                    </div>
                    <div class="w-full h-2.5 bg-surface-muted rounded-full overflow-hidden">
                        <div class="bg-surface-inverse h-full rounded-full w-[70%]"></div>
                    </div>
                    <p class="text-xs text-text-secondary">Kumpulkan 900 poin lagi untuk naik ke Gold Tier (Tertinggi)!</p>
                </div>

                <!-- 30-Min Time Slot Selector Chips -->
                <div class="bg-surface-muted p-5 rounded-lg border border-border-default space-y-3">
                    <span class="block text-xs font-bold uppercase tracking-wider text-text-primary">Pilih Slot Jam (Interval 30 Mnt)</span>
                    <div class="grid grid-cols-3 gap-2 text-xs font-semibold text-center">
                        <div class="p-2 border border-border-default bg-surface-muted text-brand-primary rounded-md">10:00</div>
                        <div class="p-2 border border-border-default bg-surface text-text-primary rounded-md hover:border-border-default cursor-pointer">10:30</div>
                        <div class="p-2 border border-border-default bg-surface-muted text-text-muted rounded-md line-through cursor-not-allowed">11:00</div>
                        <div class="p-2 border border-border-default bg-surface text-text-primary rounded-md hover:border-border-default cursor-pointer">11:30</div>
                        <div class="p-2 border border-border-default bg-surface text-text-primary rounded-md hover:border-border-default cursor-pointer">13:00</div>
                        <div class="p-2 border border-border-default bg-surface text-text-primary rounded-md hover:border-border-default cursor-pointer">13:30</div>
                    </div>
                </div>

                <!-- Treatment Benefits List -->
                <div class="bg-surface-muted p-5 rounded-lg border border-border-default space-y-3">
                    <span class="block text-xs font-bold uppercase tracking-wider text-text-primary">Manfaat Utama Treatment</span>
                    <ul class="space-y-2 text-xs text-text-primary">
                        <li class="flex items-center gap-2">
                            <x-ui.icon name="check" size="xs" class="text-success shrink-0" />
                            <span>Mencerahkan & meratakan warna kulit.</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-ui.icon name="check" size="xs" class="text-success shrink-0" />
                            <span>Membersihkan komedo tanpa rasa sakit.</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <x-ui.icon name="check" size="xs" class="text-success shrink-0" />
                            <span>Menstimulasi produksi kolagen alami.</span>
                        </li>
                    </ul>
                </div>

            </div>
        </section>

    </div>

    <footer class="bg-surface-inverse text-text-muted text-xs py-6 border-t border-border-default text-center">
        D'AEsthetic Clinic by dr. Eny &bull; Phase 1 Frontend Design System &bull; 2026
    </footer>

</body>
</html>
