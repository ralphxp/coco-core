<?php

namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Traits\HasCuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionHistory extends Model
{
    use HasCuid;
    use HasFactory;

    protected $table = "i_subscription_histories";

    protected $fillable = [
        'subscription_id',
        'organization_id',
        'plan_id',
        'action',
        'old_status',
        'new_status',
        'old_data',
        'new_data',
        'changed_by',
        'notes'
    ];

    protected $casts = [
        'subscription_id' => 'string',
        'organization_id' => 'string',
        'plan_id' => 'string',
        'old_data' => 'array',
        'new_data' => 'array'
    ];

    /**
     * Get the subscription that this history belongs to.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    /**
     * Get the organization that this history belongs to.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    /**
     * Get the plan that this history relates to.
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /**
     * Scope to filter by action.
     */
    public function scopeAction($query, $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope to filter by organization.
     */
    public function scopeForOrganization($query, $organizationId)
    {
        return $query->where('organization_id', $organizationId);
    }

    /**
     * Scope to filter by subscription.
     */
    public function scopeForSubscription($query, $subscriptionId)
    {
        return $query->where('subscription_id', $subscriptionId);
    }
}