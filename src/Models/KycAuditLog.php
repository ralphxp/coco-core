<?php

namespace Codizium\CocoCore\Models;

use App\Models\User;

class KycAuditLog extends BaseModel
{
    protected $table = 'kyc_audit_logs';

    protected $fillable = [
        'member_id',
        'performed_by',
        'action',
        'previous_status',
        'new_status',
        'notes',
        'changed_fields',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'changed_fields' => 'array',
        'previous_status' => \Codizium\CocoCore\Enums\KycStatus::class,
        'new_status' => \Codizium\CocoCore\Enums\KycStatus::class,
    ];

    public function member()
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /**
     * Log a KYC action
     */
    public static function logAction(
        string $memberId,
        string $action,
        string $newStatus,
        ?string $previousStatus = null,
        ?string $performedBy = null,
        ?string $notes = null,
        ?array $changedFields = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): self {
        return self::create([
            'member_id' => $memberId,
            'performed_by' => $performedBy,
            'action' => $action,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'notes' => $notes,
            'changed_fields' => $changedFields,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }
}