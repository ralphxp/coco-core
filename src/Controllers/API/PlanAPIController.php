<?php

namespace Codizium\Core\Controllers\API;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Events\CoreEntityChanged;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PlanAPIController extends BaseController
{
    protected CoreJsonResponse $response;

    public function __construct()
    {
        parent::__construct();
        $this->response = new CoreJsonResponse(null, request());
    }

    protected function normalizedPayload(Request $request): array
    {
        $payload = $request->except(['_method', '_token']);

        if (array_key_exists('features', $payload) && $payload['features'] === '') {
            $payload['features'] = [];
        }

        if (array_key_exists('meta_data', $payload) && $payload['meta_data'] === '') {
            $payload['meta_data'] = null;
        }

        return $payload;
    }

    protected function planPayload(Plan $plan): array
    {
        $actor = auth()->user();

        return [
            'id' => $plan->id,
            'organization_id' => $actor?->organization_id,
            'name' => $plan->name,
            'description' => $plan->description,
            'type' => $plan->type,
            'validity' => $plan->validity,
            'price' => (float) $plan->price,
            'discount_rate' => (float) $plan->discount_rate,
            'discount_amount' => (float) $plan->discount_amount,
            'features' => $plan->features ?? [],
            'meta_data' => $plan->meta_data,
            'status' => $plan->status,
            'created_at' => optional($plan->created_at)?->toISOString(),
            'updated_at' => optional($plan->updated_at)?->toISOString(),
        ];
    }

    /**
     * Display a listing of plans.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            abort_unless($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super-admin', 'organization-admin', 'admin']), 403);

            $query = Plan::query();

            // Apply filters
            if ($request->has('type') && $request->type) {
                $query->where('type', $request->type);
            }

            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            // Pagination
            $perPage = (int) $request->get('per_page', 15);
            $perPage = max(1, min(100, $perPage));
            $plans = $query->paginate($perPage);

            return $this->response->success($plans, "Plans retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve plans: ' . $e->getMessage(),
                500,
                'PLAN_LIST_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Store a newly created plan.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            abort_unless($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super-admin', 'organization-admin', 'admin']), 403);

            $payload = $this->normalizedPayload($request);

            $validator = Validator::make($payload, [
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'type' => 'nullable|string',
                'validity' => 'nullable|string',
                'price' => 'required|numeric|min:0',
                'discount_rate' => 'nullable|numeric|min:0|max:100',
                'discount_amount' => 'nullable|numeric|min:0',
                'features' => 'nullable|array',
                'status' => 'nullable|string|in:active,inactive',
                'meta_data' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return $this->response->validationError($validator->errors()->toArray());
            }

            $plan = Plan::create($validator->validated());
            $plan = $plan->fresh();
            event(new CoreEntityChanged('plan', 'created', $this->planPayload($plan)));

            return $this->response->created($plan, "Plan created successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to create plan: ' . $e->getMessage(),
                500,
                'PLAN_CREATION_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Display the specified plan.
     */
    public function show($id): JsonResponse
    {
        try {
            $plan = Plan::findOrFail($id);
            return $this->response->success($plan, "Plan retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->notFound('Plan not found');
        }
    }

    /**
     * Update the specified plan.
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $user = $request->user();
            abort_unless($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super-admin', 'organization-admin', 'admin']), 403);

            $plan = Plan::findOrFail($id);
            $previous = $this->planPayload($plan);

            $payload = $this->normalizedPayload($request);

            $validator = Validator::make($payload, [
                'name' => 'sometimes|required|string|max:255',
                'description' => 'nullable|string',
                'type' => 'nullable|string',
                'validity' => 'nullable|string',
                'price' => 'sometimes|required|numeric|min:0',
                'discount_rate' => 'nullable|numeric|min:0|max:100',
                'discount_amount' => 'nullable|numeric|min:0',
                'features' => 'nullable|array',
                'status' => 'nullable|string|in:active,inactive',
                'meta_data' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return $this->response->validationError($validator->errors()->toArray());
            }

            $plan->update($validator->validated());
            $plan = $plan->fresh();

            $current = $this->planPayload($plan);
            $current['previous_status'] = $previous['status'] ?? null;
            $current['previous_name'] = $previous['name'] ?? null;
            event(new CoreEntityChanged('plan', 'updated', $current));

            return $this->response->success($plan, "Plan updated successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to update plan: ' . $e->getMessage(),
                500,
                'PLAN_UPDATE_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Remove the specified plan.
     */
    public function destroy($id): JsonResponse
    {
        try {
            $user = request()->user();
            abort_unless($user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super-admin', 'organization-admin', 'admin']), 403);

            $plan = Plan::findOrFail($id);
            $payload = $this->planPayload($plan);

            // Check if plan has active subscriptions
            if ($plan->activeSubscriptions()->exists()) {
                return $this->response->error(
                    'Cannot delete plan with active subscriptions',
                    400,
                    'PLAN_DELETION_ERROR'
                );
            }

            $plan->delete();
            event(new CoreEntityChanged('plan', 'deleted', $payload));

            return $this->response->success(null, "Plan deleted successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to delete plan: ' . $e->getMessage(),
                500,
                'PLAN_DELETION_ERROR',
                [],
                $e
            );
        }
    }
}
