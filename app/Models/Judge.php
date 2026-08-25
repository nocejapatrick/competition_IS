<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Judges authenticate via event pin code, not a password — the `judge`
 * guard (config/auth.php) only ever calls Auth::guard('judge')->login()
 * directly after JudgeAuthController verifies the passkey itself, so the
 * password/remember-token machinery this contract expects is never
 * exercised. Implementing it is what lets $request->user('judge') resolve
 * inside Broadcast::channel closures for presence-channel auth.
 */
class Judge extends Model implements AuthenticatableContract
{
    use Authenticatable, HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'passkey',
        'status',
    ];

    protected $hidden = [
        'passkey',
    ];

    protected function casts(): array
    {
        return [
            'passkey' => 'hashed',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function locks(): HasMany
    {
        return $this->hasMany(JudgeLock::class);
    }
}
