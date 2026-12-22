<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\ImageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/** Downloads the high-resolution Commons photos listed in database/seeders/data/home-new-images.php into the media library (stems home-new-<key>). Idempotent. */
class ImagesHomeNew extends Command
{
    protected $signature = 'images:home-new {--refresh : Download again even if already stored}';

    protected $description = 'Fetch the high-resolution photos used by the /home-new redesign';

    public function handle(ImageService $svc): int
    {
        $tmp = storage_path('app/source-cache/home-new');
        File::ensureDirectoryExists($tmp);
        foreach (require database_path('seeders/data/home-new-images.php') as $key => [$title, $alt]) {
            $existing = Media::where('path', 'like', "media/home-new-{$key}-%")->first();
            if ($existing && ! $this->option('refresh')) {
                $this->line("have $key");

                continue;
            }
            $file = "$tmp/$key.jpg";
            $url = 'https://commons.wikimedia.org/wiki/Special:FilePath/'.rawurlencode(str_replace(' ', '_', $title)).'?width=2560';
            $ok = false;
            for ($i = 0; $i < 5 && ! $ok; $i++) {
                $r = Http::timeout(120)->withHeaders(['User-Agent' => 'StagitSiteBot/1.0 (site image import)'])->sink($file)->get($url);
                clearstatcache(true, $file);
                $ok = $r->successful() && filesize($file) > 20000;
                if (! $ok) {
                    sleep(8 * ($i + 1));
                }
            }
            if (! $ok) {
                $this->error("failed $key");

                continue;
            }
            if ($existing) {
                $svc->regenerate($existing, $file);
                $existing->update(['alt' => $alt]);
            } else {
                $svc->store($file, $alt, "home-new-$key.jpg");
            }
            $this->info("stored $key");
            sleep(2);
        }

        return self::SUCCESS;
    }
}
