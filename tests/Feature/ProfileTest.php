<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->owner = User::create([
            'name' => 'Owner User',
            'email' => 'owner@example.com',
            'phone' => '081234567891',
            'role' => 'owner',
            'status' => 'active',
            'password' => Hash::make('password123'),
        ]);

        $this->customer = User::create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'phone' => '081234567892',
            'role' => 'customer',
            'status' => 'active',
            'must_change_password' => false,
            'password' => Hash::make('password123'),
        ]);
    }

    public function test_admin_and_owner_can_view_profile_page(): void
    {
        $responseAdmin = $this->actingAs($this->admin)->get(route('admin.profile'));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('Admin User');
        $responseAdmin->assertSee('admin@example.com');

        $responseOwner = $this->actingAs($this->owner)->get(route('admin.profile'));
        $responseOwner->assertStatus(200);
        $responseOwner->assertSee('Owner User');
    }

    public function test_customer_cannot_access_admin_profile_page(): void
    {
        $response = $this->actingAs($this->customer)->get(route('admin.profile'));
        $response->assertStatus(403);
    }

    public function test_admin_can_update_profile_and_upload_avatar(): void
    {
        Storage::fake('public');

        $avatarFile = UploadedFile::fake()->create('my-avatar.jpg', 500, 'image/jpeg');

        $payload = [
            'name' => 'Admin Updated Name',
            'email' => 'admin.new@example.com',
            'phone' => '089999999999',
            'occupation' => 'Chief Operations Specialist',
            'address' => 'Jl. Merdeka No. 10',
            'avatar' => $avatarFile,
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.profile.update'), $payload);

        $response->assertRedirect(route('admin.profile'));
        $response->assertSessionHas('success');

        $this->admin->refresh();
        $this->assertEquals('Admin Updated Name', $this->admin->name);
        $this->assertEquals('admin.new@example.com', $this->admin->email);
        $this->assertEquals('089999999999', $this->admin->phone);
        $this->assertEquals('Chief Operations Specialist', $this->admin->occupation);
        $this->assertNotNull($this->admin->avatar_url);
        Storage::disk('public')->assertExists($this->admin->avatar_url);
    }

    public function test_admin_cannot_upload_avatar_exceeding_source_limit(): void
    {
        Storage::fake('public');

        $largeFile = UploadedFile::fake()->create('oversized.jpg', 21000, 'image/jpeg');

        $payload = [
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'avatar' => $largeFile,
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.profile.update'), $payload);

        $response->assertSessionHasErrors('avatar');
    }

    public function test_customer_can_update_medical_profile_and_upload_avatar(): void
    {
        Storage::fake('public');

        $avatarFile = UploadedFile::fake()->create('customer-avatar.webp', 500, 'image/webp');

        $response = $this->actingAs($this->customer)->put(route('customer.profile.update'), [
            'name' => $this->customer->name,
            'email' => $this->customer->email,
            'phone' => $this->customer->phone,
            'gender' => 'female',
            'address' => 'Jl. Melati No. 12',
            'skin_type' => 'Kombinasi',
            'skin_condition' => 'Acne prone',
            'complaint' => 'Kulit mudah kemerahan dan beruntusan.',
            'allergy' => 'Alergi alkohol 70%.',
            'avatar' => $avatarFile,
        ]);

        $response->assertRedirect(route('customer.profile'));
        $response->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertSame('Jl. Melati No. 12', $this->customer->address);
        $this->assertSame('Kombinasi', $this->customer->skin_type);
        $this->assertSame('Acne prone', $this->customer->skin_condition);
        $this->assertSame('Kulit mudah kemerahan dan beruntusan.', $this->customer->complaint);
        $this->assertSame('Alergi alkohol 70%.', $this->customer->allergy);
        $this->assertNotNull($this->customer->avatar_url);
        Storage::disk('public')->assertExists($this->customer->avatar_url);

        $this->actingAs($this->customer)->get(route('customer.profile'))
            ->assertSee('Jl. Melati No. 12')
            ->assertSee('Kulit mudah kemerahan dan beruntusan.')
            ->assertSee('Alergi alkohol 70%.');
    }

    public function test_admin_can_change_password_with_correct_current_password(): void
    {
        $payload = [
            'current_password' => 'password123',
            'password' => 'newsecretpass123',
            'password_confirmation' => 'newsecretpass123',
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.profile.password'), $payload);

        $response->assertRedirect(route('admin.profile'));
        $response->assertSessionHas('success');

        $this->admin->refresh();
        $this->assertTrue(Hash::check('newsecretpass123', $this->admin->password));
    }

    public function test_admin_cannot_change_password_with_wrong_current_password(): void
    {
        $payload = [
            'current_password' => 'wrongpassword',
            'password' => 'newsecretpass123',
            'password_confirmation' => 'newsecretpass123',
        ];

        $response = $this->actingAs($this->admin)->put(route('admin.profile.password'), $payload);

        $response->assertSessionHasErrors('current_password');
    }

    public function test_customer_can_view_and_update_own_profile_and_password(): void
    {
        $viewResponse = $this->actingAs($this->customer)->get(route('customer.profile'));
        $viewResponse->assertStatus(200);

        $updateResponse = $this->actingAs($this->customer)->put(route('customer.profile.update'), [
            'name' => 'Customer Updated',
            'email' => 'customer.new@example.com',
            'phone' => '087777777777',
        ]);
        $updateResponse->assertRedirect(route('customer.profile'));
        $updateResponse->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertEquals('Customer Updated', $this->customer->name);

        $passResponse = $this->actingAs($this->customer)->put(route('customer.profile.password'), [
            'current_password' => 'password123',
            'password' => 'customerpass999',
            'password_confirmation' => 'customerpass999',
        ]);
        $passResponse->assertRedirect(route('customer.profile'));
        $passResponse->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertTrue(Hash::check('customerpass999', $this->customer->password));
    }
}
