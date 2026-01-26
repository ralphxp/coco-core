<?php

namespace Codizium\CocoCore\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberResource extends JsonResource
{

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone_number, // Frontend expects 'phone'
            'phone_number' => $this->phone_number,
            'date_of_birth' => $this->date_of_birth,
            'national_id_number' => $this->national_id_number,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'country' => $this->country,
            'postal_code' => $this->postal_code,
            // 'user' => UserResource::collection($this->user)->toArray($request),
            'status' => $this->isActive() ? 'Active' : 'Inactive',
            // KYC Fields
            'kyc_status' => $this->kyc_status,
            'bvn' => $this->bvn,
            'nin' => $this->nin,
            'voters_card_number' => $this->voters_card_number,
            'voters_card_state' => $this->voters_card_state,
            'voters_card_lga' => $this->voters_card_lga,
            'id_type' => $this->id_type,
            'id_number' => $this->id_number,
            'id_expiry_date' => $this->id_expiry_date,
            'employment_status' => $this->employment_status,
            'monthly_income' => $this->monthly_income,
            'employer_name' => $this->employer_name,
            'employer_address' => $this->employer_address,
            'proof_of_address_type' => $this->proof_of_address_type,
            'proof_of_address_document_path' => $this->proof_of_address_document_path,
            'next_of_kin_name' => $this->next_of_kin_name,
            'next_of_kin_relationship' => $this->next_of_kin_relationship,
            'next_of_kin_phone' => $this->next_of_kin_phone,
            'next_of_kin_address' => $this->next_of_kin_address,
            'id_document_path' => $this->id_document_path,
            'utility_bill_path' => $this->utility_bill_path,
            'bank_statement_path' => $this->bank_statement_path,
            'passport_photo_path' => $this->passport_photo_path,
            'kyc_submitted_at' => $this->kyc_submitted_at,
            'kyc_verified_at' => $this->kyc_verified_at,
            'kyc_rejection_reason' => $this->kyc_rejection_reason,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
