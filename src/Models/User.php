<?php

namespace Codizium\CocoCore\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Codizium\CocoCore\Traits\BelongsToOrganization;
use Codizium\CocoCore\Traits\HasAttachment;
use Codizium\CocoCore\Traits\HasCuid;
use Codizium\CocoCore\Traits\HasStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasPermissions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasCuid, HasRoles, HasPermissions, HasApiTokens, HasAttachment, BelongsToOrganization, HasStatus;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'phone',
        'organization_id',
        'meta_info'
    ];

    protected $connection = 'multi_tenancy';

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function toArray()
    {
        $data = parent::toArray();
        $data['avatar'] = $this->hasAttachment('profile-icon') ? to_base64($this->getAttachmentUrl('profile-icon')) : to_base64('assets/img/user-default.png', 'assets');
        return $data;

    }

    public function member()
    {
        return $this->hasOne(\Codizium\CocoCore\Models\Member::class, 'user_id', 'id');
    }

    public function account()
    {
        return $this->hasOne(\Codizium\Finance\Models\Account::class, 'user_id', 'id');
    }

    public function organization()
    {
        return $this->belongsTo(\Codizium\CocoCore\Models\Organization::class, 'organization_id', 'id');
    }

    public function member_requests()
    {
        return $this->hasMany(\Codizium\CocoCore\Models\MemberRequest::class, 'user_id', 'id');
    }

    public function hasMemberRequestPending(): bool
    {
        $organizationId = $this->organization_id;
        return $this->member_requests()
            ->where('organization_id', $organizationId)
            ->where('status', 'pending')
            ->exists();
    }

    public function isMemberOfOrganization(string $organizationId): bool
    {
        return $this->member && $this->member->organization_id === $organizationId;
    }
}
