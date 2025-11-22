<?php

namespace Codizium\CocoCore\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ModelStatus extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'ic_model_status';
    protected $connection = 'multi_tenancy';

    protected $fillable = [
        'is_active',
        'activated_at',
        'deactivated_at',
        'activation_reason',
        'deactivation_reason',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'activated_at' => 'datetime',
        'deactivated_at' => 'datetime',
    ];

    /**
     * Get the parent model that owns the status.
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope for active status records
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for deactivated status records
     */
    public function scopeDeactivated($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Get status as string
     */
    public function getStatusTextAttribute(): string
    {
        return $this->is_active ? 'Active' : 'Deactivated';
    }

    /**
     * Get the current reason (activation or deactivation)
     */
    public function getCurrentReasonAttribute(): ?string
    {
        return $this->is_active ? $this->activation_reason : $this->deactivation_reason;
    }

    /**
     * Get the last change timestamp
     */
    public function getLastChangedAtAttribute()
    {
        return $this->is_active ? $this->activated_at : $this->deactivated_at;
    }
}
