<?php
namespace App\Domain\Social;

use App\Domain\Restaurant\RestaurantFacts;
use App\Models\Publication;
use Illuminate\Support\Carbon;

/**
 * Caption for the daily-menu post. Every line comes from the publication snapshot or the
 * restaurant facts: nothing is invented (MASTER_SPEC §44). Missing facts are omitted.
 */
class BuildSocialCaption
{
    public function __construct(private RestaurantFacts $facts) {}

    public function execute(Publication $publication): string
    {
        $payload = $publication->payload;
        $items = collect($payload['items'] ?? [])->where('available', true)->sortBy('position');
        $date = Carbon::parse($payload['date'])->locale('pt_PT')->isoFormat('dddd, D [de] MMMM');

        $lines = ['Pratos do dia · '.$date, ''];
        foreach ($items->where('category', 'sopa') as $soup) $lines[] = 'Sopa: '.$soup['name'];
        foreach ($items->where('category', '!=', 'sopa') as $dish) $lines[] = '• '.$dish['name'];

        $extra = [];
        if (($payload['price_cents'] ?? null) !== null) $extra[] = 'Menu do dia: '.self::price($payload['price_cents']).' €';
        if ($phone = $this->facts->get('phone')) $extra[] = 'Take away: '.$phone;
        if ($hours = $this->facts->get('opening_hours')) $extra[] = $hours;
        if ($extra) array_push($lines, '', ...$extra);

        return mb_substr(implode("\n", $lines), 0, 2200); // Instagram caption limit
    }

    public static function price(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.');
    }
}
