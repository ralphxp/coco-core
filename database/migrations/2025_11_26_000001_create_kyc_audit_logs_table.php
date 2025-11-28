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
        Schema::create('kyc_audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('member_id')->constrained('core_members')->onDelete('cascade');
            $table->foreignUuid('performed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('action', ['submitted', 'updated', 'approved', 'rejected', 'reviewed']);
            $table->enum('previous_status', ['pending', 'verified', 'rejected', 'in_review'])->nullable();
            $table->enum('new_status', ['pending', 'verified', 'rejected', 'in_review']);
            $table->text('notes')->nullable();
            $table->json('changed_fields')->nullable(); // Store what fields were changed
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kyc_audit_logs');
    }
};