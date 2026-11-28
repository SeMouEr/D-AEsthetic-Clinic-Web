<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuditLogControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_filter_audit_logs_by_membership_policy_category(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        AuditLog::create([
            'actor_name' => 'Clinic Owner',
            'action' => 'UPDATE_LOYALTY_POLICY',
            'module' => 'LoyaltyPolicy',
            'record_id' => 'loyalty',
            'description' => 'Membership policy was updated.',
        ]);
        AuditLog::create([
            'actor_name' => 'Clinic Owner',
            'action' => 'UPDATE_TREATMENT',
            'module' => 'Treatments',
            'record_id' => 'treatment',
            'description' => 'Treatment record was updated.',
        ]);

        $response = $this->actingAs($owner)->get(route('admin.audit.logs', [
            'module' => 'LoyaltyPolicy',
        ]));

        $response->assertOk()
            ->assertSee('Kebijakan Membership')
            ->assertSee('Update loyalty policy')
            ->assertDontSee('Update treatment')
            ->assertSee('value="LoyaltyPolicy" selected', false);
    }

    public function test_audit_log_filter_keeps_search_and_sort_parameters_in_pagination_links(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        foreach (range(1, 51) as $number) {
            AuditLog::create([
                'actor_name' => 'Clinic Owner',
                'action' => 'UPDATE_LOYALTY_POLICY_'.$number,
                'module' => 'LoyaltyPolicy',
                'record_id' => (string) $number,
                'description' => 'Membership policy was updated.',
            ]);
        }

        $response = $this->actingAs($owner)->get(route('admin.audit.logs', [
            'search' => 'Membership policy',
            'module' => 'LoyaltyPolicy',
            'sort' => 'oldest',
        ]));

        $response->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('module=LoyaltyPolicy', false)
            ->assertSee('search=Membership', false)
            ->assertSee('sort=oldest', false);
    }
}
