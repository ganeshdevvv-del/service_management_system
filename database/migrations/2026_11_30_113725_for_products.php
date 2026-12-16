
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Product Table
        Schema::create('product', function (Blueprint $table) {
            $table->id();

            $table->string('product_name', 150);
            $table->string('sku', 100)->nullable()->unique();
            $table->decimal('price', 10, 2);
            $table->decimal('cost_price', 10, 2)->default(0);
            $table->text('description')->nullable();

            // 1 = Available, 2 = Out of Stock
            $table->tinyInteger('status')->default(1);

            $table->string('image', 255)->nullable();

            $table->timestamps();
        });

        // Purchase Order Table
        Schema::create('purchase_order', function (Blueprint $table) {
            $table->id();

            $table->string('po_number', 100)->nullable()->unique();

            // Supplier is a user
            $table->foreignId('supplier_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('status', 50)->default('draft');

            // 1 = Paid, 2 = Not Paid
            $table->tinyInteger('payment_status')->default(2);

            $table->decimal('total_amount', 10, 2)->default(0);
            $table->date('order_date')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
        });

        // Purchase Order Items Table
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('purchase_order_id')
                ->constrained('purchase_order')
                ->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained('product')
                ->restrictOnDelete();

            $table->decimal('current_price', 10, 2);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('received_quantity')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_order');
        Schema::dropIfExists('product');
    }
};
