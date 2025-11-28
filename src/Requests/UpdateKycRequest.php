<?php

namespace Codizium\CocoCore\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKycRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            // BVN validation (optional for updates)
            'bvn' => 'nullable|string|size:11|regex:/^[0-9]+$/',

            // NIN validation (optional for updates)
            'nin' => 'nullable|string|size:11|regex:/^[0-9]+$/',

            // Voter's Card Details (optional for updates)
            'voters_card_number' => 'nullable|string|max:255',
            'voters_card_state' => 'nullable|string|max:255',
            'voters_card_lga' => 'nullable|string|max:255',

            // Proof of Address (optional for updates)
            'proof_of_address_type' => 'nullable|string|in:utility_bill,bank_statement,government_letter,tenancy_agreement',
            'proof_of_address_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB max

            // Next of Kin Information (optional for updates)
            'next_of_kin_name' => 'nullable|string|max:255',
            'next_of_kin_relationship' => 'nullable|string|in:father,mother,sibling,spouse,child,other',
            'next_of_kin_phone' => 'nullable|string|max:20',
            'next_of_kin_address' => 'nullable|string|max:500',

            // Document uploads (optional for updates)
            'id_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120', // National ID, passport, etc.
            'utility_bill' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'bank_statement' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }

    public function messages()
    {
        return [
            'bvn.size' => 'BVN must be exactly 11 digits.',
            'bvn.regex' => 'BVN must contain only numbers.',
            'nin.size' => 'NIN must be exactly 11 digits.',
            'nin.regex' => 'NIN must contain only numbers.',
            'proof_of_address_document.max' => 'Document size must not exceed 5MB.',
            'id_document.max' => 'ID document size must not exceed 5MB.',
        ];
    }
}