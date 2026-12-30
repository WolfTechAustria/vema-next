<?php

namespace App\Models;

use App\Mail\StaffPasswordResetMail;
use App\Models\Concerns\ReceivesPushNotifications;
use App\Services\ImapSentMailService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;
    use ReceivesPushNotifications;

    protected $table = 'tb_user';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'two_factor_secret' => 'encrypted',
        'two_factor_recovery_codes' => 'encrypted:array',
        'two_factor_confirmed_at' => 'datetime',
    ];

    /**
     * Hauptzugang eines Vereins für den Plattform-Support: der aktive Admin mit
     * der Kontakt-E-Mail, sonst der erste aktive Admin.
     */
    public static function clubAdmin(?string $contactEmail): ?self
    {
        $admins = static::role('admin')->where('enabled', true)->orderBy('id');

        return ($contactEmail ? (clone $admins)->where('email', $contactEmail)->first() : null)
            ?? $admins->first();
    }

    public function getAuthPassword(): string
    {
        return $this->password;
    }

    public function sendPasswordResetNotification($token): void
    {
        $mail = new StaffPasswordResetMail($this, $token);

        $rawMessage = null;

        $mail->withSymfonyMessage(
            function ($message) use (&$rawMessage) {
                $rawMessage = $message->toString();
            }
        );

        Mail::to($this->email)->send($mail);

        if ($rawMessage) {
            try {
                app(ImapSentMailService::class)->append(
                    $rawMessage
                );
            } catch (\Throwable $imapException) {

                \Log::warning(
                    'Passwort-Link wurde versendet, konnte aber nicht im IMAP-Gesendet-Ordner gespeichert werden.',
                    [
                        'userID' => $this->id,
                        'error' => $imapException->getMessage(),
                    ]
                );
            }
        }
    }

    /**
     * Mitgliedsbeiträge (Liste, Versand, Vorschreibungen beim Mitglied)
     * sind Admins und Kassieren vorbehalten.
     */
    public function canManageMembershipFees(): bool
    {
        return $this->hasAnyRole(['admin', 'kassier']);
    }

    public function member()
    {
        return $this->belongsTo(
            Member::class,
            'memberID',
            'memberID'
        );
    }
}
