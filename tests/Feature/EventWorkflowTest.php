<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EventWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_feature_an_event(): void
    {
        $admin = User::create(['name' => 'Admin Event', 'email' => 'admin-event@example.com', 'role' => 'admin', 'password' => Hash::make('password')]);
        $response = $this->actingAs($admin)->post(route('admin.events.store'), [
            'title' => 'Skin Health Consultation Day',
            'description' => 'Konsultasi kulit bersama dokter.',
            'rules' => "Peserta wajib datang 15 menit sebelum acara.\nPendaftaran tidak dapat dipindahtangankan.",
            'event_start' => now()->addDays(5)->format('Y-m-d H:i'),
            'event_end' => now()->addDays(5)->addHours(4)->format('Y-m-d H:i'),
            'location' => 'D\'AEsthetic Clinic',
            'button_text' => 'Daftar Event',
            'registration_required' => '1',
            'is_active' => '1',
            'is_featured' => '1',
        ]);

        $response->assertRedirect(route('admin.events.index'));
        $event = Event::query()->firstOrFail();
        $this->assertTrue($event->is_featured);
        $this->assertDatabaseHas('events', [
            'title' => 'Skin Health Consultation Day',
            'rules' => "Peserta wajib datang 15 menit sebelum acara.\nPendaftaran tidak dapat dipindahtangankan.",
        ]);
    }

    public function test_admin_can_update_event_rules_and_external_image(): void
    {
        $admin = User::create(['name' => 'Admin Event Edit', 'email' => 'admin-event-edit@example.com', 'role' => 'admin', 'password' => Hash::make('password')]);
        $event = Event::create([
            'title' => 'Beauty Class',
            'slug' => 'beauty-class',
            'event_start' => now()->addDays(3),
            'button_text' => 'Daftar Event',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.events.update', $event), [
            'title' => 'Beauty Class Updated',
            'description' => 'Kelas terbaru.',
            'rules' => "Bawa kartu identitas.\nDatang tepat waktu.",
            'image_url' => 'https://example.com/event.jpg',
            'event_start' => now()->addDays(4)->format('Y-m-d H:i'),
            'location' => 'D\'AEsthetic Clinic',
            'button_text' => 'Daftar Sekarang',
            'registration_required' => '1',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.events.index'));
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Beauty Class Updated',
            'rules' => "Bawa kartu identitas.\nDatang tepat waktu.",
            'image_url' => 'https://example.com/event.jpg',
        ]);
    }

    public function test_customer_events_and_catalog_display_active_promos_without_legacy_registration_routes(): void
    {
        $customer = User::create(['name' => 'Pasien Promo', 'email' => 'patient-promo@example.com', 'role' => 'customer', 'password' => Hash::make('password')]);
        $event = Event::create([
            'title' => 'Facial Glow Promo',
            'slug' => 'facial-glow-promo',
            'description' => 'Penawaran spesial perawatan wajah.',
            'event_start' => now()->addDays(2),
            'event_end' => now()->addDays(10),
            'registration_required' => false,
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('customer.events'))
            ->assertOk()
            ->assertSee('Facial Glow Promo');

        $this->actingAs($customer)
            ->get(route('customer.catalog', ['type' => 'promo']))
            ->assertOk()
            ->assertSee('Facial Glow Promo');

        $this->actingAs($customer)
            ->post("/account/events/{$event->id}/register")
            ->assertNotFound();

        $this->actingAs($customer)
            ->delete("/account/events/{$event->id}/register")
            ->assertNotFound();
    }

    public function test_admin_can_create_global_promo_campaign(): void
    {
        $admin = User::create(['name' => 'Admin Promo', 'email' => 'admin-promo@example.com', 'role' => 'admin', 'password' => Hash::make('password')]);

        $response = $this->actingAs($admin)->post(route('admin.events.store'), [
            'title' => 'Glowing Ramadhan Special Offer',
            'description' => 'Diskon spesial perawatan dan skincare resmi klinik.',
            'rules' => "Berlaku selama bulan Ramadhan.\nWajib reservasi.",
            'event_start' => now()->addDays(1)->format('Y-m-d H:i'),
            'event_end' => now()->addDays(30)->format('Y-m-d H:i'),
            'button_text' => 'Lihat Promo',
            'is_active' => '1',
            'is_featured' => '1',
        ]);

        $response->assertRedirect(route('admin.events.index'));
        $promo = Event::where('title', 'Glowing Ramadhan Special Offer')->firstOrFail();
        $this->assertTrue($promo->is_active);
        $this->assertTrue($promo->is_featured);

        // Verify detail page displays global promo information
        $detailResponse = $this->get(route('events.show', $promo->slug));
        $detailResponse->assertOk()
            ->assertSee('Glowing Ramadhan Special Offer')
            ->assertSee('Diskon spesial perawatan dan skincare resmi klinik.')
            ->assertSee('Berlaku selama bulan Ramadhan.')
            ->assertSee('Reservasi Jadwal Promo')
            ->assertSee('Tanya Promo via WA')
            ->assertSee('Promo Aktif');
    }
}
