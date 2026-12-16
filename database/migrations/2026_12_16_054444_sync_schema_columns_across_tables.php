<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'remember_token')) {
                $table->rememberToken()->after('password');
            }
            if (! Schema::hasColumn('users', 'department')) {
                $table->string('department', 150)->nullable()->after('gender');
            }
            if (! Schema::hasColumn('users', 'designation')) {
                $table->string('designation', 150)->nullable()->after('department');
            }
            if (! Schema::hasColumn('users', 'company_name')) {
                $table->string('company_name', 150)->nullable()->after('designation');
            }
            if (! Schema::hasColumn('users', 'notes')) {
                $table->text('notes')->nullable()->after('company_name');
            }
        });

        Schema::table('jobs', function (Blueprint $table) {
            if (! Schema::hasColumn('jobs', 'start_date')) {
                $table->date('start_date')->nullable()->after('status');
            }
            if (! Schema::hasColumn('jobs', 'expected_completion_date')) {
                $table->date('expected_completion_date')->nullable()->after('start_date');
            }
            if (! Schema::hasColumn('jobs', 'internal_notes')) {
                $table->text('internal_notes')->nullable()->after('expected_completion_date');
            }
        });

        Schema::table('product', function (Blueprint $table) {
            if (! Schema::hasColumn('product', 'sku')) {
                $table->string('sku', 100)->nullable()->unique()->after('product_name');
            }
            if (! Schema::hasColumn('product', 'cost_price')) {
                $table->decimal('cost_price', 10, 2)->default(0)->after('price');
            }
        });

        Schema::table('inventory', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory', 'min_stock_level')) {
                $table->unsignedInteger('min_stock_level')->default(5)->after('quantity');
            }
        });

        Schema::table('purchase_order', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_order', 'po_number')) {
                $table->string('po_number', 100)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('purchase_order', 'status')) {
                $table->string('status', 50)->default('draft')->after('supplier_id');
            }
            if (! Schema::hasColumn('purchase_order', 'order_date')) {
                $table->date('order_date')->nullable()->after('total_amount');
            }
            if (! Schema::hasColumn('purchase_order', 'notes')) {
                $table->text('notes')->nullable()->after('order_date');
            }
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_order_items', 'received_quantity')) {
                $table->unsignedInteger('received_quantity')->default(0)->after('quantity');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('jobs', 'expected_completion_date')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->dropColumn('expected_completion_date');
            });
        }
    }
};
