<?php

namespace Codizium\Core\Resources;

use Codizium\Core\Models\Referral;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReferralResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Referral $this */
        return [
            'id' => $this->id,
            'referrer_id' => $this->referrer_id,
            'referred_id' => $this->referred_id,
            'referral_code' => $this->referral_code,
            'status' => $this->status,
            'referrer_bonus_amount' => $this->referrer_bonus_amount ? (float) $this->referrer_bonus_amount : null,
            'referred_bonus_amount' => $this->referred_bonus_amount ? (float) $this->referred_bonus_amount : null,
            'first_deposit_amount' => $this->first_deposit_amount ? (float) $this->first_deposit_amount : null,
            'first_deposit_at' => $this->first_deposit_at ? $this->first_deposit_at->toIso8601String() : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            
            // Relations
            'referrer' => $this->whenLoaded('referrer', function () {
                return [
                    'id' => $this->referrer->id,
                    'name' => $this->referrer->name,
                    'email' => $this->referrer->email,
                ];
            }),
            'referred' => $this->whenLoaded('referred', function () {
                return [
                    'id' => $this->referred->id,
                    'name' => $this->referred->name,
                    'email' => $this->referred->email,
                ];
            }),
        ];
    }
}
