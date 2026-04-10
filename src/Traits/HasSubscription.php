<?php
namespace Codizium\Core\Traits;

use Codizium\Core\Models\Organization;
use Codizium\Core\Models\Subscription;

trait HasSubscription
{
    public function subscriptions()
    {
        $model = Subscription::class;
        return $this->hasMany($model, 'organization_id', 'id');
    }

    public function activeSubscription()
    {
        return $this->subscriptions()->active()->first();
    }

    public function subscriptionPayments()
    {
        $model = config('coco.subscription_payment.model', \Codizium\Core\Models\SubscriptionPayment::class);
        return $this->hasMany($model, 'organization_id', 'id');
    }

    public function hasSubscription()
    {
        return $this->activeSubscription() !== null;
    }

    public function nextBillingDate()
    {
        $activeSubscription = $this->activeSubscription();
        if (!$activeSubscription) {
            return null;
        }
        return $activeSubscription->next_billing_date;
    }

    public function subscriptionStatus()
    {
        $activeSubscription = $this->activeSubscription();
        if (!$activeSubscription) {
            return 'No Active Subscription';
        }
        return $activeSubscription->status;
    }

    public function subscriptionPlanName()
    {
        $activeSubscription = $this->activeSubscription();
        if (!$activeSubscription) {
            return 'No Active Subscription';
        }
        return $activeSubscription->plan_name;
    }
}