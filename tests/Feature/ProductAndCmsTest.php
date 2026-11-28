<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Content;
use App\Models\Faq;
use App\Models\HeroSlide;
use App\Models\MembershipTier;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductAndCmsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private MembershipTier $classicTier;

    private MembershipTier $silverTier;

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

        $this->classicTier = MembershipTier::create([
            'name' => 'Classic',
            'badge_color' => 'amber',
            'min_lifetime_points' => 0,
            'discount_percentage' => 0,
            'perks' => ['Tier dasar'],
            'description' => 'Tier Awal',
        ]);

        $this->silverTier = MembershipTier::create([
            'name' => 'Silver',
            'badge_color' => 'slate',
            'min_lifetime_points' => 50,
            'discount_percentage' => 5,
            'perks' => ['Diskon 5%'],
            'description' => 'Tier Silver',
        ]);

        $this->customer = User::create([
            'name' => 'Siti Member',
            'email' => 'siti@example.com',
            'phone' => '089876543210',
            'role' => 'customer',
            'status' => 'active',
            'membership_tier_id' => $this->classicTier->id,
            'available_points' => 0,
            'lifetime_points' => 0,
            'password' => Hash::make('password'),
        ]);
    }

    public function test_public_can_view_active_products_with_whatsapp_order_link(): void
    {
        Product::create([
            'name' => 'Glow Brightening Serum',
            'slug' => 'glow-brightening-serum',
            'normal_price' => 175000,
            'stock' => 20,
            'description' => 'Serum pencerah kulit berformula vitamin C murni.',
            'status' => 'active',
        ]);

        Product::create([
            'name' => 'Archived Night Cream',
            'slug' => 'archived-night-cream',
            'normal_price' => 210000,
            'stock' => 0,
            'status' => 'archived',
        ]);

        $response = $this->get(route('products.index'));

        $response->assertStatus(200);
        $response->assertSee('Glow Brightening Serum');
        $response->assertSee('175000');
        $response->assertDontSee('Archived Night Cream');

        // Test WhatsApp CTA and template structure
        $response->assertSee('https://wa.me/6282322999336');
        $response->assertSee('Pesan via WA');
    }

    public function test_public_can_open_product_detail_with_long_description_and_benefits(): void
    {
        $product = Product::create([
            'name' => 'Detail Hydrating Serum',
            'slug' => 'detail-hydrating-serum',
            'normal_price' => 225000,
            'stock' => 12,
            'size' => '30 ml',
            'description' => 'Serum hidrasi dengan penjelasan panjang untuk membantu menjaga skin barrier dan kenyamanan kulit sehari-hari.',
            'benefits' => ['Menjaga kelembapan kulit', 'Membantu memperkuat skin barrier'],
            'status' => 'active',
        ]);

        $response = $this->get(route('products.show', $product->slug));

        $response->assertOk();
        $response->assertSee('Detail Hydrating Serum');
        $response->assertSee('Serum hidrasi dengan penjelasan panjang');
        $response->assertSee('Menjaga kelembapan kulit');
        $response->assertSee('30 ml');
    }

    public function test_admin_can_toggle_product_featured_status_and_archiving_removes_featured_status(): void
    {
        $product = Product::create([
            'name' => 'Featured Test Serum',
            'slug' => 'featured-test-serum',
            'normal_price' => 175000,
            'stock' => 20,
            'status' => 'active',
            'is_featured' => false,
        ]);

        $featuredResponse = $this->actingAs($this->admin)
            ->patchJson(route('admin.products.toggle-featured', $product));

        $featuredResponse
            ->assertOk()
            ->assertJsonPath('is_featured', true);
        $this->assertDatabaseHas('items', [
            'id' => $product->id,
            'is_featured' => 1,
            'status' => 'active',
        ]);

        $archiveResponse = $this->actingAs($this->admin)
            ->patch(route('admin.products.toggle-archive', $product));

        $archiveResponse->assertSessionHas('success', 'Produk berhasil diarsipkan.');
        $this->assertDatabaseHas('items', [
            'id' => $product->id,
            'is_featured' => 0,
            'status' => 'archived',
        ]);

        $homepageResponse = $this->get(route('home'));
        $homepageResponse->assertDontSee('Featured Test Serum');
    }

    public function test_cashier_can_execute_manual_product_transaction_and_award_loyalty_points(): void
    {
        $product = Product::create([
            'name' => 'Sunscreen Invisible UV Shield',
            'slug' => 'sunscreen-invisible-uv-shield',
            'normal_price' => 150000,
            'stock' => 10,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.products.transactions.store'), [
            'user_id' => $this->customer->id,
            'item_id' => $product->id,
            'quantity' => 2,
            'payment_method' => 'QRIS',
            'notes' => 'Pembelian langsung di kasir klinik',
        ]);

        $response->assertRedirect(route('admin.products.transactions'));
        $response->assertSessionHas('success');

        // Stock decreased: 10 - 2 = 8
        $this->assertEquals(8, $product->fresh()->stock);

        // Transaction recorded: 2 * 150.000 = 300.000
        $this->assertDatabaseHas('product_transactions', [
            'user_id' => $this->customer->id,
            'admin_id' => $this->admin->id,
            'item_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 150000,
            'total_price' => 300000,
            'payment_method' => 'QRIS',
        ]);

        // Points awarded: 300.000 / 10.000 = 30 points
        $customer = $this->customer->fresh();
        $this->assertEquals(30, $customer->available_points);
        $this->assertEquals(30, $customer->lifetime_points);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $this->customer->id,
            'type' => 'product',
            'amount' => 30,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->admin->id,
            'actor_name' => $this->admin->name,
        ]);
    }

    public function test_customer_tier_is_automatically_upgraded_when_points_threshold_is_met(): void
    {
        $product = Product::create([
            'name' => 'Premium Facial Kit Set',
            'slug' => 'premium-facial-kit-set',
            'normal_price' => 600000,
            'stock' => 5,
            'status' => 'active',
        ]);

        // 600.000 will award 60 points, exceeding Silver tier threshold of 50 points
        $response = $this->actingAs($this->admin)->post(route('admin.products.transactions.store'), [
            'user_id' => $this->customer->id,
            'item_id' => $product->id,
            'quantity' => 1,
            'payment_method' => 'Cash',
        ]);

        $response->assertRedirect(route('admin.products.transactions'));

        $customer = $this->customer->fresh();
        $this->assertEquals(60, $customer->available_points);
        $this->assertEquals(60, $customer->lifetime_points);
        $this->assertEquals($this->silverTier->id, $customer->membership_tier_id);
    }

    public function test_cashier_transaction_fails_if_stock_is_insufficient(): void
    {
        $product = Product::create([
            'name' => 'Acne Spot Gel',
            'slug' => 'acne-spot-gel',
            'normal_price' => 85000,
            'stock' => 1,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.products.transactions.store'), [
            'user_id' => $this->customer->id,
            'item_id' => $product->id,
            'quantity' => 3,
            'payment_method' => 'Cash',
        ]);

        $response->assertSessionHasErrors(['quantity']);
        $this->assertEquals(1, $product->fresh()->stock);
    }

    public function test_promo_route_redirects_to_events(): void
    {
        $response = $this->get(route('promos.index'));
        $response->assertRedirect('/events');
    }

    public function test_customer_can_submit_testimonial_and_requires_admin_approval(): void
    {
        $response = $this->actingAs($this->customer)->post(route('testimonials.store'), [
            'name' => 'Siti Member',
            'rating' => 5,
            'review' => 'Kulit wajah jadi jauh lebih cerah dan glowing setelah 3 sesi perawatan!',
            'treatment' => 'Hydra Facial Deluxe',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('testimonial_success');

        $this->assertDatabaseHas('contents', [
            'type' => 'testimonial',
            'title' => 'Siti Member',
            'is_published' => false,
            'rating' => 5,
        ]);

        // The submitted review is shown only as a private session preview while pending.
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertSee('Preview ulasan yang dikirim');
        $this->assertFalse(Testimonial::approved()->where('title', 'Siti Member')->exists());

        // Admin approves the testimonial
        $testimonial = Testimonial::where('title', 'Siti Member')->first();
        $this->actingAs($this->admin)->patch(route('admin.testimonials.approve', $testimonial));

        $this->assertTrue((bool) $testimonial->fresh()->is_published);

        // Make it featured to ensure visibility on home
        $this->actingAs($this->admin)->patch(route('admin.testimonials.toggle-featured', $testimonial));
        $this->assertTrue((bool) $testimonial->fresh()->is_featured);

        // Now appears on public home
        $approvedHomeResponse = $this->get(route('home'));
        $approvedHomeResponse->assertSee('Kulit wajah jadi jauh lebih cerah dan glowing');
    }

    public function test_faq_and_gallery_public_pages_accessible(): void
    {
        Content::create([
            'type' => 'faq',
            'title' => 'Apakah treatment laser sakit?',
            'body' => 'Sebelum tindakan akan diaplikasikan anestesi topikal sehingga sangat nyaman.',
            'category' => 'Treatment',
            'is_published' => true,
        ]);

        Content::create([
            'type' => 'gallery',
            'title' => 'Hasil Acne Scar Treatment',
            'body' => 'Perubahan tekstur kulit setelah 4x tindakan fractional laser.',
            'category' => 'Before-After',
            'is_published' => true,
        ]);

        $faqResponse = $this->get(route('faq.index'));
        $faqResponse->assertStatus(200);
        $faqResponse->assertSee('Apakah treatment laser sakit?');

        $galleryResponse = $this->get(route('gallery.index'));
        $galleryResponse->assertStatus(200);
        $galleryResponse->assertSee('Hasil Acne Scar Treatment');
    }

    public function test_admin_products_index_renders_with_crop_modal_and_preview_elements(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.products.index'));

        $response->assertStatus(200);
        $response->assertSee('Live Preview (1:1)');
        $response->assertSee('Atur Crop Foto Produk');
        $response->assertSee('800 × 800 px');
        $response->assertSee('@click.stop', false);
    }

    public function test_product_category_count_in_manager_uses_product_category_foreign_key(): void
    {
        $category = Category::create([
            'name' => 'Serum & Essence',
            'slug' => 'serum-essence',
            'type' => 'product',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Hydrating Serum',
            'slug' => 'hydrating-serum',
            'normal_price' => 125000,
            'stock' => 10,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.products.index'));

        $response->assertOk();
        $response->assertSee('products_count\\u0022:1', false);
        $response->assertSee('Serum &amp; Essence (1 item)', false);
    }

    public function test_admin_can_store_and_update_product_with_image(): void
    {
        Storage::fake('public');

        $image = UploadedFile::fake()->create('sunscreen.webp', 500, 'image/webp');

        $storeResponse = $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'UV Defense Sunscreen SPF 50',
            'normal_price' => '120.000',
            'stock' => 25,
            'image_file' => $image,
        ]);

        $storeResponse->assertRedirect(route('admin.products.index'));
        $product = Product::where('name', 'UV Defense Sunscreen SPF 50')->first();
        $this->assertNotNull($product);
        $this->assertSame('120000.00', (string) $product->normal_price);
        $this->assertNotNull($product->image_url);
        Storage::disk('public')->assertExists($product->image_url);

        $updatedImage = UploadedFile::fake()->create('sunscreen-new.webp', 600, 'image/webp');
        $updateResponse = $this->actingAs($this->admin)->put(route('admin.products.update', $product), [
            'name' => 'UV Defense Sunscreen SPF 50 PA++++',
            'normal_price' => 135000,
            'stock' => 30,
            'image_file' => $updatedImage,
        ]);

        $updateResponse->assertRedirect(route('admin.products.index'));
        $product->refresh();
        $this->assertEquals('UV Defense Sunscreen SPF 50 PA++++', $product->name);
        Storage::disk('public')->assertExists($product->image_url);
    }

    public function test_admin_product_store_with_expired_date_creates_fefo_batch_and_update_preserves_stock(): void
    {
        $expiredDate = now()->addMonths(8)->toDateString();

        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Serum Retinol FEFO',
            'normal_price' => 240000,
            'stock' => 15,
            'expired_date' => $expiredDate,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'Serum Retinol FEFO')->firstOrFail();
        $this->assertEquals(15, $product->stock);
        $batch = $product->batches()->first();
        $this->assertNotNull($batch);
        $this->assertEquals(15, $batch->stock);
        $this->assertSame($expiredDate, $batch->expired_date?->toDateString());

        // Updating catalog fields (even if stale stock payload sent) must NOT bypass FEFO inventory
        $this->actingAs($this->admin)->put(route('admin.products.update', $product), [
            'name' => 'Serum Retinol FEFO Updated',
            'normal_price' => 250000,
            'stock' => 999,
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertEquals('Serum Retinol FEFO Updated', $product->name);
        $this->assertEquals(15, $product->stock);
        $this->assertEquals(1, $product->batches()->count());
    }

    public function test_product_points_earned_are_auto_calculated_from_price_and_hero_slide_allows_automatic_sort_order(): void
    {
        Setting::set('treatment_spend_threshold', '10000', 'integer', 'loyalty');
        Setting::set('treatment_points_per_threshold', '2', 'integer', 'loyalty');

        // Form Tambah Produk tanpa input manual points_earned dengan stok wajib >= 1 -> otomatis dihitung dari harga normal
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Serum Auto Poin',
            'normal_price' => 250000,
            'stock' => 5,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'Serum Auto Poin')->firstOrFail();
        $this->assertSame(50, (int) $product->points_earned);
        $this->assertSame(5, (int) $product->stock);

        // Pembuatan produk baru dengan stock = 0 wajib ditolak validasi
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Serum Ditolak Nol',
            'normal_price' => 150000,
            'stock' => 0,
        ])->assertSessionHasErrors('stock');

        // Update harga produk tanpa mengirim points_earned -> otomatis terhitung ulang
        $this->actingAs($this->admin)->put(route('admin.products.update', $product), [
            'name' => 'Serum Auto Poin',
            'normal_price' => 300000,
        ])->assertRedirect(route('admin.products.index'));

        $this->assertSame(60, (int) $product->fresh()->points_earned);

        // HeroSlide store & update tanpa mengirim sort_order -> urutan otomatis di posisi terakhir tanpa error validasi
        HeroSlide::create([
            'title' => 'Slide Pertama',
            'image_path' => 'slide1.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)->post(route('admin.hero-slides.store'), [
            'title' => 'Slide Kedua Auto',
            'is_active' => '1',
        ])->assertRedirect(route('admin.hero-slides.index'));

        $secondSlide = HeroSlide::where('title', 'Slide Kedua Auto')->firstOrFail();
        $this->assertSame(2, (int) $secondSlide->sort_order);

        // FAQ tanpa sort_order juga otomatis menempati urutan berikutnya
        $this->actingAs($this->admin)->post(route('admin.faq.store'), [
            'title' => 'Pertanyaan Auto Sort',
            'body' => 'Jawaban otomatis.',
            'category' => 'Umum',
            'is_published' => '1',
        ])->assertRedirect(route('admin.faq.index'));

        $faq = Faq::where('title', 'Pertanyaan Auto Sort')->firstOrFail();
        $this->assertSame(1, (int) $faq->sort_order);
    }
}
