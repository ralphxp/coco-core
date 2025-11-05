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
        if (Schema::hasTable('i_artifacts')) {
            Schema::table('i_artifacts', function (Blueprint $table) {
                if (Schema::hasColumn('i_artifacts', 'value')) {
                    $table->text('value')->nullable()->change();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('i_artifacts')) {
            Schema::table('i_artifacts', function (Blueprint $table) {
                if (Schema::hasColumn('i_artifacts', 'value')) {
                    $table->dropColumn('value');
                }
            });
        }
    }
};
