<?php

namespace Tests\Feature;

use App\Models\MembershipTier;
use App\Models\Testimonial;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_only_displays_featured_active_treatments(): void
    {
        Treatment::create([
            'name' => 'Featured Facial',
            'slug' => 'featured-facial',
            'type' => 'treatment',
            'normal_price' => 350000,
            'duration_minutes' => 60,
            'points_earned' => 35,
            'is_featured' => true,
            'status' => 'active',
        ]);

        Treatment::create([
            'name' => 'Regular Facial',
            'slug' => 'regular-facial',
            'type' => 'treatment',
            'normal_price' => 250000,
            'duration_minutes' => 45,
            'points_earned' => 25,
            'is_featured' => false,
            'status' => 'active',
        ]);

        $response = $this->get(route('home'));

        $response->assertSee('Featured Facial');
        $response->assertDontSee('Regular Facial');
    }

    public function test_homepage_does_not_display_active_treatments_when_none_are_featured(): void
    {
        Treatment::create([
            'name' => 'Unfeatured Facial',
            'slug' => 'unfeatured-facial',
            'type' => 'treatment',
            'normal_price' => 250000,
            'duration_minutes' => 45,
            'points_earned' => 25,
            'is_featured' => false,
            'status' => 'active',
        ]);

        $response = $this->get(route('home'));

        $response->assertDontSee('Unfeatured Facial');
        $response->assertSee('Belum ada treatment yang tersedia.');
    }

    public function test_homepage_displays_the_testimonial_date_and_time(): void
    {
        Testimonial::create([
            'title' => 'Patient Testimonial',
            'body' => 'Pelayanan klinik sangat ramah.',
            'rating' => 5,
            'is_published' => true,
            'testimonial_at' => '2026-09-20 14:35:00',
        ]);

        $response = $this->get(route('home'));

        $response->assertSee('20/09/2026 14:35');
    }

    public function test_homepage_masks_testimonial_name_when_enabled(): void
    {
        Testimonial::create([
            'title' => 'Patient Testimonial',
            'body' => 'Pelayanan klinik sangat ramah.',
            'rating' => 5,
            'is_published' => true,
            'is_name_masked' => true,
        ]);

        $response = $this->get(route('home'));

        $response->assertSee('P****** T**********');
        $response->assertDontSee('Patient Testimonial');
    }

    public function test_homepage_membership_preview_uses_live_lifetime_point_tier_gaps(): void
    {
        MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'discount_percentage' => 0,
            'perks' => ['Akses katalog reward'],
        ]);
        MembershipTier::create([
            'name' => 'Silver',
            'min_lifetime_points' => 2000,
            'discount_percentage' => 5,
            'perks' => ['Diskon 5% produk skincare'],
        ]);
        MembershipTier::create([
            'name' => 'Gold',
            'min_lifetime_points' => 5000,
            'discount_percentage' => 10,
            'perks' => ['Akses ruang VIP'],
        ]);

        $response = $this->get(route('home'));

        $response->assertSee('Semua member mulai dari Bronze.');
        $response->assertSee('Bonus pendaftaran dan referral tidak menambah poin untuk kenaikan tier.');
        $response->assertSee('Rentang tier: 0–1.999 poin Lifetime.');
        $response->assertSee('Mulai 2.000 poin Lifetime');
        $response->assertSee('Rentang tier: 2.000–4.999 poin Lifetime.');
        $response->assertSee('Mulai 5.000 poin Lifetime');
        $response->assertSee('Rentang tier: 5.000 poin Lifetime ke atas.');
        $response->assertSee('Bronze Member');
        $response->assertDontSee('belanja/tahun');
        $response->assertDontSee('Gold Member</span>');
    }

    public function test_customer_home_displays_registered_referral_count(): void
    {
        $referrer = User::factory()->create(['name' => 'Referrer Member']);

        User::factory()->create([
            'name' => 'Teman Terdaftar',
            'referred_by_id' => $referrer->id,
        ]);

        $response = $this->actingAs($referrer)->get(route('customer.home'));

        $response->assertOk();
        $response->assertSee('Teman Terdaftar:');
        $response->assertSee('1 Orang');
    }
}
