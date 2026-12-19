<?php

use Codizium\Core\Models\SubscriptionPayment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('i_subscription_payments', function (Blueprint $table) {
            $table->string('receipt_number', 32)->nullable()->unique()->after('payment_reference');
        });

        // Give payments that are already completed the same number their receipt page showed.
        SubscriptionPayment::query()
            ->where('status', 'completed')
            ->whereNull('receipt_number')
            ->orderBy('created_at')
            ->each(function (SubscriptionPayment $payment) {
                $payment->assignReceiptNumber();
                $payment->saveQuietly();
            });
    }

    public function down(): void
    {
        Schema::table('i_subscription_payments', function (Blueprint $table) {
            $table->dropUnique(['receipt_number']);
            $table->dropColumn('receipt_number');
        });
    }
};
