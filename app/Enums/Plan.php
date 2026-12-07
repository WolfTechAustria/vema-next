<?php

namespace App\Enums;

use App\Services\PlanCatalog;

/**
 * Pakete laut Preisliste auf vemat.at. Funktionen und Limits stellt der
 * Plattform-Admin ein (PlanCatalog); hier stehen die Standardwerte.
 */
enum Plan: string
{
    case Starter = 'starter';
    case Basis = 'basis';
    case Verein = 'verein';
    case VereinPlus = 'verein_plus';
    case Grossverein = 'grossverein';
    case Verband = 'verband';

    public function label(): string
    {
        return match ($this) {
            self::Starter => 'Starter',
            self::Basis => 'Basis',
            self::Verein => 'Verein',
            self::VereinPlus => 'Verein Plus',
            self::Grossverein => 'Großverein',
            self::Verband => 'Verband',
        };
    }

    /**
     * Reihenfolge der Pakete (für „mindestens Paket X“).
     */
    public function rank(): int
    {
        return match ($this) {
            self::Starter => 0,
            self::Basis => 1,
            self::Verein => 2,
            self::VereinPlus => 3,
            self::Grossverein, self::Verband => 4,
        };
    }

    /**
     * Funktionen dieses Pakets (wie im Plattform-Admin eingestellt).
     *
     * @return array<int, Feature>
     */
    public function features(): array
    {
        return app(PlanCatalog::class)->features($this);
    }

    public function includes(Feature $feature): bool
    {
        return in_array($feature, $this->features(), true);
    }

    /**
     * Wert eines Limits (wie im Plattform-Admin eingestellt); null = unbegrenzt.
     */
    public function limit(Limit $limit): ?int
    {
        return app(PlanCatalog::class)->limit($this, $limit);
    }

    /**
     * Aktive Mitglieder; null = unbegrenzt.
     */
    public function memberLimit(): ?int
    {
        return $this->limit(Limit::Members);
    }

    /**
     * Aktive Vorstandszugänge (Staff-Benutzer); null = unbegrenzt.
     */
    public function staffLimit(): ?int
    {
        return $this->limit(Limit::Staff);
    }

    /**
     * Standardfunktionen laut Preisliste — jedes Paket enthält alle der kleineren.
     *
     * @return array<int, Feature>
     */
    public function defaultFeatures(): array
    {
        $features = [];

        if ($this->rank() >= self::Basis->rank()) {
            array_push($features, Feature::CashBookReceipts, Feature::Templates);
        }

        if ($this->rank() >= self::Verein->rank()) {
            array_push($features, Feature::DutyPlan, Feature::Invoices, Feature::RecipientGroups, Feature::Events, Feature::Homepage, Feature::MemberFields, Feature::Inventory, Feature::SepaDirectDebit, Feature::BankImport);
        }

        if ($this->rank() >= self::VereinPlus->rank()) {
            array_push($features, Feature::MemberPortal, Feature::ActivityLog, Feature::TestMode);
        }

        if ($this === self::Verband) {
            $features[] = Feature::Federation;
        }

        return $features;
    }

    /**
     * Standardlimits laut Preisliste; null = unbegrenzt.
     */
    public function defaultLimit(Limit $limit): ?int
    {
        return match ($limit) {
            Limit::Members => match ($this) {
                self::Starter => 10,
                self::Basis => 50,
                self::Verein => 150,
                self::VereinPlus => 500,
                self::Grossverein, self::Verband => null,
            },
            Limit::Staff => match ($this) {
                self::Starter => 1,
                self::Basis => 2,
                self::Verein => 3,
                self::VereinPlus => 10,
                self::Grossverein, self::Verband => null,
            },
            Limit::EmailsPerMonth => match ($this) {
                self::Starter => 100,
                self::Basis => 1000,
                self::Verein => 2000,
                self::VereinPlus => 10000,
                self::Grossverein, self::Verband => null,
            },
            Limit::StorageMb => match ($this) {
                self::Starter => 250,
                self::Basis => 2 * 1024,
                self::Verein => 5 * 1024,
                self::VereinPlus => 20 * 1024,
                self::Grossverein, self::Verband => null,
            },
        };
    }

    /**
     * Kleinstes Paket, das die Funktion enthält.
     */
    public static function lowestWith(Feature $feature): self
    {
        foreach (self::cases() as $plan) {
            if ($plan->includes($feature)) {
                return $plan;
            }
        }

        return self::Grossverein;
    }

    /**
     * Paket aus dem Link der Website (?plan=…), tolerant gegenüber
     * Schreibweisen wie "Verein Plus" oder "verein-plus".
     */
    public static function fromWebsite(?string $value): ?self
    {
        if (blank($value)) {
            return null;
        }

        $normalized = str_replace(['-', ' ', 'ß'], ['_', '_', 'ss'], mb_strtolower(trim($value)));

        return self::tryFrom($normalized);
    }
}
