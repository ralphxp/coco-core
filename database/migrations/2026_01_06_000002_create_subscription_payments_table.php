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
        Schema::create('i_subscription_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('subscription_id')->constrained('i_subscriptions')->onDelete('cascade');
            $table->foreignUuid('organization_id')->constrained('i_organizations')->onDelete('cascade');
            $table->string('payment_reference')->unique();
            $table->string('payment_method')->default('paystack'); // paystack, stripe, bank_transfer, etc.
            $table->string('payment_provider'); // paystack, stripe, etc.
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('NGN');
            $table->string('status')->default('pending'); // pending, processing, completed, failed, refunded
            $table->string('billing_cycle')->nullable(); // monthly, yearly, etc.
            $table->dateTime('billing_period_start')->nullable();
            $table->dateTime('billing_period_end')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('due_date')->nullable();
            $table->text('failure_reason')->nullable();
            $table->json('payment_data')->nullable(); // Store gateway response
            $table->json('meta_data')->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'status']);
            $table->index(['organization_id', 'paid_at']);
            $table->index(['payment_reference']);
            $table->index(['status', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('i_subscription_payments');
    }
};