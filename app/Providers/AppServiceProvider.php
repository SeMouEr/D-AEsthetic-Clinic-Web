<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\Treatment;
use App\Support\AdminNotificationSync;
use App\Support\AdminPageData;
use App\Support\CustomerPageData;
use App\Support\WhatsAppHelper;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        if (! class_exists('App\Helpers\WhatsAppHelper', false)) {
            class_alias(WhatsAppHelper::class, 'App\Helpers\WhatsAppHelper');
        }

        // Blade Directives untuk standardisasi dokumen PDF dan tampilan laporan
        Blade::directive('rupiah', fn ($expression) => "<?php echo \App\Support\PdfFormatter::rupiah($expression); ?>");
        Blade::directive('persen', fn ($expression) => "<?php echo \App\Support\PdfFormatter::persen($expression); ?>");
        Blade::directive('tanggal', fn ($expression) => "<?php echo \App\Support\PdfFormatter::tanggal($expression); ?>");
        Blade::directive('angka', fn ($expression) => "<?php echo \App\Support\PdfFormatter::angka($expression); ?>");

        View::composer('*', function ($view): void {
            static $sharedClinicData = null;

            if ($sharedClinicData === null) {
                $rawClinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic");
                $rawTagline = (string) Setting::get('clinic_tagline', 'by dr. Eny');

                $cleanBrandName = $rawClinicName;
                $cleanTagline = $rawTagline;

                // Normalisasi cerdas agar 'by dr. Eny' selalu konsisten di baris kedua dan tidak terduplikasi
                if (preg_match('/^(.*?)\s+(by\s+dr\.\s*eny)$/i', $rawClinicName, $matches)) {
                    $cleanBrandName = trim($matches[1]);
                    if (empty($cleanTagline) || strcasecmp($cleanTagline, 'Clinic by dr. Eny') === 0 || strcasecmp($cleanTagline, 'by dr. Eny') === 0) {
                        $cleanTagline = 'by dr. Eny';
                    }
                } elseif (strcasecmp($cleanTagline, 'Clinic by dr. Eny') === 0) {
                    $cleanTagline = 'by dr. Eny';
                }

                $fullName = $cleanBrandName.(! empty($cleanTagline) ? ' '.$cleanTagline : '');
                config(['app.name' => $cleanBrandName]);

                $logoPath = ltrim((string) Setting::get('clinic_logo', "images/logo/Logo D'AEsthetic Clinic - Icon Only.png"), '/');
                $logoUrl = str_starts_with($logoPath, 'http://') || str_starts_with($logoPath, 'https://')
                    ? $logoPath
                    : asset($logoPath);

                $faviconPath = ltrim((string) Setting::get('clinic_favicon', 'images/logo/Icon Thumbnail.png'), '/');
                $faviconUrl = str_starts_with($faviconPath, 'http://') || str_starts_with($faviconPath, 'https://')
                    ? $faviconPath
                    : asset($faviconPath);

                $socialLinks = [
                    'instagram' => (string) Setting::get('instagram_url'),
                    'tiktok' => (string) Setting::get('tiktok_url'),
                    'facebook' => (string) Setting::get('facebook_url'),
                    'youtube' => (string) Setting::get('youtube_url'),
                    'google_maps' => (string) Setting::get('google_maps_url'),
                    'maps_url' => (string) Setting::get('google_maps_url'),
                    'google_maps_embed' => (string) Setting::get('google_maps_embed_url'),
                ];

                $clinicContact = [
                    'name' => $cleanBrandName,
                    'brand_name' => $cleanBrandName,
                    'tagline' => $cleanTagline,
                    'brand_tagline' => $cleanTagline,
                    'full_name' => $fullName,
                    'short_description' => (string) Setting::get('clinic_short_description', 'Klinik kecantikan medis modern yang mengutamakan keamanan, kualitas perawatan terbaik, dan hasil alami.'),
                    'operating_days' => (string) Setting::get('operating_days', 'Senin - Minggu'),
                    'owner' => (string) Setting::get('doctor_in_charge', 'dr. Ummi Hani'),
                    'address' => (string) Setting::get('clinic_address', 'Ruko Orchard Park, Blok I-9, Batam Centre, Batam'),
                    'phone' => (string) Setting::get('clinic_phone', '082322999336'),
                    'whatsapp' => WhatsAppHelper::clinicWhatsApp(),
                    'email' => (string) Setting::get('clinic_email', 'daestheticclinicbydreny@gmail.com'),
                    'opening' => (string) Setting::get('opening_hour', '10:00'),
                    'closing' => (string) Setting::get('closing_hour', '18:00'),
                    'google_maps_url' => $socialLinks['google_maps'],
                    'google_maps_embed' => $socialLinks['google_maps_embed'],
                    'logo_url' => $logoUrl,
                    'favicon_url' => $faviconUrl,
                    'seo_meta_title' => (string) Setting::get('seo_meta_title', "D'AEsthetic Clinic by dr. Eny — Clean & Modern Aesthetic Clinic"),
                    'seo_meta_description' => (string) Setting::get('seo_meta_description', "Website Resmi D'AEsthetic Clinic by dr. Eny. Perawatan estetika medis modern, terpercaya, dan elegan."),
                    'receipt_footer' => (string) Setting::get('receipt_footer_note', 'Terima kasih atas kepercayaan Anda merawat kesehatan & kecantikan kulit bersama kami.'),
                    'social_links' => $socialLinks,
                ];

                $sharedClinicData = [
                    'clinicContact' => $clinicContact,
                    'clinicLinks' => $socialLinks,
                ];
            }

            $view->with('clinicContact', $sharedClinicData['clinicContact']);
            $view->with('clinicLinks', $sharedClinicData['clinicLinks']);
        });

        View::composer(['components.public.footer', 'components.public.location-section', 'pages.about.index'], function ($view): void {
            $view->with([
                'operatingHours' => Setting::getOperatingHours(),
                'featuredTreatments' => Treatment::query()
                    ->active()
                    ->featured()
                    ->take(8)
                    ->get(),
            ]);
        });

        View::composer(['components.admin.sidebar', 'components.admin.topbar'], function ($view): void {
            $user = auth()->user();
            $newAdminNotifications = collect();

            if ($user?->isAdmin() || $user?->isOwner()) {
                $sync = app(AdminNotificationSync::class);
                $sync->sync();
                $newAdminNotifications = $sync->forUser($user, true, 5);
            }

            $view->with([
                'newAdminNotifications' => $newAdminNotifications,
                'pendingAdminBookings' => Booking::pending()->count(),
            ]);
        });

        View::composer('pages.customer.*', function ($view) {
            $existing = $view->getData();
            foreach (app(CustomerPageData::class)->all() as $key => $value) {
                if (! array_key_exists($key, $existing)) {
                    $view->with($key, $value);
                }
            }
        });

        View::composer('pages.admin.*', function ($view) {
            $existing = $view->getData();
            foreach (app(AdminPageData::class)->all() as $key => $value) {
                if (! array_key_exists($key, $existing)) {
                    $view->with($key, $value);
                }
            }
        });
    }

    /**
     * Configure isolated named rate limiters for public and authentication endpoints.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('public-faq-question', function (Request $request): Limit {
            return Limit::perMinute(5)->by('faq-questions|'.$request->ip());
        });

        RateLimiter::for('public-testimonial-search', function (Request $request): Limit {
            return Limit::perMinute(30)->by('testimonial-search|'.$request->ip());
        });

        RateLimiter::for('public-testimonial', function (Request $request): Limit {
            return Limit::perMinute(5)->by('testimonials|'.$request->ip());
        });

        RateLimiter::for('auth-login', function (Request $request): Limit {
            $identifier = strtolower(trim((string) $request->input('identifier', '')));

            return Limit::perMinute(10)->by('login|'.$identifier.'|'.$request->ip());
        });

        RateLimiter::for('auth-register', function (Request $request): Limit {
            return Limit::perMinute(6)->by('register|'.$request->ip());
        });

        RateLimiter::for('auth-forgot-password', function (Request $request): Limit {
            return Limit::perMinute(5)->by('forgot-password|'.$request->ip());
        });

        RateLimiter::for('auth-reset-password', function (Request $request): Limit {
            return Limit::perMinute(5)->by('reset-password|'.$request->ip());
        });

        RateLimiter::for('public-booking', function (Request $request): Limit {
            return Limit::perMinute(10)->by('booking|'.$request->ip());
        });
    }
}
