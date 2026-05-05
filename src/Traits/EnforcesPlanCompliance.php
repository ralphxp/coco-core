<?php

namespace Codizium\Core\Traits;

use Codizium\Core\Models\Organization;
use Illuminate\Auth\Access\AuthorizationException;

trait EnforcesPlanCompliance
{
    protected static function bootEnforcesPlanCompliance(): void
    {
        static::creating(function ($model) {
            $model->enforcePlanComplianceForAction('create');
        });

        static::updating(function ($model) {
            $model->enforcePlanComplianceForAction('update');
        });

        static::deleting(function ($model) {
            $model->enforcePlanComplianceForAction('delete');
        });
    }

    protected function enforcePlanComplianceForAction(string $action): void
    {
        $rules = $this->complianceRules();
        if (empty($rules) || empty($rules[$action])) {
            return;
        }

        $feature = is_string($rules[$action]) ? $rules[$action] : ($rules[$action]['feature'] ?? null);
        if (!is_string($feature) || trim($feature) === '') {
            return;
        }

        $organization = $this->resolveComplianceOrganization();
        if (!$organization) {
            return;
        }

        // 1) Plan feature gating (if plan defines explicit features list)
        $subscription = method_exists($organization, 'activeSubscription') ? $organization->activeSubscription() : null;
        $planFeatures = $subscription?->plan?->features;
        if (is_array($planFeatures) && !empty($planFeatures)) {
            if (!in_array($feature, $planFeatures, true)) {
                throw new AuthorizationException("Your subscription plan does not allow '{$feature}'.");
            }
        } else {
            // 2) Organization feature gating
            if (method_exists($organization, 'hasFeature') && !$organization->hasFeature($feature)) {
                throw new AuthorizationException("Your organization does not have access to '{$feature}'.");
            }
        }
    }

    /**
     * Override in models to declare plan compliance rules.
     *
     * Example:
     *  protected static array $planCompliance = [
     *      'create' => 'finance.transaction',
     *      'update' => 'finance.transaction',
     *      'delete' => 'finance.transaction',
     *  ];
     */
    protected function complianceRules(): array
    {
        if (method_exists(static::class, 'planComplianceRules')) {
            /** @phpstan-ignore-next-line */
            return (array) static::planComplianceRules();
        }

        /** @phpstan-ignore-next-line */
        return (array) (property_exists(static::class, 'planCompliance') ? static::$planCompliance : []);
    }

    protected function resolveComplianceOrganization(): ?Organization
    {
        // Prefer explicit organization_id on the model (for creates)
        $orgId = $this->organization_id ?? null;

        if ($orgId && class_exists(Organization::class)) {
            $org = Organization::where('id', $orgId)->first();
            if ($org) {
                return $org;
            }
        }

        // Fall back to current request bound org
        if (function_exists('organization')) {
            $org = organization();
            if ($org instanceof Organization) {
                return $org;
            }
        }

        return null;
    }
}

