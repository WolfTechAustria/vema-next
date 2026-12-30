<?php

namespace App\Models;

use App\Models\Concerns\ReceivesPushNotifications;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class MemberAccount extends Authenticatable
{
    use Notifiable;
    use ReceivesPushNotifications;

    protected $table = 'tb_member_accounts';

    protected $primaryKey = 'accountID';

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * Mitglieder haben kein Passwort. Laravel verwirft das „Angemeldet
     * bleiben“-Cookie aber, wenn hier null zurückkommt.
     */
    public function getAuthPassword(): string
    {
        return (string) $this->password;
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(
            Member::class,
            'memberID',
            'memberID'
        );
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(
            Member::class,
            'tb_member_account_members',
            'accountID',
            'memberID',
            'accountID',
            'memberID'
        )
            ->withPivot('relation')
            ->withTimestamps();
    }
}
