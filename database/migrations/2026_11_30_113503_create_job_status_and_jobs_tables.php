
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Job Status Table
        Schema::create('job_status', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Jobs Table
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();

            $table->string('job_id', 150)->unique();

            $table->foreignId('customer_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('employee_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('title', 255);
            $table->text('description')->nullable();

            $table->string('priority', 50)->default('medium');

            $table->foreignId('status')
                ->nullable()
                ->constrained('job_status')
                ->nullOnDelete();

            $table->date('start_date')->nullable();
            $table->date('expected_completion_date')->nullable();
            $table->text('internal_notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_status');
    }
};
