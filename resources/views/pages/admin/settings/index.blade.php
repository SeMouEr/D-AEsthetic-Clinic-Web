@extends('layouts.admin')

@section('content')
@php
    $identityFields = [
        'clinic_name', 'clinic_tagline', 'clinic_short_description', 'doctor_in_charge',
        'clinic_address', 'clinic_phone', 'clinic_email', 'clinic_whatsapp',
        'instagram_url', 'tiktok_url', 'facebook_url', 'google_maps_url', 'google_maps_embed_url',
        'seo_meta_title', 'seo_meta_description', 'clinic_logo', 'clinic_favicon'
    ];
    $operationalFields = [
        'opening_hour', 'closing_hour', 'operating_days', 'booking_interval', 'receipt_footer_note'
    ];
    $websiteFields = [
        'about_pillar_1_title', 'about_pillar_1_desc', 'about_pillar_2_title', 'about_pillar_2_desc',
        'about_badge', 'about_title', 'about_description',
        'about_doctor_eyebrow', 'about_doctor_heading', 'about_credentials_heading', 'about_doctor_cta',
        'about_beautician_eyebrow', 'about_beautician_title', 'about_beautician_description', 'about_empty_beautician',
        'about_vision_title', 'about_vision', 'about_mission_title', 'about_mission',
        'about_facilities_title', 'about_facilities_description',
        'about_location_eyebrow', 'about_location_title', 'about_location_description',
        'about_social_label', 'about_reservation_cta', 'about_whatsapp_cta',
        'about_facility_gallery_ids',
        'why_us_heading', 'why_us_subheading',
        'why_us_pillar_1_title', 'why_us_pillar_1_desc',
        'why_us_pillar_2_title', 'why_us_pillar_2_desc',
        'why_us_pillar_3_title', 'why_us_pillar_3_desc',
        'home_cta_heading', 'home_cta_description'
    ];
    $hasIdentityErrors = $errors->hasAny($identityFields);
    $hasOperationalErrors = $errors->hasAny($operationalFields);
    $hasWebsiteErrors = $errors->hasAny($websiteFields);
    $initialTab = $hasIdentityErrors
        ? 'identity'
        : ($hasOperationalErrors ? 'operational' : ($hasWebsiteErrors ? 'website' : 'identity'));
@endphp

<div 
    x-data="{ 
        activeTab: '{{ $initialTab }}',
        isSubmitting: false,
        dirty: false,
        markDirty() { this.dirty = true; },
        resetForm() { 
            this.dirty = false;
            window.location.reload();
        }
    }" 
    class="space-y-6 max-w-4xl mx-auto pb-24"
