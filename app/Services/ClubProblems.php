<?php

namespace App\Services;

use App\Enums\ClubProblemHint;
use App\Models\PlatformProblem;
use Throwable;

/**
 * Probleme des aktiven Vereins, die er selbst beheben kann (Hinweis am
 * Dashboard). Ohne Plattform-Betrieb immer leer.
 */
class ClubProblems
{
    public function __construct(
        private TenantManager $tenantManager,
        private BirthdayRecipientService $birthdayRecipients,
    ) {}

    /**
     * @return list<ClubProblemHint>
     */
    public function hints(): array
    {
        $tenant = $this->tenantManager->current();

        if ($tenant === null) {
            return [];
        }

        $problems = PlatformProblem::query()
            ->open()
            ->where('tenant_id', $tenant->getKey())
            ->whereNotNull('club_hint')
            ->get();

        // Die Liste läuft nur monatlich, der Hinweis soll gleich verschwinden.
        if ($problems->contains('club_hint', ClubProblemHint::BirthdayRecipients) && $this->birthdayRecipients->resolveEmails()->isNotEmpty()) {
            $this->resolve(ClubProblemHint::BirthdayRecipients);
            $problems = $problems->where('club_hint', '!==', ClubProblemHint::BirthdayRecipients);
        }

        return array_values(array_filter(
            ClubProblemHint::cases(),
            fn (ClubProblemHint $hint) => $problems->contains('club_hint', $hint)
        ));
    }

    /**
     * Es funktioniert wieder: Hinweis beim Verein und im Plattform-Admin erledigen.
     */
    public function resolve(ClubProblemHint $hint): void
    {
        $tenant = $this->tenantManager->current();

        if ($tenant === null) {
            return;
        }

        try {
            PlatformProblem::query()
                ->open()
                ->where('tenant_id', $tenant->getKey())
                ->where('club_hint', $hint)
                ->update(['resolved_at' => now()]);
        } catch (Throwable) {
            // Nur eine Anzeige: darf den Versand nie aufhalten.
        }
    }
}
