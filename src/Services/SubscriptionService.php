<?php

namespace Codizium\Core\Services;

use Codizium\Core\Managers\PaystackManager;
use Codizium\Core\Models\Organization;
use Codizium\Core\Models\Plan;
use Codizium\Core\Models\Subscription;
use Codizium\Core\Models\SubscriptionHistory;
use Codizium\Core\Models\SubscriptionPayment;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function __construct(
        protected PaystackManager $paystackManager
    ) {
    }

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
        if (!env('PAYSTACK_SECRET_KEY')) {
            throw new \Exception('Paystack secret key not configured');
        }

        $callbackUrl = $paymentData['callback_url']
            ?? (function_exists('route') && \Route::has('platform-manager.subscriptions.callback')
                ? route('platform-manager.subscriptions.callback')
                : config('app.url') . '/api/' . trim(config('coco.api_prefix', 'v1'), '/') . '/core/payments/callback');

        $response = $this->paystackManager->initializePaymentWithRetry([
            'email' => $subscription->organization->email,
            'amount' => (int) round($payment->amount * 100),
            'reference' => $payment->payment_reference,
            'callback_url' => $callbackUrl,
            'metadata' => [
                'subscription_id' => $subscription->id,
                'organization_id' => $subscription->organization_id,
                'payment_id' => $payment->id,
            ],
        ]);

        if ($response && isset($response->status) && $response->status === true) {
            $data = json_decode(json_encode($response), true);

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
        $errorMessage = is_object($response)
            ? ($response->message ?? 'Payment initialization failed')
            : 'Payment initialization failed';
        $payment->markAsFailed($errorMessage);

        throw new \Exception($errorMessage);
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
        $response = $this->paystackManager->verifyTransaction($paymentData['reference']);

        if ($response && isset($response->status) && $response->status === true) {
            $data = json_decode(json_encode($response), true);

            if (($data['data']['status'] ?? null) === 'success') {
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
                    $payment->markAsFailed($data['message'] ?? 'Payment verification failed');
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

        // Parse validity like "30 days", "1 month", "1 term", or "1 year".
        if (preg_match('/(\d+)\s*(day|month|term|year)s?/', $validity, $matches)) {
            $amount = $matches[1];
            $unit = $matches[2];

            if ($unit === 'term') {
                // Treat one academic term as three calendar months.
                return $startDate->copy()->addMonths($amount * 3);
            }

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
