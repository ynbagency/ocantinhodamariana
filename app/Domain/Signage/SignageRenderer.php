<?php
namespace App\Domain\Signage;

use App\Domain\Restaurant\RestaurantFacts;
use Carbon\CarbonImmutable;

/**
 * Renders the TV page (MASTER_SPEC §8, §39; mockups docs/mockups/40-tv, direção A).
 * The same HTML feeds the Raspberry Pi bundle (relative asset paths, works offline)
 * and the operator preview (absolute URLs).
 */
class SignageRenderer
{
    /** Static files every bundle ships so the Pi renders with the brand fonts and icons offline. */
    public const STATIC_ASSETS = [
        'fonts/LemonSmash-Regular.otf' => 'assets/Fonts/LemonSmash-Regular.otf',
        'fonts/MonaSans-Regular.ttf' => 'assets/Fonts/MonaSans-Regular.ttf',
        'fonts/MonaSans-SemiBold.ttf' => 'assets/Fonts/MonaSans-SemiBold.ttf',
        'img/logo-white.png' => 'assets/logo-white.png',
        'img/logo-ink.png' => 'assets/logo-ink.png',
        'img/take_away.svg' => 'assets/take_away.svg',
        'img/grelhados.svg' => 'assets/grelhados.svg',
        'img/rapidos.svg' => 'assets/rapidos.svg',
    ];

    /** Left zone: food and commerce. Centre zone: Bulgaria and storytelling (§8.2). */
    private const LEFT = ['food', 'promotion', 'service'];
    private const CENTRE = ['bulgaria', 'mariana'];

    public function __construct(private RestaurantFacts $facts) {}

    /**
     * @param array|null $payload published daily-menu snapshot, or null when nothing is published today
     * @param array $slides editorial slides (BuildEditorialPlaylist shape plus daily dish photos)
     * @param callable(string):string|null $asset maps a bundle path (fonts/…, img/…, media/…) to a URL; identity for the bundle
     */
    public function render(?array $payload, array $slides, ?callable $asset = null): string
    {
        $asset ??= fn (string $path) => $path;
        $date = $payload['date'] ?? now()->toDateString();

        $items = collect($payload['items'] ?? []);
        $available = $items->filter(fn ($i) => $i['available'] ?? true);
        $soup = $available->first(fn ($i) => ($i['category'] ?? null) === 'sopa');
        $dishes = $available->reject(fn ($i) => ($i['category'] ?? null) === 'sopa')->values();

        $state = match (true) {
            $payload === null => 'none',          // nothing published today
            $available->isEmpty() => 'soldout',   // published, everything marked unavailable
            default => 'menu',
        };

        $price = ($state === 'menu' && isset($payload['price_cents']) && $payload['price_cents'] !== null)
            ? number_format($payload['price_cents'] / 100, 2, ',', '.') : null;

        $mapSlide = function (array $s) use ($asset) {
            $src = !empty($s['media']['local_path']) ? $asset($s['media']['local_path']) : null;
            return [
                'type' => $s['type'] ?? 'food',
                'eyebrow' => (string) ($s['eyebrow'] ?? ''),
                'title' => (string) ($s['title'] ?? ''),
                'body' => (string) ($s['body'] ?? ''),
                'duration' => max(8, min(30, (int) ($s['duration'] ?? 12))),
                'src' => $src,
                'fx' => (float) ($s['media']['focal_x'] ?? .5),
                'fy' => (float) ($s['media']['focal_y'] ?? .5),
            ];
        };
        $all = array_map($mapSlide, $slides);
        $left = array_values(array_filter($all, fn ($s) => in_array($s['type'], self::LEFT, true)));
        $centre = array_values(array_filter($all, fn ($s) => in_array($s['type'], self::CENTRE, true)));

        // Non-breaking spaces: a phone number must never wrap across two lines on the TV.
        $phone = ($p = $this->facts->get('phone')) ? str_replace(' ', "\u{00A0}", trim($p)) : null;
        $hours = $this->facts->get('opening_hours');
        $claim = $this->facts->get('claim') ?: 'Uma casa daqui. Com sabores que vieram de longe.';

        // Brand cards keep both zones alive when there is no editorial content: never a blank field (§39).
        if ($left === []) {
            $left[] = ['type' => 'brand', 'eyebrow' => 'Na grelha, todos os dias', 'title' => 'Grelhados e take away',
                'body' => $phone ? 'Encomendas pelo telefone '.$phone.'.' : '', 'duration' => 14, 'src' => null, 'fx' => .5, 'fy' => .5];
        }
        if ($centre === []) {
            $centre[] = ['type' => 'brand', 'eyebrow' => 'O Cantinho da Mariana', 'title' => $claim,
                'body' => $hours ?: '', 'duration' => 14, 'src' => null, 'fx' => .5, 'fy' => .5];
        }

        return view('signage.screen', [
            'date' => $date,
            'dateLabel' => $this->dateLabel($date),
            'state' => $state,
            'soup' => $soup,
            'dishes' => $dishes->take(4)->all(),
            'price' => $price,
            'phone' => $phone,
            // Inclusões do menu do dia («Inclui sopa, bebida e café»): só aparecem se o restaurante as definir.
            'note' => $this->facts->get('daily_menu_note'),
            'hours' => $hours,
            'left' => $left,
            'centre' => $centre,
            'asset' => $asset,
        ])->render();
    }

    private function dateLabel(string $date): string
    {
        $d = CarbonImmutable::parse($date)->locale('pt_PT');
        return mb_convert_case(mb_substr($d->dayName, 0, 1), MB_CASE_UPPER).mb_substr($d->dayName, 1)
            .', '.$d->day.' de '.$d->monthName;
    }
}
