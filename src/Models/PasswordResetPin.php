<?php

namespace Codizium\CocoCore\Models;



class PasswordResetPin extends BaseModel
{
    protected $table = 'core_password_reset_pins';

    protected $fillable = [
        'email',
        'pin',
        'attempts',
        'used',
        'expires_at',
    ];

    protected $casts = [
        'used' => 'boolean',
        'expires_at' => 'datetime',
    ];

    /**
     * Find an unused, non-expired PIN for the given email.
     */
    public static function findValidPin(string $email, string $pin): ?self
    {
        return static::where('email', $email)
            ->where('pin', $pin)
            ->where('used', false)
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Mark this PIN as used.
     */
    public function markAsUsed(): void
    {
        $this->update(['used' => true]);
    }

    /**
     * Increment the attempts counter.
     */
    public function incrementAttempts(): void
    {
        $this->increment('attempts');
    }

    /**
     * Check if the PIN has exceeded maximum attempts.
     */
    public function hasExceededMaxAttempts(int $maxAttempts = 5): bool
    {
        return $this->attempts >= $maxAttempts;
    }

    /**
     * Check if the PIN has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
