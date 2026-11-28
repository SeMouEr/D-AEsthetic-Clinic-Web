<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Support\WhatsAppHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsSyncVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'role' => 'owner',
            'phone' => '081234567890',
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'phone' => '081234567891',
        ]);
    }

    public function test_changing_cms_settings_propagates_to_public_pages_and_meta(): void
    {
        Setting::updateOrCreate(['key' => 'clinic_name'], ['value' => 'Klinik Estetika Modern Testing', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'clinic_tagline'], ['value' => 'Solusi Kulit Cantik Alami', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'clinic_short_description'], ['value' => 'Deskripsi klinik kustom untuk footer testing.', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'operating_days'], ['value' => 'Senin - Sabtu', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'seo_meta_title'], ['value' => 'Judul SEO Kustom Testing', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'seo_meta_description'], ['value' => 'Deskripsi SEO Kustom Testing', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'why_us_heading'], ['value' => 'Komitmen Pelayanan Unggulan Kustom', 'group' => 'homepage']);
        Setting::updateOrCreate(['key' => 'home_cta_heading'], ['value' => 'Ayo Reservasi Sekarang Kustom', 'group' => 'homepage']);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Klinik Estetika Modern Testing')
            ->assertSee('Solusi Kulit Cantik Alami')
            ->assertSee('Deskripsi klinik kustom untuk footer testing.')
            ->assertSee('Senin - Sabtu')
            ->assertSee('Judul SEO Kustom Testing')
            ->assertSee('Deskripsi SEO Kustom Testing')
            ->assertSee('Komitmen Pelayanan Unggulan Kustom')
            ->assertSee('Ayo Reservasi Sekarang Kustom');
    }

    public function test_empty_social_links_are_hidden_without_dead_links(): void
    {
        Setting::updateOrCreate(['key' => 'instagram_url'], ['value' => '', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'tiktok_url'], ['value' => '', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'facebook_url'], ['value' => '', 'group' => 'operational']);

        $response = $this->get(route('about.index'));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringNotContainsString('href="#"', $content);
        $this->assertStringNotContainsString('<span>Instagram</span>', $content);
        $this->assertStringNotContainsString('<span>TikTok</span>', $content);
        $this->assertStringNotContainsString('<span>Facebook</span>', $content);
    }

    public function test_changing_receipt_footer_and_kop_reflects_on_pos_order(): void
    {
        Setting::updateOrCreate(['key' => 'clinic_name'], ['value' => 'D\'Aesthetic Prima Test', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'receipt_footer_note'], ['value' => 'Catatan Kaki Struk Uji Coba CMS', 'group' => 'operational']);

        $order = Order::create([
            'order_code' => 'ORD-TEST-001',
            'customer_name' => 'Pasien Testing',
            'customer_type' => 'guest',
            'subtotal' => 100000,
            'total_amount' => 100000,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'cashier_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.orders.show', $order));

        $response->assertOk()
            ->assertSee('D\'Aesthetic Prima Test')
            ->assertSee('Catatan Kaki Struk Uji Coba CMS');
    }

    public function test_whatsapp_helper_uses_cms_phone_and_templates(): void
    {
        Setting::updateOrCreate(['key' => 'clinic_name'], ['value' => 'Klinik dr Eny Test', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'clinic_whatsapp'], ['value' => '081299998888', 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'wa_template_general_inquiry'], ['value' => 'Halo Admin {nama_klinik}, uji coba template WA inquiry.', 'group' => 'whatsapp']);
        Setting::updateOrCreate(['key' => 'wa_template_forgot_password'], ['value' => 'Halo Admin {nama_klinik}, uji coba template lupa password.', 'group' => 'whatsapp']);

        $inquiryUrl = WhatsAppHelper::generalInquiryUrl();
        $forgotUrl = WhatsAppHelper::forgotPasswordUrl();

        $this->assertStringContainsString('wa.me/6281299998888', $inquiryUrl);
        $this->assertStringContainsString(rawurlencode('Halo Admin Klinik dr Eny Test, uji coba template WA inquiry.'), $inquiryUrl);

        $this->assertStringContainsString('wa.me/6281299998888', $forgotUrl);
        $this->assertStringContainsString(rawurlencode('Halo Admin Klinik dr Eny Test, uji coba template lupa password.'), $forgotUrl);
    }
}
