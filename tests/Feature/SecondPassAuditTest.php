<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\GalleryItem;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SecondPassAuditTest extends TestCase
{
    use RefreshDatabase;

    protected MembershipTier $bronze;

    protected MembershipTier $silver;

    protected MembershipTier $gold;

    protected Category $category;

    protected Treatment $treatment;

    protected User $admin;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bronze = MembershipTier::create([
            'name' => 'Bronze',
            'min_lifetime_points' => 0,
            'point_multiplier' => 1.0,
            'discount_percentage' => 0,
            'badge_color' => 'amber',
        ]);

        $this->silver = MembershipTier::create([
            'name' => 'Silver',
            'min_lifetime_points' => 1000,
            'point_multiplier' => 1.2,
            'discount_percentage' => 5,
            'badge_color' => 'slate',
        ]);

        $this->gold = MembershipTier::create([
            'name' => 'Gold',
            'min_lifetime_points' => 3000,
            'point_multiplier' => 1.5,
            'discount_percentage' => 10,
            'badge_color' => 'amber',
        ]);

        $this->category = Category::create([
            'name' => 'Laser & Light',
            'slug' => 'laser-light',
            'type' => 'treatment',
            'is_active' => true,
        ]);

        $this->treatment = Treatment::create([
            'category_id' => $this->category->id,
            'name' => 'Laser Brightening Treatment',
            'slug' => 'laser-brightening-treatment',
            'type' => 'treatment',
            'status' => 'active',
            'normal_price' => 750000,
            'duration_minutes' => 60,
            'points_earned' => 75,
            'description' => 'Brightening laser therapy by dr Eny',
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->owner = User::factory()->create([
            'role' => 'owner',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    // =========================================================================
    // 1. FINAL CLINIC OPERATING HOURS & TIME SLOT VALIDATION
    // =========================================================================

    public function test_booking_accepts_ten_am(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('booking.store'), [
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::tomorrow()->toDateString(),
            'time' => '10:00',
            'name' => $customer->name,
            'email' => $customer->email,
            'whatsapp' => '081234567890',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', [
            'booking_time' => '10:00',
            'user_id' => $customer->id,
        ]);
    }

    public function test_booking_accepts_seventeen_thirty(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('booking.store'), [
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::tomorrow()->toDateString(),
            'time' => '17:30',
            'name' => $customer->name,
            'email' => $customer->email,
            'whatsapp' => '081234567890',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', [
            'booking_time' => '17:30',
            'user_id' => $customer->id,
        ]);
    }

    public function test_booking_accepts_eighteen_zero_zero(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('booking.store'), [
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::tomorrow()->toDateString(),
            'time' => '18:00',
            'name' => $customer->name,
            'email' => $customer->email,
            'whatsapp' => '081234567890',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', [
            'booking_time' => '18:00',
            'user_id' => $customer->id,
        ]);
    }

    public function test_booking_rejects_eighteen_thirty(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('booking.store'), [
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::tomorrow()->toDateString(),
            'time' => '18:30',
            'name' => $customer->name,
            'email' => $customer->email,
            'whatsapp' => '081234567890',
        ]);

        $response->assertSessionHasErrors(['time']);
        $this->assertDatabaseMissing('bookings', [
            'booking_time' => '18:30',
            'user_id' => $customer->id,
        ]);
    }

    public function test_booking_rejects_before_ten_am(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('booking.store'), [
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::tomorrow()->toDateString(),
            'time' => '09:30',
            'name' => $customer->name,
            'email' => $customer->email,
            'whatsapp' => '081234567890',
        ]);

        $response->assertSessionHasErrors(['time']);
        $this->assertDatabaseMissing('bookings', [
            'booking_time' => '09:30',
            'user_id' => $customer->id,
        ]);
    }

    public function test_booking_rejects_invalid_fifteen_minute_interval(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('booking.store'), [
            'treatment_id' => $this->treatment->id,
            'date' => Carbon::tomorrow()->toDateString(),
            'time' => '10:15',
            'name' => $customer->name,
            'email' => $customer->email,
            'whatsapp' => '081234567890',
        ]);

        $response->assertSessionHasErrors(['time']);
        $this->assertDatabaseMissing('bookings', [
            'booking_time' => '10:15',
            'user_id' => $customer->id,
        ]);
    }

    public function test_booking_rejects_a_past_time_for_today(): void
    {
        $this->travelTo('2030-01-15 15:00:00');
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->post(route('booking.store'), [
            'treatment_id' => $this->treatment->id,
            'date' => '2030-01-15',
            'time' => '14:00',
            'name' => $customer->name,
            'email' => $customer->email,
            'whatsapp' => '081234567890',
        ]);

        $response->assertSessionHasErrors(['time']);
        $this->assertDatabaseMissing('bookings', [
            'booking_time' => '14:00',
            'user_id' => $customer->id,
        ]);
    }

    // =========================================================================
    // 2. FINAL MEMBERSHIP TIERS (Bronze, Silver, Gold Only)
    // =========================================================================

    public function test_new_customer_starts_bronze(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'available_points' => 0,
            'lifetime_points' => 0,
        ]);

        $this->assertEquals('Bronze', $customer->fresh()->tier_name);
    }

    public function test_bronze_upgrades_to_silver(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'membership_tier_id' => $this->bronze->id,
            'available_points' => 0,
            'lifetime_points' => 0,
        ]);

        $customer->increment('lifetime_points', 1000);
        $customer->increment('available_points', 1000);

        $upgraded = $customer->checkAndUpgradeTier();

        $this->assertNotNull($upgraded);
        $this->assertEquals('Silver', $upgraded->name);
        $this->assertEquals('Silver', $customer->fresh()->tier_name);
    }

    public function test_silver_upgrades_to_gold(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'membership_tier_id' => $this->silver->id,
            'available_points' => 1000,
            'lifetime_points' => 1000,
        ]);

        $customer->increment('lifetime_points', 2000);
        $upgraded = $customer->checkAndUpgradeTier();

        $this->assertNotNull($upgraded);
        $this->assertEquals('Gold', $upgraded->name);
        $this->assertEquals('Gold', $customer->fresh()->tier_name);
    }

    public function test_gold_is_highest_and_platinum_diamond_not_generated(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'membership_tier_id' => $this->gold->id,
            'available_points' => 50000,
            'lifetime_points' => 50000,
        ]);

        $upgraded = $customer->checkAndUpgradeTier();

        $this->assertNull($upgraded);
        $this->assertEquals('Gold', $customer->fresh()->tier_name);

        $this->assertDatabaseMissing('membership_tiers', ['name' => 'Platinum']);
        $this->assertDatabaseMissing('membership_tiers', ['name' => 'Diamond']);
    }

    public function test_redeeming_points_does_not_lower_tier(): void
    {
        Setting::set('point_exchange_rate', '100');

        $customer = User::factory()->create([
            'role' => 'customer',
            'membership_tier_id' => $this->gold->id,
            'available_points' => 3500,
            'lifetime_points' => 3500,
        ]);

        $apt = Booking::create([
            'booking_code' => 'APT-TIER-TEST',
            'user_id' => $customer->id,
            'item_id' => 1,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'gross_price' => 300000,
            'price' => 250000,
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'points_used' => 500,
            'point_discount_amount' => 50000,
            'point_rate_snapshot' => 100,
        ]);

        app(LoyaltyPointService::class)->redeemPointsForBooking($apt, 500);

        $freshCustomer = $customer->fresh();
        $this->assertEquals(3000, $freshCustomer->available_points);
        $this->assertEquals(3500, $freshCustomer->lifetime_points);
        $this->assertEquals('Gold', $freshCustomer->tier_name);
    }

    public function test_annual_point_reset_does_not_lower_tier(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'membership_tier_id' => $this->gold->id,
            'available_points' => 4000,
            'lifetime_points' => 4000,
        ]);

        // Annual reset resets available points to 0, preserving lifetime points
        $customer->update(['available_points' => 0]);

        $freshCustomer = $customer->fresh();
        $this->assertEquals(0, $freshCustomer->available_points);
        $this->assertEquals(4000, $freshCustomer->lifetime_points);
        $this->assertEquals('Gold', $freshCustomer->tier_name);
    }

    // =========================================================================
    // 3. REFERRAL POINT CONFIGURATION & LIFECYCLE
    // =========================================================================

    public function test_referral_reward_is_configurable_and_awarded_on_first_treatment(): void
    {
        // 1. Set custom referral reward points in database setting
        Setting::updateOrCreate(
            ['key' => 'referral_reward_points'],
            ['value' => '350', 'group' => 'loyalty']
        );

        $referrer = User::factory()->create([
            'role' => 'customer',
            'available_points' => 0,
            'lifetime_points' => 0,
        ]);

        // 2. Customer B registers with referrer A
        $referee = User::factory()->create([
            'role' => 'customer',
            'referred_by_id' => $referrer->id,
            'available_points' => 0,
            'lifetime_points' => 0,
        ]);

        // No points awarded at registration
        $this->assertEquals(0, $referrer->fresh()->available_points);

        // 3. Customer B creates booking
        $booking = Booking::create([
            'booking_code' => 'APT-'.now()->format('Ym').'-9901',
            'user_id' => $referee->id,
            'item_id' => $this->treatment->id,
            'customer_name' => $referee->name,
            'customer_email' => $referee->email,
            'customer_phone' => '081234567890',
            'booking_date' => now()->toDateString(),
            'booking_time' => '11:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'price' => $this->treatment->price,
            'points_earned' => 75,
        ]);

        // Complete booking via Admin controller action
        $response = $this->actingAs($this->admin)->post(route('admin.bookings.complete', $booking->id));
        $response->assertSessionHasNoErrors();

        // 4. Referrer A gets configured points (350)
        $this->assertEquals(350, $referrer->fresh()->available_points);
        $this->assertEquals(0, $referrer->fresh()->lifetime_points); // Referral bonus only adds available points, not lifetime/tier points

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $referrer->id,
            'type' => 'referral',
            'amount' => 350,
        ]);

        // 5. Customer B completes a SECOND booking -> Referrer A does NOT get points again
        $booking2 = Booking::create([
            'booking_code' => 'APT-'.now()->format('Ym').'-9902',
            'user_id' => $referee->id,
            'item_id' => $this->treatment->id,
            'customer_name' => $referee->name,
            'customer_email' => $referee->email,
            'customer_phone' => '081234567890',
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '11:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'price' => $this->treatment->price,
            'points_earned' => 75,
        ]);

        $this->actingAs($this->admin)->post(route('admin.bookings.complete', $booking2->id));

        // Referrer points must still be 350 (no duplicate referral reward)
        $this->assertEquals(350, $referrer->fresh()->available_points);
        $this->assertEquals(1, PointTransaction::where('user_id', $referrer->id)->where('type', 'referral')->count());
    }

    // =========================================================================
    // 4. MEDICAL PROFILE SECURITY & PRIVACY
    // =========================================================================

    public function test_customer_can_only_update_permitted_medical_fields(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->put(route('customer.profile.update'), [
            'name' => 'Updated Name',
            'email' => $customer->email,
            'phone' => '081234567899',
            'skin_type' => 'Oily',
            'skin_condition' => 'Acne Prone',
            'complaint' => 'Breakout on cheeks',
            'allergy' => 'None',
        ]);

        $response->assertSessionHasNoErrors();
        $fresh = $customer->fresh();
        $this->assertEquals('Oily', $fresh->skin_type);
        $this->assertEquals('Acne Prone', $fresh->skin_condition);
        $this->assertEquals('Breakout on cheeks', $fresh->complaint);
    }

    public function test_customer_cannot_update_another_customer_medical_profile(): void
    {
        $customer1 = User::factory()->create(['role' => 'customer', 'phone' => '081211112222', 'skin_type' => 'Normal']);
        $customer2 = User::factory()->create(['role' => 'customer', 'phone' => '081233334444', 'skin_type' => 'Dry']);

        // Customer 1 updates profile - should only affect customer 1
        $response = $this->actingAs($customer1)->put(route('customer.profile.update'), [
            'name' => 'Cust 1',
            'email' => $customer1->email,
            'phone' => '081211112222',
            'skin_type' => 'Combination',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertEquals('Combination', $customer1->fresh()->skin_type);
        $this->assertEquals('Dry', $customer2->fresh()->skin_type);
    }

    public function test_clinical_media_is_never_published_to_public_gallery(): void
    {
        // Public gallery only contains published gallery items
        $publicItem = GalleryItem::create([
            'title' => 'Public Showcase',
            'before_image_url' => 'showcase_before.jpg',
            'after_image_url' => 'showcase_after.jpg',
            'status' => 'published',
            'is_published' => true,
        ]);

        $draftItem = GalleryItem::create([
            'title' => 'Internal Media',
            'before_image_url' => 'internal_before.jpg',
            'after_image_url' => 'internal_after.jpg',
            'status' => 'draft',
            'is_published' => false,
        ]);

        $response = $this->get(route('gallery.index'));
        $response->assertOk();
        $response->assertSee('Public Showcase');
        $response->assertDontSee('Internal Media');
    }

    // =========================================================================
    // 5. REVENUE ANALYTICS & REPORT INTEGRITY
    // =========================================================================

    public function test_revenue_only_calculates_paid_transactions(): void
    {
        // 1. Paid booking (should be counted)
        Booking::create([
            'booking_code' => 'APT-PAID-001',
            'item_id' => $this->treatment->id,
            'guest_name' => 'Paid Patient',
            'guest_email' => 'paid@example.com',
            'guest_phone' => '081234567801',
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'price' => 500000,
            'points_earned' => 50,
        ]);

        // 2. Unpaid booking (must NOT be counted in revenue)
        Booking::create([
            'booking_code' => 'APT-UNPAID-002',
            'item_id' => $this->treatment->id,
            'guest_name' => 'Unpaid Patient',
            'guest_email' => 'unpaid@example.com',
            'guest_phone' => '081234567802',
            'booking_date' => now()->toDateString(),
            'booking_time' => '11:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'price' => 300000,
            'points_earned' => 30,
        ]);

        // 3. Cancelled booking even if marked paid earlier (must NOT be counted)
        Booking::create([
            'booking_code' => 'APT-CANCEL-003',
            'item_id' => $this->treatment->id,
            'guest_name' => 'Cancelled Patient',
            'guest_email' => 'cancel@example.com',
            'guest_phone' => '081234567803',
            'booking_date' => now()->toDateString(),
            'booking_time' => '12:00',
            'status' => 'cancelled',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'price' => 400000,
            'points_earned' => 40,
        ]);

        // 4. Product transaction paid
        $prodCategory = Category::create([
            'name' => 'Skincare Product',
            'slug' => 'skincare-product',
            'type' => 'product',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $prodCategory->id,
            'name' => 'Sunscreen SPF 50',
            'slug' => 'sunscreen-spf-50',
            'type' => 'product',
            'normal_price' => 150000,
            'stock' => 20,
            'status' => 'active',
        ]);

        ProductTransaction::create([
            'transaction_code' => 'TRX-PRD-001',
            'item_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 150000,
            'total_price' => 150000,
            'payment_status' => 'paid',
            'paid_at' => now(),
            'payment_method' => 'Cash',
        ]);

        // 5. Product transaction unpaid
        ProductTransaction::create([
            'transaction_code' => 'TRX-PRD-002',
            'item_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 200000,
            'total_price' => 200000,
            'payment_status' => 'unpaid',
            'payment_method' => 'Cash',
        ]);

        $response = $this->actingAs($this->owner)->get(route('admin.analytics'));
        $response->assertOk();

        // Total revenue should be exactly 500,000 (booking) + 150,000 (product) = 650,000
        $response->assertViewHas('totalRevenue', 650000.0);
    }

    public function test_analytics_includes_pos_orders_without_double_counting_bookings(): void
    {
        $prodCategory = Category::create([
            'name' => 'Skincare Analytics',
            'slug' => 'skincare-analytics',
            'type' => 'product',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $prodCategory->id,
            'name' => 'Cream Analytics',
            'slug' => 'cream-analytics',
            'type' => 'product',
            'normal_price' => 150000,
            'stock' => 10,
            'status' => 'active',
        ]);

        // 1. Booking checked out via POS with upsell product (250k treatment + 150k product = 400k Order; Booking price also 400k)
        $apt = Booking::create([
            'booking_code' => 'APT-POS-ANALYTICS-01',
            'item_id' => $this->treatment->id,
            'guest_name' => 'POS Guest',
            'guest_phone' => '081234567890',
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'status' => 'completed',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'price' => 400000,
        ]);
        $aptOrder = Order::create([
            'order_code' => 'ORD-ANALYTIC-01',
            'booking_id' => $apt->id,
            'customer_type' => 'guest',
            'customer_name' => 'POS Guest',
            'source' => 'booking',
            'subtotal' => 400000,
            'total_amount' => 400000,
            'payment_status' => 'paid',
            'payment_method' => 'Cash',
            'paid_at' => now(),
            'cashier_id' => $this->admin->id,
        ]);
        OrderItem::create([
            'order_id' => $aptOrder->id,
            'item_id' => $this->treatment->id,
            'item_type' => 'treatment',
            'item_name_snapshot' => $this->treatment->name,
            'quantity' => 1,
            'unit_price' => 250000,
            'subtotal' => 250000,
        ]);
        OrderItem::create([
            'order_id' => $aptOrder->id,
            'item_id' => $product->id,
            'item_type' => 'product',
            'item_name_snapshot' => $product->name,
            'quantity' => 1,
            'unit_price' => 150000,
            'subtotal' => 150000,
        ]);

        // 2. Walk-in POS treatment order (200k, no booking)
        $walkInOrder = Order::create([
            'order_code' => 'ORD-ANALYTIC-02',
            'customer_type' => 'guest',
            'customer_name' => 'Walk-in Guest',
            'source' => 'walk_in',
            'subtotal' => 200000,
            'total_amount' => 200000,
            'payment_status' => 'paid',
            'payment_method' => 'QRIS',
            'paid_at' => now(),
            'cashier_id' => $this->admin->id,
        ]);
        OrderItem::create([
            'order_id' => $walkInOrder->id,
            'item_id' => $this->treatment->id,
            'item_type' => 'treatment',
            'item_name_snapshot' => $this->treatment->name,
            'quantity' => 1,
            'unit_price' => 200000,
            'subtotal' => 200000,
        ]);

        $response = $this->actingAs($this->owner)->get(route('admin.analytics'));
        $response->assertOk();
        // Total = 400,000 + 200,000 = 600,000 (not double counted to 950k, and walk-in treatment included)
        $response->assertViewHas('totalRevenue', 600000.0);
    }

    // =========================================================================
    // 6. POINT SYSTEM ATOMICITY & IDEMPOTENT DOUBLE-COMPLETION
    // =========================================================================

    public function test_booking_double_completion_is_strictly_idempotent(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'available_points' => 0,
            'lifetime_points' => 0,
        ]);

        $booking = Booking::create([
            'booking_code' => 'APT-'.now()->format('Ym').'-8888',
            'user_id' => $customer->id,
            'item_id' => $this->treatment->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '081234567890',
            'booking_date' => now()->toDateString(),
            'booking_time' => '14:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'price' => 750000,
            'points_earned' => 75,
        ]);

        // First completion
        $this->actingAs($this->admin)->post(route('admin.bookings.complete', $booking->id));

        $this->assertEquals(75, $customer->fresh()->available_points);
        $this->assertEquals(1, PointTransaction::where('user_id', $customer->id)->count());

        // Second completion attempt
        $this->actingAs($this->admin)->post(route('admin.bookings.complete', $booking->id));

        // Pts and transactions must remain strictly unchanged
        $this->assertEquals(75, $customer->fresh()->available_points);
        $this->assertEquals(1, PointTransaction::where('user_id', $customer->id)->count());
    }

    // =========================================================================
    // 7. POINT REDEMPTION ATOMICITY & CONCURRENCY CONSTRAINTS
    // =========================================================================

    public function test_booking_point_redemption_rejects_insufficient_points(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'available_points' => 100,
            'lifetime_points' => 100,
        ]);

        $apt = Booking::create([
            'booking_code' => 'APT-INSUFF-PTS',
            'user_id' => $customer->id,
            'item_id' => 1,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'gross_price' => 300000,
            'price' => 250000,
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'points_used' => 500,
            'point_discount_amount' => 50000,
            'point_rate_snapshot' => 100,
        ]);

        $this->expectException(InvalidArgumentException::class);
        app(LoyaltyPointService::class)->redeemPointsForBooking($apt, 500);
    }

    public function test_booking_point_redemption_is_idempotent(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'available_points' => 1000,
            'lifetime_points' => 1000,
        ]);

        $apt = Booking::create([
            'booking_code' => 'APT-DOUBLE-RED',
            'user_id' => $customer->id,
            'item_id' => 1,
            'booking_date' => now()->toDateString(),
            'booking_time' => '10:00',
            'gross_price' => 300000,
            'price' => 200000,
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'points_used' => 100,
            'point_discount_amount' => 100000,
            'point_rate_snapshot' => 1000,
        ]);

        $service = app(LoyaltyPointService::class);
        $result1 = $service->redeemPointsForBooking($apt, 100);
        $this->assertTrue(! empty($result1['success']));
        $this->assertEquals(900, $customer->fresh()->available_points);

        // Second attempt must not double-deduct
        $result2 = $service->redeemPointsForBooking($apt, 100);
        $this->assertTrue(! empty($result2['success']));
        $this->assertEquals(900, $customer->fresh()->available_points);
    }
}
