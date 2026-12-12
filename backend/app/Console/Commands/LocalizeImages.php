<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Product;
use App\Support\Media;
use Illuminate\Console\Command;
use Throwable;

/**
 * Copies product and banner pictures that are linked from other websites (https://…) onto this site's own storage.
 *
 * The pictures stay exactly the same; only their address changes, so the site no longer depends on another website
 * being online and loads them faster (resized, compressed, cached for 30 days). Nothing is changed for a picture
 * that cannot be downloaded: it keeps its original link and is reported at the end. Safe to run again at any time.
 */
class LocalizeImages extends Command
{
    protected $signature = 'rich:localize-images {--dry-run : only list what would be copied} {--only= : products or banners}';

    protected $description = 'Copy product/banner images that are linked from other websites into local storage (same pictures, faster and independent).';

    /** @var array<string,string> url => downloaded bytes, so a picture used by several items is fetched once */
    private array $downloads = [];

    public function handle(): int
    {
        $only = (string) $this->option('only');
        if ($only !== '' && ! in_array($only, ['products', 'banners'], true)) {
            $this->error('--only must be products or banners.');

            return self::INVALID;
        }

        $jobs = [];
        if ($only !== 'banners') {
            $jobs[] = ['products', Product::query()];
        }
        if ($only !== 'products') {
            $jobs[] = ['banners', Banner::query()];
        }

        $copied = 0;
        $failed = [];
        foreach ($jobs as [$directory, $query]) {
            $query->where('image_path', 'like', 'https://%')->orderBy('id')->each(function ($row) use ($directory, &$copied, &$failed) {
                $label = $directory . ' #' . $row->id . ' (' . ($row->name ?? $row->title) . ')';
                if ($this->option('dry-run')) {
                    $this->line("would copy {$label}: {$row->image_path}");

                    return;
                }
                try {
                    $url = (string) $row->image_path;
                    $bytes = $this->downloads[$url] ??= Media::download($url);
                    // Each row gets its own file, so deleting or replacing one item's picture never removes another's.
                    $key = Media::storeBytes($bytes, $directory);
                    $row->forceFill(['image_path' => $key])->save();
                    $copied++;
                    $this->info("copied {$label}");
                } catch (Throwable $e) {
                    $failed[] = "{$label}: {$e->getMessage()}";
                    $this->warn("kept the original link for {$label}: {$e->getMessage()}");
                }
            });
        }

        $this->newLine();
        $this->info($this->option('dry-run') ? 'Dry run finished, nothing was changed.' : "Done: {$copied} image(s) are now stored locally; " . count($failed) . ' kept their original link.');

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }
}
