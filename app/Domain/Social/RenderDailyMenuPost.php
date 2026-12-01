<?php
namespace App\Domain\Social;

use App\Domain\Restaurant\RestaurantFacts;
use App\Models\MediaAsset;
use App\Models\Publication;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Template daily-menu-portrait (MASTER_SPEC §44), 1080×1350 JPEG, after
 * docs/mockups/50-social/pd-post.html (direction A). Drawn at 2× and downsampled so shapes
 * are antialiased. Coordinates below are in 1× pixels, the mockup's CSS units.
 */
class RenderDailyMenuPost
{
    public const W = 1080;
    public const H = 1350;
    private const S = 2;

    private const COLORS = [
        'paper' => 'F2F3F5', 'surface' => 'FFFFFF', 'brand' => 'A61E3D', 'ink' => '231B17',
        'ink2' => '4F4540', 'rule' => 'E6DCD4', 'warm' => '9C3C26', 'accent' => '0E7350',
    ];

    // Slab and content box (mockup: .main margin 318px 56px, padding 52px 60px 46px).
    private const SLAB = [56, 318, 1024, 1230];
    private const LEFT = 116;
    private const RIGHT = 964;
    private const FOOT_TOP = 1256;

    /** @var \GdImage */
    private $im;
    private array $c = [];

    public function __construct(private RestaurantFacts $facts) {}

