@extends('components.layouts.public')

@section('title', "Beranda – " . ($clinicContact['name'] ?? "D'AEsthetic Clinic"))

@section('content')
    {{-- 1. Hero Section --}}
    <x-public.hero :slides="$heroSlides" :promotions="$promotions" />

    {{-- 2. Featured Treatments (Core Services & Solutions) --}}
    <x-public.featured-treatments :treatments="$featuredTreatments" />

    {{-- 3. About Doctor & Clinic (Medical Credibility & Split Editorial) --}}
    <x-public.about />

    {{-- 4. Why Choose Us (Medical Trust & Editorial Pillars) --}}
    <x-public.why-choose-us />

    {{-- 4. Testimonials (Social Proof moved up for early trust validation) --}}
    <x-public.testimonial-section :testimonials="$testimonials" />

    {{-- 5. Active Promotion Banner (Special Offers & Booking Urgency) --}}
    <x-public.active-promo :promotions="$promotions" />

    {{-- 6. Membership Preview (Loyalty Program & Points Value) --}}
    <x-public.membership-preview :membership-tiers="$membershipTiers" />

    {{-- 7. Featured Products (Recommended Medical Skincare) --}}
    <x-public.featured-products :products="$featuredProducts" />

    {{-- 8. Gallery (Clinic Atmosphere & Modern Facilities) --}}
    <x-public.gallery-section :items="$gallery" />

    {{-- 9. Location (Accessibility, Clinic Address & Operating Hours) --}}
    <x-public.location-section />

    {{-- 10. Frequently Asked Questions (Objection Handling before Conversion) --}}
    <x-public.faq-section :faqs="$faqs" />

    {{-- 11. Booking Call‑to‑Action (Final Conversion Closing) --}}
    <x-public.booking-cta />
@endsection
