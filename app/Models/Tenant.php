<?php

namespace App\Models;

use App\Enums\Feature;
use App\Enums\FederationMembershipStatus;
use App\Enums\Limit;
use App\Enums\Plan;
use App\Enums\TenantStatus;
use Carbon\CarbonInterface;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Billable;

/**
 * Ein Verein auf der Plattform (nur TENANCY_MODE=multi). Liegt als eines von
 * wenigen Models fest in der zentralen Datenbank.
 */
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use Billable, HasFactory;

    protected $connection = 'landlord';

    protected $guarded = [];

    protected $hidden = [
        'verification_token',
        'restore_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'license_valid_until' => 'date',
            'plan' => Plan::class,
            'requested_plan' => Plan::class,
            'trial_ends_at' => 'datetime',
            'payment_failed_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'provisioned_at' => 'datetime',
            'feature_overrides' => 'array',
            'limit_overrides' => 'array',
            'deletion_due_at' => 'datetime',
            'deletion_canceled_subscriptions' => 'array',
        ];
    }

    /**
     * In der Testphase (alle Funktionen) — danach gilt das gebuchte Paket.
     */
    public function isOnTrial(): bool
    {
        return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
    }

    /**
     * Paket, dessen Funktionen und Limits gerade gelten: in der Testphase
     * mindestens Verein Plus („alle Funktionen“), sonst das gebuchte Paket.
     */
    public function effectivePlan(): Plan
    {
        $plan = $this->plan ?? Plan::Starter;

        if ($this->isOnTrial() && $plan->rank() < Plan::VereinPlus->rank()) {
            return Plan::VereinPlus;
        }

        return $plan;
    }

    /**
     * Individuelle Freischaltung/Sperre einer Funktion; null = laut Paket.
     */
    public function featureOverride(Feature $feature): ?bool
    {
        return $this->feature_overrides[$feature->value] ?? null;
    }

    /**
     * Funktion verfügbar: individuelle Einstellung vor dem geltenden Paket.
     */
    public function allows(Feature $feature): bool
    {
        return $this->featureOverride($feature) ?? $this->effectivePlan()->includes($feature);
    }

    public function hasLimitOverride(Limit $limit): bool
    {
        return array_key_exists($limit->value, $this->limit_overrides ?? []);
    }

    /**
     * Geltendes Limit: individueller Wert vor dem Paket; null = unbegrenzt.
     */
    public function limit(Limit $limit): ?int
    {
        return $this->hasLimitOverride($limit)
            ? $this->limit_overrides[$limit->value]
            : $this->effectivePlan()->limit($limit);
    }

    /**
     * Gibt es individuelle Abweichungen vom Paket?
     */
    public function hasCustomizations(): bool
    {
        return filled($this->feature_overrides) || filled($this->limit_overrides);
    }

    /**
     * Ganze Tage bis zum Ende der Testphase (0 am letzten Tag), sonst null.
     */
    public function trialDaysLeft(): ?int
    {
        if (! $this->isOnTrial()) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->trial_ends_at->copy()->startOfDay());
    }

    /**
     * Laufendes Stripe-Abo, auch während der Nachfrist und nach einer
     * Kündigung bis zum Ende der bezahlten Laufzeit.
     */
    public function liveSubscription(): ?TenantSubscription
    {
        return $this->subscriptions()
            ->whereIn('stripe_status', TenantSubscription::LIVE_STATUSES)
            ->first();
    }

    /**
     * Ende der Nachfrist nach einer fehlgeschlagenen Abbuchung, sonst null.
     */
    public function paymentGraceEndsAt(): ?CarbonInterface
    {
        return $this->payment_failed_at?->copy()->addDays((int) config('billing.grace_days'));
    }

    /**
     * Buchungsseite des Vereins (Link in E-Mails).
     */
    public function billingUrl(): string
    {
        return $this->url().route('admin.settings.billing', absolute: false);
    }

    /**
     * E-Mail-Adresse des Vereins für Laravel Cashier.
     */
    public function stripeEmail(): ?string
    {
        return $this->contact_email;
    }

    /**
     * @return HasMany<BillingPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(BillingPayment::class);
    }

    /**
     * @return HasMany<TenantDomain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(TenantDomain::class);
    }

    /**
     * Verbindungen zu Mitgliedsvereinen, wenn dieser Mandant ein Verband ist.
     *
     * @return HasMany<FederationMembership, $this>
     */
    public function clubMemberships(): HasMany
    {
        return $this->hasMany(FederationMembership::class, 'federation_id');
    }

    /**
     * Verbindungen zu Verbänden, denen dieser Verein angehört oder die ihn eingeladen haben.
     *
     * @return HasMany<FederationMembership, $this>
     */
    public function federationMemberships(): HasMany
    {
        return $this->hasMany(FederationMembership::class, 'club_id');
    }

    /**
     * Verbände, denen der Verein aktiv angehört.
     *
     * @return Collection<int, int>
     */
    public function activeFederationIds(): Collection
    {
        return $this->federationMemberships()->active()->pluck('federation_id');
    }

    /**
     * @return HasMany<FederationMessage, $this>
     */
    public function federationMessages(): HasMany
    {
        return $this->hasMany(FederationMessage::class, 'federation_id');
    }

    /**
     * @return HasMany<FederationFile, $this>
     */
    public function federationFiles(): HasMany
    {
        return $this->hasMany(FederationFile::class, 'federation_id');
    }

    /**
     * Ein Verband mit Verbandszentrale (Paket Verband oder individuell freigeschaltet).
     */
    public function isFederation(): bool
    {
        return $this->allows(Feature::Federation);
    }

    /**
     * Gehört der Verein (aktiv) dem Verband an?
     */
    public function isMemberOf(self $federation): bool
    {
        return $this->federationMemberships()
            ->where('federation_id', $federation->getKey())
            ->where('status', FederationMembershipStatus::Active)
            ->exists();
    }

    /**
     * @return HasMany<TenantEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(TenantEvent::class);
    }

    /**
     * Aktion des angemeldeten Plattform-Admins im Verlauf und im Log festhalten.
     *
     * @param  array<string, mixed>  $details
     */
    public function recordEvent(string $action, array $details = []): void
    {
        $admin = auth('platform')->user();

        $this->events()->create([
            'platform_admin_id' => $admin?->getKey(),
            'action' => $action,
            'details' => $details ?: null,
        ]);

        Log::info('[Plattform-Admin] '.$action, [
            'admin' => $admin?->email,
            'tenant' => $this->slug,
            'details' => $details,
        ]);
    }

    /**
     * Freigeschaltet und Lizenz nicht abgelaufen (Ablaufdatum inklusive).
     */
    public function isAccessible(): bool
    {
        if ($this->status !== TenantStatus::Active) {
            return false;
        }

        return $this->license_valid_until === null
            || $this->license_valid_until->endOfDay()->isFuture();
    }

    /**
     * Zum Löschen vorgemerkt, Frist zur Wiederherstellung läuft noch.
     */
    public function isRestorable(): bool
    {
        return $this->status === TenantStatus::Deleting && $this->deletion_due_at?->isFuture() === true;
    }

    /**
     * Zum Löschen vorgemerkt und Frist abgelaufen.
     */
    public function isDeletionDue(): bool
    {
        return $this->status === TenantStatus::Deleting && $this->deletion_due_at?->isFuture() === false;
    }

    /**
     * Status für Übersichten — „Aktiv“ mit abgelaufener Lizenz ist keiner.
     */
    public function accessLabel(): string
    {
        if ($this->status === TenantStatus::Active && ! $this->isAccessible()) {
            return TenantStatus::Expired->label();
        }

        return $this->status->label();
    }

    /**
     * Subdomain auf der Plattform, z. B. "sg-musterdorf.vemat.at".
     */
    public function host(): string
    {
        return $this->slug.'.'.config('tenancy.tenant_domain');
    }

    /**
     * Eigene App-Domain, sonst die Subdomain — Links in E-Mails sollen dorthin
     * zeigen, wo sich der Verein sonst auch anmeldet.
     */
    public function appHost(): string
    {
        return $this->domains->firstWhere('purpose', 'app')->domain ?? $this->host();
    }

    public function url(): string
    {
        $port = config('tenancy.url_port');

        return config('tenancy.scheme').'://'.$this->appHost().($port ? ':'.$port : '');
    }

    /**
     * Wurzelordner der Dateien dieses Vereins.
     */
    public function storagePath(string $path = ''): string
    {
        return rtrim(config('tenancy.storage_root'), '/\\')
            .DIRECTORY_SEPARATOR.$this->getKey()
            .($path !== '' ? DIRECTORY_SEPARATOR.$path : '');
    }

    /**
     * Datenbank für den Testmodus dieses Vereins.
     */
    public function demoDatabase(): string
    {
        return $this->database.'_demo';
    }
}
