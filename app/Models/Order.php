<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const LABELS = [
        'pending' => 'À espera de resposta', 'accepted' => 'Aceite', 'preparing' => 'Em preparação', 'ready' => 'Pronta',
        'collected' => 'Levantada', 'rejected' => 'Recusada', 'cancelled' => 'Cancelada', 'expired' => 'Sem resposta',
    ];
    /** Allowed next steps. States missing here are final. */
    public const NEXT = [
        'pending' => ['accepted', 'rejected', 'cancelled', 'expired'],
        'accepted' => ['preparing', 'cancelled'], 'preparing' => ['ready', 'cancelled'], 'ready' => ['collected', 'cancelled'],
    ];
    /** States that occupy a place in the pickup slot. */
    public const OCCUPYING = ['pending', 'accepted', 'preparing', 'ready', 'collected'];
    public const REJECT_REASONS = [
        'sold_out' => 'Artigo esgotado', 'capacity' => 'Sem capacidade para essa hora',
        'hours' => 'Fora do horário de encomendas', 'other' => 'Outro motivo',
    ];

    protected $fillable = ['request_key', 'public_token', 'status', 'customer_name', 'customer_phone', 'note', 'pickup_at', 'total_cents', 'expires_at', 'reject_reason', 'reject_message'];
    protected $hidden = ['public_token', 'request_key'];

    protected function casts(): array { return ['pickup_at' => 'datetime', 'expires_at' => 'datetime']; }

    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function events(): HasMany { return $this->hasMany(OrderStatusEvent::class)->orderBy('id'); }

    public function number(): string { return '#'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT); }
    public function label(): string { return self::LABELS[$this->status] ?? $this->status; }
    public function isOpen(): bool { return isset(self::NEXT[$this->status]); }
    public function isOverdue(): bool { return $this->status === 'pending' && $this->expires_at?->isPast(); }

    public function tone(): string
    {
        return match ($this->status) { 'accepted', 'ready', 'collected' => 'ok', 'pending', 'preparing', 'expired' => 'warn', 'rejected' => 'off', default => '' };
    }

    public static function euros(int $cents): string { return number_format($cents / 100, 2, ',', ' ').' €'; }
}
