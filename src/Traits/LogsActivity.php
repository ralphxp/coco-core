<?php

namespace Codizium\Core\Traits;

use Codizium\Core\Models\ManagementAuditLog;
use Codizium\Core\Models\Organization;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait LogsActivity
{
    protected static function bootLogsActivity()
    {
        static::created(function ($model) {
            $model->logAction('created');
        });

        static::updated(function ($model) {
            // Only log if something actually changed
            if ($model->wasChanged()) {
                $model->logAction('updated');
            }
        });

        static::deleted(function ($model) {
            $model->logAction($model->isForceDeleting() ? 'force_deleted' : 'deleted');
        });
    }

    /**
     * Log the action to the management audit log
     */
    public function logAction(string $action, array $metadata = []): void
    {
        try {
            $organizationId = $this->organization_id 
                ?? (app()->bound(Organization::class) ? app(Organization::class)->id : null);

            ManagementAuditLog::create([
                'organization_id' => $organizationId,
                'user_id' => Auth::id(),
                'action' => $action,
                'resource_type' => get_class($this),
                'resource_id' => (string) ($this->id ?? $this->getKey()),
                'old_values' => $action === 'updated' ? array_intersect_key($this->getOriginal(), $this->getChanges()) : $this->getOriginal(),
                'new_values' => $action === 'deleted' ? null : $this->getAttributes(),
                'ip_address' => Request::ip(),
                'user_agent' => Request::userAgent(),
                'metadata' => array_merge([
                    'table' => $this->getTable(),
                ], $metadata)
            ]);
        } catch (\Throwable $e) {
            // Silently fail logging to avoid blocking the main operation
            \Illuminate\Support\Facades\Log::error('Failed to log activity: ' . $e->getMessage());
        }
    }
}
