<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Signage blobs are content-addressed and immutable. Every manifest request touches the
 * blobs it references, so a blob untouched for N days is no longer part of any release a
 * player could still be downloading. A pruned blob is rewritten by the next manifest.
 */
class PruneSignageBlobs extends Command
{
    protected $signature = 'cantinho:prune-signage-blobs {--days=14} {--dry-run}';
    protected $description = 'Delete signage blobs not referenced by any manifest for N days.';

    public function handle(): int
    {
        $days = max(2, (int) $this->option('days'));
        $cutoff = now()->subDays($days)->getTimestamp();
        $disk = Storage::disk('local');
        $deleted = 0; $bytes = 0;
        foreach ($disk->files('signage/blobs') as $path) {
            if (!preg_match('#^signage/blobs/[a-f0-9]{64}$#', $path)) continue;
            if ($disk->lastModified($path) >= $cutoff) continue;
            $bytes += $disk->size($path); $deleted++;
            if (!$this->option('dry-run')) $disk->delete($path);
        }
        $this->info(($this->option('dry-run') ? '[simulação] ' : '')."$deleted blobs com mais de $days dias (".round($bytes / 1048576, 1).' MB).');
        return self::SUCCESS;
    }
}
