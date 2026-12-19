<?php

namespace Codizium\Core\Models;

use Codizium\Core\Traits\HasCuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    use HasCuid;
    use HasFactory;

    protected $table = "i_subscription_payments";

    protected $fillable = [
        'subscription_id',
        'organization_id',
        'payment_reference',
        'receipt_number',
        'payment_method',
        'payment_provider',
        'amount',
        'currency',
        'status',
        'billing_cycle',
        'billing_period_start',
        'billing_period_end',
        'paid_at',
        'due_date',
        'failure_reason',
        'payment_data',
        'meta_data'
    ];

    protected $casts = [
        'subscription_id' => 'string',
        'organization_id' => 'string',
        'amount' => 'decimal:2',
        'billing_period_start' => 'datetime',
        'billing_period_end' => 'datetime',
        'paid_at' => 'datetime',
        'due_date' => 'datetime',
        'payment_data' => 'array',
        'meta_data' => 'array'
    ];

    protected static function booted(): void
    {
        // Every completed payment gets a short, human-readable receipt number (e.g. ILM-2026-3BE1A5).
        static::saving(function (SubscriptionPayment $payment) {
            if ($payment->status === 'completed' && blank($payment->receipt_number)) {
                $payment->assignReceiptNumber();
            }
        });
    }

    /**
     * Derive the receipt number from the gateway reference: PREFIX-YEAR-HASH.
     * The hash is lengthened on the rare collision so the number stays unique.
     */
    public function assignReceiptNumber(): string
    {
        $prefix = strtoupper((string) config('coco.subscription_payment.receipt_prefix', 'ILM'));
        $year = ($this->paid_at ?? $this->updated_at ?? now())->format('Y');
        $hash = strtoupper(hash('sha256', (string) ($this->payment_reference ?: $this->getKey() ?: uniqid('', true))));

        for ($length = 6; $length <= 16; $length += 2) {
            $candidate = "{$prefix}-{$year}-".substr($hash, 0, $length);
            $taken = static::query()
                ->where('receipt_number', $candidate)
                ->when($this->exists, fn ($query) => $query->whereKeyNot($this->getKey()))
                ->exists();

            if (! $taken) {
                return $this->receipt_number = $candidate;
            }
        }

        return $this->receipt_number = "{$prefix}-{$year}-".substr($hash, 0, 24);
    }

    /**
     * Get the subscription that this payment belongs to.
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    /**
     * Get the organization that this payment belongs to.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    /**
     * Scope to filter by status.
     */
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by payment method.
     */
    public function scopePaymentMethod($query, $method)
    {
        return $query->where('payment_method', $method);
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

    /**
     * Scope to get successful payments.
     */
    public function scopeSuccessful($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope to get pending payments.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get overdue payments.
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'pending')
                    ->where('due_date', '<', now());
    }

    /**
     * Check if payment is successful.
     */
    public function isSuccessful(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if payment is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if payment is overdue.
     */
    public function isOverdue(): bool
    {
        return $this->isPending() && $this->due_date && $this->due_date->isPast();
    }

    /**
     * Mark payment as completed.
     */
    public function markAsCompleted(): bool
    {
        $this->status = 'completed';
        $this->paid_at = now();
        return $this->save();
    }

    /**
     * Mark payment as failed.
     */
    public function markAsFailed(?string $reason = null): bool
    {
        $this->status = 'failed';
        $this->failure_reason = $reason;
        return $this->save();
    }
}