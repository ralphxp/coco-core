<?php

namespace Codizium\CocoCore\Services;

use App\Models\User;
use Codizium\CocoCore\Enums\KycStatus;
use Codizium\CocoCore\Models\KycAuditLog;
use Codizium\CocoCore\Models\Member;

class MemberService
{
    public function create(array $data)
    {

        $member = Member::createOrRestore($data);
        return $member;
    }

    public function create_with_user(array $data)
    {
        $data['password'] = bcrypt($data['password'] ?? 'password');
        $data['username'] = $data['username'] ?? strtolower($data['first_name'] . '.' . $data['last_name']).'1234';
        $data['name'] = $data['first_name'] . ' ' . $data['last_name'];
        $user = User::create($data);
        $this->create([
            ...$data,
            'user_id' => $user->id,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email']
        ]);
        $user->load('member');

        return $user;
    }
    public function update($id, array $data)
    {
        $member = Member::findOrFail($id);
        $member->updateOrRestore($data);
        return $member;
    }

    public function delete($id)
    {
        $member = Member::findOrFail($id);
        $member->delete();
        return true;
    }
    public function find($id)
    {
        $member = Member::findOrFail($id);
        return $member;
    }

    public function all()
    {

        $members = Member::all();
        return $members;
    }

    public function paginate($perPage = 15, $pageName = "page", $page = null)
    {
        $members = Member::paginate($perPage, ['*'], $pageName, $page);
        return $members;
    }

    public function search($column, $value, $op = '=')
    {
        $members = Member::where($column, $op, $value)->get();
        return $members;
    }

    // KYC Methods

    /**
     * Submit KYC documents
     */
    public function submitKyc($memberId, array $kycData, ?string $performedBy = null, ?string $ipAddress = null, ?string $userAgent = null)
    {
        $member = Member::findOrFail($memberId);
        $previousStatus = $member->kyc_status?->value;

        $kycData['kyc_status'] = KycStatus::PENDING;
        $kycData['kyc_submitted_at'] = now();

        $member->update($kycData);

        // Log the action
        KycAuditLog::logAction(
            $member->id,
            'submitted',
            KycStatus::PENDING->value,
            $previousStatus,
            $performedBy,
            'KYC documents submitted for verification',
            array_keys($kycData),
            $ipAddress,
            $userAgent
        );

        return $member;
    }

    /**
     * Update KYC information
     */
    public function updateKyc($memberId, array $kycData, ?string $performedBy = null, ?string $ipAddress = null, ?string $userAgent = null)
    {
        $member = Member::findOrFail($memberId);
        $previousStatus = $member->kyc_status?->value;

        // Reset status to pending if new documents are uploaded
        if ($this->hasNewDocuments($kycData)) {
            $kycData['kyc_status'] = KycStatus::PENDING;
            $kycData['kyc_submitted_at'] = now();
        }

        $member->update($kycData);

        // Log the action
        KycAuditLog::logAction(
            $member->id,
            'updated',
            $member->kyc_status->value,
            $previousStatus,
            $performedBy,
            'KYC information updated',
            array_keys($kycData),
            $ipAddress,
            $userAgent
        );

        return $member;
    }

    /**
     * Verify KYC (approve/reject)
     */
    public function verifyKyc($memberId, string $action, ?string $rejectionReason = null, ?string $performedBy = null, ?string $ipAddress = null, ?string $userAgent = null)
    {
        $member = Member::findOrFail($memberId);
        $previousStatus = $member->kyc_status?->value;

        if ($action === 'approve') {
            $member->update([
                'kyc_status' => KycStatus::VERIFIED,
                'kyc_verified_at' => now(),
                'kyc_verified_by' => $performedBy,
                'kyc_rejection_reason' => null,
            ]);

            $actionType = 'approved';
            $notes = 'KYC verification approved';
        } else {
            $member->update([
                'kyc_status' => KycStatus::REJECTED,
                'kyc_rejection_reason' => $rejectionReason,
                'kyc_verified_by' => $performedBy,
            ]);

            $actionType = 'rejected';
            $notes = 'KYC verification rejected: ' . $rejectionReason;
        }

        // Log the action
        KycAuditLog::logAction(
            $member->id,
            $actionType,
            $member->kyc_status->value,
            $previousStatus,
            $performedBy,
            $notes,
            null,
            $ipAddress,
            $userAgent
        );

        return $member;
    }

    /**
     * Get KYC audit logs for a member
     */
    public function getKycAuditLogs($memberId)
    {
        return KycAuditLog::where('member_id', $memberId)
            ->with('performer')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Check if the update data contains new documents
     */
    private function hasNewDocuments(array $kycData): bool
    {
        $documentFields = [
            'proof_of_address_document_path',
            'id_document_path',
            'utility_bill_path',
            'bank_statement_path'
        ];

        foreach ($documentFields as $field) {
            if (isset($kycData[$field])) {
                return true;
            }
        }

        return false;
    }
}
