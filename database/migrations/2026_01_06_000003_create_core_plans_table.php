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
        Schema::create('core_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type')->default('subscription'); // subscription, one-time, etc.
            $table->string('validity')->nullable(); // e.g., "30 days", "1 year"
            $table->decimal('price', 10, 2);
            $table->decimal('discount_rate', 5, 2)->default(0); // percentage discount
            $table->decimal('discount_amount', 10, 2)->default(0); // fixed discount amount
            $table->json('features')->nullable(); // array of features included
            $table->json('meta_data')->nullable();
            $table->string('status')->default('active'); // active, inactive
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('core_plans');
    }
};