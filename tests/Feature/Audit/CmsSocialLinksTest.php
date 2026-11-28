<?php

namespace Tests\Feature\Audit;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsSocialLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed basic operational settings
        Setting::set('clinic_name', "D'AEsthetic Clinic by dr. Eny");
        Setting::set('clinic_whatsapp', '082322999336');
        Setting::set('clinic_address', 'Ruko Orchard Park, Batam Centre');
        Setting::set('opening_hour', '10:00');
        Setting::set('closing_hour', '18:00');
        Setting::set('booking_interval', '30');
    }

    public function test_social_links_appear_in_footer_location_and_about_when_configured(): void
    {
        Setting::set('instagram_url', 'https://www.instagram.com/daesthetic_clinic_test/');
        Setting::set('tiktok_url', 'https://www.tiktok.com/@daesthetic_test');
        Setting::set('facebook_url', 'https://www.facebook.com/daesthetic_test');

        // 1. Check Homepage (Footer & Location Section)
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('https://www.instagram.com/daesthetic_clinic_test/');
        $homeResponse->assertSee('https://www.tiktok.com/@daesthetic_test');
        $homeResponse->assertSee('https://www.facebook.com/daesthetic_test');
        $homeResponse->assertSee('Ikuti Kami');

        // 2. Check About Page
        $aboutResponse = $this->get(route('about.index'));
        $aboutResponse->assertStatus(200);
        $aboutResponse->assertSee('https://www.instagram.com/daesthetic_clinic_test/');
        $aboutResponse->assertSee('https://www.tiktok.com/@daesthetic_test');
        $aboutResponse->assertSee('https://www.facebook.com/daesthetic_test');
        $aboutResponse->assertSee('Kanal Informasi Resmi');
    }

    public function test_social_links_are_completely_hidden_when_settings_are_empty(): void
    {
        Setting::set('instagram_url', '');
        Setting::set('tiktok_url', '');
        Setting::set('facebook_url', '');
        Setting::set('youtube_url', '');

        // 1. Homepage: Social blocks should not render
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertDontSee('https://www.instagram.com/daesthetic_clinic_test/');
        $homeResponse->assertDontSee('Ikuti Kami');

        // 2. About Page: Social blocks should not render
        $aboutResponse = $this->get(route('about.index'));
        $aboutResponse->assertStatus(200);
        $aboutResponse->assertDontSee('Kanal Informasi Resmi');
    }

    public function test_floating_whatsapp_button_hidden_when_whatsapp_number_is_empty(): void
    {
        Setting::set('clinic_whatsapp', '');

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertDontSee('aria-label="Chat WhatsApp D\'AEsthetic Clinic"', false);
    }

    public function test_admin_settings_validation_rejects_invalid_social_urls(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
        ]);

        $invalidPayload = [
            'clinic_name' => "D'AEsthetic Clinic by dr. Eny",
            'doctor_in_charge' => 'dr. Ummi Hani',
            'clinic_address' => 'Ruko Orchard Park, Blok I-9, Batam Centre, Batam',
            'opening_hour' => '10:00',
            'closing_hour' => '18:00',
            'booking_interval' => '30',
            'about_badge' => 'Klinik Berizin',
            'about_title' => 'Tentang Kami',
            'about_description' => 'Deskripsi klinik.',
            'about_vision_title' => 'Visi',
            'about_vision' => 'Visi klinik.',
            'about_mission_title' => 'Misi',
            'about_mission' => 'Misi klinik.',
            'about_facilities_title' => 'Fasilitas',
            'about_facilities_description' => 'Fasilitas lengkap.',
            'about_location_eyebrow' => 'Lokasi',
            'about_location_title' => 'Batam Centre',
            'about_location_description' => 'Lokasi strategis.',
            'about_social_label' => 'Media Sosial',
            'about_reservation_cta' => 'Reservasi',
            'about_whatsapp_cta' => 'Tanya WA',
            'instagram_url' => 'not-a-valid-url',
            'tiktok_url' => 'ftp://invalid-protocol.com',
            'clinic_whatsapp' => '0812abc123', // contains invalid letters
        ];

        $response = $this->actingAs($owner)->post(route('admin.settings.update'), $invalidPayload);
        $response->assertSessionHasErrors(['instagram_url', 'tiktok_url', 'clinic_whatsapp']);
    }

    public function test_admin_settings_updates_social_links_successfully(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
        ]);

        $validPayload = [
            'clinic_name' => "D'AEsthetic Clinic by dr. Eny",
            'doctor_in_charge' => 'dr. Ummi Hani',
            'clinic_address' => 'Ruko Orchard Park, Blok I-9, Batam Centre, Batam',
            'clinic_whatsapp' => '082322999336',
            'opening_hour' => '10:00',
            'closing_hour' => '18:00',
            'booking_interval' => '30',
            'about_badge' => 'Klinik Berizin',
            'about_title' => 'Tentang Kami',
            'about_description' => 'Deskripsi klinik.',
            'about_vision_title' => 'Visi',
            'about_vision' => 'Visi klinik.',
            'about_mission_title' => 'Misi',
            'about_mission' => 'Misi klinik.',
            'about_facilities_title' => 'Fasilitas',
            'about_facilities_description' => 'Fasilitas lengkap.',
            'about_location_eyebrow' => 'Lokasi',
            'about_location_title' => 'Batam Centre',
            'about_location_description' => 'Lokasi strategis.',
            'about_social_label' => 'Media Sosial',
            'about_reservation_cta' => 'Reservasi',
            'about_whatsapp_cta' => 'Tanya WA',
            'instagram_url' => 'https://instagram.com/daesthetic_official',
            'tiktok_url' => 'https://tiktok.com/@daesthetic_official',
            'facebook_url' => 'https://facebook.com/daesthetic_official',
            'google_maps_url' => 'https://maps.google.com/?q=batam',
        ];

        $response = $this->actingAs($owner)->post(route('admin.settings.update'), $validPayload);
        $response->assertRedirect(route('admin.settings'));
        $response->assertSessionHas('success');

        $this->assertEquals('https://instagram.com/daesthetic_official', Setting::get('instagram_url'));
        $this->assertEquals('https://tiktok.com/@daesthetic_official', Setting::get('tiktok_url'));
        $this->assertEquals('https://facebook.com/daesthetic_official', Setting::get('facebook_url'));
    }

    public function test_whatsapp_admin_test_link_has_server_rendered_href(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
        ]);

        $response = $this->actingAs($owner)->get(route('admin.settings.whatsapp'));
        $response->assertStatus(200);
        $response->assertDontSee('href="#"', false);
        $response->assertSee('wa.me');
    }
}
