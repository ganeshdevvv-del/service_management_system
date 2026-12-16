<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerDashboardTicketsFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_and_priority_filters_are_applied(): void
    {
        $customer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();

        $openHigh = Ticket::factory()->for($customer, 'customer')->create([
            'subject' => 'Open High Ticket',
            'status' => 'open',
            'priority' => 'high',
        ]);

        $resolvedLow = Ticket::factory()->resolved()->for($customer, 'customer')->create([
            'subject' => 'Resolved Low Ticket',
            'priority' => 'low',
        ]);

        $otherCustomerTicket = Ticket::factory()->for($otherCustomer, 'customer')->create([
            'subject' => 'Other Customer Open High Ticket',
            'status' => 'open',
            'priority' => 'high',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.tickets.index', ['status' => 'open', 'priority' => 'high']))
            ->assertOk()
            ->assertSee($openHigh->subject)
            ->assertDontSee($resolvedLow->subject)
            ->assertDontSee($otherCustomerTicket->subject);

        $this->actingAs($customer)
            ->get(route('customer.tickets.index', ['status' => 'resolved']))
            ->assertOk()
            ->assertSee($resolvedLow->subject)
            ->assertDontSee($openHigh->subject);

        $this->actingAs($customer)
            ->get(route('customer.tickets.index', ['priority' => 'low']))
            ->assertOk()
            ->assertSee($resolvedLow->subject)
            ->assertDontSee($openHigh->subject);
    }
}
