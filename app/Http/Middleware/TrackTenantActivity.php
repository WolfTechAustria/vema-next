<?php

namespace App\Http\Middleware;

use App\Models\TenantActivity;
use App\Services\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Merkt sich höchstens einmal pro Minute, dass ein angemeldetes Konto aktiv
 * ist (nur TENANCY_MODE=multi). Ein Fehler dabei darf nie den Aufruf stören.
 */
class TrackTenantActivity
{
    private const SESSION_KEY = 'activity.recorded_at';

    public function __construct(private TenantManager $tenantManager) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $tenant = $this->tenantManager->current();

        if ($tenant === null || ! $request->hasSession()) {
            return $response;
        }

        $guard = collect(['web', 'member'])->first(fn (string $guard) => Auth::guard($guard)->hasUser());

        if ($guard === null || $request->session()->get(self::SESSION_KEY, 0) > now()->subMinute()->timestamp) {
            return $response;
        }

        $request->session()->put(self::SESSION_KEY, now()->timestamp);

        rescue(fn () => TenantActivity::query()->upsert([
            'tenant_id' => $tenant->getKey(),
            'guard' => $guard,
            'account_id' => Auth::guard($guard)->id(),
            'last_seen_at' => now(),
        ], ['tenant_id', 'guard', 'account_id'], ['last_seen_at']), report: false);

        return $response;
    }
}
