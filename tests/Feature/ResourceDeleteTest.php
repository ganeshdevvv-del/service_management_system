<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResourceDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_destroy_deletes_employee_without_jobs(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();

        $this->actingAs($admin)
            ->delete(route('employees.destroy', $employee))
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $employee->id]);
    }

    public function test_employee_destroy_blocks_employee_with_assigned_jobs(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();
        Job::factory()->assigned($employee)->create();

        $this->actingAs($admin)
            ->from(route('employees.show', $employee))
            ->delete(route('employees.destroy', $employee))
            ->assertRedirect(route('employees.show', $employee))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $employee->id]);
    }

    public function test_employee_destroy_returns_404_for_non_employee(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();

        $this->actingAs($admin)
            ->delete(route('employees.destroy', $customer))
            ->assertNotFound();
    }

    public function test_supplier_destroy_deletes_supplier_without_orders(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = User::factory()->supplier()->create();

        $this->actingAs($admin)
            ->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $supplier->id]);
    }

    public function test_supplier_destroy_blocks_supplier_with_purchase_orders(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = User::factory()->supplier()->create();
        PurchaseOrder::factory()->create(['supplier_id' => $supplier->id]);

        $this->actingAs($admin)
            ->from(route('suppliers.show', $supplier))
            ->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.show', $supplier))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $supplier->id]);
    }

    public function test_supplier_destroy_returns_404_for_non_supplier(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();

        $this->actingAs($admin)
            ->delete(route('suppliers.destroy', $employee))
            ->assertNotFound();
    }
}
