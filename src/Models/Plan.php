<?php
namespace Codizium\Core\Models;

use Codizium\Core\Traits\HasArtifact;
use Codizium\Core\Traits\HasAttachment;
use Codizium\Core\Traits\HasCuid;
use Codizium\Core\Traits\HasStatus;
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
        'price' => 'decimal:2',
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