    public function execute(Publication $publication): string
    {
        $payload = $publication->payload;
        $items = collect($payload['items'] ?? [])->where('available', true)->sortBy('position')->values();

        $this->im = imagecreatetruecolor(self::W * self::S, self::H * self::S);
        imagealphablending($this->im, true);
        foreach (self::COLORS as $name => $hex) {
            $this->c[$name] = imagecolorallocate($this->im, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)));
        }
        $this->rect(0, 0, self::W, self::H, 'paper');
        $this->hero($items->all());

        [$x1, $y1, $x2, $y2] = self::SLAB;
        $this->roundRect($x1, $y1 + 2, $x2, $y2 + 2, 32, 'rule'); // box-shadow: 0 2px 0 var(--rule)
        $this->roundRect($x1, $y1, $x2, $y2, 32, 'surface');

        // Head: «Hoje», date, logo.
        $y = 370;
        $this->logo(self::RIGHT - 170, $y, 170);
        $y = $this->line('Hoje', 'display', 150, 'brand', self::LEFT, $y, 147);
        $date = Carbon::parse($payload['date'])->locale('pt_PT')->isoFormat('dddd, D [de] MMMM');
        $y = $this->line(mb_strtoupper(mb_substr($date, 0, 1)).mb_substr($date, 1), 'regular', 34, 'ink2', self::LEFT, $y + 16, 41); // clears the «j» descender

        // Price box anchored to the bottom of the slab.
        $priceTop = 1184;
        if (($payload['price_cents'] ?? null) !== null) {
            $priceTop = 1010;
            $this->rect(self::LEFT, $priceTop, self::RIGHT, $priceTop + 2, 'rule');
            $this->label('MENU DO DIA', self::LEFT, $priceTop + 32);
            $price = BuildSocialCaption::price($payload['price_cents']);
            $this->line($price, 'semibold', 110, 'brand', self::LEFT, $priceTop + 64, 110);
            $this->line('€', 'semibold', 55, 'brand', self::LEFT + $this->width($price, 'semibold', 110) + 6, $priceTop + 64 + 47, 55);
        }

        // Dishes, shrinking the type until they fit above the price box.
        $y += 30;
        $this->rect(self::LEFT, $y, self::RIGHT, $y + 3, 'brand');
        $this->dishes($items->all(), $y + 3 + 34, $priceTop - 30);

        $this->foot();

        $out = imagecreatetruecolor(self::W, self::H);
        imagecopyresampled($out, $this->im, 0, 0, 0, 0, self::W, self::H, self::W * self::S, self::H * self::S);
        ob_start();
        imagejpeg($out, null, 88);
        return (string) ob_get_clean();
    }

    private function hero(array $items): void
    {
        foreach ($items as $item) {
            $asset = isset($item['media_asset_id']) ? MediaAsset::find($item['media_asset_id']) : null;
            $path = $asset?->preferredPath('web');
            if (!$path || !Storage::disk($asset->disk)->exists($path)) continue;
            $src = @imagecreatefromstring(Storage::disk($asset->disk)->get($path));
            if (!$src) continue;
            [$sw, $sh] = [imagesx($src), imagesy($src)];
            $ratio = self::W / 470;
            if ($sw / $sh > $ratio) { $cw = (int) round($sh * $ratio); $ch = $sh; }
            else { $cw = $sw; $ch = (int) round($sw / $ratio); }
            $cx = (int) max(0, min($sw - $cw, $asset->focal_x * $sw - $cw / 2));
            $cy = (int) max(0, min($sh - $ch, $asset->focal_y * $sh - $ch / 2));
            imagecopyresampled($this->im, $src, 0, 0, $cx, $cy, self::W * self::S, 470 * self::S, $cw, $ch);
            return;
        }
        $this->rect(0, 0, self::W, 470, 'brand');
    }

    private function dishes(array $items, int $top, int $bottom): void
    {
        $max = self::RIGHT - self::LEFT - 60; // keep room for the dotted leader
        $layout = [];
        $size = 54;
        foreach ([54, 50, 46, 42, 38] as $size) {
            $layout = [];
            $y = $top;
            foreach ($items as $item) {
                $soup = ($item['category'] ?? '') === 'sopa';
                $font = $soup ? 'regular' : 'semibold';
                $lines = array_slice($this->wrap($item['name'], $font, $size, $max), 0, 2);
                $height = ($soup ? 32 : 0) + count($lines) * (int) round($size * 1.12);
                $layout[] = [$soup, $font, $lines, $y];
                $y += $height + 26;
            }
            if ($y - 26 <= $bottom || $size === 38) break;
        }

        foreach ($layout as [$soup, $font, $lines, $y]) {
            if ($y > $bottom) break; // extreme case: never draw over the price
            if ($soup) { $this->label('SOPA', self::LEFT, $y); $y += 32; }
            $lh = (int) round($size * 1.12);
            foreach ($lines as $n => $text) {
                $this->line($text, $font, $size, 'ink', self::LEFT, $y, $lh);
                if ($n === count($lines) - 1) {
                    $x = self::LEFT + $this->width($text, $font, $size) + 20;
                    $dotY = $y + (int) round($lh * 0.68);
                    for ($dx = $x; $dx <= self::RIGHT - 4; $dx += 10) $this->dot($dx, $dotY, 'rule');
                }
                $y += $lh;
            }
        }
    }

    private function foot(): void
    {
        $this->rect(0, self::FOOT_TOP, self::W, self::FOOT_TOP + 2, 'rule');
        $top = self::FOOT_TOP + 2 + 29;
        $leftEnd = 72;
        if ($phone = $this->facts->get('phone')) {
            $text = 'Take away · '.$phone;
            $this->line($text, 'semibold', 28, 'accent', 72, $top, 34);
            $leftEnd += $this->width($text, 'semibold', 28);
        }
        if ($hours = $this->facts->get('opening_hours')) {
            $hours = $this->fit(preg_replace('/\s+/', ' ', $hours), 'semibold', 28, self::W - 72 - $leftEnd - 32);
            $this->line($hours, 'semibold', 28, 'ink2', self::W - 72 - $this->width($hours, 'semibold', 28), $top, 34);
        }
    }

    // ── drawing primitives (1× units) ─────────────────────────────────────────

    private function font(string $face): string
    {
        return public_path('assets/Fonts/'.match ($face) {
            'display' => 'LemonSmash-Regular.otf',
            'semibold' => 'MonaSans-SemiBold.ttf',
            default => 'MonaSans-Regular.ttf',
        });
    }

    /** Draws one line inside a CSS-like line box starting at $top; returns the box bottom. */
    private function line(string $text, string $face, int $px, string $color, int $x, int $top, int $lineHeight): int
    {
        $pt = $px * 0.75 * self::S; // GD sizes are points at 96 dpi
        $box = imagettfbbox($pt, 0, $this->font($face), 'Hg');
        $asc = -$box[7];
        $desc = $box[1];
        $baseline = $top * self::S + ($lineHeight * self::S - ($asc + $desc)) / 2 + $asc;
        imagettftext($this->im, $pt, 0, $x * self::S, (int) round($baseline), $this->c[$color], $this->font($face), $text);
        return $top + $lineHeight;
    }

    /** Small uppercase label with 0.16em tracking (GD has no letter-spacing). */
    private function label(string $text, int $x, int $top): void
    {
        foreach (mb_str_split($text) as $char) {
            $this->line($char, 'semibold', 22, 'warm', $x, $top, 22);
            $x += $this->width($char, 'semibold', 22) + 4;
        }
    }

    private function width(string $text, string $face, int $px): int
    {
        $box = imagettfbbox($px * 0.75 * self::S, 0, $this->font($face), $text);
        return (int) ceil(($box[2] - $box[0]) / self::S);
    }

    private function wrap(string $text, string $face, int $px, int $max): array
    {
        $lines = [];
        $current = '';
        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $try = $current === '' ? $word : $current.' '.$word;
            if ($current !== '' && $this->width($try, $face, $px) > $max) { $lines[] = $current; $current = $word; }
            else $current = $try;
        }
        if ($current !== '') $lines[] = $current;
        if (count($lines) > 2) $lines[1] = $this->fit($lines[1].' '.implode(' ', array_slice($lines, 2)), $face, $px, $max);
        return $lines;
    }

    private function fit(string $text, string $face, int $px, int $max): string
    {
        if ($this->width($text, $face, $px) <= $max) return $text;
        while (mb_strlen($text) > 1 && $this->width($text.'…', $face, $px) > $max) $text = mb_substr($text, 0, -1);
        return rtrim($text).'…';
    }

    private function rect(int $x1, int $y1, int $x2, int $y2, string $color): void
    {
        imagefilledrectangle($this->im, $x1 * self::S, $y1 * self::S, $x2 * self::S - 1, $y2 * self::S - 1, $this->c[$color]);
    }

    private function roundRect(int $x1, int $y1, int $x2, int $y2, int $r, string $color): void
    {
        $this->rect($x1 + $r, $y1, $x2 - $r, $y2, $color);
        $this->rect($x1, $y1 + $r, $x2, $y2 - $r, $color);
        $d = 2 * $r * self::S;
        foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
            imagefilledellipse($this->im, $cx * self::S, $cy * self::S, $d, $d, $this->c[$color]);
        }
    }

    private function dot(int $x, int $y, string $color): void
    {
        imagefilledellipse($this->im, $x * self::S, $y * self::S, 4 * self::S, 4 * self::S, $this->c[$color]);
    }

    private function logo(int $x, int $y, int $width): void
    {
        $logo = @imagecreatefrompng(public_path('assets/logo-ink.png'));
        if (!$logo) return;
        $height = (int) round($width * imagesy($logo) / imagesx($logo));
        imagecopyresampled($this->im, $logo, $x * self::S, $y * self::S, 0, 0, $width * self::S, $height * self::S, imagesx($logo), imagesy($logo));
    }
}
