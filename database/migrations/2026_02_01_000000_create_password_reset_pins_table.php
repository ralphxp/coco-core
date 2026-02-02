<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('core_password_reset_pins', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable();
            $table->string('email')->index();
            $table->string('pin', 6);
            $table->integer('attempts')->default(0);
            $table->boolean('used')->default(false);
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->softDeletes();
        });

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('state', [
                    'block',
                    'active',
                    'banned',
                    'suspended',
                    'suspecious',
                    'risky',
                    'incomplete',
                    'limited',
                    'warned',
                    'queried'
                ])->default('active');
                $table->text('state_comment')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('core_password_reset_pins');
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('state');
                $table->dropColumn('state_comment');
            });
        }
    }
};
