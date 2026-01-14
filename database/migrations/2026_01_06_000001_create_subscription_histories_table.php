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
        Schema::create('i_subscription_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('subscription_id');
            $table->foreignUuid('organization_id');
            $table->foreignUuid('plan_id');
            $table->string('action'); // created, updated, cancelled, suspended, reactivated, upgraded, downgraded
            $table->string('old_status')->nullable();
            $table->string('new_status');
            $table->json('old_data')->nullable(); // Previous subscription data
            $table->json('new_data')->nullable(); // New subscription data
            $table->string('changed_by')->nullable(); // User who made the change
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('i_subscription_histories');
    }
};