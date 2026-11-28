@extends('layouts.customer')

@section('page')
    <div class="space-y-6">
        <x-page-header title="Membership" subtitle="Lihat level member, saldo poin, dan keuntungan Anda." />
        
        {{-- Unified Rewards Sub-navigation --}}
        <x-customer.rewards-nav class="mb-6" />
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
            <!-- Left Primary Column (7 cols): Tier Status, Progress, Benefits -->
            <div class="lg:col-span-7 space-y-6">
                <x-customer.membership-card :customer="$customer" />
                <x-customer.tier-progress :customer="$customer" :tierProgress="$tierProgress ?? null" :tierRetention="$tierRetention ?? null" />
                <x-customer.tier-benefits
                    :customer="$customer"
                    :welcomeBonusPoints="$welcomeBonusPoints"
                    :welcomeBonusEnabled="$welcomeBonusEnabled"
                />
            </div>

            <!-- Right Secondary Column (5 cols): Point Overview, Referral, Alerts, History -->
            <div class="space-y-6 lg:col-span-5">
                <x-customer.point-overview :customer="$customer" />
                <x-customer.point-expiry-alert :customer="$customer" :has-paid-completed="$hasPaidCompletedTreatment" />
                <x-customer.referral-card :customer="$customer" />
                <x-customer.point-history :transactions="$pointTransactions" />
            </div>
        </div>
    </div>
@endsection
