<?php
namespace Codizium\CocoCore\Scopes;

use Codizium\CocoCore\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;


class OrganizationScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        if (! app()->bound(Organization::class)) {
            return;
        }

        /** @var Organization|null $org */
        $org = app(Organization::class);

        if ($org && $org->id) {
            $builder->where('organization_id', $org->id);
        }
    }
}
