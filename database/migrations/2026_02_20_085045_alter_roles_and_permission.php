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
        if (Schema::hasTable("roles")) {
            !Schema::hasColumn("roles", "organization_id") && Schema::table(
                "roles",
                function (Blueprint $table) {
                    $table->uuid('organization_id')->nullable();
                }
            );
        }

        if (Schema::hasTable("permissions")) {
            !Schema::hasColumn("permissions", "organization_id") && Schema::table(
                "permissions",
                function (Blueprint $table) {
                    $table->uuid('organization_id')->nullable();
                }
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable("roles")) {
            Schema::table(
                "roles",
                function (Blueprint $table) {
                    $table->dropColumn('organization_id');
                }
            );
        }

        if (Schema::hasTable("permissions")) {
            Schema::table(
                "permissions",
                function (Blueprint $table) {
                    $table->dropColumn('organization_id');
                }
            );
        }
    }
};
