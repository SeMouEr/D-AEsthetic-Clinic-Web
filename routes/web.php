<?php

use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Admin\AdminCustomerAuthController;
use App\Http\Controllers\AdminAnalyticsController;
use App\Http\Controllers\AdminAuditLogController;
use App\Http\Controllers\AdminAutomationController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\AdminEventController;
use App\Http\Controllers\AdminFaqController;
use App\Http\Controllers\AdminGalleryController;
use App\Http\Controllers\AdminHeroSlideController;
use App\Http\Controllers\AdminInventoryController;
use App\Http\Controllers\AdminLoyaltySettingController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminPaymentController;
use App\Http\Controllers\AdminPointController;
use App\Http\Controllers\AdminPosController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminProductTransactionController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminSettingController;
use App\Http\Controllers\AdminTeamMemberController;
use App\Http\Controllers\AdminTestimonialController;
use App\Http\Controllers\AdminTreatmentController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Customer\CustomerBookingController;
use App\Http\Controllers\Customer\CustomerCatalogController;
use App\Http\Controllers\Customer\CustomerEventController;
use App\Http\Controllers\Customer\CustomerMembershipController;
use App\Http\Controllers\Customer\CustomerNotificationController;
use App\Http\Controllers\Customer\SecurityController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicAboutController;
use App\Http\Controllers\PublicEventController;
use App\Http\Controllers\PublicFaqController;
use App\Http\Controllers\PublicFaqQuestionController;
use App\Http\Controllers\PublicGalleryController;
use App\Http\Controllers\PublicMembershipController;
use App\Http\Controllers\PublicProductController;
use App\Http\Controllers\PublicTreatmentController;
use App\Http\Controllers\TestimonialController;
use Illuminate\Support\Facades\Route;

// Public Website Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/treatments', [PublicTreatmentController::class, 'index'])->name('treatments.index');
Route::get('/treatments/{slug}', [PublicTreatmentController::class, 'show'])->name('treatments.show');
Route::get('/products', [PublicProductController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [PublicProductController::class, 'show'])->name('products.show');
Route::redirect('/promo', '/events', 301)->name('promos.index');
Route::get('/events', [PublicEventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [PublicEventController::class, 'show'])->name('events.show');
Route::get('/membership', [PublicMembershipController::class, 'index'])->name('membership.index');
Route::get('/tentang', [PublicAboutController::class, 'index'])->name('about.index');
Route::get('/faq', [PublicFaqController::class, 'index'])->name('faq.index');
Route::post('/faq/questions', [PublicFaqQuestionController::class, 'store'])->middleware('throttle:public-faq-question')->name('faq.questions.store');
Route::get('/galeri', [PublicGalleryController::class, 'index'])->name('gallery.index');
Route::get('/testimonials/treatments', [TestimonialController::class, 'searchTreatments'])->middleware('throttle:public-testimonial-search')->name('testimonials.treatments.search');
Route::post('/testimonials', [TestimonialController::class, 'store'])->middleware('throttle:public-testimonial')->name('testimonials.store');

// Design System Showcase Route (Only accessible in local environment)
Route::get('/design-system', function () {
    if (! app()->environment('local')) {
        abort(404);
    }

    return view('design-system.index');
})->name('design-system');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-register');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('forgot.password');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:auth-forgot-password')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:auth-reset-password')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::view('/register/success', 'pages.auth.register-success')->name('register.success');

// Booking Flow Route
Route::get('/booking', [BookingController::class, 'create'])->name('booking');
Route::post('/booking', [BookingController::class, 'store'])->middleware('throttle:public-booking')->name('booking.store');

// Customer Protected Routes (Phase 5)
Route::middleware(['auth', 'role:customer'])->prefix('account')->group(function () {
    // Security & Password Change (Exempt from must_change_password redirect)
    Route::get('/security', [SecurityController::class, 'show'])->name('account.security');
    Route::post('/security', [SecurityController::class, 'update'])->name('account.security.update');

    // Customer Features requiring completed password setup
    Route::middleware('must.change.password')->group(function () {
        Route::view('/', 'pages.customer.home')->name('customer.home');
        Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('customer.bookings');
        Route::get('/bookings/{id}', [CustomerBookingController::class, 'show'])->name('customer.booking.show');
        Route::post('/bookings/{id}/reschedule', [CustomerBookingController::class, 'reschedule'])->name('customer.booking.reschedule');
        Route::post('/bookings/{id}/cancel', [CustomerBookingController::class, 'cancel'])->name('customer.booking.cancel');
        Route::get('/orders/{id}/receipt-pdf', [CustomerBookingController::class, 'downloadReceiptPdf'])->name('customer.orders.receipt.pdf');
        Route::get('/membership', [CustomerMembershipController::class, 'index'])->name('customer.membership');
        Route::get('/member', [CustomerMembershipController::class, 'index'])->name('customer.member');
        Route::view('/points', 'pages.customer.points.index')->name('customer.points');
        Route::redirect('/rewards', '/account/points')->name('customer.rewards');
        Route::get('/events', [CustomerEventController::class, 'index'])->name('customer.events');
        Route::get('/catalog', [CustomerCatalogController::class, 'index'])->name('customer.catalog');
        Route::get('/profile', [ProfileController::class, 'editCustomer'])->name('customer.profile');
        Route::put('/profile', [ProfileController::class, 'updateCustomer'])->name('customer.profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updateCustomerPassword'])->name('customer.profile.password');
        Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('customer.notifications');
        Route::get('/notifications/poll', [CustomerNotificationController::class, 'poll'])->name('customer.notifications.poll');
    });
});

