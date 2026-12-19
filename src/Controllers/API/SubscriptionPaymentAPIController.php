<?php

namespace Codizium\Core\Controllers\API;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Models\SubscriptionPayment;
use Codizium\Core\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SubscriptionPaymentAPIController extends BaseController
{
    protected CoreJsonResponse $response;
    protected SubscriptionService $subscriptionService;

    public function __construct(SubscriptionService $subscriptionService)
    {
        parent::__construct();
        $this->response = new CoreJsonResponse(null, request());
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * Display a listing of payments.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = SubscriptionPayment::with(['subscription.plan', 'organization']);

            // Apply filters
            if ($request->has('organization_id') && $request->organization_id) {
                $query->where('organization_id', $request->organization_id);
            }

            if ($request->has('subscription_id') && $request->subscription_id) {
                $query->where('subscription_id', $request->subscription_id);
            }

            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            if ($request->has('payment_method') && $request->payment_method) {
                $query->where('payment_method', $request->payment_method);
            }

            if ($request->filled('receipt_number')) {
                $query->where('receipt_number', strtoupper(trim((string) $request->receipt_number)));
            }

            // Pagination
            $perPage = $request->get('per_page', 15);
            $payments = $query->orderBy('created_at', 'desc')->paginate($perPage);

            return $this->response->success($payments, "Payments retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve payments: ' . $e->getMessage(),
                500,
                'PAYMENT_LIST_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Display the specified payment.
     */
    public function show($id): JsonResponse
    {
        try {
            $payment = SubscriptionPayment::with(['subscription.plan', 'organization'])->findOrFail($id);
            return $this->response->success($payment, "Payment retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->notFound('Payment not found');
        }
    }

    /**
     * Process a payment.
     */
    public function process(Request $request, $id): JsonResponse
    {
        try {
            $payment = SubscriptionPayment::findOrFail($id);

            if ($payment->status !== 'pending') {
                return $this->response->error(
                    'Payment is not in pending status',
                    400,
                    'PAYMENT_NOT_PENDING'
                );
            }

            $result = $this->subscriptionService->processPayment($payment->subscription, $payment);

            return $this->response->success($result, "Payment processing initiated successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to process payment: ' . $e->getMessage(),
                500,
                'PAYMENT_PROCESS_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Handle payment callback from payment gateway.
     */
    public function callback(Request $request): JsonResponse
    {
        try {
            $reference = $request->get('reference') ?? $request->get('trxref');

            if (!$reference) {
                return $this->response->error(
                    'Payment reference is required',
                    400,
                    'MISSING_REFERENCE'
                );
            }

            $success = $this->subscriptionService->handlePaymentCallback([
                'reference' => $reference
            ]);

            if ($success) {
                return $this->response->success(null, "Payment processed successfully");
            } else {
                return $this->response->error(
                    'Payment processing failed',
                    400,
                    'PAYMENT_FAILED'
                );
            }
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to handle payment callback: ' . $e->getMessage(),
                500,
                'CALLBACK_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get overdue payments.
     */
    public function overdue(Request $request): JsonResponse
    {
        try {
            $query = SubscriptionPayment::with(['subscription.plan', 'organization'])
                ->overdue();

            if ($request->has('organization_id')) {
                $query->where('organization_id', $request->organization_id);
            }

            $payments = $query->orderBy('due_date', 'asc')->paginate(20);

            return $this->response->success($payments, "Overdue payments retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve overdue payments: ' . $e->getMessage(),
                500,
                'OVERDUE_PAYMENTS_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Get payment statistics.
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $organizationId = $request->get('organization_id');

            $query = SubscriptionPayment::query();

            if ($organizationId) {
                $query->where('organization_id', $organizationId);
            }

            $stats = [
                'total_payments' => (clone $query)->count(),
                'successful_payments' => (clone $query)->successful()->count(),
                'pending_payments' => (clone $query)->pending()->count(),
                'failed_payments' => (clone $query)->status('failed')->count(),
                'overdue_payments' => (clone $query)->overdue()->count(),
                'total_amount' => (clone $query)->successful()->sum('amount'),
                'pending_amount' => (clone $query)->pending()->sum('amount'),
            ];

            return $this->response->success($stats, "Payment statistics retrieved successfully");
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to retrieve payment statistics: ' . $e->getMessage(),
                500,
                'PAYMENT_STATS_ERROR',
                [],
                $e
            );
        }
    }
}