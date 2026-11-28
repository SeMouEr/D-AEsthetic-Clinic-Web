<?php

namespace Tests\Feature;

use App\Models\HeroSlide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminHeroSlideTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_homepage_displays_hero_slides(): void
    {
        HeroSlide::create([
            'title' => 'Glowing Luxury Skin',
            'subtitle' => 'Special Experience',
            'image_path' => 'https://example.com/slide.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Glowing Luxury Skin');
        $response->assertSee('Special Experience');
    }

    public function test_admin_can_view_hero_slides_index(): void
    {
        HeroSlide::create([
            'title' => 'Slide Test 1',
            'image_path' => 'https://example.com/slide1.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.hero-slides.index'));

        $response->assertStatus(200);
        $response->assertSee('Slide Test 1');
        $response->assertSee('Hero Slider Homepage');
    }

    public function test_admin_can_create_hero_slide(): void
    {
        Storage::fake('public');

        for ($i = 1; $i <= 4; $i++) {
            HeroSlide::create([
                'title' => "Slide {$i}",
                'image_path' => "slide-{$i}.jpg",
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }

        $file = UploadedFile::fake()->create('banner.jpg', 500, 'image/jpeg');
        $originalFile = UploadedFile::fake()->create('banner-original.jpg', 500, 'image/jpeg');

        $response = $this->actingAs($this->admin)->post(route('admin.hero-slides.store'), [
            'title' => 'New Banner Promotion',
            'subtitle' => 'Limited Offer',
            'badge' => 'Exclusive',
            'description' => 'Great treatment discount for this week.',
            'image_file' => $file,
            'original_image_file' => $originalFile,
            'cta_text' => 'Book Now',
            'cta_link' => '/booking',
            'sort_order' => 5,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.hero-slides.index'));
        $this->assertDatabaseHas('hero_slides', [
            'title' => 'New Banner Promotion',
            'subtitle' => 'Limited Offer',
            'sort_order' => 5,
            'is_active' => true,
        ]);

        $slide = HeroSlide::where('title', 'New Banner Promotion')->firstOrFail();
        $this->assertNotNull($slide->original_image_path);
        Storage::disk('public')->assertExists($slide->original_image_path);
    }

    public function test_admin_can_update_hero_slide(): void
    {
        $slide = HeroSlide::create([
            'title' => 'Old Title',
            'image_path' => 'https://example.com/old.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        HeroSlide::create([
            'title' => 'Second Slide',
            'image_path' => 'https://example.com/second.jpg',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.hero-slides.update', $slide), [
            'title' => 'Updated Banner Title',
            'subtitle' => 'New Subtitle',
            'image_url' => 'https://example.com/new.jpg',
            'sort_order' => 2,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.hero-slides.index'));
        $this->assertDatabaseHas('hero_slides', [
            'id' => $slide->id,
            'title' => 'Updated Banner Title',
            'sort_order' => 2,
        ]);
    }

    public function test_admin_can_toggle_hero_slide_status(): void
    {
        $slide = HeroSlide::create([
            'title' => 'Toggle Test',
            'image_path' => 'https://example.com/toggle.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.hero-slides.toggle', $slide));

        $response->assertStatus(302);
        $this->assertDatabaseHas('hero_slides', [
            'id' => $slide->id,
            'is_active' => false,
        ]);
    }

    public function test_admin_can_delete_hero_slide(): void
    {
        $slide = HeroSlide::create([
            'title' => 'Delete Test',
            'image_path' => 'https://example.com/delete.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.hero-slides.destroy', $slide));

        $response->assertRedirect(route('admin.hero-slides.index'));
        $this->assertDatabaseMissing('hero_slides', [
            'id' => $slide->id,
        ]);
    }
}
