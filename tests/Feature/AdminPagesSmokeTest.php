<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cms_pages_render_successfully(): void
    {
        $admin = User::create([
            'name' => 'Admin Smoke Test',
            'email' => 'admin-smoke@example.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $routes = [
            'admin.products.index',
            'admin.events.index',
            'admin.gallery.index',
            'admin.testimonials.index',
            'admin.faq.index',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($admin)->get(route($routeName));

            $response->assertOk();

            if ($routeName === 'admin.events.index') {
                $response
                    ->assertSee('Promo')
                    ->assertOk();
            }
        }
    }
}
