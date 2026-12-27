<?php

namespace App\Models;

use App\Enums\BillingInterval;
use App\Enums\Plan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Cashier\Subscription;

/**
 * Bezahltes Paket (Stripe-Abo) eines Vereins. Liegt fest in der zentralen
 * Datenbank, auch wenn gerade ein Verein aktiv ist.
 */
class TenantSubscription extends Subscription
{
    /**
     * Status, in denen das Paket gilt. Bei "past_due" und "unpaid" läuft die
     * Nachfrist, beendet wird erst durch tenants:enforce-payments.
     *
     * @var array<int, string>
     */
    public const LIVE_STATUSES = ['active', 'trialing', 'past_due', 'unpaid'];

    protected $connection = 'landlord';

    protected $table = 'subscriptions';

    protected $casts = [
        'plan' => Plan::class,
        'billing_interval' => BillingInterval::class,
        'current_period_end' => 'datetime',
        'ends_at' => 'datetime',
        'quantity' => 'integer',
        'trial_ends_at' => 'datetime',
        'renewal_reminded_for' => 'datetime',
    ];

    /**
     * @return HasMany<TenantSubscriptionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TenantSubscriptionItem::class, 'subscription_id');
    }

    public function isLive(): bool
    {
        return in_array($this->stripe_status, self::LIVE_STATUSES, true);
    }

    /**
     * Datum der nächsten Abbuchung; null, wenn gekündigt.
     */
    public function nextPaymentAt(): ?CarbonInterface
    {
        return $this->ends_at === null ? $this->current_period_end : null;
    }
}