>
    {{-- Page Header --}}
    <x-admin.page-header 
        title="Pengaturan klinik" 
        subtitle="Konfigurasi identitas klinik, jadwal operasional, reservasi online, dan integrasi loyalitas."
    >
        <x-slot name="actions">
            <x-ui.badge variant="neutral" size="sm" icon="shield-check">Akses khusus owner</x-ui.badge>
        </x-slot>
    </x-admin.page-header>

    {{-- Feedback Messages --}}
    @if(session('success'))
        <x-ui.alert variant="success" dismissible>{{ session('success') }}</x-ui.alert>
    @endif
    @if(session('error'))
        <x-ui.alert variant="danger" dismissible>{{ session('error') }}</x-ui.alert>
    @endif
    @if($errors->any())
        <x-ui.alert variant="danger" title="Terdapat kesalahan validasi:">
            <ul class="list-disc pl-4 space-y-0.5 text-xs">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </x-ui.alert>
    @endif

    {{-- Tab Navigation --}}
    <div id="settings-tab-nav" class="bg-surface-raised border border-border-default rounded-lg p-1.5 shadow-none flex flex-wrap items-stretch gap-1.5">
        <button 
            type="button" 
            @click="activeTab = 'identity'" 
            class="flex-1 min-w-max max-w-full shrink-0 min-h-[44px] py-2.5 px-3.5 rounded-md text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors flex items-center justify-center gap-2 cursor-pointer touch-manipulation"
            :class="activeTab === 'identity' ? 'bg-brand-primary text-text-inverse shadow-none' : 'bg-transparent text-text-secondary hover:text-text-primary hover:bg-surface-muted'"
        >
            <x-ui.icon name="building" size="xs" />
            <span>Identitas klinik</span>
            @if($hasIdentityErrors)
                <span class="px-1.5 py-0.5 rounded-md text-xs font-bold bg-surface-danger text-status-danger border border-border-danger">ada kesalahan</span>
            @endif
        </button>

        <button 
            type="button" 
            @click="activeTab = 'operational'" 
            class="flex-1 min-w-max max-w-full shrink-0 min-h-[44px] py-2.5 px-3.5 rounded-md text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors flex items-center justify-center gap-2 cursor-pointer touch-manipulation"
            :class="activeTab === 'operational' ? 'bg-brand-primary text-text-inverse shadow-none' : 'bg-transparent text-text-secondary hover:text-text-primary hover:bg-surface-muted'"
        >
            <x-ui.icon name="clock" size="xs" />
            <span>Jam operasional &amp; booking</span>
            @if($hasOperationalErrors)
                <span class="px-1.5 py-0.5 rounded-md text-xs font-bold bg-surface-danger text-status-danger border border-border-danger">ada kesalahan</span>
            @endif
        </button>

        <button 
            type="button" 
            @click="activeTab = 'website'" 
            class="flex-1 min-w-max max-w-full shrink-0 min-h-[44px] py-2.5 px-3.5 rounded-md text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors flex items-center justify-center gap-2 cursor-pointer touch-manipulation"
            :class="activeTab === 'website' ? 'bg-brand-primary text-text-inverse shadow-none' : 'bg-transparent text-text-secondary hover:text-text-primary hover:bg-surface-muted'"
        >
            <x-ui.icon name="file-text" size="xs" />
            <span>Konten halaman website</span>
            @if($hasWebsiteErrors)
                <span class="px-1.5 py-0.5 rounded-md text-xs font-bold bg-surface-danger text-status-danger border border-border-danger">ada kesalahan</span>
            @endif
        </button>

        <button 
            type="button" 
            @click="activeTab = 'loyalty'" 
            class="flex-1 min-w-max max-w-full shrink-0 min-h-[44px] py-2.5 px-3.5 rounded-md text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors flex items-center justify-center gap-2 cursor-pointer touch-manipulation"
            :class="activeTab === 'loyalty' ? 'bg-brand-primary text-text-inverse shadow-none' : 'bg-transparent text-text-secondary hover:text-text-primary hover:bg-surface-muted'"
        >
            <x-ui.icon name="award" size="xs" />
            <span>Program loyalitas poin</span>
        </button>
    </div>

    {{-- Main Settings Form --}}
    <form 
        id="settingsForm" 
        method="POST" 
        action="{{ route('admin.settings.update') }}" 
        enctype="multipart/form-data"
        @input="markDirty()"
        @change="markDirty()"
        @submit="isSubmitting = true" 
        class="space-y-6"
    >
        @csrf

        {{-- TAB 1: IDENTITAS KLINIK --}}
        <div x-show="activeTab === 'identity'" class="space-y-6" x-transition>
            <!-- Fieldset 1: Profil Resmi -->
            <fieldset class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
                <legend class="px-2 text-xs font-bold font-sans font-semibold text-text-primary text-xs">
                    Profil & kontak klinik
                </legend>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Nama resmi klinik *</label>
                        <input 
                            type="text" 
                            name="clinic_name" 
                            value="{{ old('clinic_name', $settings['clinic_name'] ?? '') }}" 
                            required 
                            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                        />
                        <p class="mt-1 text-xs text-muted">Nama brand utama baris pertama (contoh: <code>D'AEsthetic Clinic</code>).</p>
                        @error('clinic_name')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Tagline / Sub-nama klinik</label>
                        <input 
                            type="text" 
                            name="clinic_tagline" 
                            value="{{ old('clinic_tagline', $settings['clinic_tagline'] ?? '') }}" 
                            placeholder="by dr. Eny"
                            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                        />
                        <p class="mt-1 text-xs text-muted">Sub-identitas baris kedua di bawah nama klinik (contoh: <code>by dr. Eny</code>).</p>
                        @error('clinic_tagline')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Dokter penanggung jawab *</label>
                        <input 
                            type="text" 
                            name="doctor_in_charge" 
                            value="{{ old('doctor_in_charge', $settings['doctor_in_charge'] ?? '') }}" 
                            required 
                            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                        />
                        @error('doctor_in_charge')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-text-primary mb-1">Alamat operasional klinik *</label>
                        <input 
                            type="text" 
                            name="clinic_address" 
                            value="{{ old('clinic_address', $settings['clinic_address'] ?? '') }}" 
                            required 
                            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                        />
                        @error('clinic_address')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-text-primary mb-1">Deskripsi singkat klinik (Footer)</label>
                        <textarea 
                            name="clinic_short_description" 
                            rows="2"
                            class="w-full min-h-[80px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors"
                        >{{ old('clinic_short_description', $settings['clinic_short_description'] ?? '') }}</textarea>
                        @error('clinic_short_description')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block font-semibold text-text-primary">Nomor WhatsApp &amp; telepon resmi klinik</label>
                            <a href="{{ route('admin.settings.whatsapp') }}" class="text-xs text-text-link hover:underline font-semibold inline-flex items-center gap-1 min-h-[32px]">
                                <span>Template auto-text</span>
                                <x-ui.icon name="arrow-right" size="xs" />
                            </a>
                        </div>
                        <input 
                            type="text" 
                            name="clinic_whatsapp" 
                            value="{{ old('clinic_whatsapp', $settings['clinic_whatsapp'] ?? '') }}" 
                            placeholder="082322999336" 
                            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                        />
                        <p class="mt-1 text-xs text-muted">Satu nomor kontak resmi klinik untuk tautan WhatsApp, tombol hubungi klinik, dan informasi publik (format: 08xx atau 62xx).</p>
                        @error('clinic_whatsapp')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Email resmi klinik</label>
                        <input 
                            type="email" 
                            name="clinic_email" 
                            value="{{ old('clinic_email', $settings['clinic_email'] ?? '') }}" 
                            placeholder="daestheticclinicbydreny@gmail.com" 
                            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                        />
                        @error('clinic_email')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </fieldset>

            <!-- Fieldset 2: Link Sosial Media & Peta -->
            <fieldset class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
                <legend class="px-2 text-xs font-bold font-sans font-semibold text-text-primary text-xs">
                    Tautan publik & media sosial
                </legend>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    @foreach([
                        'instagram_url' => ['label' => 'Link Instagram', 'placeholder' => 'https://instagram.com/...', 'icon' => 'camera'],
                        'tiktok_url' => ['label' => 'Link TikTok', 'placeholder' => 'https://tiktok.com/@...', 'icon' => 'video'],
                        'facebook_url' => ['label' => 'Link Facebook', 'placeholder' => 'https://facebook.com/...', 'icon' => 'globe'],
                        'google_maps_url' => ['label' => 'Link Google Maps', 'placeholder' => 'https://maps.google.com/...', 'icon' => 'map-pin'],
                    ] as $key => $field)
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">{{ $field['label'] }}</label>
                            <input 
                                type="url" 
                                name="{{ $key }}" 
                                value="{{ old($key, $settings[$key] ?? '') }}" 
                                placeholder="{{ $field['placeholder'] }}" 
                                class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                            />
                            @error($key)
                                <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-text-primary mb-1">Tautan Sematan Peta Google Maps (Embed)</label>
                        <input 
                            type="url" 
                            name="google_maps_embed_url" 
                            value="{{ old('google_maps_embed_url', $settings['google_maps_embed_url'] ?? '') }}" 
                            placeholder="https://maps.google.com/maps?q=...&output=embed" 
                            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                        />
                        @error('google_maps_embed_url')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <p class="text-xs text-muted leading-relaxed">
                    Tautan ini akan langsung muncul pada footer situs, peta lokasi interaktif, dan halaman Tentang klinik.
                </p>
            </fieldset>

            <!-- Fieldset 3: Logo & Favicon Brand -->
            <fieldset class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
                <legend class="px-2 text-xs font-bold font-sans font-semibold text-text-primary text-xs">
                    Logo & ikon brand klinik
                </legend>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Logo Utama (Nav & Footer)</label>
                        <div class="flex items-center gap-3 mb-2">
                            <div class="h-12 w-12 rounded-lg bg-surface-muted border border-border-default flex items-center justify-center p-1.5 overflow-hidden">
                                <img src="{{ asset(ltrim($settings['clinic_logo'] ?? "images/logo/Logo D'AEsthetic Clinic - Icon Only.png", '/')) }}" alt="Logo Preview" class="h-full w-full object-contain" decoding="async">
                            </div>
                            <span class="text-xs text-muted">Format PNG, JPG, atau WebP (Maks. 2MB)</span>
                        </div>
                        <input 
                            type="file" 
                            name="clinic_logo" 
                            accept="image/png,image/jpeg,image/webp"
                            class="w-full min-h-[40px] text-xs text-muted file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border file:border-border file:text-xs file:font-semibold file:bg-surface-muted hover:file:bg-surface file:text-text-primary cursor-pointer" 
                        />
                        @error('clinic_logo')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Favicon / Ikon Tab Browser</label>
                        <div class="flex items-center gap-3 mb-2">
                            <div class="h-12 w-12 rounded-lg bg-surface-muted border border-border-default flex items-center justify-center p-2 overflow-hidden">
                                <img src="{{ asset(ltrim($settings['clinic_favicon'] ?? 'images/logo/Icon Thumbnail.png', '/')) }}" alt="Favicon Preview" class="h-8 w-8 object-contain" decoding="async">
                            </div>
                            <span class="text-xs text-muted">Format PNG, JPG, atau WebP (Maks. 1MB)</span>
                        </div>
                        <input 
                            type="file" 
                            name="clinic_favicon" 
                            accept="image/png,image/jpeg,image/webp"
                            class="w-full min-h-[40px] text-xs text-muted file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border file:border-border file:text-xs file:font-semibold file:bg-surface-muted hover:file:bg-surface file:text-text-primary cursor-pointer" 
                        />
                        @error('clinic_favicon')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </fieldset>

            <!-- Fieldset 4: SEO Meta Tags -->
            <fieldset class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
                <legend class="px-2 text-xs font-bold font-sans font-semibold text-text-primary text-xs">
                    Optimasi mesin pencari (SEO Global)
                </legend>

                <div class="space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Judul Halaman di Pencarian Google (SEO)</label>
                        <input 
                            type="text" 
                            name="seo_meta_title" 
                            value="{{ old('seo_meta_title', $settings['seo_meta_title'] ?? '') }}" 
                            placeholder="D'AEsthetic Clinic by dr. Eny — Clean & Modern Aesthetic Clinic"
                            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                        />
                        @error('seo_meta_title')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Deskripsi Singkat di Pencarian Google (SEO)</label>
                        <textarea 
                            name="seo_meta_description" 
                            rows="2"
                            class="w-full min-h-[80px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors"
                        >{{ old('seo_meta_description', $settings['seo_meta_description'] ?? '') }}</textarea>
                        @error('seo_meta_description')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </fieldset>
        </div>

        {{-- TAB 2: OPERASIONAL & BOOKING --}}
        <div x-show="activeTab === 'operational'" class="space-y-6" x-transition>
            <!-- Fieldset 1: Jam & Interval Slot -->
            <fieldset class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
                <legend class="px-2 text-xs font-bold font-sans font-semibold text-text-primary text-xs">
                    Jam operasional & interval reservasi
                </legend>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Hari operasional *</label>
                        <input 
                            type="text" 
                            name="operating_days" 
                            value="{{ old('operating_days', $settings['operating_days'] ?? 'Senin - Sabtu') }}" 
                            placeholder="Senin - Sabtu" 
                            required 
                            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                        />
                        @error('operating_days')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <x-ui.time-picker 
                            name="opening_hour"
                            label="Jam buka klinik"
                            mode="clock"
                            value="{{ old('opening_hour', $settings['opening_hour'] ?? '10:00') }}"
                            required
                            :error="$errors->first('opening_hour')"
                        />
                    </div>

                    <div>
                        <x-ui.time-picker 
                            name="closing_hour"
                            label="Jam tutup klinik"
                            mode="clock"
                            value="{{ old('closing_hour', $settings['closing_hour'] ?? '18:00') }}"
                            required
                            :error="$errors->first('closing_hour')"
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Interval slot reservasi</label>
                        <select 
                            name="booking_interval" 
                            class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors cursor-pointer"
                        >
                            <option value="15" {{ ($settings['booking_interval'] ?? '') == '15' ? 'selected' : '' }}>15 menit</option>
                            <option value="30" {{ ($settings['booking_interval'] ?? '') == '30' ? 'selected' : '' }}>30 menit</option>
                            <option value="45" {{ ($settings['booking_interval'] ?? '') == '45' ? 'selected' : '' }}>45 menit</option>
                            <option value="60" {{ ($settings['booking_interval'] ?? '') == '60' ? 'selected' : '' }}>60 menit</option>
                        </select>
                        @error('booking_interval')
                            <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </fieldset>

            <!-- Fieldset Struk Kasir -->
            <fieldset class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
                <legend class="px-2 text-xs font-bold font-sans font-semibold text-text-primary text-xs">
                    Struk pembayaran kasir (POS)
                </legend>

                <div class="text-xs">
                    <label class="block font-semibold text-text-primary mb-1">Pesan penutup struk kasir</label>
                    <input 
                        type="text" 
                        name="receipt_footer_note" 
                        value="{{ old('receipt_footer_note', $settings['receipt_footer_note'] ?? 'Semoga lekas pulih & tampil percaya diri.') }}" 
                        placeholder="Semoga lekas pulih & tampil percaya diri."
                        class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none transition-colors" 
                    />
                    @error('receipt_footer_note')
                        <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-muted">Kalimat ucapan terima kasih / doa di bagian bawah struk cetak kasir.</p>
                </div>
            </fieldset>
        </div>

        {{-- TAB 3: KONTEN HALAMAN WEBSITE --}}
        <div x-show="activeTab === 'website'" class="space-y-6" x-transition>
            <!-- Fieldset 1: Konten Halaman Tentang -->
            <fieldset class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-5">
                <legend class="px-2 text-xs font-bold font-sans font-semibold text-text-primary">
                    Konten publik halaman tentang klinik
                </legend>

                <!-- Sub-bagian A: Pengantar -->
                <div class="space-y-4 pt-1">
                    <h4 class="text-xs font-bold font-semibold text-text-primary text-xs border-b border-border-default pb-2">
                        A. Identitas, pengantar & pilar keunggulan
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Badge halaman</label>
                            <input type="text" name="about_badge" value="{{ old('about_badge', $settings['about_badge'] ?? '') }}" required class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Judul utama</label>
                            <input type="text" name="about_title" value="{{ old('about_title', $settings['about_title'] ?? '') }}" required class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-text-primary">Deskripsi pembuka klinik</label>
                            <textarea name="about_description" rows="3" required class="w-full min-h-[80px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none">{{ old('about_description', $settings['about_description'] ?? '') }}</textarea>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Judul pilar keunggulan 1</label>
                            <input type="text" name="about_pillar_1_title" value="{{ old('about_pillar_1_title', $settings['about_pillar_1_title'] ?? '') }}" placeholder="Ditangani Dokter Berpengalaman" class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Deskripsi pilar keunggulan 1</label>
                            <input type="text" name="about_pillar_1_desc" value="{{ old('about_pillar_1_desc', $settings['about_pillar_1_desc'] ?? '') }}" placeholder="Konsultasi mendalam dan tindakan medis diawasi langsung..." class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Judul pilar keunggulan 2</label>
                            <input type="text" name="about_pillar_2_title" value="{{ old('about_pillar_2_title', $settings['about_pillar_2_title'] ?? '') }}" placeholder="Teknologi & Produk Teruji" class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Deskripsi pilar keunggulan 2</label>
                            <input type="text" name="about_pillar_2_desc" value="{{ old('about_pillar_2_desc', $settings['about_pillar_2_desc'] ?? '') }}" placeholder="Menggunakan peralatan modern higienis serta produk terdaftar BPOM..." class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" />
                        </div>
                    </div>
                </div>

                <!-- Sub-bagian B: Visi Misi -->
                <div class="space-y-4 pt-3 border-t border-border-default">
                    <h4 class="text-xs font-bold font-semibold text-text-primary text-xs border-b border-border-default pb-2">
                        B. Visi & misi pelayanan
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Judul visi</label>
                            <input type="text" name="about_vision_title" value="{{ old('about_vision_title', $settings['about_vision_title'] ?? '') }}" required class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Judul misi</label>
                            <input type="text" name="about_mission_title" value="{{ old('about_mission_title', $settings['about_mission_title'] ?? '') }}" required class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-text-primary">Isi visi</label>
                            <textarea name="about_vision" rows="2" required class="w-full min-h-[80px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none">{{ old('about_vision', $settings['about_vision'] ?? '') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-text-primary">Isi misi pelayanan</label>
                            <textarea name="about_mission" rows="3" required class="w-full min-h-[80px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none">{{ old('about_mission', $settings['about_mission'] ?? '') }}</textarea>
                            <p class="mt-1 text-xs text-muted">Satu baris menjadi satu poin misi. Tekan Enter untuk menambahkan poin berikutnya.</p>
                        </div>
                    </div>
                </div>

                <!-- Sub-bagian C: Seksi Profil Dokter & Tim Beautician -->
                <div class="space-y-4 pt-3 border-t border-border-default">
                    <div class="border-b border-border-default pb-2">
                        <h4 class="text-xs font-bold text-text-primary">
                            C. Judul seksi profil dokter &amp; tim beautician
                        </h4>
                        <p class="mt-0.5 text-xs text-muted">
                            Teks pengantar global halaman Tentang Kami. Placeholder <code class="font-mono text-text-primary">{doctor}</code> pada tombol konsultasi otomatis diganti dengan nama dokter aktif.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        @foreach([
                            'about_doctor_eyebrow' => ['label' => 'Label profil dokter', 'max' => 150],
                            'about_doctor_heading' => ['label' => 'Judul profil dokter', 'max' => 200],
                            'about_credentials_heading' => ['label' => 'Judul kualifikasi dokter', 'max' => 100],
                            'about_doctor_cta' => ['label' => 'Tombol konsultasi (gunakan {doctor})', 'max' => 150],
                            'about_beautician_eyebrow' => ['label' => 'Label seksi beautician', 'max' => 100],
                            'about_beautician_title' => ['label' => 'Judul seksi beautician', 'max' => 200],
                            'about_empty_beautician' => ['label' => 'Pesan saat belum ada beautician', 'max' => 200],
                        ] as $key => $field)
                            <div>
                                <label for="{{ $key }}" class="mb-1 block font-semibold text-text-primary">{{ $field['label'] }}</label>
                                <input
                                    id="{{ $key }}"
                                    type="text"
                                    name="{{ $key }}"
                                    value="{{ old($key, $settings[$key] ?? '') }}"
                                    maxlength="{{ $field['max'] }}"
                                    class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none"
                                />
                                @error($key)
                                    <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                        <div class="sm:col-span-2">
                            <label for="about_beautician_description" class="mb-1 block font-semibold text-text-primary">Deskripsi seksi beautician</label>
                            <textarea
                                id="about_beautician_description"
                                name="about_beautician_description"
                                rows="2"
                                maxlength="500"
                                class="w-full min-h-[80px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none"
                            >{{ old('about_beautician_description', $settings['about_beautician_description'] ?? '') }}</textarea>
                            @error('about_beautician_description')
                                <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Sub-bagian D: Fasilitas Galeri -->
                <div class="space-y-4 pt-3 border-t border-border-default">
                    <h4 class="text-xs font-bold font-semibold text-text-primary text-xs border-b border-border-default pb-2">
                        D. Fasilitas & suasana klinik
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Judul fasilitas</label>
                            <input type="text" name="about_facilities_title" value="{{ old('about_facilities_title', $settings['about_facilities_title'] ?? '') }}" required class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-text-primary">Deskripsi fasilitas</label>
                            <textarea name="about_facilities_description" rows="2" required class="w-full min-h-[80px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none">{{ old('about_facilities_description', $settings['about_facilities_description'] ?? '') }}</textarea>
                        </div>
                        <div class="sm:col-span-2 rounded-lg border border-border-default bg-surface-muted p-4">
                            <div class="mb-3 flex items-start justify-between gap-3">
                                <div>
                                    <label class="block font-semibold text-text-primary">Foto fasilitas yang ditampilkan</label>
                                    <p class="mt-0.5 text-xs text-muted">Pilih foto galeri untuk bagian fasilitas. Urutan mengikuti nomor urut galeri.</p>
                                </div>
                                <span class="shrink-0 rounded-sm bg-surface-muted border border-border-default px-2.5 py-1 text-xs font-semibold text-text-primary">Sumber: Galeri</span>
                            </div>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @forelse($aboutFacilityGalleryItems as $galleryItem)
                                    @php
                                        $galleryImage = $galleryItem->image_url;
                                        if ($galleryImage && ! str_starts_with($galleryImage, 'http://') && ! str_starts_with($galleryImage, 'https://')) {
                                            $galleryImage = asset('storage/'.ltrim($galleryImage, '/'));
                                        }
                                    @endphp
                                    <label class="group cursor-pointer overflow-hidden rounded-lg border border-border-default bg-surface-raised transition hover:border-border-default hover:shadow-none min-h-[44px]">
                                        <div class="relative aspect-[4/3] overflow-hidden bg-surface-muted">
                                            <img src="{{ $galleryImage }}" alt="{{ $galleryItem->title }}" class="h-full w-full object-cover transition duration-300 " loading="lazy" decoding="async" />
                                            <input type="checkbox" name="about_facility_gallery_ids[]" value="{{ $galleryItem->id }}" @checked($selectedFacilityGalleryIds->contains($galleryItem->id)) class="absolute left-2 top-2 h-5 w-5 rounded border-border-default text-text-primary accent-brand-primary shadow cursor-pointer" />
                                            <span class="absolute right-2 top-2 rounded-sm bg-brand-primary/90 px-2 py-0.5 text-xs font-bold text-white">#{{ $galleryItem->sort_order }}</span>
                                        </div>
                                        <div class="p-2.5">
                                            <p class="line-clamp-1 text-xs font-bold text-text-primary">{{ $galleryItem->title }}</p>
                                            <p class="mt-0.5 text-xs text-muted">{{ $galleryItem->category }}</p>
                                        </div>
                                    </label>
                                @empty
                                    <p class="col-span-full rounded-lg border border-dashed border-border p-4 text-xs text-muted text-center">Belum ada foto fasilitas yang tayang di galeri.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sub-bagian E: Lokasi & Tombol Aksi -->
                <div class="space-y-4 pt-3 border-t border-border-default">
                    <h4 class="text-xs font-bold font-semibold text-text-primary text-xs border-b border-border-default pb-2">
                        E. Lokasi & tombol aksi
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        @foreach([
                            'about_location_eyebrow' => 'Label lokasi',
                            'about_location_title' => 'Judul lokasi',
                            'about_social_label' => 'Label media sosial',
                            'about_reservation_cta' => 'Tombol reservasi',
                            'about_whatsapp_cta' => 'Tombol WhatsApp',
                        ] as $key => $label)
                            <div>
                                <label class="mb-1 block font-semibold text-text-primary">{{ $label }}</label>
                                <input type="text" name="{{ $key }}" value="{{ old($key, $settings[$key] ?? '') }}" required class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" />
                            </div>
                        @endforeach
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-text-primary">Deskripsi lokasi</label>
                            <textarea name="about_location_description" rows="2" required class="w-full min-h-[80px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none">{{ old('about_location_description', $settings['about_location_description'] ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </fieldset>

            <!-- Fieldset 3: Konten Tambahan Beranda (Komitmen & Banner CTA) -->
            <fieldset class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-5">
                <legend class="px-2 text-xs font-bold font-sans font-semibold text-text-primary text-xs">
                    Konten komitmen & banner beranda
                </legend>

                <!-- Sub-bagian A: Standar & Komitmen Beranda -->
                <div class="space-y-4 pt-1">
                    <h4 class="text-xs font-bold font-semibold text-text-primary text-xs border-b border-border-default pb-2">
                        A. Standar & komitmen pelayanan beranda
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-text-primary">Judul utama komitmen</label>
                            <input 
                                type="text" 
                                name="why_us_heading" 
                                value="{{ old('why_us_heading', $settings['why_us_heading'] ?? '') }}" 
                                placeholder="Pengalaman Klinik Berbasis Medis yang Menenangkan" 
                                class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" 
                            />
                            @error('why_us_heading')
                                <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-text-primary">Deskripsi komitmen</label>
                            <textarea 
                                name="why_us_subheading" 
                                rows="3" 
                                placeholder="Kami meyakini setiap kondisi kulit memerlukan diagnosis akurat..." 
                                class="w-full min-h-[80px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none"
                            >{{ old('why_us_subheading', $settings['why_us_subheading'] ?? '') }}</textarea>
                            @error('why_us_subheading')
                                <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Pilar 1 -->
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Judul pilar 01</label>
                            <input 
                                type="text" 
                                name="why_us_pillar_1_title" 
                                value="{{ old('why_us_pillar_1_title', $settings['why_us_pillar_1_title'] ?? '') }}" 
                                placeholder="Bahan & Serum Medis Terdaftar BPOM" 
                                class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" 
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Deskripsi pilar 01</label>
                            <input 
                                type="text" 
                                name="why_us_pillar_1_desc" 
                                value="{{ old('why_us_pillar_1_desc', $settings['why_us_pillar_1_desc'] ?? '') }}" 
                                placeholder="Seluruh sediaan obat, serum injeksi..." 
                                class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" 
                            />
                        </div>

                        <!-- Pilar 2 -->
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Judul pilar 02</label>
                            <input 
                                type="text" 
                                name="why_us_pillar_2_title" 
                                value="{{ old('why_us_pillar_2_title', $settings['why_us_pillar_2_title'] ?? '') }}" 
                                placeholder="Ruang Tindakan Steril & Tenang" 
                                class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" 
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Deskripsi pilar 02</label>
                            <input 
                                type="text" 
                                name="why_us_pillar_2_desc" 
                                value="{{ old('why_us_pillar_2_desc', $settings['why_us_pillar_2_desc'] ?? '') }}" 
                                placeholder="Setiap sesi perawatan berlangsung di ruangan berstandar medis..." 
                                class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" 
                            />
                        </div>

                        <!-- Pilar 3 -->
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Judul pilar 03</label>
                            <input 
                                type="text" 
                                name="why_us_pillar_3_title" 
                                value="{{ old('why_us_pillar_3_title', $settings['why_us_pillar_3_title'] ?? '') }}" 
                                placeholder="Konsultasi & Diagnosis Personal" 
                                class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" 
                            />
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-text-primary">Deskripsi pilar 03</label>
                            <input 
                                type="text" 
                                name="why_us_pillar_3_desc" 
                                value="{{ old('why_us_pillar_3_desc', $settings['why_us_pillar_3_desc'] ?? '') }}" 
                                placeholder="Rencana perawatan disusun langsung setelah evaluasi..." 
                                class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" 
                            />
                        </div>
                    </div>
                </div>

                <!-- Sub-bagian B: Banner CTA Penutup Beranda -->
                <div class="space-y-4 pt-3 border-t border-border-default">
                    <h4 class="text-xs font-bold font-semibold text-text-primary text-xs border-b border-border-default pb-2">
                        B. Banner reservasi & konsultasi penutup beranda
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-text-primary">Judul banner reservasi</label>
                            <input 
                                type="text" 
                                name="home_cta_heading" 
                                value="{{ old('home_cta_heading', $settings['home_cta_heading'] ?? '') }}" 
                                placeholder="Konsultasikan Kondisi Kulit Anda Bersama Tim Dokter" 
                                class="w-full min-h-[40px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none" 
                            />
                            @error('home_cta_heading')
                                <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-text-primary">Deskripsi banner reservasi</label>
                            <textarea 
                                name="home_cta_description" 
                                rows="2" 
                                placeholder="Dapatkan evaluasi medis yang akurat dan perawatan yang disesuaikan secara personal..." 
                                class="w-full min-h-[80px] px-3 py-2.5 rounded-lg border border-border-default bg-surface-raised text-text-primary text-base sm:text-xs font-medium focus:border-brand-primary focus:outline-none"
                            >{{ old('home_cta_description', $settings['home_cta_description'] ?? '') }}</textarea>
                            @error('home_cta_description')
                                <p class="mt-1 text-xs text-status-danger font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </fieldset>
        </div>

        {{-- TAB 4: PROGRAM LOYALITAS POIN --}}
        <div x-show="activeTab === 'loyalty'" class="space-y-6" x-transition>
            <!-- Alert Info Perubahan Nilai Poin (BLR) -->
            <div class="rounded-md border border-border-default bg-surface-warning p-3.5 text-xs text-status-warning shadow-none flex items-start gap-2.5">
                <x-ui.icon name="info" size="xs" class="text-status-warning shrink-0 mt-0.5" />
                <div class="leading-relaxed">
                    <strong class="font-bold">Ketentuan perubahan konfigurasi poin:</strong>
                    <p class="mt-0.5 text-status-warning">
                        Perubahan nilai konversi poin, ambang transaksi, atau persentase bonus hanya berlaku untuk transaksi dan perhitungan baru berikutnya. Saldo poin historis pasien tidak berubah secara retroaktif.
                    </p>
                </div>
            </div>

            <!-- Card Navigasi ke Modul Loyalitas Lengkap -->
            <div class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-border-default">
                    <div>
                        <h3 class="text-base font-sans font-bold text-text-primary">
                            Konfigurasi program loyalitas & tier membership
                        </h3>
                        <p class="text-xs text-muted mt-1 leading-relaxed">
                            Pengaturan komprehensif untuk ambang batas perolehan poin per perawatan, bonus pendaftaran (welcome bonus), aturan referral, serta tier membership Silver dan Gold.
                        </p>
                    </div>
                    <a 
                        href="{{ route('admin.settings.loyalty') }}" 
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-4 py-2.5 min-h-[44px] text-xs sm:text-sm font-semibold text-text-inverse transition-colors shadow-none cursor-pointer touch-manipulation"
                    >
                        <x-ui.icon name="sliders" size="xs" />
                        <span>Buka Pengaturan Poin Lengkap</span>
                        <x-ui.icon name="arrow-right" size="xs" />
                    </a>
                </div>

                <!-- Ringkasan Fitur Loyalitas Aktif -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 text-xs">
                    <div class="p-3.5 rounded-lg border border-border-default bg-surface-muted">
                        <span class="text-xs font-semibold text-muted block">Bonus pendaftaran</span>
                        <p class="text-xs font-bold text-text-primary mt-1">
                            {{ \App\Models\Setting::getWelcomeBonusPoints() }} Poin selamat datang
                        </p>
                        <span class="text-xs text-muted block mt-0.5">Diberikan saat registrasi awal</span>
                    </div>

                    <div class="p-3.5 rounded-lg border border-border-default bg-surface-muted">
                        <span class="text-xs font-semibold text-muted block">Poin transaksi</span>
                        <p class="text-xs font-bold text-text-primary mt-1">Perawatan &amp; produk skincare</p>
                        <span class="text-xs text-muted block mt-0.5">Dihitung otomatis saat kasir POS</span>
                    </div>

                    <div class="p-3.5 rounded-lg border border-border-default bg-surface-muted">
                        <span class="text-xs font-semibold text-muted block">Masa berlaku poin</span>
                        <p class="text-xs font-bold text-text-primary mt-1">
                            {{ \App\Models\Setting::getPointsExpiryMonths() }} Bulan
                        </p>
                        <span class="text-xs text-muted block mt-0.5">Notifikasi pengingat di akun member</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- STICKY BOTTOM SAVE BAR --}}
        <div class="sticky bottom-0 sm:bottom-4 z-30 bg-surface-raised/95 p-3.5 sm:p-4 rounded-t-lg sm:rounded-lg border-t sm:border border-border-default shadow-none flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-[calc(0.875rem+env(safe-area-inset-bottom))] sm:pb-4">
            <div class="flex items-center gap-2 text-xs">
                <span class="w-2 h-2 rounded-full" :class="dirty ? 'bg-status-warning animate-pulse' : 'bg-status-success'"></span>
                <span class="text-muted" x-text="dirty ? 'Terdapat perubahan yang belum disimpan' : 'Semua perubahan tersimpan aman'"></span>
            </div>

            <div class="flex items-center gap-2.5 w-full sm:w-auto">
                <button 
                    type="button" 
                    @click="resetForm()" 
                    class="flex-1 sm:flex-initial min-h-[44px] px-4 py-2.5 rounded-lg text-xs sm:text-sm font-semibold text-text-primary border border-border-default bg-surface-raised hover:bg-surface-muted transition-colors cursor-pointer touch-manipulation text-center justify-center flex items-center"
                >
                    Batalkan perubahan
                </button>
                <button 
                    type="submit" 
                    :disabled="isSubmitting"
                    class="flex-1 sm:flex-initial min-h-[44px] px-5 py-2.5 rounded-lg text-xs sm:text-sm font-semibold bg-brand-primary hover:bg-brand-primary-hover disabled:opacity-50 text-text-inverse shadow-none transition-colors flex items-center justify-center gap-2 cursor-pointer touch-manipulation text-center"
                >
                    <span x-show="isSubmitting" class="w-3.5 h-3.5 border-2 border-border-default border-t-transparent rounded-full animate-spin"></span>
                    <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan perubahan'"></span>
                </button>
            </div>
        </div>
    </form>

    {{-- OTOMATISASI LAYANAN & PENCADANGAN DATA (BACKUP DATABASE) --}}
    <div 
        x-data="{
            loading: false,
            runningTask: null,
            cronCommand: '* * * * * cd /path/ke/aplikasi-klinik && php artisan schedule:run >> /dev/null 2>&1',
            copied: false,
            outputMessage: '',
            statusType: 'success',
            backups: [],
            loadingBackups: false,
            tasks: [
                { key: 'backup', name: 'Pencadangan (Backup) database harian', description: 'Menyimpan salinan cadangan data klinik otomatis (menyimpan arsip 7 hari terakhir).', schedule: 'Setiap hari pukul 02:00 WIB', icon: 'database' },
                { key: 'birthdays', name: 'Hadiah ulang tahun member', description: 'Mengirimkan bonus poin ulang tahun otomatis kepada member yang berulang tahun hari ini.', schedule: 'Setiap hari pukul 08:00 WIB', icon: 'gift' },
                { key: 'expiring_points', name: 'Pengingat poin mendekati kedaluwarsa', description: 'Mengirimkan notifikasi pengingat kepada member yang poinnya akan berakhir dalam 30 hari.', schedule: 'Setiap hari pukul 09:00 WIB', icon: 'clock' },
                { key: 'point_expiry', name: 'Pembersihan poin kedaluwarsa otomatis', description: 'Menonaktifkan saldo poin member yang tidak bertransaksi melewati batas masa aktif.', schedule: 'Setiap hari pukul 00:15 WIB', icon: 'refresh-cw' }
            ],
            init() {
                this.fetchBackups();
            },
            copyCron() {
                navigator.clipboard.writeText(this.cronCommand);
                this.copied = true;
                setTimeout(() => this.copied = false, 2500);
            },
            async fetchBackups() {
                this.loadingBackups = true;
                try {
                    const res = await fetch('{{ route('admin.automation.index') }}', {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.success && Array.isArray(data.backups)) {
                        this.backups = data.backups;
                    }
                } catch (err) {
                    // Abaikan error pemuatan awal
                } finally {
                    this.loadingBackups = false;
                }
            },
            async runTask(key) {
                if (this.loading) return;
                this.loading = true;
                this.runningTask = key;
                this.outputMessage = '';

                try {
                    const res = await fetch('{{ route('admin.automation.run') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ task: key })
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.statusType = 'success';
                        this.outputMessage = data.message;
                        if (key === 'backup') {
                            await this.fetchBackups();
                        }
                    } else {
                        this.statusType = 'error';
                        this.outputMessage = data.message || 'Gagal menjalankan tugas otomatisasi.';
                    }
                } catch (err) {
                    this.statusType = 'error';
                    this.outputMessage = 'Terjadi kendala koneksi saat menjalankan tugas otomatisasi.';
                } finally {
                    this.loading = false;
                    this.runningTask = null;
                }
            },
            async deleteBackup(filename) {
                if (!confirm('Hapus file cadangan ' + filename + '?')) return;
                try {
                    const res = await fetch('/admin/automation/backups/' + encodeURIComponent(filename), {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        this.statusType = 'success';
                        this.outputMessage = data.message || 'File cadangan berhasil dihapus.';
                        await this.fetchBackups();
                    }
                } catch (err) {
                    this.statusType = 'error';
                    this.outputMessage = 'Gagal menghapus file cadangan.';
                }
            }
        }"
        class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-5"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-border-default">
            <div>
                <h3 class="text-base font-sans font-bold text-text-primary">
                    Otomatisasi layanan &amp; pencadangan data (Backup)
                </h3>
                <p class="text-xs text-muted mt-0.5 leading-relaxed">Jadwal pemeliharaan otomatis harian, pemberian poin ulang tahun, dan arsip salinan cadangan data klinik.</p>
            </div>
            <x-ui.badge variant="success" size="sm"><span class="w-1.5 h-1.5 rounded-full bg-status-success inline-block mr-1"></span>Jadwal otomatis aktif</x-ui.badge>
        </div>

        <!-- Status Informasi Otomatisasi Server -->
        <div class="rounded-lg bg-status-success/10 border border-status-success/20 p-3.5 text-xs text-text-primary flex items-start gap-2.5">
            <div class="w-5 h-5 rounded-full bg-status-success/20 text-status-success flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div class="space-y-0.5 leading-relaxed">
                <p class="font-semibold text-text-primary">Pemeliharaan Harian Berjalan Otomatis</p>
                <p class="text-muted text-xs">
                    Seluruh tugas di bawah ini dijalankan secara otomatis oleh sistem setiap hari sesuai jadwal. Anda <strong>tidak perlu</strong> menjalankannya secara manual setiap hari. Gunakan tombol <span class="font-medium text-text-primary">"Jalankan sekarang"</span> hanya jika ingin memproses atau membuat salinan cadangan data seketika.
                </p>
            </div>
        </div>

        <!-- Notifikasi Status Eksekusi -->
        <div 
            x-show="outputMessage" 
            x-cloak 
            class="rounded-lg p-3.5 text-xs flex items-center justify-between gap-3 border"
            :class="statusType === 'success' ? 'bg-surface-success text-status-success border-border-success' : 'bg-surface-danger text-status-danger border-border-danger'"
        >
            <div class="flex items-center gap-2 font-semibold">
                <span x-text="outputMessage"></span>
            </div>
            <button type="button" @click="outputMessage = ''" class="text-xs font-bold hover:underline cursor-pointer shrink-0">Tutup</button>
        </div>

        <!-- Tasks Table -->
        <div class="border border-border-default rounded-lg overflow-hidden text-xs">
            <table class="block md:table w-full text-left">
                <thead class="hidden md:table-header-group bg-surface-muted border-b border-border-default text-text-primary font-semibold">
                    <tr class="md:table-row">
                        <th class="py-2.5 px-3">Tugas otomatisasi</th>
                        <th class="py-2.5 px-3">Jadwal rutin</th>
                        <th class="py-2.5 px-3 hidden md:table-cell">Fungsi &amp; keterangan</th>
                        <th class="py-2.5 px-3 text-right">Tindakan manual</th>
                    </tr>
                </thead>
                <tbody class="block md:table-row-group divide-y divide-border-subtle">
                    <template x-for="task in tasks" :key="task.key">
                        <tr class="block md:table-row p-3 md:p-0 hover:bg-surface-muted/60 transition-colors">
                            <td class="block md:table-cell py-1.5 md:py-3 px-1 md:px-3 font-semibold text-text-primary">
                                <span x-text="task.name"></span>
                            </td>
                            <td class="block md:table-cell py-1 md:py-3 px-1 md:px-3 text-muted">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-surface-muted border border-border-default text-muted font-medium text-xs" x-text="task.schedule"></span>
                            </td>
                            <td class="block md:table-cell py-1 md:py-3 px-1 md:px-3 text-xs text-text-secondary leading-relaxed" x-text="task.description"></td>
                            <td class="block md:table-cell py-2 md:py-3 px-1 md:px-3 md:text-right pt-2 md:pt-3 whitespace-nowrap">
                                <button 
                                    type="button" 
                                    @click="runTask(task.key)" 
                                    :disabled="loading"
                                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 min-h-[38px] rounded-lg text-xs font-semibold bg-surface-raised border border-border-default hover:bg-surface-muted hover:border-brand-primary/40 disabled:opacity-50 text-text-primary transition-colors cursor-pointer touch-manipulation w-full md:w-auto"
                                >
                                    <span x-show="runningTask === task.key" class="w-3.5 h-3.5 border-2 border-brand-primary border-t-transparent rounded-full animate-spin"></span>
                                    <svg x-show="runningTask !== task.key" class="w-3.5 h-3.5 text-brand-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span x-text="runningTask === task.key ? 'Memproses...' : 'Jalankan sekarang'"></span>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Daftar & Unduh Arsip File Cadangan Data (Backup) -->
        <div class="pt-3 border-t border-border-default space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h4 class="text-xs sm:text-sm font-bold text-text-primary">Arsip File Cadangan Data (Backup) Tersimpan</h4>
                    <p class="text-xs text-muted mt-0.5">Unduh salinan database klinik ke komputer Anda sebagai cadangan keamanan tambahan.</p>
                </div>
                <button 
                    type="button" 
                    @click="fetchBackups()" 
                    class="text-xs font-semibold text-brand-primary hover:underline cursor-pointer inline-flex items-center gap-1"
                >
                    <span>Segarkan daftar</span>
                </button>
            </div>

            <div x-show="backups.length > 0" class="border border-border-default rounded-lg overflow-hidden text-xs">
                <table class="w-full text-left">
                    <thead class="bg-surface-muted border-b border-border-default text-text-primary font-semibold">
                        <tr>
                            <th class="py-2.5 px-3">Nama file cadangan</th>
                            <th class="py-2.5 px-3 hidden sm:table-cell">Waktu pembuatan</th>
                            <th class="py-2.5 px-3">Ukuran</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle">
                        <template x-for="item in backups" :key="item.filename">
                            <tr class="hover:bg-surface-muted/40 transition-colors">
                                <td class="py-2.5 px-3 font-mono font-semibold text-text-primary">
                                    <span x-text="item.filename"></span>
                                    <span class="block sm:hidden text-xs font-sans font-normal text-muted mt-0.5" x-text="item.created_at"></span>
                                </td>
                                <td class="py-2.5 px-3 text-muted hidden sm:table-cell" x-text="item.created_at"></td>
                                <td class="py-2.5 px-3 font-mono text-text-secondary tabular-nums" x-text="item.size"></td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <a 
                                            :href="'/admin/automation/backups/' + encodeURIComponent(item.filename) + '/download'" 
                                            class="inline-flex items-center gap-1 px-2.5 py-1 min-h-[34px] rounded-md bg-brand-primary text-white font-semibold hover:bg-brand-primary/90 transition-colors"
                                        >
                                            <span>Unduh</span>
                                        </a>
                                        <button 
                                            type="button" 
                                            @click="deleteBackup(item.filename)" 
                                            class="inline-flex items-center gap-1 px-2.5 py-1 min-h-[34px] rounded-md border border-border-default bg-surface-raised text-status-danger font-semibold hover:bg-surface-danger transition-colors cursor-pointer"
                                        >
                                            <span>Hapus</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div x-show="!loadingBackups && backups.length === 0" class="rounded-lg border border-dashed border-border-default p-4 text-center text-xs text-muted">
                Belum ada file cadangan tersimpan. Klik tombol <strong>"Jalankan sekarang"</strong> pada baris <em>Pencadangan (Backup) database harian</em> di atas untuk membuat salinan cadangan pertama.
            </div>
        </div>

        <!-- Panduan Teknis Server Terlipat (Khusus Tim IT / Hosting) -->
        <details class="rounded-lg border border-border-default bg-surface-muted/50 p-3.5 text-xs">
            <summary class="font-semibold text-text-secondary cursor-pointer select-none hover:text-text-primary">
                Informasi Teknis Konfigurasi Server (Khusus Tim IT / Administrator Hosting)
            </summary>
            <div class="mt-3 pt-3 border-t border-border-default space-y-2 text-text-secondary">
                <div class="flex items-center justify-between gap-2">
                    <span>Format jadwal otomatisasi pada panel hosting:</span>
                    <button 
                        type="button" 
                        @click="copyCron()" 
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-raised border border-border-default text-text-primary font-semibold hover:bg-surface-muted transition-colors cursor-pointer"
                    >
                        <span x-text="copied ? 'Tersalin!' : 'Salin contoh perintah'"></span>
                    </button>
                </div>
                <div class="font-mono bg-surface-raised p-2.5 rounded-md border border-border-default text-xs text-text-primary overflow-x-auto select-all" x-text="cronCommand"></div>
            </div>
        </details>
    </div>
</div>
@endsection
