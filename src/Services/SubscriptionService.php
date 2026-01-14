<?php

namespace Codizium\CocoCore\Services;

use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Models\Plan;
use Codizium\CocoCore\Models\Subscription;
use Codizium\CocoCore\Models\SubscriptionHistory;
use Codizium\CocoCore\Models\SubscriptionPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SubscriptionService
{
    /**
     * Create a new subscription for an organization.
     */
    public function createSubscription(Organization $organization, Plan $plan, array $options = []): Subscription
    {
        // Check if organization already has an active subscription
        if ($organization->activeSubscription()) {
            throw new \Exception('Organization already has an active subscription');
        }

        DB::beginTransaction();

        try {
            $startDate = now();
            $endDate = $this->calculateEndDate($startDate, $plan->validity);

            $subscription = Subscription::create([
                'organization_id' => $organization->id,
                'plan_id' => $plan->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => 'active',
                'price' => $plan->price,
                'billing_cycle' => $options['billing_cycle'] ?? 'monthly',
                'meta_data' => $options['meta_data'] ?? []
            ]);

            // Create initial payment record
            $payment = SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'organization_id' => $organization->id,
                'payment_reference' => 'sub_' . $subscription->id . '_' . time(),
                'payment_method' => $options['payment_method'] ?? 'paystack',
                'payment_provider' => $options['payment_provider'] ?? 'paystack',
                'amount' => $subscription->price,
                'currency' => $options['currency'] ?? 'NGN',
                'status' => 'pending',
                'billing_cycle' => $subscription->billing_cycle,
                'billing_period_start' => $subscription->start_date,
                'billing_period_end' => $subscription->end_date,
                'due_date' => $subscription->start_date,
                'meta_data' => $options['payment_meta'] ?? []
            ]);

            // Log history
            $this->logHistory($subscription, 'created', null, 'active', null, $subscription->toArray(), $options['changed_by'] ?? null);

            // Process payment if payment method is provided
            if (isset($options['payment_method'])) {
                $this->processPayment($subscription, $payment, $options['payment_method']);
            }

            DB::commit();

            return $subscription;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Upgrade or downgrade a subscription.
     */
    public function changePlan(Subscription $subscription, Plan $newPlan, ?string $changedBy = null): Subscription
    {
        DB::beginTransaction();

        try {
            $oldData = $subscription->toArray();
            $action = $newPlan->price > $subscription->price ? 'upgraded' : 'downgraded';

            $subscription->update([
                'plan_id' => $newPlan->id,
                'price' => $newPlan->price,
            ]);

            $newData = $subscription->fresh()->toArray();

            $this->logHistory($subscription, $action, $subscription->status, $subscription->status, $oldData, $newData, $changedBy);

            DB::commit();

            return $subscription->fresh(['organization', 'plan']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Cancel a subscription.
     */
    public function cancelSubscription(Subscription $subscription, ?string $changedBy = null): bool
    {
        $oldStatus = $subscription->status;
        $oldData = $subscription->toArray();

        $result = $subscription->cancel();

        if ($result) {
            $this->logHistory($subscription, 'cancelled', $oldStatus, 'cancelled', $oldData, $subscription->fresh()->toArray(), $changedBy);
        }

        return $result;
    }

    /**
     * Process payment using Paystack.
     */
    public function processPayment(Subscription $subscription, SubscriptionPayment $payment, array $paymentData = []): array
    {
        $paystackSecretKey = config('services.paystack.secret_key');

        if (!$paystackSecretKey) {
            throw new \Exception('Paystack secret key not configured');
        }

        // Example Paystack API call
        $response = Http::withToken($paystackSecretKey)
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $subscription->organization->email,
                'amount' => $payment->amount * 100, // Paystack expects amount in kobo
                'reference' => $payment->payment_reference,
                'callback_url' => config('app.url') . '/api/core/payments/callback',
                'metadata' => [
                    'subscription_id' => $subscription->id,
                    'organization_id' => $subscription->organization_id,
                    'payment_id' => $payment->id,
                ]
            ]);

        if ($response->successful()) {
            $data = $response->json();

            // Update payment with gateway response
            $payment->update([
                'payment_data' => $data,
                'meta_data' => array_merge($payment->meta_data ?? [], [
                    'payment_url' => $data['data']['authorization_url'],
                    'initialized_at' => now(),
                ])
            ]);

            return $data;
        }

        // Mark payment as failed
        $payment->markAsFailed('Payment initialization failed: ' . $response->body());

        throw new \Exception('Payment initialization failed: ' . $response->body());
    }

    /**
     * Create a payment record for subscription.
     */
    public function createPayment(Subscription $subscription, array $paymentData = []): SubscriptionPayment
    {
        return SubscriptionPayment::create([
            'subscription_id' => $subscription->id,
            'organization_id' => $subscription->organization_id,
            'payment_reference' => $paymentData['reference'] ?? 'sub_' . $subscription->id . '_' . time() . '_' . rand(1000, 9999),
            'payment_method' => $paymentData['method'] ?? 'paystack',
            'payment_provider' => $paymentData['provider'] ?? 'paystack',
            'amount' => $paymentData['amount'] ?? $subscription->price,
            'currency' => $paymentData['currency'] ?? 'NGN',
            'status' => $paymentData['status'] ?? 'pending',
            'billing_cycle' => $paymentData['billing_cycle'] ?? $subscription->billing_cycle,
            'billing_period_start' => $paymentData['period_start'] ?? $subscription->start_date,
            'billing_period_end' => $paymentData['period_end'] ?? $subscription->end_date,
            'due_date' => $paymentData['due_date'] ?? now(),
            'meta_data' => $paymentData['meta_data'] ?? []
        ]);
    }

    /**
     * Handle payment callback from Paystack.
     */
    public function handlePaymentCallback(array $paymentData): bool
    {
        // Verify payment with Paystack
        $paystackSecretKey = config('services.paystack.secret_key');

        $response = Http::withToken($paystackSecretKey)
            ->get('https://api.paystack.co/transaction/verify/' . $paymentData['reference']);

        if ($response->successful()) {
            $data = $response->json();

            if ($data['data']['status'] === 'success') {
                // Find the payment record
                $payment = SubscriptionPayment::where('payment_reference', $paymentData['reference'])->first();

                if ($payment) {
                    // Mark payment as completed
                    $payment->markAsCompleted();
                    $payment->update([
                        'payment_data' => array_merge($payment->payment_data ?? [], $data),
                        'paid_at' => now()
                    ]);

                    // Update subscription status if it was pending
                    $subscription = $payment->subscription;
                    if ($subscription->status === 'pending') {
                        $subscription->update(['status' => 'active']);
                    }

                    return true;
                }
            } else {
                // Payment failed
                $payment = SubscriptionPayment::where('payment_reference', $paymentData['reference'])->first();
                if ($payment) {
                    $payment->markAsFailed('Payment verification failed');
                }
            }
        }

        return false;
    }

    /**
     * Calculate end date based on validity string.
     */
    private function calculateEndDate($startDate, $validity)
    {
        if (!$validity) {
            return null; // Unlimited
        }

        // Parse validity like "30 days", "1 year", etc.
        if (preg_match('/(\d+)\s*(day|month|year)s?/', $validity, $matches)) {
            $amount = $matches[1];
            $unit = $matches[2];

            return $startDate->copy()->add($amount, $unit);
        }

        return null;
    }

    /**
     * Log subscription history.
     */
    private function logHistory(Subscription $subscription, string $action, ?string $oldStatus, string $newStatus, ?array $oldData = null, ?array $newData = null, ?string $changedBy = null, ?string $notes = null): void
    {
        SubscriptionHistory::create([
            'subscription_id' => $subscription->id,
            'organization_id' => $subscription->organization_id,
            'plan_id' => $subscription->plan_id,
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'old_data' => $oldData,
            'new_data' => $newData,
            'changed_by' => $changedBy,
            'notes' => $notes
        ]);
    }
}