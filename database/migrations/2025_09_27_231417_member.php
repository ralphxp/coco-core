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
        Schema::create('core_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('other_names')->nullable();
            $table->string('title')->nullable();
            $table->string('email', 150)->unique()->nullable();
            $table->string('phone_number', 20)->unique()->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('national_id_number')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->default('Nigeria');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('core_members');
    }
};
