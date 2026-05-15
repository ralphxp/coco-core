<?php
namespace Codizium\Core\Traits;

use Codizium\Core\Models\Organization;
use Codizium\Core\Scopes\OrganizationScope;

trait BelongsToOrganization
{
    protected string $organization_field = 'organization_id';

    protected static function bootBelongsToOrganization()
    {
        $instance = new static();

        // Auto filter queries
        if (! $instance->shouldSkipOrganizationScopeOnFetch()) {
            static::addGlobalScope(new OrganizationScope);
        }

        // Auto set on create
        static::creating(function ($model) {
            if ($model->shouldSkipOrganizationScopeCreate()) {
                return;
            }

            if (app()->bound(Organization::class)) {
                $model->organization_id = app(Organization::class)->id;
            }
        });

        // Auto enforce on update
        static::saving(function ($model) {
            if ($model->shouldSkipOrganizationScopeCreate()) {
                return;
            }

            if (app()->bound(Organization::class)) {
                $model->organization_id = app(Organization::class)->id;
            }
        });
    }

    protected function shouldSkipOrganizationScopeOnFetch(): bool
    {
        if (!property_exists($this, 'skipOrganizationScopeOnFetch')) {
            return false;
        }

        return (bool) $this->skipOrganizationScopeOnFetch;
    }

    protected function shouldSkipOrganizationScopeCreate(): bool
    {
        if (!property_exists($this, 'skipOrganizationScopeCreate')) {
            return false;
        }

        return (bool) $this->skipOrganizationScopeCreate;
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
