<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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

        $this->customer = User::create([
            'name' => 'Customer Test',
            'email' => 'customer@example.com',
            'phone' => '081234567892',
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_admin_can_create_category(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Laser Treatment',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('categories', [
            'name' => 'Laser Treatment',
            'type' => 'treatment',
            'slug' => 'laser-treatment',
        ]);
    }

    public function test_admin_can_update_category_name(): void
    {
        $category = Category::create([
            'name' => 'Facial Care',
            'slug' => 'facial-care',
            'type' => 'treatment',
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Advanced Facial Care',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Advanced Facial Care',
            'slug' => 'advanced-facial-care',
        ]);
    }

    public function test_admin_can_delete_unused_category(): void
    {
        $category = Category::create([
            'name' => 'Temporary Category',
            'slug' => 'temporary-category',
            'type' => 'treatment',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect();
        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }

    public function test_admin_can_delete_category_with_treatments_and_unlinks_them(): void
    {
        $category = Category::create([
            'name' => 'Facial Care',
            'slug' => 'facial-care',
            'type' => 'treatment',
        ]);

        $treatment = Treatment::create([
            'name' => 'Hydra Facial',
            'slug' => 'hydra-facial',
            'normal_price' => 500000,
            'duration_minutes' => 60,
            'status' => 'active',
            'category_id' => $category->id,
        ]);

        $treatment->categories()->attach($category->id);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect();
        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);

        // Treatment itself is preserved safely
        $this->assertDatabaseHas('items', [
            'id' => $treatment->id,
            'category_id' => null,
        ]);

        $treatment->refresh();
        $this->assertCount(0, $treatment->categories);
    }

    public function test_admin_can_delete_product_category_and_preserve_unlinked_product(): void
    {
        $category = Category::create([
            'name' => 'Sunscreen & Protection',
            'slug' => 'sunscreen-protection',
            'type' => 'product',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Daily Sunscreen',
            'slug' => 'daily-sunscreen',
            'normal_price' => 59000,
            'stock' => 10,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('items', [
            'id' => $product->id,
            'category_id' => null,
        ]);
        $this->assertDatabaseMissing('category_item', [
            'item_id' => $product->id,
            'category_id' => $category->id,
        ]);
    }

    public function test_customer_cannot_modify_categories(): void
    {
        $category = Category::create([
            'name' => 'Facial Care',
            'slug' => 'facial-care',
            'type' => 'treatment',
        ]);

        $this->actingAs($this->customer)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Hacked Care',
            ])
            ->assertForbidden();

        $this->actingAs($this->customer)
            ->delete(route('admin.categories.destroy', $category))
            ->assertForbidden();
    }
}
