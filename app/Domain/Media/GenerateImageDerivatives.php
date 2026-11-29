<?php
namespace App\Domain\Media;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Re-encodes an uploaded image into public JPEG derivatives.
 * Re-encoding through GD drops every metadata block (EXIF/GPS/XMP), so derivatives
 * are safe to publish. GD is mandatory: copying original bytes would leak metadata.
 */
class GenerateImageDerivatives
{
    public const MAX_PIXELS = 40_000_000; // ~40 MP; larger images exhaust memory on decode.

    private const TARGETS = ['thumb' => [480, 360], 'web' => [1600, 1200], 'signage' => [1920, 1080]];

    public function execute(string $disk, string $bytes, string $basename): array
    {
        if (!function_exists('imagecreatefromstring')) {
            throw ValidationException::withMessages(['image' => 'O servidor não consegue processar imagens (extensão GD em falta).']);
        }
        $size = @getimagesizefromstring($bytes);
        if (!$size || !$size[0] || !$size[1]) throw ValidationException::withMessages(['image' => 'Não foi possível ler a imagem.']);
        [$width, $height] = $size;
        if ($width * $height > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['image' => 'A imagem tem demasiados píxeis (máximo 40 megapíxeis).']);
        }

        $src = @imagecreatefromstring($bytes);
        if (!$src) throw ValidationException::withMessages(['image' => 'Não foi possível processar a imagem.']);
        $src = $this->orient($src, $bytes);
        $width = imagesx($src); $height = imagesy($src);

        $paths = [];
        try {
            foreach (self::TARGETS as $name => [$maxW, $maxH]) {
                $path = 'media/derived/'.$basename.'-'.$name.'.jpg';
                Storage::disk($disk)->put($path, $this->resize($src, $maxW, $maxH));
                $paths[$name.'_path'] = $path;
            }
        } finally {
            imagedestroy($src);
        }

        return $paths + ['width' => $width, 'height' => $height];
    }

    /** Apply the EXIF orientation before the metadata is discarded. */
    private function orient(\GdImage $img, string $bytes): \GdImage
    {
        if (!function_exists('exif_read_data') || !str_starts_with($bytes, "ÿØ")) return $img;
        $stream = fopen('php://memory', 'w+b'); fwrite($stream, $bytes); rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
        if ($angle === 0) return $img;
        $rotated = imagerotate($img, $angle, 0);
        if (!$rotated) return $img;
        imagedestroy($img);
        return $rotated;
    }

    private function resize(\GdImage $src, int $maxW, int $maxH): string
    {
        $w = imagesx($src); $h = imagesy($src);
        $scale = min(1, $maxW / $w, $maxH / $h);
        $nw = max(1, (int) round($w * $scale)); $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start(); imagejpeg($dst, null, 86); $out = (string) ob_get_clean();
        imagedestroy($dst);
        return $out;
    }
}
