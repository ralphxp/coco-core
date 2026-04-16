<?php

namespace Codizium\Core\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Codizium\Core\Traits\BelongsToOrganization;
use Codizium\Core\Traits\HasArtifact;
use Codizium\Core\Traits\HasAttachment;
use Codizium\Core\Traits\HasAuthenticalKeys;
use Codizium\Core\Traits\HasCuid;
use Codizium\Core\Traits\HasStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasPermissions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory,
        Notifiable,
        HasCuid,
        HasRoles,
        HasPermissions,
        HasApiTokens,
        HasAttachment,
        // BelongsToOrganization,
        HasStatus,
        HasArtifact,
        HasAuthenticalKeys;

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
        'meta_info',
        'fcm_token',
        'fcm_platform',
        'meta_info',
        'state',
        'state_comment',
    ];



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
        return $this->hasOne(\Codizium\Core\Models\Member::class, 'user_id', 'id');
    }

    public function account()
    {
        return $this->hasOne(\Codizium\Finance\Models\Account::class, 'user_id', 'id');
    }

    public function organization()
    {
        return $this->belongsTo(\Codizium\Core\Models\Organization::class, 'organization_id', 'id');
    }

    public function organizations()
    {
        return $this->hasMany(\Codizium\Core\Models\Organization::class, 'owner_id', 'id');
    }

    public function member_requests()
    {
        return $this->hasMany(\Codizium\Core\Models\MemberRequest::class, 'user_id', 'id');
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

    public function saveboxes()
    {
        $model_exists = class_exists(config('coco.save_box.model', \Codizium\SaveBox\Models\SaveBox::class));
        if (!$model_exists)
            return null;
        $model = config('coco.save_box.model', \Codizium\SaveBox\Models\SaveBox::class);
        return $this->hasMany($model, 'user_id', 'id');
    }

    public function hasOrganization()
    {
        return $this->organization()->exists();
    }
}
