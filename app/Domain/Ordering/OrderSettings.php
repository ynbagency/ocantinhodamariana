<?php
namespace App\Domain\Ordering;

use App\Models\RestaurantSetting;

/** Ordering configuration, kept as one JSON row that also serialises slot booking (see lock()). */
class OrderSettings
{
    public const KEY = 'orders';
    public const DEFAULTS = ['enabled' => false, 'paused_on' => null, 'windows' => [], 'interval' => 15, 'capacity' => 4, 'lead' => 30, 'timeout' => 5];

    private ?array $cache = null;

    public function all(): array
    {
        return $this->cache ??= array_replace(self::DEFAULTS, json_decode((string) RestaurantSetting::where('key', self::KEY)->value('value'), true) ?: []);
    }

    public function get(string $key): mixed { return $this->all()[$key]; }
    public function enabled(): bool { return (bool) $this->get('enabled') && $this->get('windows') !== []; }
    public function paused(): bool { return $this->get('paused_on') === today()->toDateString(); }

    public function save(array $values): void
    {
        $next = array_replace($this->fresh(), array_intersect_key($values, self::DEFAULTS));
        RestaurantSetting::updateOrCreate(['key' => self::KEY], ['value' => json_encode($next), 'public' => false]);
        $this->cache = $next;
    }

    /** Must run inside a transaction: two customers cannot take the last place of a slot at the same time. */
    public function lock(): void
    {
        RestaurantSetting::where('key', self::KEY)->lockForUpdate()->first();
        $this->fresh();
    }

    private function fresh(): array { $this->cache = null; return $this->all(); }
}
