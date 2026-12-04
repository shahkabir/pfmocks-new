<?php

namespace App\Models\ColdEmail;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class ColdEmailRecipient extends Model
{
    public const STATUS_PENDING = 0;
    public const STATUS_SENT    = 1;

    /** A recipient is skipped after this many failed sends, until the admin resets statuses. */
    public const MAX_ATTEMPTS = 3;

    protected $fillable = [
        'name',
        'email',
        'password_encrypted',
        'user_id',
        'processed_status',
        'processed_at',
        'attempts',
        'last_error',
        'unsubscribe_token',
        'unsubscribed_at',
        'uploaded_by',
    ];

    protected $hidden = ['password_encrypted'];

    protected $casts = [
        'processed_status' => 'integer',
        'attempts'         => 'integer',
        'processed_at'     => 'datetime',
        'unsubscribed_at'  => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The password to put in the email. */
    public function plainPassword(): string
    {
        return Crypt::decryptString($this->password_encrypted);
    }

    /** Waiting to be sent, not opted out, and not given up on after repeated failures. */
    public function scopeDue(Builder $query): Builder
    {
        return $query->where('processed_status', self::STATUS_PENDING)
            ->whereNull('unsubscribed_at')
            ->where('attempts', '<', self::MAX_ATTEMPTS);
    }
}
