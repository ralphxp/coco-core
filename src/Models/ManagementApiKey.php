<?php

namespace Codizium\CocoCore\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManagementApiKey extends BaseModel
{
    use HasFactory;

    protected $table = 'i_management_api_keys';
    protected $fillable = [
        'organization_id',
        'user_id',
        'name',
        'key_hash',
        'key_prefix',
        'permissions',
        'expires_at',
        'last_used_at',
        'is_active',
        'metadata'
    ];

    protected $casts = [
        'permissions' => 'array',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
        'metadata' => 'array',
        'is_active' => 'boolean'
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function hasPermission(string $permission): bool
    {
        if (!$this->permissions) {
            return false;
        }

        return in_array('*', $this->permissions) || in_array($permission, $this->permissions);
    }

    public function getDisplayKeyAttribute(): string
    {
        return $this->key_prefix . '********';
    }

    public function updateLastUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }
}