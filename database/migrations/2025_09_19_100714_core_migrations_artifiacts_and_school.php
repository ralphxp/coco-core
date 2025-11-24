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
        Schema::create('i_organizations', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zip')->nullable();
            $table->string('country')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('rc_number')->nullable();
            $table->string('firs_tin')->nullable();
            $table->json('meta_data')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('i_artifacts', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('model_id');
            $table->string('model_type');
            $table->foreignUuid('organization_id')->nullable();
            $table->string('name');
            $table->string('value')->nullable();
            $table->text('description')->nullable();
            $table->string('type')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['model_id', 'model_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('i_artifacts');
        Schema::dropIfExists('i_organizations');
    }
};
