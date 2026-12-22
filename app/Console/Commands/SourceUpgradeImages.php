<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\ImageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * The first import took the resized copies stagit.ie serves ("name-e1467195704709.jpg", "name-300x200.jpg"). WordPress keeps the full-size
 * original under a cleaner name, so for every photo that came from stagit.ie this looks for a larger original and, when one is clearly bigger,
 * re-encodes the media row in place (same path, so nothing that uses it changes). Idempotent. Logs to storage/app/source-cache/upgrade.json.
 */
class SourceUpgradeImages extends Command
{
    protected $signature = 'source:upgrade-images {--below=1600 : Only photos narrower than this} {--limit=0} {--dry}';

    protected $description = 'Replace low-resolution imported photos with the larger originals from stagit.ie';

    public function handle(ImageService $svc): int
    {
        $dir = storage_path('app/source-cache/upgrade');
        File::ensureDirectoryExists($dir);
        $log = storage_path('app/source-cache/upgrade.json');
        $done = is_file($log) ? (json_decode(File::get($log), true) ?: []) : [];

        $q = Media::where('original_name', 'like', 'https://stagit.ie/%')->where('width', '<', (int) $this->option('below'))->orderBy('id');
        if ((int) $this->option('limit') > 0) {
            $q->limit((int) $this->option('limit'));
        }
        $rows = $q->get()->reject(fn ($m) => isset($done[$m->id]));
        $this->info($rows->count().' photos to check');
        $upgraded = 0;

        foreach ($rows->chunk(12) as $chunk) {
            $plan = [];
            foreach ($chunk as $m) {
                $plan[$m->id] = $this->candidates($m->original_name);
            }
            $responses = Http::pool(function ($pool) use ($plan) {
                $calls = [];
                foreach ($plan as $id => $urls) {
                    foreach ($urls as $i => $u) {
                        $calls[] = $pool->as("$id|$i")->timeout(60)->withHeaders(['User-Agent' => 'Mozilla/5.0 (Stagit content import)'])->get($u);
                    }
                }

                return $calls;
            });

            foreach ($chunk as $m) {
                $best = null;
                $bestW = $m->width;
                foreach ($plan[$m->id] as $i => $u) {
                    $r = $responses["{$m->id}|$i"] ?? null;
                    if (! $r instanceof \Illuminate\Http\Client\Response || ! $r->successful() || strlen($r->body()) < 2000) {
                        continue;
                    }
                    $tmp = $dir.'/'.$m->id.'-'.$i.'.'.pathinfo(parse_url($u, PHP_URL_PATH), PATHINFO_EXTENSION);
                    File::put($tmp, $r->body());
                    $info = @getimagesize($tmp);
                    if ($info && $info[0] > $bestW * 1.15) {
                        $best = [$tmp, $u, $info[0], $info[1]];
                        $bestW = $info[0];
                    }
                }
                if ($best && ! $this->option('dry')) {
                    try {
                        $svc->regenerate($m, $best[0]);
                        $upgraded++;
                        $this->line("  {$m->path}: {$best[2]}x{$best[3]} (was {$m->getOriginal('width')})");
                    } catch (\Throwable $e) {
                        $this->warn("  {$m->path}: ".$e->getMessage());
                    }
                }
                $done[$m->id] = $best ? $best[1] : false;
            }
            foreach (File::files($dir) as $f) {
                @unlink($f->getPathname());
            }
            File::put($log, json_encode($done));
        }
        $this->info("Upgraded $upgraded photos.");

        return self::SUCCESS;
    }

    /** Larger-original guesses for a resized WordPress file name. */
    private function candidates(string $url): array
    {
        $out = [];
        $a = preg_replace('~-e\d{9,}(\.[a-z]+)$~i', '$1', $url);
        $b = preg_replace('~-\d+x\d+(\.[a-z]+)$~i', '$1', $url);
        $c = preg_replace('~-scaled(\.[a-z]+)$~i', '$1', $url);
        $d = preg_replace('~-\d+x\d+(\.[a-z]+)$~i', '$1', $a);
        $e = preg_replace('~-e\d{9,}(\.[a-z]+)$~i', '-scaled$1', $url);
        foreach ([$a, $b, $c, $d, $e] as $u) {
            if ($u !== $url) {
                $out[] = $u;
            }
        }

        return array_values(array_unique($out));
    }
}
