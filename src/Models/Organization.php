<?php

namespace Codizium\Core\Models;

use App\Models\User;
use Codizium\Core\Traits\HasArtifact;
use Codizium\Core\Traits\HasAttachment;
use Codizium\Core\Traits\HasCuid;
use Codizium\Core\Traits\HasFeatures;
use Codizium\Core\Traits\HasStatus;
use Codizium\Core\Traits\HasSubscription;
use Codizium\Finance\Models\{
    Deposit,
    Ledger,
    Payment,
    Transaction,
    Withdrawal
};
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasPermissions;
use Spatie\Permission\Traits\HasRoles;

class Organization extends Model
{

    use HasFactory,
        HasCuid,
        HasPermissions,
        HasRoles,
        SoftDeletes,
        HasAttachment,
        HasFeatures,
        HasArtifact,
        HasSubscription,
        HasStatus;
    protected $table = 'i_organizations';
    protected $connection = 'mysql';

    protected $fillable = [
        'name',
        'address',
        'city',
        'state',
        'zip',
        'country',
        'phone',
        'email',
        'website',
        'rc_number',
        'firs_tin',
        'meta_data',
        'type',
        'database_connection',
        'is_default',
        'owner_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'meta_data' => 'array',
        'database_connection' => 'bool',
        'is_default' => 'bool',
        'owner_id' => 'string',
    ];

    /**
     * returns organizations users
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<User, Organization>
     */
    public function users()
    {
        return $this->hasMany(User::class, 'organization_id', 'id');
    }

    public function members()
    {
        return $this->hasMany(Member::class, 'organization_id', 'id');
    }

    public function member_requests()
    {
        return $this->hasMany(MemberRequest::class, 'organization_id', 'id');
    }

    public function deposits()
    {
        return $this->hasMany(Deposit::class, 'organization_id', 'id');
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class, 'organization_id', 'id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'organization_id', 'id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'organization_id', 'id');
    }
    public function ledger()
    {
        return $this->hasMany(Ledger::class, 'organization_id', 'id');
    }

    /**
     * Get all subscriptions for this organization
     */
    // public function subscriptions()
    // {
    //     return $this->hasMany(\Codizium\Core\Models\Subscription::class, 'organization_id', 'id');
    // }

    /**
     * Get the active subscription for this organization
     */
    // public function activeSubscription()
    // {
    //     return $this->subscriptions()->active()->first();
    // }

    // /**
    //  * Get all subscription payments for this organization
    //  */
    // public function subscriptionPayments()
    // {
    //     return $this->hasMany(\Codizium\Core\Models\SubscriptionPayment::class, 'organization_id', 'id');
    // }

    /**
     * Get successful subscription payments for this organization
     */
    public function successfulSubscriptionPayments()
    {
        return $this->subscriptionPayments()->successful();
    }

    /**
     * Get all management API keys for this organization
     */
    public function managementApiKeys()
    {
        return $this->hasMany(ManagementApiKey::class, 'organization_id', 'id');
    }

    /**
     * Get all management audit logs for this organization
     */
    public function managementAuditLogs()
    {
        return $this->hasMany(ManagementAuditLog::class, 'organization_id', 'id');
    }

    /**
     * Get all management notifications for this organization
     */
    public function managementNotifications()
    {
        return $this->hasMany(ManagementNotification::class, 'organization_id', 'id');
    }

    /**
     * Scope to filter organizations by type
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to filter active organizations
     */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }
}
