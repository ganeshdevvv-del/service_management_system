<?php

namespace Tests\Feature;

use App\Exports\UsersExport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_export_distinguishes_active_and_inactive_accounts(): void
    {
        $export = new UsersExport;
        $active = User::factory()->employee()->create();
        $inactive = User::factory()->employee()->inactive()->create();

        $this->assertSame('Active', $export->map($active)[6]);
        $this->assertSame('Inactive', $export->map($inactive)[6]);
    }

    public function test_employee_search_filters_by_role_status_and_contact_details(): void
    {
        $admin = User::factory()->admin()->create();
        $match = User::factory()->employee()->create(['phone' => '5551234']);
        User::factory()->employee()->inactive()->create(['phone' => '5551235']);
        User::factory()->supplier()->create(['phone' => '5551236']);
        User::factory()->employee()->create(['phone' => '9999999']);

        $this->actingAs($admin)
            ->get(route('employees.index', ['search' => '555123', 'status' => '1']))
            ->assertOk()
            ->assertViewHas('employees', fn ($employees): bool => $employees->modelKeys() === [$match->id]);
    }

    public function test_supplier_update_keeps_its_email_and_rejects_another_accounts_email(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = User::factory()->supplier()->create();
        $data = ['name' => 'Updated supplier', 'status' => 1, 'notes' => 'Monthly delivery'];
        $url = route('suppliers.update', $supplier);

        $this->actingAs($admin)->put($url, $data + ['email' => $admin->email])
            ->assertSessionHasErrors('email');
        $this->put($url, $data + ['email' => $supplier->email])
            ->assertRedirect(route('suppliers.index'));
        $this->assertDatabaseHas('users', $data + ['id' => $supplier->id]);
    }
}
