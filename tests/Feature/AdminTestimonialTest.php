<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTestimonialTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_link_testimonial_to_a_treatment(): void
    {
        $this->withoutMiddleware();
        $treatment = Item::create([
            'type' => 'treatment',
            'name' => 'Hydra Facial Deluxe',
            'slug' => 'hydra-facial-deluxe',
            'status' => 'active',
            'normal_price' => 500000,
            'duration_minutes' => 60,
        ]);

        $response = $this->post(route('admin.testimonials.store'), [
            'title' => 'Novi',
            'treatment_id' => $treatment->id,
            'rating' => 5,
            'body' => 'Treatment sangat nyaman.',
            'testimonial_at' => '2026-09-20T14:35',
            'is_published' => '1',
            'is_name_masked' => '1',
            'source' => 'public',
            'is_treatment_verified' => '1',
        ]);

        $response->assertRedirect(route('admin.testimonials.index'));
        $this->assertDatabaseHas('contents', [
            'title' => 'Novi',
            'treatment_id' => $treatment->id,
            'category' => 'Hydra Facial Deluxe',
            'source' => 'admin',
            'is_treatment_verified' => false,
            'testimonial_at' => '2026-09-20 14:35:00',
            'is_name_masked' => true,
        ]);
    }

    public function test_admin_can_filter_testimonials_by_verified_source(): void
    {
        $admin = User::create([
            'name' => 'Admin Testimonial',
            'email' => 'admin-testimonial@example.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
        Testimonial::create([
            'title' => 'Verified Member',
            'body' => 'Saya sudah menjalani treatment.',
            'rating' => 5,
            'source' => 'member',
            'is_treatment_verified' => true,
        ]);
        Testimonial::create([
            'title' => 'Website Visitor',
            'body' => 'Saya ingin berbagi pengalaman.',
            'rating' => 4,
            'source' => 'public',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.testimonials.index', ['source' => 'verified']));

        $response->assertOk()
            ->assertSee('Verified Member')
            ->assertSee('Treatment selesai')
            ->assertDontSee('Website Visitor');
    }
}
