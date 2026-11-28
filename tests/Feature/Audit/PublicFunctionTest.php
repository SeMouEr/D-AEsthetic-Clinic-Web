<?php

namespace Tests\Feature\Audit;

use App\Models\Category;
use App\Models\Event;
use App\Models\Faq;
use App\Models\MembershipTier;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Treatment;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicFunctionTest extends TestCase
{
    use RefreshDatabase;

    private Treatment $treatment;

    private Product $product;

    private Event $event;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'badge_color' => 'amber',
            'discount_percentage' => 0.0,
        ]);

        Setting::set('clinic_name', "D'Aesthetic Clinic");
        Setting::set('clinic_phone', '081234567890');
        Setting::set('clinic_whatsapp', '6281234567890');
        Setting::set('clinic_address', 'Jl. Sudirman No. 123, Batam');
        Setting::set('google_maps_url', 'https://maps.google.com/?q=klinik');
        Setting::set('point_exchange_rate', 1000);
        Setting::set('point_redemption_enabled', true);
        Setting::set('opening_hour', '09:00');
        Setting::set('closing_hour', '19:00');

        $this->category = Category::create([
            'name' => 'Facial Treatment',
            'slug' => 'facial-treatment',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $this->treatment = Treatment::create([
            'name' => 'Hydra Brightening Facial',
            'slug' => 'hydra-brightening-facial',
            'category_id' => $this->category->id,
            'normal_price' => 350000,
            'duration_minutes' => 60,
            'points' => 35,
            'is_active' => true,
            'is_featured' => true,
            'short_description' => 'Perawatan pencerah wajah dengan hidrasi mendalam.',
        ]);

        $productCategory = Category::create([
            'name' => 'Skincare Serum',
            'slug' => 'skincare-serum',
            'type' => 'product',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'name' => 'Brightening C Serum',
            'slug' => 'brightening-c-serum',
            'category_id' => $productCategory->id,
            'normal_price' => 175000,
            'stock' => 15,
            'is_active' => true,
            'is_featured' => true,
            'description' => 'Serum vitamin C murni untuk menyamarkan flek hitam.',
        ]);

        $this->event = Event::create([
            'title' => 'Promo Kemilau Ramadhan',
            'slug' => 'promo-kemilau-ramadhan',
            'description' => 'Diskon 20% untuk semua facial.',
            'event_start' => Carbon::now()->subDays(2),
            'event_end' => Carbon::now()->addDays(10),
            'is_active' => true,
            'is_featured' => true,
        ]);
    }

    public function test_home_page_renders_successfully(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee("D'Aesthetic Clinic");
        $response->assertSee('Hydra Brightening Facial');
        $response->assertSee('Brightening C Serum');
    }

    public function test_treatments_catalog_and_detail_render_successfully(): void
    {
        $catalogResponse = $this->get(route('treatments.index'));
        $catalogResponse->assertStatus(200);
        $catalogResponse->assertSee('Hydra Brightening Facial');

        $detailResponse = $this->get(route('treatments.show', $this->treatment->slug));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Hydra Brightening Facial');
        $detailResponse->assertSee('Rp 350.000');
    }

    public function test_products_catalog_and_detail_render_successfully(): void
    {
        $catalogResponse = $this->get(route('products.index'));
        $catalogResponse->assertStatus(200);
        $catalogResponse->assertSee('Brightening C Serum');

        $detailResponse = $this->get(route('products.show', $this->product->slug));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Brightening C Serum');
        $detailResponse->assertSee('Rp 175.000');
    }

    public function test_events_promo_catalog_and_detail_render_successfully(): void
    {
        $catalogResponse = $this->get(route('events.index'));
        $catalogResponse->assertStatus(200);
        $catalogResponse->assertSee('Promo Kemilau Ramadhan');

        $detailResponse = $this->get(route('events.show', $this->event->slug));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Promo Kemilau Ramadhan');
    }

    public function test_about_page_renders_with_clinic_contact(): void
    {
        $response = $this->get(route('about.index'));

        $response->assertStatus(200);
        $response->assertSee('Batam');
    }

    public function test_faq_page_renders_and_visitors_can_submit_questions(): void
    {
        Faq::create([
            'title' => 'Apakah facial ini cocok untuk kulit berjerawat?',
            'body' => 'Ya, sangat aman karena menggunakan bahan organik teruji.',
            'category' => 'Treatment',
            'is_published' => true,
        ]);

        $faqResponse = $this->get(route('faq.index'));
        $faqResponse->assertStatus(200);
        $faqResponse->assertSee('Apakah facial ini cocok untuk kulit berjerawat?');

        // Form submit valid
        $submitResponse = $this->post(route('faq.questions.store'), [
            'question' => 'Berapa lama waktu pemulihan setelah treatment laser?',
            'category' => 'Treatment',
        ]);

        $submitResponse->assertSessionHas('faq_question_success');
        $this->assertDatabaseHas('contents', [
            'type' => 'faq',
            'title' => 'Berapa lama waktu pemulihan setelah treatment laser?',
            'category' => 'Treatment',
            'source' => 'public_question',
            'is_published' => false,
        ]);

        // Form submit invalid (kosong)
        $invalidResponse = $this->post(route('faq.questions.store'), [
            'question' => '',
            'category' => 'InvalidCategory',
        ]);
        $invalidResponse->assertSessionHasErrors(['question', 'category']);
    }

    public function test_gallery_page_renders_successfully(): void
    {
        $response = $this->get(route('gallery.index'));
        $response->assertStatus(200);
    }

    public function test_booking_page_renders_with_treatment_list(): void
    {
        $response = $this->get(route('booking'));

        $response->assertStatus(200);
        $response->assertSee('Hydra Brightening Facial');
    }

    public function test_visitor_can_create_booking_booking(): void
    {
        $bookingDate = Carbon::now()->addDays(2)->format('Y-m-d');
        $bookingTime = '10:00';

        $payload = [
            'date' => $bookingDate,
            'time' => $bookingTime,
            'name' => 'Aisyah Putri',
            'whatsapp' => '081298765432',
            'email' => 'aisyah@example.com',
            'notes' => 'Ingin konsultasi jenis kulit sensitif',
            'treatment_slug' => $this->treatment->slug,
            'treatment_id' => $this->treatment->id,
            'treatments' => [
                ['id' => $this->treatment->id],
            ],
        ];

        $response = $this->post(route('booking.store'), $payload);

        $this->assertTrue(in_array($response->getStatusCode(), [200, 302]));

        $this->assertDatabaseHas('bookings', [
            'guest_name' => 'Aisyah Putri',
            'guest_phone' => '081298765432',
            'guest_email' => 'aisyah@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_booking_validation_fails_for_invalid_inputs(): void
    {
        $invalidPayload = [
            'date' => Carbon::now()->subDays(5)->format('Y-m-d'), // tanggal lewat
            'time' => '03:00', // di luar jam klinik
            'name' => 'Aisyah 1234', // mengandung angka
            'whatsapp' => '',
            'email' => 'bukan-email',
        ];

        $response = $this->post(route('booking.store'), $invalidPayload);
        $response->assertSessionHasErrors(['date', 'time', 'name', 'whatsapp', 'email']);
    }

    public function test_guest_can_access_auth_pages_and_validation_works(): void
    {
        $loginPage = $this->get(route('login'));
        $loginPage->assertStatus(200);

        $registerPage = $this->get(route('register'));
        $registerPage->assertStatus(200);

        $forgotPage = $this->get(route('forgot.password'));
        $forgotPage->assertStatus(200);

        // Login dengan kredensial salah
        $failedLogin = $this->post(route('login'), [
            'email' => 'salah@example.com',
            'password' => 'password-salah',
        ]);
        $failedLogin->assertSessionHasErrors();
    }
}