// Admin & Owner Dashboard & Operational Console
Route::middleware(['auth', 'role:admin,owner', 'record.admin.activity'])->prefix('admin')->group(function () {
    Route::view('/', 'pages.admin.dashboard')->name('admin.dashboard');
    Route::get('/profile', [ProfileController::class, 'editAdmin'])->name('admin.profile');
    Route::put('/profile', [ProfileController::class, 'updateAdmin'])->name('admin.profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updateAdminPassword'])->name('admin.profile.password');
    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('admin.bookings');
    Route::post('/bookings', [AdminBookingController::class, 'store'])->name('admin.bookings.store');
    Route::get('/bookings/{id}', [AdminBookingController::class, 'show'])->name('admin.bookings.show');
    Route::post('/bookings/{id}/items', [AdminBookingController::class, 'addItem'])->name('admin.bookings.items.store');
    Route::delete('/bookings/{id}/items/{itemId}', [AdminBookingController::class, 'removeItem'])->name('admin.bookings.items.destroy');
    Route::get('/bookings/{id}/photos/{photo}', [AdminBookingController::class, 'photo'])->name('admin.bookings.photo');
    Route::post('/bookings/{id}/before-photo', [AdminBookingController::class, 'storeBeforePhoto'])->name('admin.bookings.before-photo');
    Route::post('/bookings/{id}/after-photo', [AdminBookingController::class, 'storeAfterPhoto'])->name('admin.bookings.after-photo');
    Route::post('/bookings/{id}/confirm', [AdminBookingController::class, 'confirm'])->name('admin.bookings.confirm');
    Route::post('/bookings/{id}/reject', [AdminBookingController::class, 'reject'])->name('admin.bookings.reject');
    Route::post('/bookings/{id}/reschedule', [AdminBookingController::class, 'reschedule'])->name('admin.bookings.reschedule');
    Route::post('/bookings/{id}/reschedule/reject', [AdminBookingController::class, 'rejectReschedule'])->name('admin.bookings.reschedule.reject');
    Route::post('/bookings/{id}/complete', [AdminBookingController::class, 'complete'])->name('admin.bookings.complete');
    Route::get('/bookings/{id}/receipt-pdf', [AdminBookingController::class, 'downloadReceiptPdf'])->name('admin.bookings.receipt.pdf');
    Route::post('/bookings/{id}/reopen', [AdminBookingController::class, 'reopen'])->name('admin.bookings.reopen');
    Route::post('/bookings/{id}/payment', [AdminBookingController::class, 'updatePayment'])->name('admin.bookings.payment');
    Route::post('/bookings/{id}/cancel', [AdminBookingController::class, 'cancel'])->name('admin.bookings.cancel');
    Route::post('/bookings/{id}/cancellation/approve', [AdminBookingController::class, 'approveCancellation'])->name('admin.bookings.cancellation.approve');
    Route::post('/bookings/{id}/cancellation/reject', [AdminBookingController::class, 'rejectCancellation'])->name('admin.bookings.cancellation.reject');
    Route::get('/customers', [AdminCustomerController::class, 'index'])->name('admin.customers');
    Route::get('/customers/export', [AdminCustomerController::class, 'export'])->name('admin.customers.export');
    Route::get('/customers/{id}', [AdminCustomerController::class, 'show'])->name('admin.customers.show');
    Route::post('/customers/{id}/extend-tier', [AdminCustomerController::class, 'extendTier'])->name('admin.customers.extend-tier');
    Route::put('/customers/{user}/notes', [AdminCustomerController::class, 'updateNotes'])->name('admin.customers.notes');
    Route::post('/customers/{user}/reset-password', [AdminCustomerAuthController::class, 'resetPassword'])->name('admin.customers.reset-password');
    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('admin.payments');

    // POS Cashier & Unified Orders
    Route::get('/pos', [AdminPosController::class, 'index'])->name('admin.pos');
    Route::post('/pos', [AdminPosController::class, 'store'])->name('admin.pos.store');
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('admin.orders');
    Route::get('/orders/{id}', [AdminOrderController::class, 'show'])->name('admin.orders.show');
    Route::get('/orders/{id}/receipt-pdf', [AdminOrderController::class, 'downloadReceiptPdf'])->name('admin.orders.receipt.pdf');
    Route::post('/orders/{id}/refund', [AdminOrderController::class, 'refund'])->name('admin.orders.refund');

    // Treatments
    Route::patch('/treatments/{treatment}/toggle-featured', [AdminTreatmentController::class, 'toggleFeatured'])->name('admin.treatments.toggle-featured');
    Route::patch('/treatments/{treatment}/archive', [AdminTreatmentController::class, 'archive'])->name('admin.treatments.archive');
    Route::patch('/treatments/{treatment}/restore', [AdminTreatmentController::class, 'restore'])->name('admin.treatments.restore');
    Route::get('/treatments', [AdminTreatmentController::class, 'index'])->name('admin.treatments');
    Route::resource('/treatments', AdminTreatmentController::class)->except(['create', 'show', 'edit'])->names('admin.treatments');

    // Categories
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('admin.categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('admin.categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('admin.categories.destroy');

    // Products & Manual Cashier Transactions
    Route::get('/products/transactions', [AdminProductTransactionController::class, 'index'])->name('admin.products.transactions');
    Route::post('/products/transactions', [AdminProductTransactionController::class, 'store'])->name('admin.products.transactions.store');
    Route::patch('/products/{product}/toggle-featured', [AdminProductController::class, 'toggleFeatured'])->name('admin.products.toggle-featured');
    Route::patch('/products/{product}/toggle-archive', [AdminProductController::class, 'toggleArchive'])->name('admin.products.toggle-archive');
    Route::resource('/products', AdminProductController::class)->names('admin.products');
    Route::get('/products', [AdminProductController::class, 'index'])->name('admin.products.index');

    // Clinic Inventory & FEFO Batch Management
    Route::get('/inventory', [AdminInventoryController::class, 'index'])->name('admin.inventory');
    Route::post('/inventory/stock', [AdminInventoryController::class, 'storeStock'])->name('admin.inventory.stock');
    Route::post('/inventory/wastage', [AdminInventoryController::class, 'storeWastage'])->name('admin.inventory.wastage');
    Route::post('/inventory/items', [AdminInventoryController::class, 'storeItem'])->name('admin.inventory.items');
    Route::delete('/inventory/items/{id}', [AdminInventoryController::class, 'destroyItem'])->name('admin.inventory.items.destroy');
    Route::get('/inventory/export', [AdminInventoryController::class, 'export'])->name('admin.inventory.export');
    Route::get('/inventory/import-template', [AdminInventoryController::class, 'downloadTemplate'])->name('admin.inventory.import-template');
    Route::post('/inventory/import', [AdminInventoryController::class, 'import'])->name('admin.inventory.import');
    Route::get('/inventory/items/{id}/batches', [AdminInventoryController::class, 'batches'])->name('admin.inventory.batches');

    // Events
    Route::patch('/events/{event}/toggle', [AdminEventController::class, 'toggleStatus'])->name('admin.events.toggle');
    Route::patch('/events/{event}/toggle-featured', [AdminEventController::class, 'toggleFeatured'])->name('admin.events.toggle-featured');
    Route::patch('/events/{event}/toggle-archive', [AdminEventController::class, 'toggleArchive'])->name('admin.events.toggle-archive');
    Route::resource('/events', AdminEventController::class)->except(['create', 'show', 'edit'])->names('admin.events');
    Route::get('/events', [AdminEventController::class, 'index'])->name('admin.events.index');

    // Memberships & Loyalty
    Route::get('/memberships', [AdminCustomerController::class, 'membershipIndex'])->name('admin.memberships');
    Route::get('/memberships/{id}', [AdminCustomerController::class, 'membershipShow'])->name('admin.memberships.show');
    Route::get('/points', [AdminPointController::class, 'index'])->name('admin.points');
    Route::post('/points/adjust', [AdminPointController::class, 'adjust'])->name('admin.points.adjust');
    Route::redirect('/rewards', '/admin/points')->name('admin.rewards');

    // CMS: Hero Slides & Team Members
    Route::patch('/hero-slides/{heroSlide}/toggle', [AdminHeroSlideController::class, 'toggleStatus'])->name('admin.hero-slides.toggle');
    Route::patch('/hero-slides/{heroSlide}/move-up', [AdminHeroSlideController::class, 'moveUp'])->name('admin.hero-slides.move-up');
    Route::patch('/hero-slides/{heroSlide}/move-down', [AdminHeroSlideController::class, 'moveDown'])->name('admin.hero-slides.move-down');
    Route::resource('/hero-slides', AdminHeroSlideController::class)->except('show')->names('admin.hero-slides');
    Route::patch('/team-members/{teamMember}/toggle', [AdminTeamMemberController::class, 'toggleStatus'])->name('admin.team-members.toggle');
    Route::patch('/team-members/{teamMember}/move-up', [AdminTeamMemberController::class, 'moveUp'])->name('admin.team-members.move-up');
    Route::patch('/team-members/{teamMember}/move-down', [AdminTeamMemberController::class, 'moveDown'])->name('admin.team-members.move-down');
    Route::resource('/team-members', AdminTeamMemberController::class)->except('show')->names('admin.team-members');

    // CMS: Gallery, FAQ, Testimonials
    Route::patch('/gallery/{gallery}/toggle', [AdminGalleryController::class, 'toggleStatus'])->name('admin.gallery.toggle');
    Route::patch('/gallery/{gallery}/toggle-featured', [AdminGalleryController::class, 'toggleFeatured'])->name('admin.gallery.toggle-featured');
    Route::patch('/gallery/{gallery}/move-up', [AdminGalleryController::class, 'moveUp'])->name('admin.gallery.move-up');
    Route::patch('/gallery/{gallery}/move-down', [AdminGalleryController::class, 'moveDown'])->name('admin.gallery.move-down');
    Route::resource('/gallery', AdminGalleryController::class)->names('admin.gallery');
    Route::get('/gallery', [AdminGalleryController::class, 'index'])->name('admin.gallery.index');

    Route::patch('/faq/{faq}/toggle', [AdminFaqController::class, 'togglePublish'])->name('admin.faq.toggle');
    Route::patch('/faq/{faq}/move-up', [AdminFaqController::class, 'moveUp'])->name('admin.faq.move-up');
    Route::patch('/faq/{faq}/move-down', [AdminFaqController::class, 'moveDown'])->name('admin.faq.move-down');
    Route::resource('/faq', AdminFaqController::class)->names('admin.faq');
    Route::get('/faq', [AdminFaqController::class, 'index'])->name('admin.faq.index');

    Route::patch('/testimonials/{testimonial}/toggle', [AdminTestimonialController::class, 'toggleStatus'])->name('admin.testimonials.toggle');
    Route::patch('/testimonials/{testimonial}/toggle-featured', [AdminTestimonialController::class, 'toggleFeatured'])->name('admin.testimonials.toggle-featured');
    Route::patch('/testimonials/{testimonial}/approve', [AdminTestimonialController::class, 'approve'])->name('admin.testimonials.approve');
    Route::patch('/testimonials/{testimonial}/reject', [AdminTestimonialController::class, 'reject'])->name('admin.testimonials.reject');
    Route::resource('/testimonials', AdminTestimonialController::class)->names('admin.testimonials');
    Route::get('/testimonials', [AdminTestimonialController::class, 'index'])->name('admin.testimonials.index');

    Route::get('/reports', [AdminReportController::class, 'index'])->name('admin.reports');
    Route::get('/reports/export', [AdminReportController::class, 'export'])->name('admin.reports.export');
    Route::get('/reports/pdf', [AdminReportController::class, 'downloadPdf'])->name('admin.reports.pdf');
    Route::get('/reports/sales-pdf', [AdminReportController::class, 'downloadSalesPdf'])->name('admin.reports.sales.pdf');
    Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('admin.notifications');
    Route::get('/notifications/poll', [AdminNotificationController::class, 'poll'])->name('admin.notifications.poll');
    Route::get('/notifications/status', [AdminNotificationController::class, 'status'])->name('admin.notifications.status');
    Route::post('/notifications/mark-read', [AdminNotificationController::class, 'markAllAsRead'])->name('admin.notifications.mark-read');
    Route::get('/notifications/{notification}/open', [AdminNotificationController::class, 'open'])->name('admin.notifications.open');
    Route::post('/notifications/{notification}/read', [AdminNotificationController::class, 'markAsRead'])->name('admin.notifications.mark-one-read');

    // Owner-Only Strictly Protected Features
    Route::middleware('role:owner')->group(function () {
        // Automation & Backups (Scheduler & Cron - Owner strictly protected)
        Route::get('/automation', [AdminAutomationController::class, 'index'])->name('admin.automation.index');
        Route::post('/automation/run', [AdminAutomationController::class, 'run'])->name('admin.automation.run');
        Route::get('/automation/backups/{filename}/download', [AdminAutomationController::class, 'download'])->name('admin.automation.download');
        Route::delete('/automation/backups/{filename}', [AdminAutomationController::class, 'destroy'])->name('admin.automation.destroy');

        Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('admin.analytics');
        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('admin.audit.logs');
        Route::get('/audit-logs/list', [AdminAuditLogController::class, 'index'])->name('admin.audit-logs');
        Route::patch('/customers/{user}/status', [AdminCustomerController::class, 'toggleStatus'])->name('admin.customers.toggle-status');
        Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users');
        Route::get('/users/export', [AdminUserController::class, 'export'])->name('admin.users.export');
        Route::post('/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
        Route::get('/settings', [AdminSettingController::class, 'index'])->name('admin.settings');
        Route::post('/settings', [AdminSettingController::class, 'update'])->name('admin.settings.update');
        Route::get('/settings/whatsapp', [AdminSettingController::class, 'whatsapp'])->name('admin.settings.whatsapp');
        Route::post('/settings/whatsapp', [AdminSettingController::class, 'updateWhatsapp'])->name('admin.settings.whatsapp.update');
        Route::post('/settings/whatsapp/reset', [AdminSettingController::class, 'resetWhatsapp'])->name('admin.settings.whatsapp.reset');
        Route::get('/settings/points-membership', [AdminLoyaltySettingController::class, 'index'])->name('admin.settings.loyalty');
        Route::post('/settings/points-membership', [AdminLoyaltySettingController::class, 'update'])->name('admin.settings.loyalty.update');
        Route::post('/settings/points-membership/preview-tier-impact', [AdminLoyaltySettingController::class, 'previewTierImpact'])->name('admin.settings.loyalty.preview-tier-impact');
    });
});

require __DIR__.'/kpi.php';
