<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Faq;
use App\Models\HeroSlide;
use App\Models\MembershipTier;
use App\Models\Product;
use App\Models\Reward;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\Treatment;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\Kpi\KpiSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with complete master data.
     * Starts with a clean transactional state: 0 bookings, 0 customers,
     * 0 customer vouchers, 0 orders, and 0 point transactions, ready for seamless UAT.
     */
    public function run(): void
    {
        // -------------------------------------------------------------
        // 1. Membership Tiers
        // -------------------------------------------------------------
        $tierBronze = MembershipTier::updateOrCreate(['name' => 'Bronze'], [
            'name' => 'Bronze',
            'badge_color' => 'amber',
            'min_lifetime_points' => 0,
            'discount_percentage' => 0.00,
            'perks' => ['Welcome bonus 10 poin', 'Akses katalog voucher diskon dasar'],
            'description' => 'Tier awal untuk setiap anggota baru D\'AEsthetic Clinic.',
        ]);

        $tierSilver = MembershipTier::updateOrCreate(['name' => 'Silver'], [
            'name' => 'Silver',
            'badge_color' => 'slate',
            'min_lifetime_points' => 1000,
            'discount_percentage' => 5.00,
            'perks' => ['Diskon 5% untuk semua produk skincare', 'Prioritas reservasi di akhir pekan', 'Bonus ulang tahun 200 poin'],
            'description' => 'Tier menengah dengan keuntungan potongan diskon belanja produk.',
        ]);

        $tierGold = MembershipTier::updateOrCreate(['name' => 'Gold'], [
            'name' => 'Gold',
            'badge_color' => 'amber',
            'min_lifetime_points' => 3000,
            'discount_percentage' => 10.00,
            'perks' => ['Diskon 10% untuk produk & treatment', 'Akses gratis Ruang Treatment VIP', 'Personal Beauty Consultant', 'Bonus ulang tahun 500 poin'],
            'description' => 'Tier tertinggi VIP dengan perlakuan eksklusif & konsultasi dokter prioritas.',
        ]);

        // -------------------------------------------------------------
        // 2. Essential Administrative Accounts
        // -------------------------------------------------------------
        // Owner Account
        User::updateOrCreate(['email' => 'owner@example.com'], [
            'name' => 'dr. Ummi Hani',
            'email' => 'owner@example.com',
            'phone' => '082322999336',
            'role' => 'owner',
            'status' => 'active',
            'must_change_password' => false,
            'password' => Hash::make('password'),
        ]);

        // Admin Account (Frontdesk / Cashier)
        User::updateOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Admin Cynthia',
            'email' => 'admin@example.com',
            'phone' => '081299887766',
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => false,
            'password' => Hash::make('password'),
        ]);

        // -------------------------------------------------------------
        // 3. Baseline System Settings
        // -------------------------------------------------------------
        $settings = [
            'clinic_name' => "D'AEsthetic Clinic",
            'clinic_tagline' => 'by dr. Eny',
            'doctor_in_charge' => 'dr. Ummi Hani',
            'clinic_address' => 'Ruko Orchard Park, Blok I-9, Batam Centre, Batam',
            'clinic_phone' => '0823229993366',
            'clinic_email' => 'daestheticclinicbydreny@gmail.com',
            'clinic_whatsapp' => '0823229993366',
            'opening_hour' => '10:00',
            'open_time' => '10:00',
            'closing_hour' => '18:00',
            'close_time' => '18:00',
            'booking_interval' => '30',
            'referral_points' => '200',
            'referral_reward_points' => '200',
            'points_per_ten_thousand' => '1',
            'annual_point_reset' => '31 December',
            'instagram_url' => 'https://www.instagram.com/daesthetic_clinic/',
            'google_maps_url' => 'https://maps.app.goo.gl/q3Rxjm81jG8VFK1U6',
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], [
                'value' => $value,
                'group' => 'general',
            ]);
        }

        // -------------------------------------------------------------
        // 4. Hero Slides Banner (Public Homepage)
        // -------------------------------------------------------------
        $heroSlides = [
            [
                'badge' => 'Modern Medical Aesthetics • Batam Centre',
                'title' => 'Healthy Skin,',
                'subtitle' => 'Confident You.',
                'description' => 'Perawatan kulit medis terukur yang dirancang khusus sesuai kondisi kulit Anda, mengombinasikan keahlian dokter profesional, teknologi higienis, dan pengalaman klinik yang tenang.',
                'image_path' => 'https://images.unsplash.com/photo-1629904853893-c2c8981a1dc5?w=1920&q=80',
                'cta_text' => 'Reservasi Jadwal',
                'cta_link' => '/booking',
                'secondary_cta_text' => 'Lihat Layanan',
                'secondary_cta_link' => '/treatments',
                'promo_badge' => 'Slot 10:00 - 18:00 WIB Tersedia',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'badge' => 'Peralatan Medis Presisi Tinggi',
                'title' => 'Flawless Radiance,',
                'subtitle' => 'Timeless Beauty.',
                'description' => 'Peremajaan kulit intensif dengan teknologi laser mutakhir untuk meratakan pigmentasi, mengecilkan pori-pori, dan memberikan kilau alami sehat tanpa masa pemulihan panjang.',
                'image_path' => 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=1920&q=80',
                'cta_text' => 'Konsultasi Sekarang',
                'cta_link' => '/booking',
                'secondary_cta_text' => 'Hubungi WhatsApp',
                'secondary_cta_link' => 'https://wa.me/62823229993366',
                'promo_badge' => 'Reward Loyalitas s/d 10% Diskon',
                'sort_order' => 2,
                'is_active' => true,
            ],
        ];

        foreach ($heroSlides as $slideData) {
            HeroSlide::updateOrCreate(
                ['title' => $slideData['title'], 'subtitle' => $slideData['subtitle']],
                $slideData
            );
        }

        // -------------------------------------------------------------
        // 5. Categories (Treatment, Product)
        // -------------------------------------------------------------
        $catFacial = Category::updateOrCreate(['slug' => 'facial-treatment'], [
            'name' => 'Facial Treatment',
            'slug' => 'facial-treatment',
            'type' => 'treatment',
            'description' => 'Perawatan pembersihan komedo mendalam, eksfoliasi ringan, dan hidrasi nutrisi epidermis wajah.',
        ]);

        $catLaser = Category::updateOrCreate(['slug' => 'laser-light-therapy'], [
            'name' => 'Laser & Light Therapy',
            'slug' => 'laser-light-therapy',
            'type' => 'treatment',
            'description' => 'Tindakan medis berbasis cahaya dan laser presisi untuk hiperpigmentasi dan rejuvinasi kolagen.',
        ]);

        $catPeel = Category::updateOrCreate(['slug' => 'medical-peeling'], [
            'name' => 'Medical Peeling',
            'slug' => 'medical-peeling',
            'type' => 'treatment',
            'description' => 'Eksfoliasi kimiawi medis terukur untuk meredakan jerawat aktif dan memperbarui sel kulit.',
        ]);

        $catSerum = Category::updateOrCreate(['slug' => 'serum-essence'], [
            'name' => 'Serum & Essence',
            'slug' => 'serum-essence',
            'type' => 'product',
            'description' => 'Konsentrat aktif dermatologis untuk mencerahkan dan memperbaiki tekstur kulit.',
        ]);

        $catSunscreen = Category::updateOrCreate(['slug' => 'sunscreen-protection'], [
            'name' => 'Sunscreen & Protection',
            'slug' => 'sunscreen-protection',
            'type' => 'product',
            'description' => 'Perlindungan spektrum luas terhadap bahaya sinar UVA, UVB, dan blue light.',
        ]);

        // -------------------------------------------------------------
        // 6. Medical Treatments
        // -------------------------------------------------------------
        $treatment1 = Treatment::updateOrCreate(['slug' => 'hydra-facial-deluxe'], [
            'category_id' => $catFacial->id,
            'type' => 'treatment',
            'name' => 'Hydra Facial Deluxe',
            'slug' => 'hydra-facial-deluxe',
            'normal_price' => 500000.00,
            'promo_price' => 399000.00,
            'promo_start' => Carbon::today(),
            'promo_end' => Carbon::today()->addMonths(3),
            'duration_minutes' => 60,
            'points_earned' => 150,
            'staff_type' => 'Beautician',
            'downtime' => 'Tidak ada (No downtime)',
            'suitable_for' => 'Semua jenis kulit, kulit kusam & berkomedo',
            'frequency' => '3 - 4 minggu sekali',
            'is_featured' => true,
            'status' => 'active',
            'benefits' => [
                'Deep pore vacuum cleansing tanpa rasa sakit',
                'Vortex infusion serum antioksidan dan peptida',
                'Wajah bersih seketika dan cerah bercahaya',
            ],
            'description' => 'Perawatan deep cleansing mutakhir dengan teknologi vortex infusion untuk mengangkat sel kulit mati, komedo tersumbat, dan menutrisi lapisan epidermis kulit secara optimal tanpa rasa sakit dan tanpa kemerahan.',
            'image_url' => 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=800&q=80',
        ]);
        $treatment1->categories()->sync([$catFacial->id]);

        $treatment2 = Treatment::updateOrCreate(['slug' => 'laser-brightening-glow'], [
            'category_id' => $catLaser->id,
            'type' => 'treatment',
            'name' => 'Laser Brightening & Glow',
            'slug' => 'laser-brightening-glow',
            'normal_price' => 750000.00,
            'promo_price' => 650000.00,
            'promo_start' => Carbon::today(),
            'promo_end' => Carbon::today()->addMonths(3),
            'duration_minutes' => 45,
            'points_earned' => 250,
            'staff_type' => 'Beautician',
            'downtime' => 'Kemerahan ringan 1-2 jam',
            'suitable_for' => 'Hiperpigmentasi, flek hitam, pori besar',
            'frequency' => '4 minggu sekali',
            'is_featured' => true,
            'status' => 'active',
            'benefits' => [
                'Menyamarkan hiperpigmentasi dan flek hitam',
                'Mengecilkan pori-pori dan meratakan tekstur kulit',
                'Stimulasi pembentukan serat kolagen alami',
            ],
            'description' => 'Tindakan laser non-ablatif terstandarisasi medis yang menargetkan pigmen melanin berlebih di lapisan dermis wajah untuk mencerahkan kulit secara merata dan memberikan kilau sehat alami.',
            'image_url' => 'https://images.unsplash.com/photo-1512290900672-1f02e6a0d421?w=800&q=80',
        ]);
        $treatment2->categories()->sync([$catLaser->id]);

        $treatment3 = Treatment::updateOrCreate(['slug' => 'acne-clarifying-medical-peel'], [
            'category_id' => $catPeel->id,
            'type' => 'treatment',
            'name' => 'Acne Clarifying Medical Peel',
            'slug' => 'acne-clarifying-medical-peel',
            'normal_price' => 350000.00,
            'promo_price' => null,
            'duration_minutes' => 30,
            'points_earned' => 100,
            'staff_type' => 'Beautician',
            'downtime' => 'Pengelupasan halus hari ke-3 s/d 5',
            'suitable_for' => 'Kulit berjerawat aktif, komedo meradang, bruntusan',
            'frequency' => '2 - 3 minggu sekali',
            'is_featured' => false,
            'status' => 'active',
            'benefits' => [
                'Mengeringkan peradangan jerawat aktif dalam 48 jam',
                'Membersihkan sumbatan sebum pada kelenjar minyak',
                'Mencegah pertumbuhan bakteri p. acnes',
            ],
            'description' => 'Prosedur peeling medis terkontrol dengan Salicylic Acid dan Tea Tree extract untuk menuntaskan komedo meradang, mengontrol minyak berlebih, dan mencegah bekas kemerahan pasca jerawat.',
            'image_url' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?w=800&q=80',
        ]);
        $treatment3->categories()->sync([$catPeel->id]);

        // -------------------------------------------------------------
        // 7. Skincare Products
        // -------------------------------------------------------------
        $product1 = Product::updateOrCreate(['slug' => 'radiance-glow-serum-30ml'], [
            'category_id' => $catSerum->id,
            'type' => 'product',
            'name' => 'Radiance Glow Serum 30ml',
            'slug' => 'radiance-glow-serum-30ml',
            'normal_price' => 250000.00,
            'promo_price' => 220000.00,
            'promo_start' => Carbon::today(),
            'promo_end' => Carbon::today()->addMonths(6),
            'stock' => 35,
            'size' => '30 ml',
            'points_earned' => 50,
            'is_featured' => true,
            'status' => 'active',
            'description' => 'Serum pencerah dermatologis dengan kandungan 10% Niacinamide murni, Tranexamic Acid, dan Alpha Arbutin untuk memudarkan noda hitam dan mencerahkan warna kulit kusam.',
            'benefits' => [
                'Mencerahkan kulit kusam secara merata',
                'Memudarkan bekas jerawat kehitaman (PIH)',
                'Menjaga elastisitas dan kekencangan pori',
            ],
            'image_url' => 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?w=800&q=80',
        ]);
        $product1->categories()->sync([$catSerum->id]);

        $product2 = Product::updateOrCreate(['slug' => 'uv-shield-daily-sunscreen-spf-50'], [
            'category_id' => $catSunscreen->id,
            'type' => 'product',
            'name' => 'UV Shield Daily Sunscreen SPF 50+',
            'slug' => 'uv-shield-daily-sunscreen-spf-50',
            'normal_price' => 185000.00,
            'promo_price' => null,
            'stock' => 50,
            'size' => '50 gr',
            'points_earned' => 35,
            'is_featured' => true,
            'status' => 'active',
            'description' => 'Tabir surya bertekstur seringan air dengan proteksi broad spectrum SPF 50+ PA++++. Tidak lengket, no whitecast, dan diperkaya Centella Asiatica untuk menenangkan kulit sensitif.',
            'benefits' => [
                'Proteksi sinar UV broad spectrum SPF 50+ PA++++',
                'Tekstur seringan air tanpa rasa lengket & tanpa whitecast',
                'Menenangkan kulit kemerahan dan mencegah photo-aging',
            ],
            'image_url' => 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=800&q=80',
        ]);
        $product2->categories()->sync([$catSunscreen->id]);

        // -------------------------------------------------------------
        // 8. Doctors & Beauticians Team
        // -------------------------------------------------------------
        TeamMember::updateOrCreate(['name' => 'dr. Ummi Hani'], [
            'name' => 'dr. Ummi Hani',
            'role' => 'Dokter Spesialis Kulit & Kelamin (Penanggung Jawab)',
            'member_type' => 'doctor',
            'bio' => 'Dokter spesialis dermatologi dengan pengalaman lebih dari 12 tahun dalam menangani estetika medis kulit, pigmentasi, dan regenerasi jaringan kulit di Batam.',
            'specialties' => ['Aesthetic Dermatology', 'Laser Treatment', 'Anti-Aging Protocol'],
            'image_url' => 'https://images.unsplash.com/photo-1559839734-2b71ea197ec2?w=800&q=80',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        TeamMember::updateOrCreate(['name' => 'Sarah Novita'], [
            'name' => 'Sarah Novita',
            'role' => 'Senior Aesthetician',
            'member_type' => 'beautician',
            'bio' => 'Terapis kecantikan bersertifikat klinis yang berfokus pada kehigienisan prosedur, ketelitian pembersihan pori, dan kenyamanan relaksasi pasien.',
            'specialties' => ['Hydra Facial', 'Skin Preparation', 'Lymphatic Drainage Massage'],
            'image_url' => 'https://images.unsplash.com/photo-1594824813681-42cb06283db8?w=800&q=80',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        // -------------------------------------------------------------
        // 9. Loyalty Rewards Catalog
        // -------------------------------------------------------------
        Reward::updateOrCreate(['title' => 'Voucher Diskon Rp 50.000 Skincare'], [
            'title' => 'Voucher Diskon Rp 50.000 Skincare',
            'category' => 'Skincare',
            'points_required' => 300,
            'min_tier_id' => $tierBronze->id,
            'validity_days' => 30,
            'stock' => 20,
            'is_active' => true,
            'description' => 'Potongan harga langsung senilai Rp 50.000 untuk pembelian produk skincare pilihan di kasir klinik D\'AEsthetic.',
            'image_url' => 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?w=800&q=80',
        ]);

        Reward::updateOrCreate(['title' => 'Free Treatment Add-on Eye Therapy'], [
            'title' => 'Free Treatment Add-on Eye Therapy',
            'category' => 'Treatment',
            'points_required' => 500,
            'min_tier_id' => $tierSilver->id,
            'validity_days' => 30,
            'stock' => 15,
            'is_active' => true,
            'description' => 'Perawatan masker mata radiofrequency eksklusif untuk mengurangi kantung mata lelah dan garis halus di sekitar area mata.',
            'image_url' => 'https://images.unsplash.com/photo-1512290900672-1f02e6a0d421?w=800&q=80',
        ]);

        Reward::updateOrCreate(['title' => 'Voucher Potongan Rp 150.000 Laser Glow'], [
            'title' => 'Voucher Potongan Rp 150.000 Laser Glow',
            'category' => 'Voucher Diskon',
            'points_required' => 1000,
            'min_tier_id' => $tierGold->id,
            'validity_days' => 45,
            'stock' => 10,
            'is_active' => true,
            'description' => 'Penawaran spesial VIP Gold: Potongan langsung Rp 150.000 untuk reservasi tindakan Laser Brightening & Glow.',
            'image_url' => 'https://images.unsplash.com/photo-1570172619644-dfd03ed5d881?w=800&q=80',
        ]);

        // -------------------------------------------------------------
        // -------------------------------------------------------------
        // 12. Patient Testimonials
        // -------------------------------------------------------------
        Testimonial::updateOrCreate(['title' => 'Clarissa Devina'], [
            'type' => 'testimonial',
            'title' => 'Clarissa Devina',
            'category' => 'Hydra Facial Deluxe',
            'rating' => 5,
            'body' => 'Klinik yang sangat bersih dan nyaman di Ruko Orchard Park Batam Centre! Penanganan dokter Eny sangat lembut, komedo bersih total tanpa bekas kemerahan.',
            'source' => 'admin',
            'is_published' => true,
            'is_featured' => true,
            'sort_order' => 1,
        ]);

        // -------------------------------------------------------------
        // 13. Frequently Asked Questions (FAQ)
        // -------------------------------------------------------------
        Faq::updateOrCreate(['title' => 'Berapa lama waktu yang dibutuhkan untuk satu sesi Hydra Facial?'], [
            'type' => 'faq',
            'title' => 'Berapa lama waktu yang dibutuhkan untuk satu sesi Hydra Facial?',
            'body' => 'Satu sesi perawatan lengkap memakan waktu sekitar 60 menit, sudah termasuk tahapan cleansing, ekstraksi vakum komedo, infus serum vitamin, dan masker penenang.',
            'category' => 'Treatment',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        Faq::updateOrCreate(['title' => 'Apakah tindakan laser menimbulkan rasa sakit atau downtime ekstrem?'], [
            'type' => 'faq',
            'title' => 'Apakah tindakan laser menimbulkan rasa sakit atau downtime ekstrem?',
            'body' => 'Laser Brightening & Glow di klinik kami menggunakan teknologi non-ablatif berpendingin kontak. Sensasinya hanya seperti jentikan karet hangat ringan tanpa rasa sakit hebat dan tanpa downtime pengelupasan parah.',
            'category' => 'Treatment',
            'sort_order' => 2,
            'is_published' => true,
        ]);

        // -------------------------------------------------------------
        // 14. Key Performance Indicators (KPI) Master Data
        // -------------------------------------------------------------
        $this->call(KpiSeeder::class);
    }
}
