<?php

namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Traits\HasCuid;
use Codizium\CocoCore\Traits\HasStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasCuid;
    use HasStatus;
    use HasFactory;

    protected $table = "i_subscriptions";

    protected $fillable = [
        'organization_id',
        'plan_id',
        'start_date',
        'end_date',
        'status',
        'price',
        'billing_cycle',
        'meta_data'
    ];

    protected $casts = [
        'organization_id' => 'string',
        'plan_id' => 'string',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'status' => 'string',
        'price' => 'decimal:2',
        'billing_cycle' => 'string',
        'meta_data' => 'array'
    ];

    /**
     * Get the organization that owns the subscription.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    /**
     * Get the plan that the subscription is for.
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /**
     * Scope to get active subscriptions.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
                    ->where(function ($q) {
                        $q->whereNull('end_date')
                          ->orWhere('end_date', '>', now());
                    });
    }

    /**
     * Scope to get subscriptions for a specific organization.
     */
    public function scopeForOrganization($query, $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }

    /**
     * Check if the subscription is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active' &&
               ($this->end_date === null || $this->end_date->isFuture());
    }

    /**
     * Check if the subscription is expired.
     */
    public function isExpired(): bool
    {
        return $this->status === 'expired' ||
               ($this->end_date !== null && $this->end_date->isPast());
    }

    /**
     * Cancel the subscription.
     */
    public function cancel(): bool
    {
        $this->status = 'cancelled';
        $this->end_date = now();
        return $this->save();
    }

    /**
     * Suspend the subscription.
     */
    public function suspend(): bool
    {
        $this->status = 'suspended';
        return $this->save();
    }

    /**
     * Reactivate the subscription.
     */
    public function reactivate(): bool
    {
        $this->status = 'active';
        return $this->save();
    }

    /**
     * Get the remaining days for the subscription.
     */
    public function getRemainingDays(): ?int
    {
        if ($this->end_date === null) {
            return null; // Unlimited
        }

        return now()->diffInDays($this->end_date, false);
    }

    /**
     * Get the history for this subscription.
     */
    public function histories()
    {
        return $this->hasMany(SubscriptionHistory::class, 'subscription_id');
    }

    /**
     * Get the payments for this subscription.
     */
    public function payments()
    {
        return $this->hasMany(SubscriptionPayment::class, 'subscription_id');
    }

    /**
     * Get successful payments for this subscription.
     */
    public function successfulPayments()
    {
        return $this->payments()->successful();
    }
}