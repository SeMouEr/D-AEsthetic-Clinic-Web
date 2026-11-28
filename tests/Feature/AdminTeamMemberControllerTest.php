<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminSettingController;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTeamMemberControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_member_forms_do_not_expose_global_about_page_copy_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $doctor = TeamMember::create([
            'name' => 'dr. Maya Pratama',
            'role' => 'Dokter Spesialis Dermatologi',
            'member_type' => 'doctor',
            'is_active' => true,
        ]);
        $beautician = TeamMember::create([
            'name' => 'Aulia Rahma',
            'role' => 'Beautician',
            'member_type' => 'beautician',
            'is_active' => true,
        ]);

        foreach ([
            route('admin.team-members.create'),
            route('admin.team-members.edit', $doctor),
            route('admin.team-members.edit', $beautician),
        ] as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertDontSee('name="about_doctor_eyebrow"', false)
                ->assertDontSee('name="about_doctor_heading"', false)
                ->assertDontSee('name="about_credentials_heading"', false)
                ->assertDontSee('name="about_doctor_cta"', false)
                ->assertDontSee('name="about_beautician_eyebrow"', false)
                ->assertDontSee('name="about_beautician_title"', false)
                ->assertDontSee('name="about_beautician_description"', false)
                ->assertDontSee('name="about_empty_beautician"', false);
        }
    }

    public function test_updating_team_member_preserves_and_does_not_overwrite_global_about_copy(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $doctor = TeamMember::create([
            'name' => 'dr. Maya Pratama',
            'role' => 'Dokter Spesialis Dermatologi',
            'member_type' => 'doctor',
            'is_active' => true,
        ]);

        Setting::create([
            'key' => 'about_doctor_eyebrow',
            'value' => 'Dokter Penanggung Jawab',
            'group' => 'about',
        ]);
        Setting::create([
            'key' => 'about_beautician_title',
            'value' => 'Tim Beautician Berpengalaman',
            'group' => 'about',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.team-members.update', $doctor), [
            'name' => 'dr. Maya Pratama Sp.DVE',
            'role' => 'Dokter Spesialis Dermatologi',
            'member_type' => 'doctor',
            'bio' => 'Profil terbaru dokter.',
            'about_doctor_eyebrow' => 'Tidak boleh tersimpan dari form tim',
            'about_beautician_title' => 'Tidak boleh tersimpan dari form tim',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.team-members.index'));
        $this->assertDatabaseHas('team_members', [
            'id' => $doctor->id,
            'name' => 'dr. Maya Pratama Sp.DVE',
            'bio' => 'Profil terbaru dokter.',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'about_doctor_eyebrow',
            'value' => 'Dokter Penanggung Jawab',
            'group' => 'about',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'about_beautician_title',
            'value' => 'Tim Beautician Berpengalaman',
            'group' => 'about',
        ]);
    }

    public function test_owner_can_manage_about_team_copy_from_clinic_settings_and_render_publicly(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        TeamMember::create([
            'name' => 'dr. Maya Pratama',
            'role' => 'Dokter Spesialis Dermatologi',
            'member_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->actingAs($owner)->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Jam operasional &amp; booking', false)
            ->assertSee('Konten halaman website')
            ->assertSee('name="about_doctor_eyebrow"', false)
            ->assertSee('name="about_doctor_heading"', false)
            ->assertSee('name="about_credentials_heading"', false)
            ->assertSee('name="about_doctor_cta"', false)
            ->assertSee('name="about_beautician_eyebrow"', false)
            ->assertSee('name="about_beautician_title"', false)
            ->assertSee('name="about_beautician_description"', false)
            ->assertSee('name="about_empty_beautician"', false);

        $response = $this->actingAs($owner)->post(route('admin.settings.update'), [
            ...AdminSettingController::defaultSettings(),
            'about_doctor_eyebrow' => 'Dokter Utama',
            'about_doctor_heading' => 'Perawatan Kulit Personal',
            'about_credentials_heading' => 'Pendidikan & Sertifikasi:',
            'about_doctor_cta' => 'Konsultasi bersama {doctor}',
            'about_beautician_eyebrow' => 'Beautician Terpercaya',
            'about_beautician_title' => 'Tim Perawatan Profesional',
            'about_beautician_description' => 'Layanan didampingi beautician terlatih.',
            'about_empty_beautician' => 'Profil beautician segera hadir kembali.',
        ]);

        $response->assertRedirect(route('admin.settings'));
        $this->assertDatabaseHas('settings', [
            'key' => 'about_doctor_eyebrow',
            'value' => 'Dokter Utama',
            'group' => 'about',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'about_beautician_title',
            'value' => 'Tim Perawatan Profesional',
            'group' => 'about',
        ]);

        $this->get(route('about.index'))
            ->assertOk()
            ->assertSee('Dokter Utama')
            ->assertSee('Perawatan Kulit Personal')
            ->assertSee('Pendidikan & Sertifikasi:')
            ->assertSee('Konsultasi bersama dr. Maya Pratama')
            ->assertSee('Beautician Terpercaya')
            ->assertSee('Tim Perawatan Profesional')
            ->assertSee('Layanan didampingi beautician terlatih.')
            ->assertSee('Profil beautician segera hadir kembali.');
    }

    public function test_partial_settings_update_preserves_existing_doctor_and_beautician_copy(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        Setting::create([
            'key' => 'about_doctor_heading',
            'value' => 'Judul profil dokter kustom',
            'group' => 'about',
        ]);
        Setting::create([
            'key' => 'about_beautician_title',
            'value' => 'Judul section beautician kustom',
            'group' => 'about',
        ]);

        $defaults = AdminSettingController::defaultSettings();
        unset(
            $defaults['about_doctor_eyebrow'],
            $defaults['about_doctor_heading'],
            $defaults['about_credentials_heading'],
            $defaults['about_doctor_cta'],
            $defaults['about_beautician_eyebrow'],
            $defaults['about_beautician_title'],
            $defaults['about_beautician_description'],
            $defaults['about_empty_beautician']
        );

        $response = $this->actingAs($owner)->post(route('admin.settings.update'), [
            ...$defaults,
            'opening_hour' => '10:00',
            'closing_hour' => '18:00',
            'booking_interval' => '30',
        ]);

        $response->assertRedirect(route('admin.settings'));
        $this->assertDatabaseHas('settings', [
            'key' => 'about_doctor_heading',
            'value' => 'Judul profil dokter kustom',
            'group' => 'about',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'about_beautician_title',
            'value' => 'Judul section beautician kustom',
            'group' => 'about',
        ]);
    }
}
