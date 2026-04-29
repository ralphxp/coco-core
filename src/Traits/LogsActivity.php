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
        $class = get_called_class();
        $noisyModels = [
            'Illimi\Communication\Models\Message',
            'Illimi\Communication\Models\MessageRead',
            'Illimi\Communication\Models\MessageDelivery',
            'Illimi\Communication\Models\Conversation',
            'Illimi\Communication\Models\ConversationParticipant',
        ];

        static::created(function ($model) use ($noisyModels) {
            if ($model->logsActivity !== false && !in_array(get_class($model), $noisyModels)) {
                $model->logAction('created');
            }
        });

        static::updated(function ($model) use ($noisyModels) {
            // Only log if something actually changed and not excluded
            if ($model->wasChanged() && $model->logsActivity !== false && !in_array(get_class($model), $noisyModels)) {
                $model->logAction('updated');
            }
        });

        static::deleted(function ($model) use ($noisyModels) {
            if ($model->logsActivity !== false && !in_array(get_class($model), $noisyModels)) {
                $model->logAction($model->isForceDeleting() ? 'force_deleted' : 'deleted');
            }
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
