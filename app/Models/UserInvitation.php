<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The account only exists once the person accepts. Accepting or cancelling deletes the row. */
class UserInvitation extends Model
{
    public const VALID_HOURS = 48;

    protected $fillable = ['name', 'email', 'role', 'token_hash', 'invited_by', 'expires_at'];
    protected $hidden = ['token_hash'];

    protected function casts(): array { return ['expires_at' => 'datetime']; }

    public function inviter(): BelongsTo { return $this->belongsTo(User::class, 'invited_by'); }

    public function isExpired(): bool { return $this->expires_at === null || $this->expires_at->isPast(); }
}
