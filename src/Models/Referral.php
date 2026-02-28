<?php

namespace Codizium\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    protected $fillable = [
        'referrer_id',
        'referred_id',
        'referral_code',
        'status',
        'referrer_bonus_amount',
        'referred_bonus_amount',
        'first_deposit_amount',
        'first_deposit_at',
    ];

    protected $casts = [
        'first_deposit_at' => 'datetime',
        'referrer_bonus_amount' => 'decimal:2',
        'referred_bonus_amount' => 'decimal:2',
        'first_deposit_amount' => 'decimal:2',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * The user who referred
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    /**
     * The user who was referred
     */
    public function referred(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_id');
    }

    /**
     * Check if referral is completed (first deposit made)
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Mark referral as completed with deposit info
     */
    public function markCompleted(float $depositAmount): void
    {
        $this->update([
            'status' => self::STATUS_COMPLETED,
            'first_deposit_amount' => $depositAmount,
            'first_deposit_at' => now(),
        ]);
    }

    /**
     * Generate unique referral code
     */
    public static function generateReferralCode(int $length = 8): string
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $code = '';
        
        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $characters[random_int(0, strlen($characters) - 1)];
            }
        } while (self::where('referral_code', $code)->exists());
        
        return $code;
    }
}
