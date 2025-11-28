<?php

namespace Codizium\CocoCore\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitKycRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            // BVN validation
            'bvn' => 'required|string|size:11|regex:/^[0-9]+$/',

            // NIN validation
            'nin' => 'required|string|size:11|regex:/^[0-9]+$/',

            // Voter's Card Details
            'voters_card_number' => 'required|string|max:255',
            'voters_card_state' => 'required|string|max:255',
            'voters_card_lga' => 'required|string|max:255',

            // Proof of Address
            'proof_of_address_type' => 'required|string|in:utility_bill,bank_statement,government_letter,tenancy_agreement',
            'proof_of_address_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB max

            // Next of Kin Information
            'next_of_kin_name' => 'required|string|max:255',
            'next_of_kin_relationship' => 'required|string|in:father,mother,sibling,spouse,child,other',
            'next_of_kin_phone' => 'required|string|max:20',
            'next_of_kin_address' => 'required|string|max:500',

            // Document uploads
            'id_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // National ID, passport, etc.
            'utility_bill' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'bank_statement' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }

    public function messages()
    {
        return [
            'bvn.required' => 'Bank Verification Number is required.',
            'bvn.size' => 'BVN must be exactly 11 digits.',
            'bvn.regex' => 'BVN must contain only numbers.',
            'nin.required' => 'National Identification Number is required.',
            'nin.size' => 'NIN must be exactly 11 digits.',
            'nin.regex' => 'NIN must contain only numbers.',
            'proof_of_address_document.required' => 'Proof of address document is required.',
            'proof_of_address_document.max' => 'Document size must not exceed 5MB.',
            'id_document.required' => 'ID document is required.',
            'id_document.max' => 'ID document size must not exceed 5MB.',
        ];
    }
}