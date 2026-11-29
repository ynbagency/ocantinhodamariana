<?php
namespace App\Console\Commands;

use App\Models\Screen;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Provisions a signage screen and prints its device configuration once.
 * Only the SHA-256 of the token is stored; a lost token is replaced with --rotate.
 */
class CreateScreen extends Command
{
    protected $signature = 'cantinho:create-screen {name : Nome do ecrã, ex. "Sala principal"} {--rotate= : device_id de um ecrã existente cujo token deve ser substituído}';
    protected $description = 'Create a signage screen (or rotate its token) and print the Raspberry Pi device.json once.';

    public function handle(): int
    {
        $token = bin2hex(random_bytes(32));

        if ($deviceId = $this->option('rotate')) {
            $screen = Screen::where('device_id', $deviceId)->first();
            if (!$screen) { $this->error('Ecrã não encontrado.'); return self::FAILURE; }
            $screen->update(['token_hash' => hash('sha256', $token), 'enabled' => true]);
            $this->warn('Token substituído. O token anterior deixou de funcionar.');
        } else {
            $screen = Screen::create([
                'device_id' => (string) Str::uuid(),
                'name' => mb_substr($this->argument('name'), 0, 255),
                'token_hash' => hash('sha256', $token),
                'enabled' => true,
            ]);
            $this->info('Ecrã criado.');
        }

        $this->line('Copie para /etc/cantinho/device.json no Raspberry Pi (o token não volta a ser mostrado):');
        $this->line(json_encode([
            'server_url' => rtrim((string) config('app.url'), '/'),
            'device_id' => $screen->device_id,
            'device_token' => $token,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
