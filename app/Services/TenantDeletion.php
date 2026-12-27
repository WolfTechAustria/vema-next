<?php

namespace App\Services;

use App\Enums\TenantStatus;
use App\Mail\Central\PlatformNotificationMail;
use App\Mail\Central\TenantDeletionMail;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\PlanBilling;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use LogicException;
use Throwable;

/**
 * Löschung durch den Verein selbst: Der Zugang ist sofort gesperrt, bis zum
 * Ende der Frist lässt sich alles wiederherstellen, danach löscht
 * tenants:prune-deleted endgültig.
 */
class TenantDeletion
{
    public function __construct(
        private TenantManager $tenantManager,
        private TenantDeleter $deleter,
        private PlanBilling $billing,
    ) {}

    /**
     * Löschung des gerade aktiven Vereins beantragen. Ein laufendes Abo wird
     * zuerst gekündigt; scheitert das, bleibt der Verein unverändert.
     */
    public function request(Tenant $tenant, User $requestedBy): void
    {
        if (! $this->tenantManager->current()?->is($tenant) || $tenant->status !== TenantStatus::Active) {
            throw new LogicException('Nur der aktive Verein kann seine Löschung beantragen.');
        }

        $canceledSubscriptions = $this->billing->cancelAtPeriodEnd($tenant);
        $token = Str::random(48);

        $tenant->forceFill([
            'status' => TenantStatus::Deleting,
            'deletion_due_at' => now()->addDays((int) config('tenancy.deletion_grace_days')),
            'restore_token' => hash('sha256', $token),
            'deletion_canceled_subscriptions' => $canceledSubscriptions,
        ])->save();

        $tenant->recordEvent('Löschung beantragt', [
            'Benutzer' => $requestedBy->username,
            'Endgültig ab' => $tenant->deletion_due_at->format('d.m.Y H:i'),
        ]);

        // Alle Admins, damit eine unbefugte Löschung auffällt.
        $recipients = User::role('admin')->where('enabled', true)->pluck('email')
            ->push($tenant->contact_email)
            ->filter()
            ->map(fn (string $email) => Str::lower($email))
            ->unique();

        $this->asPlatform($tenant, function () use ($tenant, $recipients, $token): void {
            $restoreUrl = route('central.restore', ['token' => $token]);

            foreach ($recipients as $recipient) {
                $this->mail($recipient, new TenantDeletionMail($tenant, TenantDeletionMail::REQUESTED, $restoreUrl));
            }

            $this->notifyPlatform($tenant, 'Löschung beantragt', "Endgültige Löschung ab {$tenant->deletion_due_at->format('d.m.Y H:i')}. Bis dahin lässt sich der Verein im Plattform-Admin wiederherstellen.");
        });
    }

    public function findRestorableByToken(string $token): ?Tenant
    {
        $tenant = Tenant::query()->where('restore_token', hash('sha256', $token))->first();

        return $tenant?->isRestorable() ? $tenant : null;
    }

    /**
     * Verein samt Zugängen und Homepage wieder freischalten.
     */
    public function restore(Tenant $tenant): void
    {
        if (! $tenant->isRestorable()) {
            throw new LogicException('Die Frist zur Wiederherstellung ist abgelaufen.');
        }

        $canceledSubscriptions = array_values($tenant->deletion_canceled_subscriptions ?? []);

        $tenant->forceFill([
            'status' => TenantStatus::Active,
            'deletion_due_at' => null,
            'restore_token' => null,
            'deletion_canceled_subscriptions' => null,
        ])->save();

        $tenant->recordEvent('Löschung zurückgenommen');

        $details = 'Alle Daten sind erhalten.';

        // Der Verein soll auch dann zurückkommen, wenn Stripe nicht erreichbar ist.
        try {
            $this->billing->resume($canceledSubscriptions);
        } catch (Throwable $exception) {
            report($exception);
            $details = 'Achtung: Die Kündigung des Abos konnte nicht zurückgenommen werden. Bitte in Stripe prüfen.';
        }

        $this->mail($tenant->contact_email, new TenantDeletionMail($tenant, TenantDeletionMail::RESTORED));
        $this->notifyPlatform($tenant, 'Verein wiederhergestellt', $details);
    }

    /**
     * Frist abgelaufen: endgültig löschen. Bei einem Fehler bleibt der Verein
     * gesperrt und wird beim nächsten Lauf erneut versucht.
     */
    public function purge(Tenant $tenant): bool
    {
        if (! $tenant->isDeletionDue()) {
            return false;
        }

        try {
            $this->deleter->delete($tenant);
        } catch (Throwable $exception) {
            report($exception);
            $this->notifyPlatform($tenant, 'Löschen fehlgeschlagen', 'VEMA versucht es morgen erneut. Die Ursache steht im Log.');

            return false;
        }

        $this->mail($tenant->contact_email, new TenantDeletionMail($tenant, TenantDeletionMail::COMPLETED));
        $this->notifyPlatform($tenant, 'Verein endgültig gelöscht');

        return true;
    }

    /**
     * E-Mails der Plattform nicht mit Absender und Kontingent des Vereins senden.
     */
    private function asPlatform(Tenant $tenant, callable $callback): void
    {
        $this->tenantManager->restore();

        try {
            $callback();
        } finally {
            $this->tenantManager->apply($tenant);
        }
    }

    private function notifyPlatform(Tenant $tenant, string $event, ?string $details = null): void
    {
        $this->mail(
            config('tenancy.platform_admin_email') ?: config('billing.notification_email'),
            new PlatformNotificationMail($tenant, $event, $details),
        );
    }

    private function mail(?string $recipient, Mailable $mail): void
    {
        if (blank($recipient)) {
            return;
        }

        try {
            Mail::to($recipient)->send($mail);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
