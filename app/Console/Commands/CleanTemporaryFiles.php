<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Handwriting and voice messages are saved in storage/app/public/cards/tmp while the gift is being built.
 * When the order is placed they move to cards/ (OrderService::keepDrawing). A basket that is never ordered
 * would leave them behind for ever, so every hour (routes/console.php) anything in cards/tmp older than a day
 * is deleted. A day is far longer than any session, so nothing still in a basket is touched.
 *   php artisan salla:clean-temp           (real run)
 *   php artisan salla:clean-temp --dry     (only list)
 */
class CleanTemporaryFiles extends Command
{
    protected $signature = 'salla:clean-temp {--hours=24 : Age after which a temporary file is removed} {--dry : List without deleting}';

    protected $description = 'Delete left-over handwriting and voice files from baskets that were never ordered';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $limit = now()->subHours((int) $this->option('hours'))->getTimestamp();
        $removed = 0;

        foreach ($disk->files('cards/tmp') as $file) {
            if ($disk->lastModified($file) >= $limit) {
                continue;
            }
            $this->line($file);
            if (! $this->option('dry')) {
                $disk->delete($file);
            }
            $removed++;
        }

        if (! $this->option('dry')) {
            Cache::forget('cards-tmp-bytes');   // uploads paused for a full folder can start again
        }
        $this->info(($this->option('dry') ? 'Would delete ' : 'Deleted ') . $removed . ' temporary file(s).');

        return self::SUCCESS;
    }
}
