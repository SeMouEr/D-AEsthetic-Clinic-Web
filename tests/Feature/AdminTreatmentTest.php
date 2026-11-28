<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTreatmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    private User $customer;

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

        $this->owner = User::create([
            'name' => 'Owner Test',
            'email' => 'owner@example.com',
            'phone' => '081234567891',
            'role' => 'owner',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Test',
            'email' => 'customer@example.com',
            'phone' => '081234567892',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_admin_and_owner_can_view_treatments_index(): void
    {
        $category = Category::create([
            'name' => 'Facial Care',
            'slug' => 'facial-care',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        Treatment::create([
            'category_id' => $category->id,
            'name' => 'Signature Facial Glow',
            'slug' => 'signature-facial-glow',
            'type' => 'treatment',
            'normal_price' => 350000,
            'duration_minutes' => 60,
            'points_earned' => 35,
            'status' => 'active',
        ]);

        $responseAdmin = $this->actingAs($this->admin)->get(route('admin.treatments.index'));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('Signature Facial Glow');
        $responseAdmin->assertSee('Facial Care');

        $responseOwner = $this->actingAs($this->owner)->get(route('admin.treatments.index'));
        $responseOwner->assertStatus(200);
        $responseOwner->assertSee('Signature Facial Glow');
    }

    public function test_treatment_form_keeps_category_selection_separate_from_category_management(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.treatments.index'));

        $response->assertOk()
            ->assertSee('id="btn-manage-categories-treatment"', false)
            ->assertSee('Pilih satu atau lebih kategori treatment...')
            ->assertSee('x-teleport="body"', false)
            ->assertSee('CUSTOM CONFIRMATION MODAL (Arsipkan / Hapus)')
            ->assertDontSee('Kelola / Buat Kategori')
            ->assertDontSee('+ Buat Kategori Sekarang');
    }

    public function test_customer_cannot_access_admin_treatments(): void
    {
        $response = $this->actingAs($this->customer)->get(route('admin.treatments.index'));
        $response->assertStatus(403);
    }

    public function test_admin_can_create_treatment_with_inline_category_and_image(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('treatment.jpg', 600, 'image/jpeg');

        $payload = [
            'name' => 'Laser Carbon Peel',
            'new_category_name' => 'Laser Rejuvenation',
            'normal_price' => 750000,
            'promo_price' => 599000,
            'promo_start' => now()->subDay()->format('Y-m-d'),
            'promo_end' => now()->addDays(7)->format('Y-m-d'),
            'duration_minutes' => 45,
            'points_earned' => 75,
            'staff_type' => 'Dokter',
            'downtime' => '1 hari',
            'suitable_for' => 'Kulit kusam dan berpori besar',
            'frequency' => '3-4 minggu sekali',
            'description' => 'Laser treatment untuk mencerahkan dan mengecilkan pori.',
            'image_file' => $file,
            'is_featured' => '1',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.treatments.store'), $payload);

        $response->assertRedirect(route('admin.treatments.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'name' => 'Laser Rejuvenation',
            'type' => 'treatment',
        ]);

        $this->assertDatabaseHas('items', [
            'name' => 'Laser Carbon Peel',
            'slug' => 'laser-carbon-peel',
            'type' => 'treatment',
            'normal_price' => 750000,
            'promo_price' => 599000,
            'duration_minutes' => 45,
            'points_earned' => 75,
            'downtime' => '1 hari',
            'suitable_for' => 'Kulit kusam dan berpori besar',
            'frequency' => '3-4 minggu sekali',
            'is_featured' => 1,
            'status' => 'active',
            'staff_type' => 'Dokter',
        ]);

        $this->assertDatabaseHas('items', [
            'name' => 'Laser Carbon Peel',
            'staff_type' => 'Dokter',
        ]);
    }

    public function test_treatment_defaults_to_beautician_and_rejects_legacy_staff_types(): void
    {
        $payload = [
            'name' => 'Default Beautician Treatment',
            'normal_price' => 250000,
            'duration_minutes' => 45,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.treatments.store'), $payload);

        $response->assertRedirect(route('admin.treatments.index'));
        $this->assertDatabaseHas('items', [
            'name' => 'Default Beautician Treatment',
            'staff_type' => 'Beautician',
        ]);

        $invalidResponse = $this->actingAs($this->admin)->post(route('admin.treatments.store'), [
            ...$payload,
            'name' => 'Invalid Staff Type Treatment',
            'staff_type' => 'Dokter Spesialis Kulit',
        ]);

        $invalidResponse->assertSessionHasErrors('staff_type');
        $this->assertDatabaseMissing('items', ['name' => 'Invalid Staff Type Treatment']);
    }

    public function test_admin_can_update_treatment_and_promo_pricing(): void
    {
        $category = Category::create([
            'name' => 'Acne Care',
            'slug' => 'acne-care',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Acne Deep Cleanse',
            'slug' => 'acne-deep-cleanse',
            'type' => 'treatment',
            'normal_price' => 400000,
            'duration_minutes' => 60,
            'points_earned' => 40,
            'status' => 'active',
        ]);

        $payload = [
            'name' => 'Acne Deep Cleanse Pro',
            'category_id' => $category->id,
            'normal_price' => 450000,
            'promo_price' => 399000,
            'promo_start' => now()->format('Y-m-d'),
            'promo_end' => now()->addDays(5)->format('Y-m-d'),
            'duration_minutes' => 75,
            'points_earned' => 45,
            'downtime' => 'Tidak ada',
            'suitable_for' => 'Kulit berjerawat',
            'frequency' => '2 minggu sekali',
            'description' => 'Updated acne formula and cleansing procedure.',
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.treatments.update', $treatment), $payload);

        $response->assertRedirect(route('admin.treatments.index'));
        $this->assertDatabaseHas('items', [
            'id' => $treatment->id,
            'name' => 'Acne Deep Cleanse Pro',
            'normal_price' => 450000,
            'promo_price' => 399000,
            'duration_minutes' => 75,
        ]);
    }

    public function test_admin_can_toggle_featured_status(): void
    {
        $treatment = Treatment::create([
            'name' => 'Feature Test',
            'slug' => 'feature-test',
            'type' => 'treatment',
            'normal_price' => 200000,
            'duration_minutes' => 30,
            'is_featured' => false,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->patch(route('admin.treatments.toggle-featured', $treatment));

        $response->assertRedirect(route('admin.treatments.index'));
        $this->assertDatabaseHas('items', [
            'id' => $treatment->id,
            'is_featured' => 1,
        ]);
    }

    public function test_admin_can_toggle_featured_status_via_json_without_redirect(): void
    {
        $treatment = Treatment::create([
            'name' => 'Async Feature Test',
            'slug' => 'async-feature-test',
            'type' => 'treatment',
            'normal_price' => 200000,
            'duration_minutes' => 30,
            'is_featured' => false,
            'status' => 'active',
        ]);

        $addResponse = $this->actingAs($this->admin)
            ->patchJson(route('admin.treatments.toggle-featured', $treatment));

        $addResponse->assertOk()
            ->assertExactJson([
                'success' => true,
                'is_featured' => true,
                'message' => 'Status featured treatment berhasil diperbarui.',
                'featured_count' => 1,
                'max_featured' => 8,
            ]);
        $this->assertDatabaseHas('items', [
            'id' => $treatment->id,
            'is_featured' => 1,
        ]);

        $removeResponse = $this->patchJson(route('admin.treatments.toggle-featured', $treatment));

        $removeResponse->assertOk()
            ->assertExactJson([
                'success' => true,
                'is_featured' => false,
                'message' => 'Status featured treatment berhasil diperbarui.',
                'featured_count' => 0,
                'max_featured' => 8,
            ]);
        $this->assertDatabaseHas('items', [
            'id' => $treatment->id,
            'is_featured' => 0,
        ]);
    }

    public function test_admin_cannot_toggle_featured_when_limit_of_eight_is_reached(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            Treatment::create([
                'name' => "Treatment {$i}",
                'slug' => "treatment-{$i}",
                'type' => 'treatment',
                'normal_price' => 100000,
                'duration_minutes' => 30,
                'is_featured' => true,
                'status' => 'active',
            ]);
        }

        $ninthTreatment = Treatment::create([
            'name' => 'Ninth Treatment',
            'slug' => 'ninth-treatment',
            'type' => 'treatment',
            'normal_price' => 100000,
            'duration_minutes' => 30,
            'is_featured' => false,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)
            ->patchJson(route('admin.treatments.toggle-featured', $ninthTreatment));

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'is_featured' => false,
                'featured_count' => 8,
                'max_featured' => 8,
            ]);

        $this->assertDatabaseHas('items', [
            'id' => $ninthTreatment->id,
            'is_featured' => 0,
        ]);
    }

    public function test_featured_toggle_prevents_full_page_form_submission(): void
    {
        Treatment::create([
            'name' => 'Async UI Test',
            'slug' => 'async-ui-test',
            'type' => 'treatment',
            'normal_price' => 200000,
            'duration_minutes' => 30,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.treatments.index'));

        $response->assertSee('@submit.prevent="toggleFeatured(', false)
            ->assertSee("Accept: 'application/json'", false)
            ->assertSee('featuredToggleLoading[', false);
    }

    public function test_admin_can_archive_and_restore_treatment(): void
    {
        $treatment = Treatment::create([
            'name' => 'Archive Test',
            'slug' => 'archive-test',
            'type' => 'treatment',
            'normal_price' => 250000,
            'duration_minutes' => 45,
            'status' => 'active',
        ]);

        // Archive
        $responseArchive = $this->actingAs($this->admin)->patch(route('admin.treatments.archive', $treatment));
        $responseArchive->assertRedirect(route('admin.treatments.index'));
        $this->assertDatabaseHas('items', [
            'id' => $treatment->id,
            'status' => 'archived',
        ]);

        // Restore
        $responseRestore = $this->actingAs($this->admin)->patch(route('admin.treatments.restore', $treatment));
        $responseRestore->assertRedirect(route('admin.treatments.index'));
        $this->assertDatabaseHas('items', [
            'id' => $treatment->id,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_delete_treatment_without_booking_history(): void
    {
        $treatment = Treatment::create([
            'name' => 'Delete Test',
            'slug' => 'delete-test',
            'type' => 'treatment',
            'normal_price' => 250000,
            'duration_minutes' => 45,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.treatments.destroy', $treatment));

        $response->assertRedirect(route('admin.treatments.index'));
        $this->assertDatabaseMissing('items', ['id' => $treatment->id]);
    }

    public function test_archived_treatment_is_hidden_from_public_pages_and_booking(): void
    {
        $category = Category::create([
            'name' => 'Body Care',
            'slug' => 'body-care',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $activeTreatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Visible Active Treatment',
            'slug' => 'visible-active-treatment',
            'type' => 'treatment',
            'normal_price' => 300000,
            'duration_minutes' => 60,
            'status' => 'active',
        ]);

        $archivedTreatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Hidden Archived Treatment',
            'slug' => 'hidden-archived-treatment',
            'type' => 'treatment',
            'normal_price' => 500000,
            'duration_minutes' => 60,
            'status' => 'archived',
        ]);

        // Public Treatment List
        $responsePublicList = $this->get(route('treatments.index'));
        $responsePublicList->assertStatus(200);
        $responsePublicList->assertSee('Visible Active Treatment');
        $responsePublicList->assertDontSee('Hidden Archived Treatment');

        // Public Treatment Show - Archived should 404
        $responsePublicShowArchived = $this->get(route('treatments.show', $archivedTreatment->slug));
        $responsePublicShowArchived->assertStatus(404);

        // Booking page
        $responseBooking = $this->get(route('booking'));
        $responseBooking->assertStatus(200);
        $responseBooking->assertSee('Visible Active Treatment');
        $responseBooking->assertDontSee('Hidden Archived Treatment');
    }

    public function test_admin_cannot_upload_treatment_image_exceeding_source_limit(): void
    {
        Storage::fake('public');

        // Create fake file of 21 MB (> 20 MB source limit)
        $oversizedFile = UploadedFile::fake()->create('huge-photo.jpg', 21000, 'image/jpeg');

        $payload = [
            'name' => 'Oversized Treatment Photo',
            'new_category_name' => 'Body Care',
            'normal_price' => 300000,
            'duration_minutes' => 60,
            'image_file' => $oversizedFile,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.treatments.store'), $payload);

        $response->assertSessionHasErrors('image_file');
        $this->assertDatabaseMissing('items', [
            'name' => 'Oversized Treatment Photo',
        ]);
    }

    public function test_admin_can_assign_multiple_categories_to_treatment(): void
    {
        $cat1 = Category::create([
            'name' => 'Facial Care',
            'slug' => 'facial-care',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $cat2 = Category::create([
            'name' => 'Paket Bundling',
            'slug' => 'paket-bundling',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $payload = [
            'name' => 'Paket Glowing Bersama',
            'category_ids' => [$cat1->id, $cat2->id],
            'normal_price' => 750000,
            'duration_minutes' => 90,
            'points_earned' => 75,
            'status' => 'active',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.treatments.store'), $payload);

        $response->assertRedirect(route('admin.treatments.index'));
        $response->assertSessionHas('success');

        $treatment = Treatment::where('name', 'Paket Glowing Bersama')->first();
        $this->assertNotNull($treatment);
        $this->assertEquals($cat1->id, $treatment->category_id);

        // Verify category_item pivot records
        $this->assertDatabaseHas('category_item', [
            'item_id' => $treatment->id,
            'category_id' => $cat1->id,
        ]);
        $this->assertDatabaseHas('category_item', [
            'item_id' => $treatment->id,
            'category_id' => $cat2->id,
        ]);
        $this->assertCount(2, $treatment->categories);
        $this->assertContains('Facial Care', $treatment->category_names);
        $this->assertContains('Paket Bundling', $treatment->category_names);
    }

    public function test_admin_can_update_treatment_with_multi_categories_and_inline_new_category(): void
    {
        $cat1 = Category::create([
            'name' => 'Acne Solution',
            'slug' => 'acne-solution',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $treatment = Treatment::create([
            'category_id' => $cat1->id,
            'name' => 'Acne Clear Express',
            'slug' => 'acne-clear-express',
            'type' => 'treatment',
            'normal_price' => 250000,
            'duration_minutes' => 45,
            'status' => 'active',
        ]);
        $treatment->categories()->sync([$cat1->id]);

        $cat2 = Category::create([
            'name' => 'Paket Hemat',
            'slug' => 'paket-hemat',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $updatePayload = [
            'name' => 'Acne Clear Express Plus',
            'category_ids' => [$cat2->id],
            'new_category_name' => 'Special Care',
            'normal_price' => 280000,
            'duration_minutes' => 50,
            'status' => 'active',
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.treatments.update', $treatment), $updatePayload);

        $response->assertRedirect(route('admin.treatments.index'));
        $treatment->refresh();

        $this->assertEquals('Acne Clear Express Plus', $treatment->name);

        $newCategory = Category::where('name', 'Special Care')->first();
        $this->assertNotNull($newCategory);

        $this->assertDatabaseHas('category_item', [
            'item_id' => $treatment->id,
            'category_id' => $cat2->id,
        ]);
        $this->assertDatabaseHas('category_item', [
            'item_id' => $treatment->id,
            'category_id' => $newCategory->id,
        ]);
    }

    public function test_treatment_with_multiple_categories_is_visible_on_public_catalog(): void
    {
        $catFacial = Category::create([
            'name' => 'Facial Care',
            'slug' => 'facial-care',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $catPaket = Category::create([
            'name' => 'Paket Treatment',
            'slug' => 'paket-treatment',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $treatment = Treatment::create([
            'category_id' => $catFacial->id,
            'name' => 'Complete Bridal Package',
            'slug' => 'complete-bridal-package',
            'type' => 'treatment',
            'normal_price' => 1200000,
            'duration_minutes' => 120,
            'status' => 'active',
        ]);
        $treatment->categories()->sync([$catFacial->id, $catPaket->id]);

        $response = $this->get(route('treatments.index'));
        $response->assertStatus(200);
        $response->assertSee('Complete Bridal Package');
        $response->assertSee('Facial Care');
        $response->assertSee('Paket Treatment');

        $detailResponse = $this->get(route('treatments.show', $treatment->slug));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Facial Care');
        $detailResponse->assertSee('Paket Treatment');
    }
}
