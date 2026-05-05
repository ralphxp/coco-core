<?php

namespace Codizium\Core\Models;

use Codizium\Core\Scopes\OrganizationScope;
use Codizium\Core\Traits\BelongsToOrganization;
use Codizium\Core\Traits\HasArtifact;
use Codizium\Core\Traits\HasAttachment;
use Codizium\Core\Traits\HasCuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Codizium\Core\Traits\HasStatus;
use Codizium\Core\Traits\LogsActivity;
use Codizium\Core\Traits\Cacheable;
use Codizium\Core\Traits\EnforcesPlanCompliance;
use Spatie\Permission\Traits\HasPermissions;
use Spatie\Permission\Traits\HasRoles;

abstract class BaseModel extends Model
{
    use HasFactory,
        HasCuid, 
        HasPermissions,
        HasRoles,
        SoftDeletes,
        HasAttachment,
        HasArtifact,
        BelongsToOrganization,
        LogsActivity,
        Cacheable,
        EnforcesPlanCompliance;

    protected $keyType = 'string';
    protected $primaryKey = 'id';
    public $incrementing = false;

    // Fillable fields - override in child classes as needed
    protected $fillable = ['organization_id'];

    // Default casts - override in child classes as needed
    protected $casts = [
        'id' => 'string',
        'organization_id' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Apply organization scope automatically
        static::addGlobalScope(new OrganizationScope());
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /**
     * Scope a query to only include non-soft-deleted models.
     */
    public function scopeWithTrashed($query)
    {
        return $query->withTrashed();
    }

    /**
     * Scope a query to only include soft-deleted models.
     */
    public function scopeOnlyTrashed($query)
    {
        return $query->onlyTrashed();
    }

    /**
     * Restore a soft-deleted model instance.
     */
    public function restore()
    {
        $result = parent::restore();

        // Log the restoration if we have a management audit log system
        if (method_exists($this, 'logManagementAction')) {
            $this->logManagementAction('restored', $this->getTable(), $this->id);
        }

        return $result;
    }

    /**
     * Permanently delete the model from the database.
     */
    public function forceDelete()
    {
        // Log the force deletion
        if (method_exists($this, 'logManagementAction')) {
            $this->logManagementAction('force_deleted', $this->getTable(), $this->id);
        }
        
        return parent::forceDelete();
    }
}
