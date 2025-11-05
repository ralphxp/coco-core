<?php

namespace Codizium\CocoCore\Traits;

use Carbon\Carbon;
use Codizium\CocoCore\Models\ModelStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasStatus
{
    /**
     * Boot the trait
     */
    public static function bootHasStatus()
    {
        // Automatically apply scope to exclude deactivated models
        static::addGlobalScope('active', function (Builder $builder) {
            $builder->whereHas('status', function ($query) {
                $query->where('is_active', true);
            })->orWhereDoesntHave('status');
        });

        // Create default active status when model is created
        static::created(function ($model) {
            $model->status()->create([
                'is_active' => true,
                'activated_at' => now(),
                'activation_reason' => 'Initial activation'
            ]);
        });
    }

    /**
     * Get the model's status record
     */
    public function status(): MorphOne
    {
        return $this->morphOne(ModelStatus::class, 'model');
    }

    /**
     * Scope query to include only active models
     */
    public function scopeActive(Builder $query)
    {
        return $query->whereHas('status', function ($q) {
            $q->where('is_active', true);
        })->orWhereDoesntHave('status');
    }

    /**
     * Scope query to include only deactivated models
     */
    public function scopeDeactivated(Builder $query)
    {
        return $query->whereHas('status', function ($q) {
            $q->where('is_active', false);
        });
    }

    /**
     * Scope query to include all models (active and deactivated)
     */
    public function scopeWithDeactivated(Builder $query)
    {
        return $query->withoutGlobalScope('active');
    }

    /**
     * Check if the model is active
     */
    public function isActive(): bool
    {
        return $this->status?->is_active ?? true; // Default to active if no status record
    }

    /**
     * Check if the model is deactivated
     */
    public function isDeactivated(): bool
    {
        return !$this->isActive();
    }

    /**
     * Activate the model
     */
    public function activate(string $reason = null): bool
    {
        return $this->status()->updateOrCreate(
            [],
            [
                'is_active' => true,
                'activated_at' => now(),
                'deactivated_at' => null,
                'activation_reason' => $reason,
                'deactivation_reason' => null,
            ]
        ) ? true : false;
    }

    /**
     * Deactivate the model
     */
    public function deactivate(string $reason = null): bool
    {
        return $this->status()->updateOrCreate(
            [],
            [
                'is_active' => false,
                'deactivated_at' => now(),
                'activated_at' => null,
                'deactivation_reason' => $reason,
                'activation_reason' => null,
            ]
        ) ? true : false;
    }

    /**
     * Toggle model status
     */
    public function toggleStatus(string $reason = null): bool
    {
        if ($this->isActive()) {
            return $this->deactivate($reason);
        }

        return $this->activate($reason);
    }

    /**
     * Get model status as string
     */
    public function getStatusTextAttribute(): string
    {
        return $this->isActive() ? 'Active' : 'Deactivated';
    }

    /**
     * Get model status with badge HTML
     */
    public function getStatusBadgeAttribute(): string
    {
        if ($this->isActive()) {
            return '<span class="badge bg-success">Active</span>';
        }

        return '<span class="badge bg-danger">Deactivated</span>';
    }

    /**
     * Check if model was recently activated (within last 24 hours)
     */
    public function wasRecentlyActivated(): bool
    {
        $activatedAt = $this->status?->activated_at;
        return $activatedAt && $activatedAt->gt(now()->subDay());
    }

    /**
     * Check if model was recently deactivated (within last 24 hours)
     */
    public function wasRecentlyDeactivated(): bool
    {
        $deactivatedAt = $this->status?->deactivated_at;
        return $deactivatedAt && $deactivatedAt->gt(now()->subDay());
    }

    /**
     * Get days since activation
     */
    public function daysSinceActivation(): ?int
    {
        $activatedAt = $this->status?->activated_at;
        return $activatedAt ? $activatedAt->diffInDays(now()) : null;
    }

    /**
     * Get days since deactivation
     */
    public function daysSinceDeactivation(): ?int
    {
        $deactivatedAt = $this->status?->deactivated_at;
        return $deactivatedAt ? $deactivatedAt->diffInDays(now()) : null;
    }

    /**
     * Get activation reason
     */
    public function getActivationReason(): ?string
    {
        return $this->status?->activation_reason;
    }

    /**
     * Get deactivation reason
     */
    public function getDeactivationReason(): ?string
    {
        return $this->status?->deactivation_reason;
    }

    /**
     * Require active status or abort
     */
    public function requireActive(): void
    {
        if ($this->isDeactivated()) {
            $modelName = class_basename($this);
            abort(403, "This {$modelName} has been deactivated.");
        }
    }
}
