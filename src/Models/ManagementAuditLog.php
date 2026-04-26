<?php

namespace Codizium\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManagementAuditLog extends BaseModel
{
    use HasFactory;

    protected static function boot()
    {
        parent::boot();

        static::created(function ($log) {
            event(new \Codizium\Core\Events\ManagementActivityOccurred($log));
        });
    }

    // Disable activity logging for the audit log itself to avoid infinite recursion
    protected static function bootLogsActivity()
    {
        // Do nothing
    }

    protected $table = 'i_management_audit_logs';
    protected $fillable = [
        'organization_id',
        'user_id',
        'action',
        'resource_type',
        'resource_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'metadata'
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array'
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function scopeForOrganization($query, string $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }

    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    public function scopeByResource($query, string $resourceType, string $resourceId = null)
    {
        $query = $query->where('resource_type', $resourceType);
        
        if ($resourceId) {
            $query->where('resource_id', $resourceId);
        }
        
        return $query;
    }

    public function getChangedAttributes(): array
    {
        if (!$this->old_values || !$this->new_values) {
            return [];
        }

        $changes = [];
        foreach ($this->new_values as $key => $newValue) {
            $oldValue = $this->old_values[$key] ?? null;
            if ($oldValue !== $newValue) {
                $changes[$key] = [
                    'old' => $oldValue,
                    'new' => $newValue
                ];
            }
        }

        return $changes;
    }

    public function isSensitiveAction(): bool
    {
        $sensitiveActions = ['delete', 'disable', 'revoke', 'rotate_key', 'change_password'];
        return in_array(strtolower($this->action), $sensitiveActions);
    }
}