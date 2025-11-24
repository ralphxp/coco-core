<?php
namespace Codizium\CocoCore\Traits;

use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Scopes\OrganizationScope;

trait BelongsToOrganization
{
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
        return $this->belongsTo(Organization::class);
    }
}
