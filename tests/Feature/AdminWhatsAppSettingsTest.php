<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Support\WhatsAppHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWhatsAppSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $customer;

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

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'phone' => '081234567892',
        ]);
    }

    public function test_only_owner_can_access_whatsapp_settings(): void
    {
        $this->get(route('admin.settings.whatsapp'))
            ->assertRedirect(route('login'));

        $this->actingAs($this->customer)
            ->get(route('admin.settings.whatsapp'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.settings.whatsapp'))
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->get(route('admin.settings.whatsapp'))
            ->assertOk()
            ->assertSee('Kustomisasi Auto-Text WhatsApp')
            ->assertSee('wa_template_customer_receipt')
            ->assertSee('Live WhatsApp Preview')
            ->assertDontSee('name="clinic_whatsapp"', false)
            ->assertSee(route('admin.settings'));
    }

    public function test_owner_can_update_whatsapp_templates(): void
    {
        Setting::set('clinic_whatsapp', '081111222233', 'operational');
        Setting::set('clinic_phone', '081111222233', 'operational');

        $payload = WhatsAppHelper::defaultTemplates();
        $payload['wa_template_customer_receipt'] = 'Halo Admin {nama_klinik}, konfirmasi booking {kode_booking} untuk {nama_pasien} pada {tanggal}.';
        $payload['clinic_whatsapp'] = '089988776655';

        $response = $this->actingAs($this->owner)
            ->post(route('admin.settings.whatsapp.update'), $payload);

        $response->assertRedirect(route('admin.settings.whatsapp'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', [
            'key' => 'wa_template_customer_receipt',
            'value' => 'Halo Admin {nama_klinik}, konfirmasi booking {kode_booking} untuk {nama_pasien} pada {tanggal}.',
            'group' => 'whatsapp',
        ]);

        // Official WhatsApp/phone is managed centrally in Pengaturan Klinik, not overwritten here
        $this->assertDatabaseHas('settings', [
            'key' => 'clinic_whatsapp',
            'value' => '081111222233',
            'group' => 'operational',
        ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'clinic_phone',
            'value' => '081111222233',
            'group' => 'operational',
        ]);

        $this->assertSame('6281111222233', WhatsAppHelper::clinicWhatsApp());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'UPDATE_WHATSAPP_TEMPLATES',
            'module' => 'Settings',
        ]);
    }

    public function test_customized_template_is_rendered_in_booking_confirmation_url(): void
    {
        Setting::updateOrCreate(['key' => 'clinic_name'], ['value' => "D'AEsthetic Clinic by dr. Eny", 'group' => 'operational']);
        Setting::updateOrCreate(['key' => 'wa_template_customer_receipt'], ['value' => 'RESI KHUSUS: Pasien {nama_pasien} - Booking {kode_booking} - Perawatan {nama_treatment} - Biaya {biaya}.', 'group' => 'whatsapp']);

        $category = Category::create([
            'name' => 'Skin Care',
            'slug' => 'skin-care',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Laser Black Doll',
            'slug' => 'laser-black-doll',
            'type' => 'treatment',
            'status' => 'active',
            'normal_price' => 500000,
            'duration_minutes' => 45,
            'points_earned' => 50,
        ]);

        $booking = Booking::create([
            'booking_code' => 'APT-202610-9999',
            'user_id' => $this->customer->id,
            'item_id' => $treatment->id,
            'booking_date' => '2026-10-15',
            'booking_time' => '11:00',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'price' => 500000,
            'customer_notes' => 'Tidak ada alergi',
        ]);

        $url = WhatsAppHelper::customerBookingConfirmation($booking);
        $decodedUrl = urldecode($url);

        $this->assertStringContainsString('RESI KHUSUS: Pasien', $decodedUrl);
        $this->assertStringContainsString('APT-202610-9999', $decodedUrl);
        $this->assertStringContainsString('Laser Black Doll', $decodedUrl);
        $this->assertStringContainsString('Rp 500.000', $decodedUrl);
    }

    public function test_owner_can_reset_single_template(): void
    {
        Setting::updateOrCreate(['key' => 'wa_template_admin_confirm'], ['value' => 'Teks kustom lama yang ingin direset', 'group' => 'whatsapp']);

        $response = $this->actingAs($this->owner)
            ->post(route('admin.settings.whatsapp.reset'), [
                'template_key' => 'wa_template_admin_confirm',
            ]);

        $response->assertRedirect(route('admin.settings.whatsapp'))
            ->assertSessionHas('success');

        $defaultText = WhatsAppHelper::defaultTemplates()['wa_template_admin_confirm'];

        $this->assertDatabaseHas('settings', [
            'key' => 'wa_template_admin_confirm',
            'value' => $defaultText,
        ]);
    }

    public function test_owner_can_reset_all_templates(): void
    {
        Setting::updateOrCreate(['key' => 'wa_template_customer_receipt'], ['value' => 'Teks kustom 1', 'group' => 'whatsapp']);
        Setting::updateOrCreate(['key' => 'wa_template_order_product'], ['value' => 'Teks kustom 2', 'group' => 'whatsapp']);

        $response = $this->actingAs($this->owner)
            ->post(route('admin.settings.whatsapp.reset'), [
                'template_key' => 'all',
            ]);

        $response->assertRedirect(route('admin.settings.whatsapp'))
            ->assertSessionHas('success');

        $defaultReceipt = WhatsAppHelper::defaultTemplates()['wa_template_customer_receipt'];
        $defaultOrder = WhatsAppHelper::defaultTemplates()['wa_template_order_product'];

        $this->assertDatabaseHas('settings', [
            'key' => 'wa_template_customer_receipt',
            'value' => $defaultReceipt,
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'wa_template_order_product',
            'value' => $defaultOrder,
        ]);
    }
}
