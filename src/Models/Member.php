<?php

namespace Codizium\Core\Models;


use Codizium\Core\Enums\KycStatus;
use Codizium\Core\Traits\HasStatus;
use Codizium\LoanModule\Models\Loan;

class Member extends BaseModel
{
    use HasStatus;
    protected $table = "core_members";

    protected $casts = [
        'kyc_status' => KycStatus::class,
        'kyc_submitted_at' => 'datetime',
        'kyc_verified_at' => 'datetime',
    ];
    protected $fillable = [
        'organization_id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone_number',
        'date_of_birth',
        'national_id_number',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'status',
        // KYC Fields
        'kyc_status',
        'bvn',
        'nin',
        'voters_card_number',
        'voters_card_state',
        'voters_card_lga',
        'id_type',
        'id_number',
        'id_expiry_date',
        'employment_status',
        'monthly_income',
        'employer_name',
        'employer_address',
        'proof_of_address_type',
        'proof_of_address_document_path',
        'next_of_kin_name',
        'next_of_kin_relationship',
        'next_of_kin_phone',
        'next_of_kin_address',
        'id_document_path',
        'utility_bill_path',
        'bank_statement_path',
        'passport_photo_path',
        'kyc_submitted_at',
        'kyc_verified_at',
        'kyc_rejection_reason',
        'kyc_verified_by',
    ];

    public function loans()
    {
        return $this->hasMany(Loan::class, 'member_id', 'id');
    }

    public function group_loans()
    {
        return $this->belongsToMany(Loan::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function kycVerifier()
    {
        return $this->belongsTo(User::class, 'kyc_verified_by', 'id');
    }

    // KYC Helper methods
    public function isKycVerified()
    {
        return $this->kyc_status === KycStatus::VERIFIED;
    }

    public function isKycPending()
    {
        return $this->kyc_status === KycStatus::PENDING;
    }

    public function isKycRejected()
    {
        return $this->kyc_status === KycStatus::REJECTED;
    }
}
