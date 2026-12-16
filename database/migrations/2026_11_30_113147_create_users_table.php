<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('role_id');

            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('department', 150)->nullable();
            $table->string('designation', 150)->nullable();
            $table->string('company_name', 150)->nullable();
            $table->text('notes')->nullable();

            // 1 = Active, 2 = Inactive, 3 = Deleted
            $table->tinyInteger('status')->default(1);

            $table->string('profile', 100)->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
