<?php

namespace Codizium\Core\Controllers\API;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\User;
use Codizium\Core\Services\ReferralService;
use Codizium\Core\Resources\ReferralResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReferralAPIController extends BaseController
{
    protected ReferralService $referralService;

    public function __construct(ReferralService $referralService)
    {
        $this->referralService = $referralService;
    }

    /**
     * Get current user's referral code
     * GET /api/referral/code
     */
    public function getReferralCode(): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $code = $this->referralService->getOrCreateReferralCode($user);

        return response()->json([
            'success' => true,
            'data' => [
                'referral_code' => $code,
            ]
        ]);
    }

    /**
     * Get referral stats for current user
     * GET /api/referral/stats
     */
    public function getStats(): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $stats = $this->referralService->getReferralStats($user);

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get list of referrals for current user
     * GET /api/referrals
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $page = (int) $request->query('page', 1);
        $limit = (int) $request->query('limit', 20);

        $referrals = $this->referralService->getReferrals($user, $page, $limit);

        return response()->json([
            'success' => true,
            'data' => ReferralResource::collection(collect($referrals['data'])),
            'meta' => $referrals['meta']
        ]);
    }

    /**
     * Validate a referral code (public endpoint)
     * POST /api/referral/validate
     */
    // public function validate(Request $request)
    // {
    //     $request->validate([
    //         'referral_code' => 'required|string|max:20'
    //     ]);

    //     $code = $request->input('referral_code');
    //     $isValid = $this->referralService->validateReferralCode($code);

    //     return response()->json([
    //         'success' => true,
    //         'data' => [
    //             'valid' => $isValid,
    //             'referral_code' => $code
    //         ]
    //     ]);
    // }

    /**
     * Apply a referral code during registration
     * POST /api/referral/apply
     */
    public function apply(Request $request): JsonResponse
    {
        $request->validate([
            'referral_code' => 'required|string|max:20'
        ]);

        $code = $request->input('referral_code');
        
        // Get user from request (should be set by auth middleware)
        $userId = $request->attributes->get('user_id');
        
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $user = User::find($userId);
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        // Check if user already used a referral code
        if ($this->referralService->hasUsedReferralCode($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You have already used a referral code'
            ], 400);
        }

        // Check if the code is valid
        $referral = $this->referralService->getReferralByCode($code);
        
        if (!$referral) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid referral code'
            ], 400);
        }

        // Check if user is trying to use their own code
        if ($referral->referrer_id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot use your own referral code'
            ], 400);
        }

        $appliedReferral = $this->referralService->applyReferralCode($code, $user);

        if (!$appliedReferral) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to apply referral code'
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Referral code applied successfully',
            'data' => [
                'referral' => new ReferralResource($appliedReferral)
            ]
        ]);
    }

    /**
     * Complete a referral (called when first deposit is made)
     * POST /api/referral/complete
     */
    public function complete(Request $request): JsonResponse
    {
        $request->validate([
            'deposit_amount' => 'required|numeric|min:1'
        ]);

        $user = Auth::user();
        
        if (!$user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $depositAmount = (float) $request->input('deposit_amount');
        
        $referral = $this->referralService->completeReferral($user, $depositAmount);

        if (!$referral) {
            return response()->json([
                'success' => false,
                'message' => 'No pending referral found to complete'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Referral completed successfully',
            'data' => [
                'referral' => new ReferralResource($referral),
                'bonuses' => [
                    'referrer_bonus' => $referral->referrer_bonus_amount,
                    'referred_bonus' => $referral->referred_bonus_amount
                ]
            ]
        ]);
    }
}
