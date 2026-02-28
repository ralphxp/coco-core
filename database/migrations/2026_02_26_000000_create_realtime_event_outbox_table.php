<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realtime_event_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('event');
            $table->string('organization_id')->nullable();
            $table->string('target_user_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['event', 'organization_id']);
            $table->index(['published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realtime_event_outbox');
    }
};
