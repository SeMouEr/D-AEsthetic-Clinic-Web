<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminSettingController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminOperatingHoursTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_updated_operating_hours_appear_in_public_and_admin_pages(): void
    {
        $owner = User::create([
            'name' => 'Clinic Owner',
            'email' => 'owner@example.com',
            'phone' => '081234567890',
            'role' => 'owner',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($owner)->post(route('admin.settings.update'), [
            ...AdminSettingController::defaultSettings(),
            'opening_hour' => '10:00',
            'closing_hour' => '19:00',
            'booking_interval' => '60',
        ]);

        $response->assertRedirect(route('admin.settings'));
        $this->assertDatabaseHas('settings', ['key' => 'closing_hour', 'value' => '19:00']);

        $this->get(route('about.index'))
            ->assertSee('10:00 - 19:00 WIB')
            ->assertDontSee('10:00 - 18:00 WIB');

        $this->get(route('home'))
            ->assertSee('10:00 - 19:00 WIB')
            ->assertDontSee('10:00 - 18:00 WIB');

        $this->get(route('admin.dashboard'))
            ->assertSee('Operasional Klinik Aktif • 10:00 - 19:00 WIB');
    }

    public function test_owner_cannot_save_closing_time_before_opening_time(): void
    {
        $owner = User::create([
            'name' => 'Clinic Owner',
            'email' => 'owner@example.com',
            'phone' => '081234567890',
            'role' => 'owner',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($owner)->from(route('admin.settings'))->post(route('admin.settings.update'), [
            ...AdminSettingController::defaultSettings(),
            'opening_hour' => '10:00',
            'closing_hour' => '09:00',
            'booking_interval' => '60',
        ]);

        $response->assertRedirect(route('admin.settings'));
        $response->assertSessionHasErrors('closing_hour');
        $this->assertDatabaseMissing('settings', ['key' => 'closing_hour']);
    }

    public function test_loyalty_settings_page_shows_single_link_instead_of_duplicate_fields(): void
    {
        $owner = User::create([
            'name' => 'Clinic Owner',
            'email' => 'owner@example.com',
            'phone' => '081234567890',
            'role' => 'owner',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($owner)->get(route('admin.settings'));

        $response->assertSee('Buka Pengaturan Poin Lengkap');
        $response->assertSee(route('admin.settings.loyalty'));
        $response->assertDontSee('name="referral_points"', false);
        $response->assertDontSee('name="points_per_ten_thousand"', false);
    }
}
