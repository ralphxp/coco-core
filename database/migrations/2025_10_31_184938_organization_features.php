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
        Schema::create('i_features', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable();
            $table->string('name');
            $table->text('value')->nullable();
            $table->text('description')->nullable();
            $table->string('type')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->uuidMorphs('model');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table(('i_organizations'), function (Blueprint $table) {
            $table->string('type')->default('cooperative')->after('id');
            $table->string('database_connection')->nullable()->after('firs_tin');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('i_features');
        Schema::table(('i_organizations'), function (Blueprint $table) {
            $table->dropColumn('type');
            $table->dropColumn('database_connection');
        });
    }
};
