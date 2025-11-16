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
        if(Schema::hasTable("personal_access_tokens"))
        {
            Schema::table('personal_access_tokens', function (Blueprint $table) {
                $table->dropMorphs('tokenable');
                $table->uuidMorphs('tokenable');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if(Schema::hasTable("personal_access_tokens"))
        {
            Schema::table('personal_access_tokens', function (Blueprint $table) {
                $table->dropColumn('tokenable_type');
                $table->dropColumn('tokenable_id');
            });
        }
    }
};
