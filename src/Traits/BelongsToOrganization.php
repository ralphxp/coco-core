<?php
namespace Codizium\Core\Traits;

use Codizium\Core\Models\Organization;
use Codizium\Core\Scopes\OrganizationScope;

trait BelongsToOrganization
{
    protected string $organization_field = 'organization_id';
    protected static function bootBelongsToOrganization()
    {
        // Auto filter queries
        static::addGlobalScope(new OrganizationScope);

        // Auto set on create
        static::creating(function ($model) {
            if (app()->bound(Organization::class)) {
                $model->organization_id = app(Organization::class)->id;
            }
        });

        // Auto enforce on update
        static::saving(function ($model) {
            if (app()->bound(Organization::class)) {
                $model->organization_id = app(Organization::class)->id;
            }
        });
    }

    // Relationship (optional but recommended)
    public function organization()
    {
        return $this->belongsTo(Organization::class, $this->organization_field, 'id');
    }

    public function hasOrganization()
    {
        return $this->organization()->exists();
    }
}
