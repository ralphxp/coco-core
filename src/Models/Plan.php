<?php
namespace Codizium\CocoCore\Models;

use Codizium\CocoCore\Traits\HasArtifact;
use Codizium\CocoCore\Traits\HasAttachment;
use Codizium\CocoCore\Traits\HasCuid;
use Codizium\CocoCore\Traits\HasStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasCuid;
    use HasStatus;
    use HasAttachment;
    use HasFactory;
    use HasArtifact;

    protected $table = "core_plans";

    protected $fillable = [
        'name',
        'description',
        'type',
        'validity',
        'price',
        'discount_rate',
        'discount_amount',
        'features',
        'status',
        'meta_data'
    ];

    protected $casts = [
        'name' => 'string',
        'description' => 'string',
        'type' => 'string',
        'validity' => 'string',
        'price' => 'decimal',
        'discount_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'features' => 'array',
        'status' => 'string',
        'meta_data' => 'array'
    ];

    /**
     * Get the subscriptions for this plan.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    /**
     * Get active subscriptions for this plan.
     */
    public function activeSubscriptions(): HasMany
    {
        return $this->subscriptions()->active();
    }

}