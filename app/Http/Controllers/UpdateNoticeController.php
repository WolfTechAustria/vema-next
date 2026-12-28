<?php

namespace App\Http\Controllers;

use App\Models\PlatformUpdate;
use Illuminate\Http\JsonResponse;

/**
 * Wird von offenen Seiten regelmäßig abgefragt (resources/js/update-notice.js).
 * Bewusst ohne Sitzung: die Abfrage soll niemanden angemeldet halten. Während
 * des Updates antwortet stattdessen der Wartungsmodus mit 503.
 */
class UpdateNoticeController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $update = rescue(fn () => PlatformUpdate::announced(), report: false);

        return response()
            ->json(['at' => $update?->scheduled_for->isFuture() ? $update->scheduled_for->format('H:i') : null, 'planned' => $update !== null])
            ->header('Cache-Control', 'no-store');
    }
}
