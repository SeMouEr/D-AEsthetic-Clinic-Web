<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\SequenceManagerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SequenceManagerTest extends TestCase
{
    use RefreshDatabase;

    private SequenceManagerService $service;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SequenceManagerService;
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_sequence_manager_normalizes_data_correctly(): void
    {
        // Create fragmented gallery items: sort_orders 2, 5, 9
        GalleryItem::create(['title' => 'Item A', 'category' => 'Before-After', 'sort_order' => 2]);
        GalleryItem::create(['title' => 'Item B', 'category' => 'Before-After', 'sort_order' => 5]);
        GalleryItem::create(['title' => 'Item C', 'category' => 'Before-After', 'sort_order' => 9]);

        $this->service->normalize(GalleryItem::class);

        $orders = GalleryItem::orderBy('id')->pluck('sort_order')->all();
        $this->assertSame([1, 2, 3], $orders);
    }

    public function test_sequence_manager_auto_shifts_on_delete(): void
    {
        $item1 = GalleryItem::create(['title' => 'Item 1', 'category' => 'Before-After', 'sort_order' => 1]);
        $item2 = GalleryItem::create(['title' => 'Item 2', 'category' => 'Before-After', 'sort_order' => 2]);
        $item3 = GalleryItem::create(['title' => 'Item 3', 'category' => 'Before-After', 'sort_order' => 3]);
        $item4 = GalleryItem::create(['title' => 'Item 4', 'category' => 'Before-After', 'sort_order' => 4]);

        // Delete item 2 via admin controller
        $response = $this->actingAs($this->admin)->delete(route('admin.gallery.destroy', $item2));
        $response->assertRedirect(route('admin.gallery.index'));

        // Remaining items: item 1 is 1, item 3 was 3 now 2, item 4 was 4 now 3
        $this->assertSame(1, (int) $item1->fresh()->sort_order);
        $this->assertSame(2, (int) $item3->fresh()->sort_order);
        $this->assertSame(3, (int) $item4->fresh()->sort_order);
    }

    public function test_sequence_manager_inserts_in_middle_and_shifts_others(): void
    {
        $slide1 = HeroSlide::create(['title' => 'Slide 1', 'image_path' => 'slide1.jpg', 'sort_order' => 1, 'is_active' => true]);
        $slide2 = HeroSlide::create(['title' => 'Slide 2', 'image_path' => 'slide2.jpg', 'sort_order' => 2, 'is_active' => true]);

        // Insert new slide at position 1
        $response = $this->actingAs($this->admin)->post(route('admin.hero-slides.store'), [
            'title' => 'New Front Slide',
            'sort_order' => 1,
            'is_active' => '1',
        ]);
        $response->assertRedirect(route('admin.hero-slides.index'));

        $this->assertSame(1, (int) HeroSlide::where('title', 'New Front Slide')->value('sort_order'));
        $this->assertSame(2, (int) $slide1->fresh()->sort_order);
        $this->assertSame(3, (int) $slide2->fresh()->sort_order);
    }

    public function test_sequence_manager_reorders_and_swaps_positions_on_update(): void
    {
        $m1 = TeamMember::create(['name' => 'Dr. Alpha', 'role' => 'Doctor', 'member_type' => 'doctor', 'sort_order' => 1]);
        $m2 = TeamMember::create(['name' => 'Dr. Beta', 'role' => 'Doctor', 'member_type' => 'doctor', 'sort_order' => 2]);
        $m3 = TeamMember::create(['name' => 'Dr. Gamma', 'role' => 'Doctor', 'member_type' => 'doctor', 'sort_order' => 3]);

        // Move Dr. Gamma from 3 to 1
        $this->service->reorder($m3, 1);

        $this->assertSame(1, (int) $m3->fresh()->sort_order);
        $this->assertSame(2, (int) $m1->fresh()->sort_order);
        $this->assertSame(3, (int) $m2->fresh()->sort_order);

        // Move Dr. Gamma from 1 down to 3
        $this->service->reorder($m3->fresh(), 3);

        $this->assertSame(1, (int) $m1->fresh()->sort_order);
        $this->assertSame(2, (int) $m2->fresh()->sort_order);
        $this->assertSame(3, (int) $m3->fresh()->sort_order);
    }

    public function test_validation_prevents_skipping_order_numbers(): void
    {
        GalleryItem::create(['title' => 'Item 1', 'category' => 'Before-After', 'sort_order' => 1]);

        // Currently 1 item exists, max allowed for new item is 2. Trying 99 should fail validation.
        $response = $this->actingAs($this->admin)->post(route('admin.gallery.store'), [
            'title' => 'Bad Item',
            'category' => 'Before-After',
            'sort_order' => 99,
        ]);

        $response->assertSessionHasErrors('sort_order');
    }

    public function test_move_up_and_move_down_in_service(): void
    {
        $m1 = TeamMember::create(['name' => 'Member 1', 'role' => 'Doctor', 'member_type' => 'doctor', 'sort_order' => 1]);
        $m2 = TeamMember::create(['name' => 'Member 2', 'role' => 'Doctor', 'member_type' => 'doctor', 'sort_order' => 2]);
        $m3 = TeamMember::create(['name' => 'Member 3', 'role' => 'Doctor', 'member_type' => 'doctor', 'sort_order' => 3]);

        // Moving m1 up when already at top should return false
        $this->assertFalse($this->service->moveUp($m1));
        $this->assertSame(1, (int) $m1->fresh()->sort_order);

        // Moving m3 down when already at bottom should return false
        $this->assertFalse($this->service->moveDown($m3));
        $this->assertSame(3, (int) $m3->fresh()->sort_order);

        // Move m2 up -> m2 should become 1, m1 becomes 2, m3 stays 3
        $this->assertTrue($this->service->moveUp($m2));
        $this->assertSame(1, (int) $m2->fresh()->sort_order);
        $this->assertSame(2, (int) $m1->fresh()->sort_order);
        $this->assertSame(3, (int) $m3->fresh()->sort_order);

        // Move m2 down -> m1 becomes 1, m2 becomes 2, m3 stays 3
        $this->assertTrue($this->service->moveDown($m2->fresh()));
        $this->assertSame(1, (int) $m1->fresh()->sort_order);
        $this->assertSame(2, (int) $m2->fresh()->sort_order);
        $this->assertSame(3, (int) $m3->fresh()->sort_order);
    }

    public function test_admin_can_move_team_members_up_and_down_via_route(): void
    {
        $m1 = TeamMember::create(['name' => 'Member 1', 'role' => 'Doctor', 'member_type' => 'doctor', 'sort_order' => 1]);
        $m2 = TeamMember::create(['name' => 'Member 2', 'role' => 'Doctor', 'member_type' => 'doctor', 'sort_order' => 2]);

        // Move m2 up via HTTP PATCH
        $response = $this->actingAs($this->admin)->patch(route('admin.team-members.move-up', $m2));
        $response->assertRedirect();

        $this->assertSame(1, (int) $m2->fresh()->sort_order);
        $this->assertSame(2, (int) $m1->fresh()->sort_order);

        // Move m2 down via HTTP PATCH
        $response = $this->actingAs($this->admin)->patch(route('admin.team-members.move-down', $m2->fresh()));
        $response->assertRedirect();

        $this->assertSame(1, (int) $m1->fresh()->sort_order);
        $this->assertSame(2, (int) $m2->fresh()->sort_order);
    }
}
