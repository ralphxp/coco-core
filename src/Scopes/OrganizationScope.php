<?php
namespace Codizium\Core\Scopes;

use Codizium\Core\Models\Organization;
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
            $builder->where(function($q) use ($model, $org) {
                $q->where($model->qualifyColumn('organization_id'), $org->id)
                  ->orWhereNull($model->qualifyColumn('organization_id'));
            });
        }
    }
}
