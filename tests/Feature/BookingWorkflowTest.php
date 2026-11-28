<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Item;
use App\Models\TeamMember;
use App\Models\Treatment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Treatment $treatment;

    private TeamMember $teamMember;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Clinic',
            'email' => 'admin@example.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Member',
            'email' => 'member@example.com',
            'phone' => '081298765432',
            'role' => 'customer',
            'status' => 'active',
            'must_change_password' => false,
            'available_points' => 100,
            'lifetime_points' => 100,
            'password' => Hash::make('password'),
        ]);

        $category = Category::create([
            'name' => 'Facial Treatment',
            'slug' => 'facial-treatment',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $this->treatment = Treatment::create([
            'category_id' => $category->id,
            'name' => 'Hydra Facial Deluxe',
            'slug' => 'hydra-facial-deluxe',
            'type' => 'treatment',
            'status' => 'active',
            'normal_price' => 399000,
            'promo_price' => null,
            'duration_minutes' => 60,
            'points_earned' => 150,
            'description' => 'Treatment pembersih komedo mendalam dan hidrasi.',
        ]);

        $this->teamMember = TeamMember::create([
            'name' => 'dr. Ummi Hani',
            'role' => 'Dokter Penanggung Jawab',
            'member_type' => 'doctor',
            'is_active' => true,
        ]);
    }

    public function test_guest_can_create_booking_and_gets_pending_status(): void
    {
        $response = $this->postJson(route('booking.store'), [
            'treatment_slug' => $this->treatment->slug,
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::tomorrow()->format('Y-m-d'),
            'time' => '13:00',
            'name' => 'Guest Siti',
            'whatsapp' => '085211223344',
            'email' => 'siti@example.com',
            'notes' => 'Kulit sensitif dan mudah kemerahan.',
        ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'booking_code',
            'whatsapp_url',
            'booking' => ['id', 'code', 'treatment', 'date', 'time', 'price'],
        ]);
        $this->assertStringContainsString(
            'Saya ingin mengonfirmasi permohonan booking treatment saya',
            urldecode($response->json('whatsapp_url')),
        );

        $this->assertDatabaseHas('bookings', [
            'guest_name' => 'Guest Siti',
            'guest_phone' => '085211223344',
            'guest_email' => 'siti@example.com',
            'item_id' => $this->treatment->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'price' => 399000,
        ]);
    }

    public function test_authenticated_customer_can_create_booking_linked_to_user(): void
    {
        $response = $this->actingAs($this->customer)->postJson(route('booking.store'), [
            'treatment_slug' => $this->treatment->slug,
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::tomorrow()->format('Y-m-d'),
            'time' => '14:30',
            'name' => $this->customer->name,
            'whatsapp' => $this->customer->phone,
            'email' => $this->customer->email,
            'notes' => 'Reservasi member rutin bulanan.',
        ]);

        $response->assertOk();
        $response->assertJsonPath(
            'redirect_url',
            route('customer.booking.show', $response->json('booking.id')),
        );
        $this->assertDatabaseHas('bookings', [
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);
    }

    public function test_admin_payments_page_shows_booking_net_price(): void
    {
        Booking::create([
            'booking_code' => 'APT-'.now()->format('Ym').'-9001',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '13:00',
            'status' => 'completed',
            'gross_price' => 399000,
            'price' => 399000,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.payments'));

        $response->assertOk();
        $response->assertSee('data-sort-num="399000"', false);
        $response->assertSee('Rp 399.000');
    }

    public function test_admin_payments_page_explains_zero_net_price_fully_covered_by_points(): void
    {
        Booking::create([
            'booking_code' => 'APT-'.now()->format('Ym').'-9002',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '13:30',
            'status' => 'completed',
            'gross_price' => 175000,
            'price' => 0,
            'points_used' => 175,
            'point_discount_amount' => 175000,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.payments'));

        $response->assertOk();
        $response->assertSee('data-sort-num="0"', false);
        $response->assertSee('Rp 0');
        $response->assertSee('Potongan -Rp 175.000 (175 Poin)');
        $response->assertDontSee('Sebelum potongan');
    }

    public function test_customer_can_submit_optional_before_treatment_photo_with_complaint(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->customer)->postJson(route('booking.store'), [
            'treatment_slug' => $this->treatment->slug,
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::tomorrow()->format('Y-m-d'),
            'time' => '15:00',
            'name' => $this->customer->name,
            'whatsapp' => $this->customer->phone,
            'email' => $this->customer->email,
            'notes' => 'Keluhan kulit kering dan kemerahan di pipi.',
            'before_photo' => UploadedFile::fake()->create('before.webp', 500, 'image/webp'),
        ]);

        $response->assertOk();

        $booking = Booking::where('booking_code', $response->json('booking_code'))->firstOrFail();
        $this->assertSame('Keluhan kulit kering dan kemerahan di pipi.', $booking->customer_notes);
        $this->assertNotNull($booking->before_photo_path);
        Storage::disk('local')->assertExists($booking->before_photo_path);
    }

    public function test_admin_can_upload_private_after_treatment_photo(): void
    {
        Storage::fake('local');

        $booking = Booking::create([
            'booking_code' => 'APT-202609-0090',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '13:00',
            'status' => 'confirmed',
            'price' => 399000,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.bookings.after-photo', $booking->id), [
            'after_photo' => UploadedFile::fake()->create('after.webp', 500, 'image/webp'),
        ]);

        $response->assertRedirect(route('admin.bookings.show', $booking->id));

        $booking->refresh();
        $this->assertNotNull($booking->after_photo_path);
        Storage::disk('local')->assertExists($booking->after_photo_path);
    }

    public function test_admin_can_upload_before_photo(): void
    {
        Storage::fake('local');

        $booking = Booking::create([
            'booking_code' => 'APT-202609-0090B',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '13:00',
            'status' => 'confirmed',
            'price' => 399000,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.bookings.before-photo', $booking->id), [
            'before_photo' => UploadedFile::fake()->create('before.webp', 500, 'image/webp'),
        ]);

        $response->assertRedirect(route('admin.bookings.show', $booking->id));

        $booking->refresh();
        $this->assertNotNull($booking->before_photo_path);
        Storage::disk('local')->assertExists($booking->before_photo_path);
    }

    public function test_admin_can_view_and_filter_bookings(): void
    {
        $apt1 = Booking::create([
            'booking_code' => 'APT-202609-0091',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '10:00',
            'status' => 'pending',
            'price' => 399000,
        ]);
        $apt1->forceFill(['created_at' => Carbon::parse('2026-09-30 09:15:00')])->save();

        $apt2 = Booking::create([
            'booking_code' => 'APT-202609-0092',
            'guest_name' => 'Rina Sasmita',
            'guest_phone' => '081399887766',
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '15:00',
            'status' => 'confirmed',
            'price' => 399000,
            'payment_status' => 'paid',
        ]);
        $apt2->forceFill(['created_at' => Carbon::parse('2026-09-30 10:20:00')])->save();

        $response = $this->actingAs($this->admin)->get(route('admin.bookings'));
        $response->assertOk();
        $response->assertSee('APT-202609-0091');
        $response->assertSee('APT-202609-0092');
        $response->assertSee('Jadwal Treatment');
        $response->assertSee('Waktu Booking');
        $response->assertSee('09:15 WIB');
        $response->assertSee('10:00 WIB');
        $response->assertSee('Waktu Booking (Terbaru)');
        $response->assertSee('Waktu Booking (Terlama)');
        $response->assertSee('Jadwal Treatment (Paling Awal)');
        $response->assertSee('Jadwal Treatment (Paling Akhir)');
        $response->assertSee('data-sort-booking="'.$apt1->created_at->timestamp.'"', false);
        $response->assertSee('data-sort-treatment="'.Carbon::parse($apt1->booking_date->format('Y-m-d').' '.$apt1->booking_time)->timestamp.'"', false);

        // Test filter by status
        $responseFilter = $this->actingAs($this->admin)->get(route('admin.bookings', ['status' => 'pending']));
        $responseFilter->assertOk();
        $responseFilter->assertSee('APT-202609-0091');
        $responseFilter->assertDontSee('APT-202609-0092');
    }

    public function test_admin_can_confirm_pending_booking_without_assigning_staff_or_room(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-202609-0093',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '11:00',
            'status' => 'pending',
            'price' => 399000,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.bookings.confirm', $booking->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'confirmed',
            'team_member_id' => null,
            'room_name' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'booking_confirmed',
            'source_key' => "booking:{$booking->id}:booking_confirmed",
        ]);
    }

    public function test_admin_can_reject_booking_with_reason(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-202609-0094',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '12:00',
            'status' => 'pending',
            'price' => 399000,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.bookings.reject', $booking->id), [
            'rejection_reason' => 'Dokter ada jadwal operasi mendadak di RS.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'rejected',
            'rejection_reason' => 'Dokter ada jadwal operasi mendadak di RS.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'booking_rejected',
            'source_key' => "booking:{$booking->id}:booking_rejected",
        ]);
    }

    public function test_admin_can_complete_booking_and_customer_receives_points(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-202609-0095',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '13:00',
            'status' => 'confirmed',
            'price' => 399000,
            'points_earned' => 150,
            'payment_status' => 'unpaid',
        ]);

        $initialPoints = $this->customer->fresh()->available_points;

        $response = $this->actingAs($this->admin)->post(route('admin.bookings.complete', $booking->id));

        $response->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);

        // Customer points should be increased by 150
        $this->assertEquals($initialPoints + 150, $this->customer->fresh()->available_points);
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->customer->id,
            'amount' => 150,
            'direction' => 'credit',
            'source' => 'Booking',
        ]);
    }

    public function test_admin_can_create_manual_booking(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.bookings.store'), [
            'customer' => 'Budi Santoso',
            'phone' => '081233445566',
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::today()->format('Y-m-d'),
            'time' => '16:00',
            'payment' => 'paid',
            'team_member_id' => $this->teamMember->id,
            'room_name' => 'Ruang Tindakan 01',
            'notes' => 'Walk-in pasien langsung datang ke resepsionis.',
        ]);

        $response->assertRedirect(route('admin.bookings'));
        $this->assertDatabaseHas('bookings', [
            'guest_name' => 'Budi Santoso',
            'guest_phone' => '081233445566',
            'item_id' => $this->treatment->id,
            'team_member_id' => $this->teamMember->id,
            'room_name' => 'Ruang Tindakan 01',
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);
    }

    public function test_admin_can_create_manual_booking_for_selected_registered_member(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.bookings.store'), [
            'customer_type' => 'member',
            'user_id' => $this->customer->id,
            'customer' => $this->customer->name,
            'phone' => $this->customer->phone,
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::today()->format('Y-m-d'),
            'time' => '15:00',
            'payment' => 'paid',
            'notes' => 'Booking member terpilih lewat dropdown.',
        ]);

        $response->assertRedirect(route('admin.bookings'));

        $booking = Booking::where('customer_notes', 'Booking member terpilih lewat dropdown.')->firstOrFail();
        $this->assertSame($this->customer->id, $booking->user_id);
        $this->assertNull($booking->guest_name);
        $this->assertNull($booking->guest_phone);
        $this->assertDatabaseHas('orders', [
            'booking_id' => $booking->id,
            'user_id' => $this->customer->id,
            'customer_type' => 'member',
            'customer_name' => $this->customer->name,
        ]);
    }

    public function test_admin_can_create_manual_booking_explicitly_as_non_member_guest(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.bookings.store'), [
            'customer_type' => 'guest',
            'customer' => 'Keluarga Pasien Non-Member',
            'phone' => $this->customer->phone,
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::today()->format('Y-m-d'),
            'time' => '16:30',
            'payment' => 'unpaid',
            'notes' => 'Booking non-member eksplisit.',
        ]);

        $response->assertRedirect(route('admin.bookings'));

        $booking = Booking::where('customer_notes', 'Booking non-member eksplisit.')->firstOrFail();
        $this->assertNull($booking->user_id);
        $this->assertSame('Keluarga Pasien Non-Member', $booking->guest_name);
        $this->assertSame($this->customer->phone, $booking->guest_phone);
    }

    public function test_admin_manual_booking_requires_user_id_when_member_mode_selected(): void
    {
        $response = $this->actingAs($this->admin)->from(route('admin.bookings'))->post(route('admin.bookings.store'), [
            'customer_type' => 'member',
            'customer' => '',
            'phone' => '',
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::today()->format('Y-m-d'),
            'time' => '15:00',
        ]);

        $response->assertRedirect(route('admin.bookings'));
        $response->assertSessionHasErrors(['user_id']);
    }

    public function test_admin_bookings_page_renders_member_and_non_member_booking_controls(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.bookings'));

        $response->assertOk();
        $response->assertSee('Cari / Pilih Member');
        $response->assertSee('Belum Member (Tamu)');
        $response->assertSee($this->customer->name);
    }

    public function test_customer_can_request_reschedule_and_admin_approves(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-202609-0096',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '10:00',
            'status' => 'confirmed',
            'price' => 399000,
        ]);

        $newDate = Carbon::tomorrow()->addDay()->format('Y-m-d');
        $newTime = '14:30';

        // 1. Customer requests reschedule
        $rescheduleResponse = $this->actingAs($this->customer)->post(route('customer.booking.reschedule', $booking->id), [
            'new_date' => $newDate,
            'new_time' => $newTime,
            'reason' => 'Ada dinas kerja mendadak.',
        ]);

        $rescheduleResponse->assertRedirect();
        $fresh = $booking->fresh();
        $this->assertEquals('pending', $fresh->reschedule_status);
        $this->assertEquals($newDate, $fresh->reschedule_requested_date->format('Y-m-d'));
        $this->assertEquals($newTime, $fresh->reschedule_requested_time);
        $this->assertEquals('Ada dinas kerja mendadak.', $fresh->reschedule_reason);

        // 2. Admin approves reschedule
        $adminApproveResponse = $this->actingAs($this->admin)->post(route('admin.bookings.reschedule', $booking->id), [
            'new_date' => $newDate,
            'new_time' => $newTime,
        ]);

        $adminApproveResponse->assertRedirect();
        $freshApproved = $booking->fresh();
        $this->assertEquals($newDate, $freshApproved->booking_date->format('Y-m-d'));
        $this->assertEquals($newTime, $freshApproved->booking_time);
        $this->assertEquals('approved', $freshApproved->reschedule_status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'booking_rescheduled',
            'source_key' => "booking:{$booking->id}:booking_rescheduled",
        ]);
    }

    public function test_customer_can_cancel_pending_booking(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-202609-0097',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '11:00',
            'status' => 'pending',
            'price' => 399000,
        ]);

        $response = $this->actingAs($this->customer)->post(route('customer.booking.cancel', $booking->id), [
            'reason' => 'Sakit / Kondisi kesehatan',
            'note' => 'Sedang demam tinggi.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'pending',
            'cancellation_status' => 'pending',
        ]);

        $approvalResponse = $this->actingAs($this->admin)->post(
            route('admin.bookings.cancellation.approve', $booking->id)
        );

        $approvalResponse->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'cancelled',
            'cancellation_status' => 'approved',
        ]);
    }

    public function test_admin_can_update_payment_status(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-202609-0098',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::today(),
            'booking_time' => '15:00',
            'status' => 'confirmed',
            'price' => 399000,
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.bookings.payment', $booking->id), [
            'payment_status' => 'paid',
            'payment_method' => 'Debit Mandiri',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'payment_status' => 'paid',
            'payment_method' => 'Debit Mandiri',
        ]);

        $this->assertSame('Paid', $booking->fresh()->paymentStatus);
        $this->actingAs($this->customer)
            ->get(route('customer.booking.show', $booking->id))
            ->assertOk()
            ->assertSee('Lunas');
    }

    public function test_cannot_book_today_when_all_slots_have_passed(): void
    {
        Carbon::setTestNow(Carbon::today(config('app.timezone'))->setTime(21, 0, 0));

        $response = $this->post(route('booking.store'), [
            'treatment_slug' => $this->treatment->slug,
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::today(config('app.timezone'))->toDateString(),
            'time' => '18:00',
            'name' => 'John Doe',
            'whatsapp' => '081234567890',
            'email' => 'john@example.com',
        ]);

        $response->assertSessionHasErrors(['date', 'time']);

        Carbon::setTestNow();
    }

    public function test_admin_can_reject_customer_reschedule_request(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-202609-0099',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '10:00',
            'status' => 'confirmed',
            'price' => 399000,
        ]);

        $this->actingAs($this->customer)->post(route('customer.booking.reschedule', $booking->id), [
            'new_date' => Carbon::tomorrow()->addDay()->format('Y-m-d'),
            'new_time' => '15:00',
            'reason' => 'Perlu waktu sore.',
        ]);

        $this->assertEquals('pending', $booking->fresh()->reschedule_status);

        $response = $this->actingAs($this->admin)->post(
            route('admin.bookings.reschedule.reject', $booking->id)
        );

        $response->assertRedirect();
        $fresh = $booking->fresh();
        $this->assertEquals('rejected', $fresh->reschedule_status);
        $this->assertEquals('10:00', $fresh->booking_time);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'booking_reschedule_rejected',
            'source_key' => "booking:{$booking->id}:booking_reschedule_rejected",
        ]);

        $this->actingAs($this->customer)
            ->get(route('customer.booking.show', $booking->id))
            ->assertOk()
            ->assertSee('Permohonan Reschedule Tidak Disetujui');
    }

    public function test_admin_can_reject_cancellation_request(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-202609-0100',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '11:00',
            'status' => 'confirmed',
            'price' => 399000,
        ]);

        $this->actingAs($this->customer)->post(route('customer.booking.cancel', $booking->id), [
            'reason' => 'Salah jadwal',
            'note' => 'Ingin batalkan saja.',
        ]);

        $this->assertEquals('pending', $booking->fresh()->cancellation_status);

        $response = $this->actingAs($this->admin)->post(
            route('admin.bookings.cancellation.reject', $booking->id)
        );

        $response->assertRedirect();
        $fresh = $booking->fresh();
        $this->assertEquals('rejected', $fresh->cancellation_status);
        $this->assertEquals('confirmed', $fresh->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'booking_cancellation_rejected',
            'source_key' => "booking:{$booking->id}:booking_cancellation_rejected",
        ]);

        $this->actingAs($this->customer)
            ->get(route('customer.booking.show', $booking->id))
            ->assertOk()
            ->assertSee('Permohonan Pembatalan Tidak Disetujui');
    }

    public function test_admin_show_booking_page_renders_action_boxes_without_error(): void
    {
        $booking = Booking::create([
            'booking_code' => 'APT-202609-0101',
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '11:00',
            'status' => 'confirmed',
            'gross_price' => 500000,
            'price' => 450000,
            'points_used' => 50,
            'point_discount_amount' => 50000,
            'cancellation_status' => 'pending',
            'cancellation_reason' => 'Keperluan mendesak',
            'reschedule_status' => 'pending',
            'reschedule_requested_date' => Carbon::tomorrow()->addDays(2),
            'reschedule_requested_time' => '14:00',
            'reschedule_reason' => 'Mau pindah hari',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking->id));

        $response->assertOk();
        $response->assertSee('Permohonan Pembatalan dari Pasien');
        $response->assertSee('Permohonan Reschedule dari Pasien');
        $response->assertSee('Biaya Treatment (Gross)');
        $response->assertSee('Rp 500.000');
    }

    public function test_admin_can_add_item_to_booking_and_recalculate_totals(): void
    {
        $booking = Booking::create([
            'booking_code' => Booking::generateBookingCode(),
            'user_id' => $this->customer->id,
            'item_id' => $this->treatment->id,
            'booking_date' => Carbon::tomorrow(),
            'booking_time' => '10:00',
            'status' => 'confirmed',
            'price' => $this->treatment->normal_price,
            'gross_price' => $this->treatment->normal_price,
            'duration_minutes' => 60,
            'points_earned' => 150,
            'payment_status' => 'unpaid',
        ]);

        $product = Item::create([
            'name' => 'Sunscreen SPF 50',
            'slug' => 'sunscreen-spf-50',
            'type' => 'product',
            'status' => 'active',
            'normal_price' => 150000,
            'stock' => 10,
            'points_earned' => 50,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.bookings.items.store', $booking->id), [
            'item_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertCount(2, $booking->items);
        $expectedGross = 399000 + (150000 * 2);
        $this->assertEquals($expectedGross, (float) $booking->gross_price);
        $this->assertEquals($expectedGross, (float) $booking->price);

        // Test removing the product item
        $productItem = $booking->items()->where('item_id', $product->id)->first();
        $removeResponse = $this->actingAs($this->admin)->delete(route('admin.bookings.items.destroy', [$booking->id, $productItem->id]));
        $removeResponse->assertRedirect();

        $booking->refresh();
        $this->assertCount(1, $booking->items);
        $this->assertEquals(399000, (float) $booking->gross_price);
    }
}
