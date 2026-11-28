<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAboutTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_doctor_profile_is_rendered_on_about_page(): void
    {
        TeamMember::create([
            'name' => 'dr. Ummi Hani',
            'role' => 'Dokter Spesialis Kulit & Kelamin',
            'member_type' => 'doctor',
            'bio' => 'Profil dokter yang dapat diperbarui dari admin.',
            'specialties' => ['Acne Care', 'Laser Dermatology'],
            'is_active' => true,
        ]);

        $response = $this->get(route('about.index'));

        $response->assertOk();
        $response->assertSee('dr. Ummi Hani');
        $response->assertSee('Dokter Spesialis Kulit & Kelamin');
        $response->assertSee('Profil dokter yang dapat diperbarui dari admin.');
        $response->assertSee('Laser Dermatology');
        $response->assertSee('Jadwalkan Konsultasi dengan dr. Ummi Hani');
    }

    public function test_about_copy_can_be_changed_from_settings(): void/* */
    {
        Setting::create([
            'key' => 'about_title',
            'value' => 'Cerita Baru Klinik Kami',
            'group' => 'about',
        ]);
        Setting::create([
            'key' => 'about_doctor_heading',
            'value' => 'Judul Profil Dokter Baru',
            'group' => 'about',
        ]);

        $response = $this->get(route('about.index'));

        $response->assertOk();
        $response->assertSee('Cerita Baru Klinik Kami');
        $response->assertSee('Judul Profil Dokter Baru');
    }

    public function test_about_social_label_ctas_and_verbatim_location_description_render_cleanly(): void
    {
        Setting::set('instagram_url', 'https://instagram.com/daesthetic_test');
        Setting::set('about_social_label', 'Ikuti Kanal Resmi Kami', 'about');
        Setting::set('about_reservation_cta', 'Buat Janji Konsultasi', 'about');
        Setting::set('about_whatsapp_cta', 'Chat Admin Klinik', 'about');
        Setting::set('about_location_description', 'Klinik buka layanan konsultasi pukul 09:00 - 17:00 di ruko utama.', 'about');

        $response = $this->get(route('about.index'));

        $response->assertOk()
            ->assertSee('Ikuti Kanal Resmi Kami')
            ->assertSee('Buat Janji Konsultasi')
            ->assertSee('Chat Admin Klinik')
            ->assertSee('Klinik buka layanan konsultasi pukul 09:00 - 17:00 di ruko utama.');
    }
}
