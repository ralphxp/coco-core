<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('core_members', function (Blueprint $table) {
            // KYC Status
            $table->enum('kyc_status', ['pending', 'verified', 'rejected', 'in_review'])->default('pending');

            // Bank Verification Number
            $table->string('bvn', 11)->nullable();

            // National Identification Number (different from existing national_id_number)
            $table->string('nin', 11)->nullable();

            // Voter's Card Details
            $table->string('voters_card_number')->nullable();
            $table->string('voters_card_state')->nullable();
            $table->string('voters_card_lga')->nullable();

            // Address and Contact
            $table->string('postal_code')->nullable();

            // ID Information
            $table->string('id_type')->nullable();
            $table->string('id_number')->nullable();
            $table->date('id_expiry_date')->nullable();

            // Employment Information
            $table->string('employment_status')->nullable();
            $table->decimal('monthly_income', 15, 2)->nullable();
            $table->string('employer_name')->nullable();
            $table->text('employer_address')->nullable();

            // Proof of Address
            $table->text('proof_of_address_type')->nullable();
            $table->string('proof_of_address_document_path')->nullable();

            // Next of Kin Information
            $table->string('next_of_kin_name')->nullable();
            $table->string('next_of_kin_relationship')->nullable();
            $table->string('next_of_kin_phone')->nullable();
            $table->string('next_of_kin_address')->nullable();

            // Additional KYC Documents
            $table->string('id_document_path')->nullable(); // National ID, passport, etc.
            $table->string('utility_bill_path')->nullable();
            $table->string('bank_statement_path')->nullable();
            $table->string('passport_photo_path')->nullable();

            // KYC Submission and Verification timestamps
            $table->timestamp('kyc_submitted_at')->nullable();
            $table->timestamp('kyc_verified_at')->nullable();
            $table->text('kyc_rejection_reason')->nullable();
            $table->foreignUuid('kyc_verified_by')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('core_members', function (Blueprint $table) {
            $table->dropColumn([
                'kyc_status',
                'bvn',
                'nin',
                'voters_card_number',
                'voters_card_state',
                'voters_card_lga',
                'postal_code',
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
                'kyc_verified_by'
            ]);
        });
    }
};