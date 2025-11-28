<?php

namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Scopes\OrganizationScope;
use Codizium\CocoCore\Traits\BelongsToOrganization;
use Codizium\CocoCore\Traits\HasArtifact;
use Codizium\CocoCore\Traits\HasAttachment;
use Codizium\CocoCore\Traits\HasCuid;
use Codizium\CocoCore\Traits\HasStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Traits\HasPermissions;
use Spatie\Permission\Traits\HasRoles;

abstract class BaseModel extends Model
{
    use HasFactory,
        HasCuid, // Custom UUID trait for additional UUID features
        HasPermissions,
        HasRoles,
        SoftDeletes,
        HasAttachment,
        HasArtifact,
        BelongsToOrganization,
        HasStatus;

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
        $this->restore();
        
        // Log the restoration if we have a management audit log system
        if (method_exists($this, 'logManagementAction')) {
            $this->logManagementAction('restored', $this->getTable(), $this->id);
        }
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
