<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\GalleryItem;
use App\Models\Setting;
use App\Support\WhatsAppHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettingController extends Controller
{
    /**
     * Get default settings list.
     *
     * @return array<string, string>
     */
    public static function defaultSettings(): array
    {
        return [
            'clinic_name' => "D'AEsthetic Clinic",
            'clinic_tagline' => 'by dr. Eny',
            'clinic_short_description' => 'Klinik kecantikan medis modern yang mengutamakan keamanan, kualitas perawatan terbaik, dan hasil alami.',
            'operating_days' => 'Senin - Minggu',
            'doctor_in_charge' => 'dr. Ummi Hani',
            'clinic_address' => 'Ruko Orchard Park, Blok I-9, Batam Centre, Batam',
            'clinic_phone' => '082322999336',
            'clinic_email' => 'daestheticclinicbydreny@gmail.com',
            'clinic_whatsapp' => '082322999336',
            'opening_hour' => '10:00',
            'closing_hour' => '18:00',
            'booking_interval' => '30',
            'instagram_url' => 'https://www.instagram.com/daesthetic_clinic/',
            'tiktok_url' => 'https://www.tiktok.com/@d_aestheticlinicbydr.eny',
            'facebook_url' => 'https://www.facebook.com/daestheticclinic.bydreny',
            'google_maps_url' => 'https://maps.app.goo.gl/q3Rxjm81jG8VFK1U6',
            'google_maps_embed_url' => 'https://maps.google.com/maps?q=1.1154108,104.0645474+(D%E2%80%99AEsthetic+Clinic+by+dr.Eny)&t=&z=17&ie=UTF8&iwloc=B&output=embed',
            'clinic_logo' => "images/logo/Logo D'AEsthetic Clinic - Icon Only.png",
            'clinic_favicon' => 'images/logo/Icon Thumbnail.png',
            'seo_meta_title' => "D'AEsthetic Clinic by dr. Eny — Clean & Modern Aesthetic Clinic",
            'seo_meta_description' => "Website Resmi D'AEsthetic Clinic by dr. Eny. Perawatan estetika medis modern, terpercaya, dan elegan.",
            'receipt_footer_note' => 'Terima kasih atas kepercayaan Anda merawat kesehatan & kecantikan kulit bersama kami.',
            'about_pillar_1_title' => 'Diagnosis & Konsultasi Mendalam',
            'about_pillar_1_desc' => 'Evaluasi menyeluruh kondisi kulit sebelum menentukan rencana perawatan medis.',
            'about_pillar_2_title' => 'Protokol Sterilisasi Klinis',
            'about_pillar_2_desc' => 'Seluruh instrumen medis disterilkan secara ketat untuk menjamin keamanan tindakan.',
            'why_us_heading' => 'Pengalaman Klinik Berbasis Medis yang Menenangkan',
            'why_us_subheading' => 'Kami meyakini setiap kondisi kulit memerlukan diagnosis akurat, bukan formula seragam. Setiap tindakan ditangani dengan integritas klinis, peralatan steril, dan ruang perawatan yang privat.',
            'why_us_pillar_1_title' => 'Bahan & Serum Medis Terdaftar BPOM',
            'why_us_pillar_1_desc' => 'Seluruh sediaan obat, serum injeksi, dan skincare yang digunakan terdaftar resmi di BPOM, higienis, dan teruji klinis untuk keamanan jangka panjang.',
            'why_us_pillar_2_title' => 'Ruang Tindakan Steril & Tenang',
            'why_us_pillar_2_desc' => 'Setiap sesi perawatan berlangsung di ruangan berstandar medis yang tenang dan bersih, memberikan kenyamanan dan privasi penuh selama tindakan.',
            'why_us_pillar_3_title' => 'Konsultasi & Diagnosis Personal',
            'why_us_pillar_3_desc' => 'Rencana perawatan disusun langsung setelah evaluasi mendalam oleh dokter, memastikan tindakan tepat sasaran tanpa tindakan berlebih yang tidak diperlukan.',
            'home_cta_heading' => 'Konsultasikan Kondisi Kulit Anda Bersama Tim Dokter',
            'home_cta_description' => 'Dapatkan evaluasi medis yang akurat dan perawatan yang disesuaikan secara personal di ruang klinik yang tenang dan privat.',
            'about_badge' => 'Klinik Kecantikan Medis Berizin Resmi',
            'about_title' => "Mengenal D'AEsthetic Clinic",
            'about_description' => 'Klinik kecantikan medis modern yang memadukan keahlian dermatologi terpercaya, teknologi higienis tersertifikasi, dan pelayanan yang hangat serta menenangkan.',
            'about_doctor_eyebrow' => 'Dokter Penanggung Jawab & Founder',
            'about_doctor_heading' => 'Perawatan Medis Berlandaskan Sains & Integritas',
            'about_credentials_heading' => 'Kualifikasi & Sertifikasi:',
            'about_doctor_cta' => 'Jadwalkan Konsultasi dengan {doctor}',
            'about_beautician_eyebrow' => 'Tim Beautician',
            'about_beautician_title' => 'Ditemani oleh Beautician Profesional',
            'about_beautician_description' => 'Setiap sesi didukung oleh beautician terlatih yang mengutamakan kenyamanan, kebersihan, dan arahan perawatan dari tim medis kami.',
            'about_empty_beautician' => 'Profil beautician akan segera hadir.',
            'about_vision_title' => 'Visi Kami',
            'about_vision' => 'Menjadi klinik estetika medis terpercaya dengan hasil perawatan yang aman dan terukur.',
            'about_mission_title' => 'Misi Pelayanan',
            'about_mission' => "Memberikan konsultasi dan perawatan sesuai kebutuhan klinis setiap pasien.\nMengutamakan keamanan, transparansi, dan pendampingan berkelanjutan.",
            'about_facilities_title' => 'Fasilitas & Suasana Klinik',
            'about_facilities_description' => 'Didesain dengan standar medis ketat dan estetika yang menenangkan kenyamanan pasien.',
            'about_location_eyebrow' => 'Kunjungi Klinik Kami',
            'about_location_title' => 'Ruko Orchard Park, Batam Centre',
            'about_location_description' => 'Lokasi yang nyaman dan strategis dengan area parkir luas. Kami menyambutmu setiap hari Senin hingga Minggu.',
            'about_social_label' => 'Kanal Informasi Resmi',
            'about_reservation_cta' => 'Reservasi Sekarang',
            'about_whatsapp_cta' => 'Tanya via WhatsApp',
            'about_facility_gallery_ids' => '[]',
        ];
    }

    /**
     * Display clinic settings page.
     */
    public function index(): View
    {
        $defaults = self::defaultSettings();
        $stored = Setting::pluck('value', 'key')->toArray();
        $settings = array_merge($defaults, $stored);
        if (! array_key_exists('about_mission', $stored)) {
            $legacyMissionOne = $stored['about_mission_1'] ?? '';
            if ($legacyMissionOne === 'Memberikan konsultasi dan tindakan sesuai kebutuhan klinis pasien.') {
                $legacyMissionOne = 'Memberikan konsultasi dan perawatan sesuai kebutuhan klinis setiap pasien.';
            }

            $settings['about_mission'] = implode("\n", array_filter([
                $legacyMissionOne ?: $defaults['about_mission'],
                $stored['about_mission_2'] ?? '',
            ]));
        }
        $aboutFacilityGalleryItems = GalleryItem::query()
            ->published()
            ->whereIn('category', ['Fasilitas Klinik', 'Ruang Tindakan', 'Clinic Atmosphere'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $selectedFacilityGalleryIds = collect(json_decode((string) ($settings['about_facility_gallery_ids'] ?? '[]'), true))
            ->filter(fn (mixed $id): bool => is_numeric($id))
            ->map(fn (mixed $id): int => (int) $id)
            ->values();

        return view('pages.admin.settings.index', compact('settings', 'aboutFacilityGalleryItems', 'selectedFacilityGalleryIds'));
    }

    /**
     * Update clinic operational settings.
     */
    public function update(Request $request): RedirectResponse
    {
        if ($request->has('about_facility_gallery_ids') && is_string($request->input('about_facility_gallery_ids'))) {
            $decoded = json_decode((string) $request->input('about_facility_gallery_ids'), true);
            if (is_array($decoded)) {
                $request->merge(['about_facility_gallery_ids' => $decoded]);
            }
        }

        $validated = $request->validate([
            'clinic_name' => ['required', 'string', 'max:255'],
            'clinic_tagline' => ['nullable', 'string', 'max:150'],
            'clinic_short_description' => ['nullable', 'string', 'max:300'],
            'operating_days' => ['nullable', 'string', 'max:100'],
            'doctor_in_charge' => ['required', 'string', 'max:255'],
            'clinic_address' => ['required', 'string', 'max:500'],
            'clinic_phone' => ['nullable', 'string', 'max:30'],
            'clinic_email' => ['nullable', 'email', 'max:100'],
            'clinic_whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9\+\-\s\(\)]+$/'],
            'opening_hour' => ['required', 'date_format:H:i'],
            'closing_hour' => ['required', 'date_format:H:i', 'after:opening_hour'],
            'booking_interval' => ['required', 'in:15,30,45,60'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:255'],
            'tiktok_url' => ['nullable', 'url:http,https', 'max:255'],
            'facebook_url' => ['nullable', 'url:http,https', 'max:255'],
            'google_maps_url' => ['nullable', 'url:http,https', 'max:500'],
            'google_maps_embed_url' => ['nullable', 'url:http,https', 'max:1000'],
            'clinic_logo' => $request->hasFile('clinic_logo')
                ? ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048']
                : ['nullable', 'string', 'max:500'],
            'clinic_favicon' => $request->hasFile('clinic_favicon')
                ? ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024']
                : ['nullable', 'string', 'max:500'],
            'seo_meta_title' => ['nullable', 'string', 'max:150'],
            'seo_meta_description' => ['nullable', 'string', 'max:300'],
            'receipt_footer_note' => ['nullable', 'string', 'max:255'],
            'about_pillar_1_title' => ['nullable', 'string', 'max:100'],
            'about_pillar_1_desc' => ['nullable', 'string', 'max:255'],
            'about_pillar_2_title' => ['nullable', 'string', 'max:100'],
            'about_pillar_2_desc' => ['nullable', 'string', 'max:255'],
            'why_us_heading' => ['nullable', 'string', 'max:255'],
            'why_us_subheading' => ['nullable', 'string', 'max:1000'],
            'why_us_pillar_1_title' => ['nullable', 'string', 'max:150'],
            'why_us_pillar_1_desc' => ['nullable', 'string', 'max:500'],
            'why_us_pillar_2_title' => ['nullable', 'string', 'max:150'],
            'why_us_pillar_2_desc' => ['nullable', 'string', 'max:500'],
            'why_us_pillar_3_title' => ['nullable', 'string', 'max:150'],
            'why_us_pillar_3_desc' => ['nullable', 'string', 'max:500'],
            'home_cta_heading' => ['nullable', 'string', 'max:255'],
            'home_cta_description' => ['nullable', 'string', 'max:1000'],
            'about_badge' => ['required', 'string', 'max:150'],
            'about_title' => ['required', 'string', 'max:150'],
            'about_description' => ['required', 'string', 'max:500'],
            'about_doctor_eyebrow' => ['nullable', 'string', 'max:150'],
            'about_doctor_heading' => ['nullable', 'string', 'max:200'],
            'about_credentials_heading' => ['nullable', 'string', 'max:100'],
            'about_doctor_cta' => ['nullable', 'string', 'max:150'],
            'about_beautician_eyebrow' => ['nullable', 'string', 'max:100'],
            'about_beautician_title' => ['nullable', 'string', 'max:200'],
            'about_beautician_description' => ['nullable', 'string', 'max:500'],
            'about_empty_beautician' => ['nullable', 'string', 'max:200'],
            'about_vision_title' => ['required', 'string', 'max:100'],
            'about_vision' => ['required', 'string', 'max:500'],
            'about_mission_title' => ['required', 'string', 'max:100'],
            'about_mission' => ['required', 'string', 'max:1000'],
            'about_facilities_title' => ['required', 'string', 'max:150'],
            'about_facilities_description' => ['required', 'string', 'max:500'],
            'about_location_eyebrow' => ['required', 'string', 'max:100'],
            'about_location_title' => ['required', 'string', 'max:200'],
            'about_location_description' => ['required', 'string', 'max:500'],
            'about_social_label' => ['required', 'string', 'max:100'],
            'about_reservation_cta' => ['required', 'string', 'max:100'],
            'about_whatsapp_cta' => ['required', 'string', 'max:100'],
            'about_facility_gallery_ids' => ['nullable', 'array'],
            'about_facility_gallery_ids.*' => ['nullable', 'integer'],
        ]);

        if ($request->hasFile('clinic_logo')) {
            $path = $request->file('clinic_logo')->store('logo', 'public');
            $validated['clinic_logo'] = 'storage/'.$path;
        } else {
            unset($validated['clinic_logo']);
        }

        if ($request->hasFile('clinic_favicon')) {
            $path = $request->file('clinic_favicon')->store('logo', 'public');
            $validated['clinic_favicon'] = 'storage/'.$path;
        } else {
            unset($validated['clinic_favicon']);
        }

        $optionalAboutSectionKeys = [
            'about_doctor_eyebrow',
            'about_doctor_heading',
            'about_credentials_heading',
            'about_doctor_cta',
            'about_beautician_eyebrow',
            'about_beautician_title',
            'about_beautician_description',
            'about_empty_beautician',
        ];
        foreach ($optionalAboutSectionKeys as $optionalKey) {
            if (! $request->filled($optionalKey)) {
                unset($validated[$optionalKey]);
            }
        }

        $facilityIds = collect($validated['about_facility_gallery_ids'] ?? [])
            ->filter(fn (mixed $id): bool => is_numeric($id))
            ->map(fn (mixed $id): int => (int) $id)
            ->intersect(GalleryItem::query()->pluck('id'))
            ->values()
            ->all();
        $validated['about_facility_gallery_ids'] = json_encode($facilityIds, JSON_THROW_ON_ERROR);

        if (array_key_exists('clinic_whatsapp', $validated)) {
            $validated['clinic_phone'] = (string) ($validated['clinic_whatsapp'] ?? '');
        }

        $oldValues = Setting::whereIn('key', array_keys($validated))->pluck('value', 'key')->all();

        foreach ($validated as $key => $value) {
            $group = 'operational';
            if (str_starts_with($key, 'about_')) {
                $group = 'about';
            } elseif (str_starts_with($key, 'why_us_') || str_starts_with($key, 'home_cta_')) {
                $group = 'homepage';
            }

            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value, 'group' => $group]
            );
        }

        AuditLog::record(
            action: 'UPDATE_SYSTEM_SETTINGS',
            module: 'Settings',
            recordId: 'operational',
            oldValues: $oldValues,
            newValues: $validated,
            description: 'Owner '.auth()->user()?->name.' memperbarui konfigurasi sistem & operasional klinik.'
        );

        return redirect()->route('admin.settings')->with('success', 'Konfigurasi parameter operasional klinik berhasil disimpan!');
    }

    /**
     * Display WhatsApp template customization page.
     */
    public function whatsapp(): View
    {
        abort_unless(auth()->user()?->isOwner(), 403, 'Akses terbatas hanya untuk Owner klinik.');

        $definitions = WhatsAppHelper::templateDefinitions();
        $defaults = WhatsAppHelper::defaultTemplates();
        $stored = Setting::where('group', 'whatsapp')->pluck('value', 'key')->toArray();
        $templates = [];

        foreach ($defaults as $key => $defaultVal) {
            $templates[$key] = array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== ''
                ? $stored[$key]
                : $defaultVal;
        }

        $clinicWhatsapp = (string) Setting::get('clinic_whatsapp', WhatsAppHelper::CLINIC_WHATSAPP);

        return view('pages.admin.settings.whatsapp', compact('templates', 'definitions', 'defaults', 'clinicWhatsapp'));
    }

    /**
     * Update WhatsApp customized templates.
     */
    public function updateWhatsapp(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->isOwner(), 403, 'Akses terbatas hanya untuk Owner klinik.');

        $defaults = WhatsAppHelper::defaultTemplates();
        $rules = [];

        foreach (array_keys($defaults) as $key) {
            $rules[$key] = ['required', 'string', 'max:2500'];
        }

        $validated = $request->validate($rules);

        $keysToTrack = array_keys($defaults);
        $oldValues = Setting::whereIn('key', $keysToTrack)
            ->pluck('value', 'key')
            ->toArray();

        foreach (array_keys($defaults) as $key) {
            if (isset($validated[$key])) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => (string) $validated[$key], 'group' => 'whatsapp']
                );
            }
        }

        AuditLog::record(
            action: 'UPDATE_WHATSAPP_TEMPLATES',
            module: 'Settings',
            recordId: 'whatsapp',
            oldValues: $oldValues,
            newValues: $validated,
            description: 'Owner '.auth()->user()?->name.' memperbarui template auto-text WhatsApp kustom.'
        );

        return redirect()->route('admin.settings.whatsapp')->with('success', 'Template pesan WhatsApp kustom berhasil diperbarui dan aktif!');
    }

    /**
     * Reset a specific template or all templates to factory defaults.
     */
    public function resetWhatsapp(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()?->isOwner(), 403, 'Akses terbatas hanya untuk Owner klinik.');

        $templateKey = (string) $request->input('template_key');
        $defaults = WhatsAppHelper::defaultTemplates();
        $definitions = WhatsAppHelper::templateDefinitions();

        if ($templateKey === 'all') {
            foreach ($defaults as $key => $defaultVal) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $defaultVal, 'group' => 'whatsapp']
                );
            }

            AuditLog::record(
                action: 'RESET_ALL_WHATSAPP_TEMPLATES',
                module: 'Settings',
                recordId: 'whatsapp',
                description: 'Owner '.auth()->user()?->name.' mereset seluruh template WhatsApp ke format standar bawaan.'
            );

            return redirect()->route('admin.settings.whatsapp')->with('success', 'Seluruh template WhatsApp berhasil dikembalikan ke format standar bawaan!');
        }

        if (array_key_exists($templateKey, $defaults)) {
            Setting::updateOrCreate(
                ['key' => $templateKey],
                ['value' => $defaults[$templateKey], 'group' => 'whatsapp']
            );

            $title = $definitions[$templateKey]['title'] ?? $templateKey;

            AuditLog::record(
                action: 'RESET_WHATSAPP_TEMPLATE',
                module: 'Settings',
                recordId: $templateKey,
                description: 'Owner '.auth()->user()?->name." mereset template WhatsApp '{$title}' ke format standar."
            );

            return redirect()->route('admin.settings.whatsapp')->with('success', "Template '{$title}' berhasil dikembalikan ke format standar bawaan!");
        }

        return redirect()->route('admin.settings.whatsapp')->with('error', 'Template tidak valid untuk direset.');
    }
}
