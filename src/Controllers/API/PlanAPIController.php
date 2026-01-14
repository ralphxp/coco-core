<?php

namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Helpers\CoreJsonResponse;
use Codizium\CocoCore\Models\Plan;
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

    /**
     * Display a listing of plans.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Plan::query();

            // Apply filters
            if ($request->has('type') && $request->type) {
                $query->where('type', $request->type);
            }

            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            // Pagination
            $perPage = $request->get('per_page', 15);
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
            $validator = Validator::make($request->all(), [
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

            $plan = Plan::create($request->all());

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
            $plan = Plan::findOrFail($id);

            $validator = Validator::make($request->all(), [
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

            $plan->update($request->all());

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
            $plan = Plan::findOrFail($id);

            // Check if plan has active subscriptions
            if ($plan->activeSubscriptions()->exists()) {
                return $this->response->error(
                    'Cannot delete plan with active subscriptions',
                    400,
                    'PLAN_DELETION_ERROR'
                );
            }

            $plan->delete();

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