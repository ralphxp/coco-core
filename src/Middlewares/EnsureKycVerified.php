<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Codizium\CocoCore\Enums\KycStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureKycVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Get the member associated with the user
        $member = $user->member;

        if (!$member) {
            return response()->json([
                'message' => 'Member profile not found. Please complete your registration.',
                'error' => 'MEMBER_NOT_FOUND'
            ], 403);
        }

        // Check KYC status
        if ($member->kyc_status !== KycStatus::VERIFIED) {
            $message = match ($member->kyc_status) {
                KycStatus::PENDING => 'Your KYC verification is pending. Please wait for approval.',
                KycStatus::REJECTED => 'Your KYC verification was rejected. Please update your documents and resubmit.',
                KycStatus::IN_REVIEW => 'Your KYC documents are under review.',
                default => 'KYC verification is required to access this feature.'
            };

            return response()->json([
                'message' => $message,
                'kyc_status' => $member->kyc_status->value,
                'error' => 'KYC_NOT_VERIFIED'
            ], 403);
        }

        return $next($request);
    }
}