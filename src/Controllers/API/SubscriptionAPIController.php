<?php

namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Helpers\CoreJsonResponse;
use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Models\Plan;
use Codizium\CocoCore\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SubscriptionAPIController extends BaseController
{
    protected CoreJsonResponse $response;

    public function __construct()
    {
        parent::__construct();
        $this->response = new CoreJsonResponse(null, request());
    }

    /**
     * Display a listing of subscriptions.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Subscription::with(['organization', 'plan']);

            // Apply filters
            if ($request->has('organization_id') && $request->organization_id) {
                $query->where('organization_id', $request->organization_id);
            }

            if ($request->has('plan_id') && $request->plan_id) {
                $query->where('plan_id', $request->plan_id);
            }

            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            // Pagination
            $perPage = $request->get('per_page', 15);
            $subscriptions = $query->paginate($perPage);

            return $this->response->success($subscriptions, "Subscriptions retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve subscriptions: ' . $e->getMessage(),
                500,
                'SUBSCRIPTION_LIST_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Store a newly created subscription.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'organization_id' => 'required|exists:i_organizations,id',
                'plan_id' => 'required|exists:core_plans,id',
                'billing_cycle' => 'nullable|string|in:monthly,yearly',
                'meta_data' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return $this->response->validationError($validator->errors()->toArray());
            }

            DB::beginTransaction();

            $organization = Organization::findOrFail($request->organization_id);
            $plan = Plan::findOrFail($request->plan_id);

            // Check if organization already has an active subscription
            $activeSubscription = $organization->activeSubscription();
            if ($activeSubscription) {
                DB::rollBack();
                return $this->response->error(
                    'Organization already has an active subscription',
                    400,
                    'ACTIVE_SUBSCRIPTION_EXISTS'
                );
            }

            // Calculate end date based on plan validity
            $startDate = now();
            $endDate = $this->calculateEndDate($startDate, $plan->validity);

            $subscription = Subscription::create([
                'organization_id' => $request->organization_id,
                'plan_id' => $request->plan_id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => 'active',
                'price' => $plan->price,
                'billing_cycle' => $request->billing_cycle ?? 'monthly',
                'meta_data' => $request->meta_data ?? []
            ]);

            DB::commit();

            return $this->response->created($subscription->load(['organization', 'plan']), "Subscription created successfully");
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->response->error(
                'Failed to create subscription: ' . $e->getMessage(),
                500,
                'SUBSCRIPTION_CREATION_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Display the specified subscription.
     */
    public function show($id): JsonResponse
    {
        try {
            $subscription = Subscription::with(['organization', 'plan'])->findOrFail($id);
            return $this->response->success($subscription, "Subscription retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->notFound('Subscription not found');
        }
    }

    /**
     * Update the specified subscription (upgrade/downgrade).
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $subscription = Subscription::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'plan_id' => 'sometimes|required|exists:core_plans,id',
                'billing_cycle' => 'nullable|string|in:monthly,yearly',
                'meta_data' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return $this->response->validationError($validator->errors()->toArray());
            }

            DB::beginTransaction();

            if ($request->has('plan_id') && $request->plan_id !== $subscription->plan_id) {
                // This is a plan change (upgrade/downgrade)
                $newPlan = Plan::findOrFail($request->plan_id);

                // Update subscription with new plan
                $subscription->update([
                    'plan_id' => $request->plan_id,
                    'price' => $newPlan->price,
                    'billing_cycle' => $request->billing_cycle ?? $subscription->billing_cycle,
                    'meta_data' => array_merge($subscription->meta_data ?? [], $request->meta_data ?? [])
                ]);
            } else {
                // Regular update
                $subscription->update($request->only(['billing_cycle', 'meta_data']));
            }

            DB::commit();

            return $this->response->success($subscription->load(['organization', 'plan']), "Subscription updated successfully");
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->response->error(
                'Failed to update subscription: ' . $e->getMessage(),
                500,
                'SUBSCRIPTION_UPDATE_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Cancel the specified subscription.
     */
    public function cancel($id): JsonResponse
    {
        try {
            $subscription = Subscription::findOrFail($id);

            if (!$subscription->isActive()) {
                return $this->response->error(
                    'Subscription is not active',
                    400,
                    'SUBSCRIPTION_NOT_ACTIVE'
                );
            }

            $subscription->cancel();

            return $this->response->success($subscription, "Subscription cancelled successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to cancel subscription: ' . $e->getMessage(),
                500,
                'SUBSCRIPTION_CANCEL_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Suspend the specified subscription.
     */
    public function suspend($id): JsonResponse
    {
        try {
            $subscription = Subscription::findOrFail($id);

            if ($subscription->status !== 'active') {
                return $this->response->error(
                    'Subscription is not active',
                    400,
                    'SUBSCRIPTION_NOT_ACTIVE'
                );
            }

            $subscription->suspend();

            return $this->response->success($subscription, "Subscription suspended successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to suspend subscription: ' . $e->getMessage(),
                500,
                'SUBSCRIPTION_SUSPEND_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Reactivate the specified subscription.
     */
    public function reactivate($id): JsonResponse
    {
        try {
            $subscription = Subscription::findOrFail($id);

            if ($subscription->status !== 'suspended') {
                return $this->response->error(
                    'Subscription is not suspended',
                    400,
                    'SUBSCRIPTION_NOT_SUSPENDED'
                );
            }

            $subscription->reactivate();

            return $this->response->success($subscription, "Subscription reactivated successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to reactivate subscription: ' . $e->getMessage(),
                500,
                'SUBSCRIPTION_REACTIVATE_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get subscription history.
     */
    public function history($id): JsonResponse
    {
        try {
            $subscription = Subscription::findOrFail($id);

            $history = \Codizium\CocoCore\Models\SubscriptionHistory::where('subscription_id', $id)
                ->with(['plan'])
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return $this->response->success($history, "Subscription history retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve subscription history: ' . $e->getMessage(),
                500,
                'SUBSCRIPTION_HISTORY_ERROR',
                [],
                $e
            );
        }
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
}