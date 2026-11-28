<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TestimonialTreatmentSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_treatment_search_returns_matching_active_treatments(): void
    {
        $activeTreatment = Item::create([
            'type' => 'treatment',
            'name' => 'Hydra Facial Deluxe',
            'slug' => 'hydra-facial-deluxe',
            'status' => 'active',
            'normal_price' => 500000,
        ]);
        Item::create([
            'type' => 'treatment',
            'name' => 'Hydra Facial Lama',
            'slug' => 'hydra-facial-lama',
            'status' => 'archived',
            'normal_price' => 500000,
        ]);

        $this->getJson(route('testimonials.treatments.search', ['q' => 'hydra']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $activeTreatment->id)
            ->assertJsonPath('0.name', 'Hydra Facial Deluxe');
    }

    public function test_submitted_testimonial_uses_the_selected_treatment_record(): void
    {
        $this->travelTo('2026-09-26 18:00:00');
        $customer = User::create([
            'name' => 'Test Customer',
            'email' => 'testimonial-customer@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
        $treatment = Item::create([
            'type' => 'treatment',
            'name' => 'PRP Acne',
            'slug' => 'prp-acne',
            'status' => 'active',
            'normal_price' => 500000,
        ]);

        $response = $this->actingAs($customer)->post(route('testimonials.store'), [
            'name' => 'Test Customer',
            'treatment' => 'PRP Acne',
            'treatment_id' => $treatment->id,
            'rating' => 5,
            'review' => 'Pelayanan dan hasil perawatan sangat memuaskan.',
        ]);

        $response
            ->assertRedirect()
            ->assertSessionHas('testimonial_success')
            ->assertSessionHas('testimonial_submitted.name', 'Test Customer')
            ->assertSessionHas('testimonial_submitted.treatment', 'PRP Acne')
            ->assertSessionHas('testimonial_submitted.rating', 5)
            ->assertSessionHas('testimonial_submitted.date', '26/09/2026 18:00');

        $this->assertDatabaseHas('contents', [
            'type' => 'testimonial',
            'treatment_id' => $treatment->id,
            'category' => 'PRP Acne',
            'source' => 'member',
            'is_treatment_verified' => false,
        ]);
    }

    public function test_guest_testimonial_is_classified_as_a_public_website_submission(): void
    {
        $this->travelTo('2026-09-26 12:30:00');

        $this->post(route('testimonials.store'), [
            'name' => 'Guest Patient',
            'rating' => 5,
            'review' => 'Pelayanan klinik sangat ramah dan nyaman.',
            'source' => 'admin',
            'is_treatment_verified' => true,
            'testimonial_at' => '2020-01-01T00:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('contents', [
            'type' => 'testimonial',
            'title' => 'Guest Patient',
            'source' => 'public',
            'is_treatment_verified' => false,
            'author_id' => null,
            'testimonial_at' => '2026-09-26 12:30:00',
        ]);
    }

    public function test_member_testimonial_is_verified_when_the_selected_treatment_was_completed(): void
    {
        $this->travelTo('2026-09-26 13:45:00');
        $customer = User::create([
            'name' => 'Completed Patient',
            'email' => 'completed-patient@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
        $treatment = Item::create([
            'type' => 'treatment',
            'name' => 'Laser Toning',
            'slug' => 'laser-toning',
            'status' => 'active',
            'normal_price' => 500000,
        ]);
        Booking::create([
            'booking_code' => 'APT-TESTIMONIAL-VERIFIED-001',
            'user_id' => $customer->id,
            'item_id' => $treatment->id,
            'booking_date' => '2026-09-20',
            'booking_time' => '13:00',
            'duration_minutes' => 60,
            'status' => 'completed',
            'price' => 500000,
        ]);

        $this->actingAs($customer)->post(route('testimonials.store'), [
            'name' => 'Completed Patient',
            'treatment_id' => $treatment->id,
            'rating' => 5,
            'review' => 'Hasil laser toning sangat memuaskan.',
        ])->assertRedirect();

        $this->assertDatabaseHas('contents', [
            'type' => 'testimonial',
            'title' => 'Completed Patient',
            'treatment_id' => $treatment->id,
            'source' => 'member',
            'is_treatment_verified' => true,
            'author_id' => $customer->id,
            'testimonial_at' => '2026-09-26 13:45:00',
        ]);
    }
}
