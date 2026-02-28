<?php

namespace Codizium\Core\Services;

use Codizium\Core\Models\Referral;
use Codizium\Core\Models\User;
use Illuminate\Support\Facades\Log;

class ReferralService
{
    /**
     * Get or create referral code for a user
     */
    public function getOrCreateReferralCode(User $user): string
    {
        // Check if user already has a referral code
        $existingReferral = Referral::where('referrer_id', $user->id)
            ->where('referred_id', $user->id)
            ->first();

        if ($existingReferral) {
            return $existingReferral->referral_code;
        }

        // Create new referral code
        $code = Referral::generateReferralCode();
        
        Referral::create([
            'referrer_id' => $user->id,
            'referred_id' => $user->id,
            'referral_code' => $code,
            'status' => Referral::STATUS_COMPLETED,
        ]);

        return $code;
    }

    /**
     * Apply a referral code during registration
     */
    public function applyReferralCode(string $referralCode, User $referredUser): ?Referral
    {
        $referral = Referral::where('referral_code', $referralCode)
            ->where('referred_id', '!=', $referredUser->id)
            ->first();

        if (!$referral) {
            return null;
        }

        // Check if user already used a referral code
        $existingReferral = Referral::where('referred_id', $referredUser->id)
            ->where('referrer_id', '!=', $referredUser->id)
            ->first();

        if ($existingReferral) {
            return null;
        }

        $newReferral = Referral::create([
            'referrer_id' => $referral->referrer_id,
            'referred_id' => $referredUser->id,
            'referral_code' => $referralCode,
            'status' => Referral::STATUS_PENDING,
        ]);

        Log::info('Referral code applied', [
            'referrer_id' => $referral->referrer_id,
            'referred_id' => $referredUser->id,
            'code' => $referralCode,
        ]);

        return $newReferral;
    }

    /**
     * Get referral stats for a user
     */
    public function getReferralStats(User $user): array
    {
        $referrerReferrals = Referral::where('referrer_id', $user->id)
            ->where('referred_id', '!=', $user->id)
            ->get();

        $totalReferrals = $referrerReferrals->count();
        $completedReferrals = $referrerReferrals->where('status', Referral::STATUS_COMPLETED)->count();
        $pendingReferrals = $referrerReferrals->where('status', Referral::STATUS_PENDING)->count();
        $totalBonusesEarned = (float) ($referrerReferrals->sum('referrer_bonus_amount') ?? 0);

        // Get user's own referral code
        $myCode = $this->getOrCreateReferralCode($user);

        return [
            'total_referrals' => $totalReferrals,
            'completed_referrals' => $completedReferrals,
            'pending_referrals' => $pendingReferrals,
            'total_bonuses_earned' => $totalBonusesEarned,
            'referral_code' => $myCode,
        ];
    }

    /**
     * Get list of referrals for a user
     */
    public function getReferrals(User $user, int $page = 1, int $limit = 20): array
    {
        $referrals = Referral::where('referrer_id', $user->id)
            ->where('referred_id', '!=', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        return [
            'data' => $referrals->items(),
            'meta' => [
                'current_page' => $referrals->currentPage(),
                'last_page' => $referrals->lastPage(),
                'per_page' => $referrals->perPage(),
                'total' => $referrals->total(),
            ],
        ];
    }

    /**
     * Complete a referral when first deposit is made
     */
    public function completeReferral(User $referredUser, float $depositAmount): ?Referral
    {
        $referral = Referral::where('referred_id', $referredUser->id)
            ->where('status', Referral::STATUS_PENDING)
            ->first();

        if (!$referral) {
            return null;
        }

        // Get bonus amounts from config
        $referrerBonus = (float) config('referral.referrer_bonus_amount', 500);
        $referredBonus = (float) config('referral.referred_bonus_amount', 200);

        $referral->update([
            'status' => Referral::STATUS_COMPLETED,
            'first_deposit_amount' => $depositAmount,
            'first_deposit_at' => now(),
            'referrer_bonus_amount' => $referrerBonus,
            'referred_bonus_amount' => $referredBonus,
        ]);

        Log::info('Referral completed', [
            'referral_id' => $referral->id,
            'referrer_id' => $referral->referrer_id,
            'referred_id' => $referredUser->id,
            'deposit_amount' => $depositAmount,
        ]);

        return $referral;
    }

    /**
     * Check if a user has used a referral code
     */
    public function hasUsedReferralCode(User $user): bool
    {
        return Referral::where('referred_id', $user->id)
            ->where('referrer_id', '!=', $user->id)
            ->exists();
    }

    /**
     * Validate a referral code
     */
    public function validateReferralCode(string $code): bool
    {
        return Referral::where('referral_code', $code)->exists();
    }

    /**
     * Get referral by code
     */
    public function getReferralByCode(string $code): ?Referral
    {
        return Referral::where('referral_code', $code)->first();
    }

    /**
     * Get referred user info
     */
    public function getReferredUser(User $user): ?User
    {
        $referral = Referral::where('referrer_id', $user->id)
            ->where('referred_id', '!=', $user->id)
            ->where('status', Referral::STATUS_COMPLETED)
            ->first();

        if (!$referral) {
            return null;
        }

        return User::find($referral->referred_id);
    }
}
