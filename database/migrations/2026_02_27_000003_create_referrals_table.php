<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('referrer_id')->index();
            $table->uuid('referred_id')->index();
            $table->string('referral_code', 20)->unique();
            $table->string('status', 20)->default('pending')->index();
            $table->decimal('referrer_bonus_amount', 20, 2)->nullable();
            $table->decimal('referred_bonus_amount', 20, 2)->nullable();
            $table->decimal('first_deposit_amount', 20, 2)->nullable();
            $table->timestamp('first_deposit_at')->nullable();
            $table->timestamps();

            
            // Prevent self-referral
            $table->unique(['referrer_id', 'referred_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
