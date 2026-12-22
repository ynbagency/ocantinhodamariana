<?php
namespace App\Domain\Accounts;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

/** TOTP (RFC 6238) second step with single-use recovery codes. */
class TwoFactor
{
    public function __construct(private Google2FA $totp) {}

    /** Stores a new secret that only counts after confirm(). */
    public function start(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => $this->totp->generateSecretKey(32),
            'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null, 'two_factor_last_step' => null,
        ])->save();
    }

    /** @return list<string>|null recovery codes in clear, shown once; null when the code is wrong */
    public function confirm(User $user, string $code): ?array
    {
        if (!$this->verifyCode($user, $code)) return null;
        $user->refresh()->forceFill(['two_factor_confirmed_at' => now()])->save();
        return $this->regenerateRecoveryCodes($user);
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null, 'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null, 'two_factor_last_step' => null,
        ])->save();
    }

    /** @return list<string> */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = array_map(fn () => implode('-', str_split(bin2hex(random_bytes(6)), 4)), range(1, 8));
        $user->forceFill(['two_factor_recovery_codes' => array_map($this->hash(...), $codes)])->save();
        return $codes;
    }

    /** Accepts a 6-digit code once: the row lock and last step stop a captured code from being replayed. */
    public function verifyCode(User $user, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (!preg_match('/^\d{6}$/', $code)) return false;
        return DB::transaction(function () use ($user, $code) {
            $locked = User::whereKey($user->id)->lockForUpdate()->first();
            if (!$locked || blank($locked->two_factor_secret)) return false;
            $step = $this->totp->verifyKeyNewer($locked->two_factor_secret, $code, (int) $locked->two_factor_last_step, 1);
            if ($step === false) return false;
            $locked->forceFill(['two_factor_last_step' => (int) $step])->save();
            return true;
        });
    }

    public function useRecoveryCode(User $user, string $code): bool
    {
        $hash = $this->hash($code);
        return DB::transaction(function () use ($user, $hash) {
            $locked = User::whereKey($user->id)->lockForUpdate()->first();
            $codes = $locked?->two_factor_recovery_codes ?? [];
            if (!in_array($hash, $codes, true)) return false;
            $locked->forceFill(['two_factor_recovery_codes' => array_values(array_diff($codes, [$hash]))])->save();
            return true;
        });
    }

    /** QR code as an image source, so no raw markup reaches the view. */
    public function qrDataUri(User $user): string
    {
        $uri = $this->uri($user);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 2), new SvgImageBackEnd())))->writeString($uri);
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function uri(User $user): string
    {
        return $this->totp->getQRCodeUrl('O Cantinho da Mariana', $user->email, $user->two_factor_secret);
    }

    private function hash(string $code): string
    {
        return hash('sha256', preg_replace('/[^0-9a-f]/', '', strtolower($code)));
    }
}
