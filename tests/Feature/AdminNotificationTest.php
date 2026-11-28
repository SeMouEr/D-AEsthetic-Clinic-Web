<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_page_displays_unread_and_read_status_correctly(): void
    {
        $admin = User::create([
            'name' => 'Admin Notification Test',
            'email' => 'admin-notification@example.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $unreadNotification = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Booking Online Baru Masuk',
            'message' => 'Ada booking baru yang perlu ditinjau.',
            'type' => 'booking_created',
            'action_url' => route('admin.bookings'),
        ]);

        $readNotification = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Testimoni Lama',
            'message' => 'Testimoni yang sudah ditinjau.',
            'type' => 'admin_testimonial',
            'read_at' => now()->subDay(),
            'action_url' => route('admin.testimonials.index'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.notifications'));

        $response->assertOk();
        // Unread notification should remain unread until explicitly opened or marked as read
        $this->assertNull($unreadNotification->fresh()->read_at);
        $this->assertNotNull($readNotification->fresh()->read_at);
        $response->assertSee('Tandai semua telah dibaca (1)');
        $response->assertSee('Baru');
    }

    public function test_opening_notification_marks_it_as_read_and_redirects(): void
    {
        $admin = User::create([
            'name' => 'Admin Open Test',
            'email' => 'admin-open@example.com',
            'phone' => '081234567892',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $notification = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Booking Baru',
            'message' => 'Detail booking.',
            'type' => 'admin_booking',
            'action_url' => route('admin.bookings'),
        ]);

        $this->assertNull($notification->read_at);

        $response = $this->actingAs($admin)->get(route('admin.notifications.open', $notification->id));

        $response->assertRedirect(route('admin.bookings'));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_marking_single_notification_as_read(): void
    {
        $admin = User::create([
            'name' => 'Admin Mark Read Test',
            'email' => 'admin-mark@example.com',
            'phone' => '081234567893',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $notification = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Testimoni Baru',
            'message' => 'Detail testimoni.',
            'type' => 'admin_testimonial',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.notifications.mark-one-read', $notification->id));

        $response->assertSessionHas('success');
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_marking_all_notifications_as_read(): void
    {
        $admin = User::create([
            'name' => 'Admin Mark All Test',
            'email' => 'admin-mark-all@example.com',
            'phone' => '081234567894',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $notif1 = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Notif 1',
            'message' => 'Desc 1',
            'type' => 'admin_booking',
        ]);

        $notif2 = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Notif 2',
            'message' => 'Desc 2',
            'type' => 'admin_testimonial',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.notifications.mark-read'));

        $response->assertSessionHas('success');
        $this->assertNotNull($notif1->fresh()->read_at);
        $this->assertNotNull($notif2->fresh()->read_at);
    }

    public function test_ajax_marking_single_notification_as_read_returns_json(): void
    {
        $admin = User::create([
            'name' => 'Admin Ajax Single Test',
            'email' => 'admin-ajax-single@example.com',
            'phone' => '081234567895',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $notification = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Booking Baru Ajax',
            'message' => 'Detail booking ajax.',
            'type' => 'admin_booking',
        ]);

        $response = $this->actingAs($admin)->postJson(route('admin.notifications.mark-one-read', $notification->id));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Notifikasi ditandai sebagai telah dibaca.',
                'unread_count' => 0,
            ]);
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_ajax_marking_all_notifications_as_read_returns_json(): void
    {
        $admin = User::create([
            'name' => 'Admin Ajax All Test',
            'email' => 'admin-ajax-all@example.com',
            'phone' => '081234567896',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $notif1 = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Notif 1',
            'message' => 'Desc 1',
            'type' => 'admin_booking',
        ]);

        $notif2 = Notification::create([
            'user_id' => $admin->id,
            'title' => 'Notif 2',
            'message' => 'Desc 2',
            'type' => 'admin_testimonial',
        ]);

        $response = $this->actingAs($admin)->postJson(route('admin.notifications.mark-read'));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Seluruh notifikasi ditandai sebagai telah dibaca.',
                'unread_count' => 0,
            ]);
        $this->assertNotNull($notif1->fresh()->read_at);
        $this->assertNotNull($notif2->fresh()->read_at);
    }

    public function test_new_pending_testimonials_appear_in_the_admin_notification_feed(): void
    {
        $admin = User::create([
            'name' => 'Admin Testimonial Notification',
            'email' => 'admin-testimonial-notification@example.com',
            'phone' => '081234567891',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);
        $testimonial = Testimonial::create([
            'title' => 'Guest Patient',
            'category' => 'Hydra Facial',
            'source' => 'public',
            'rating' => 5,
            'body' => 'Perawatannya nyaman dan hasilnya memuaskan.',
            'is_published' => false,
        ]);
        Testimonial::create([
            'title' => 'Admin Entry',
            'category' => 'Laser Treatment',
            'source' => 'admin',
            'rating' => 5,
            'body' => 'Testimoni yang dimasukkan oleh admin.',
            'is_published' => false,
        ]);
        Testimonial::create([
            'title' => 'Approved Patient',
            'category' => 'Facial',
            'source' => 'member',
            'rating' => 5,
            'body' => 'Testimoni ini sudah disetujui.',
            'is_published' => true,
        ]);

        $response = $this->actingAs($admin)->getJson(route('admin.notifications.poll'));

        $response
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.type', 'admin_testimonial')
            ->assertJsonPath('0.title', 'Testimoni Baru Menunggu Persetujuan')
            ->assertJsonPath('0.message', 'Guest Patient mengirimkan testimoni untuk Hydra Facial dengan rating 5/5.')
            ->assertJsonPath('0.action_url', route('admin.testimonials.index', ['status' => 'pending']));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'source_key' => 'admin_testimonial:'.$testimonial->id,
            'type' => 'admin_testimonial',
            'read_at' => null,
        ]);
        $this->assertDatabaseCount('notifications', 1);

        $this->actingAs($admin)->get(route('admin.testimonials.index'))
            ->assertOk()
            ->assertSee(route('admin.notifications.poll'), false)
            ->assertSee('15000', false);

        $this->actingAs($admin)->getJson(route('admin.notifications.poll'))->assertJsonCount(1);

        $this->actingAs($admin)
            ->getJson(route('admin.notifications.status'))
            ->assertOk()
            ->assertJsonPath('pending_bookings', 0)
            ->assertJsonPath('unread_notifications', 1);

        $this->assertDatabaseCount('notifications', 1);
    }
}
