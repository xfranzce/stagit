<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Services\ImageService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Imports the openly licensed photos in database/seed-images (photographer, licence and source per file in
 * credits.json, shown on /photo-credits; see docs/reference/IMAGE_CREDITS.md) and sets the home hero / share image.
 * Pages, tour types, destinations, styles and packages pick their photos by stem in CatalogSeeder.
 * `php artisan images:import-seed` (run on every deploy) imports any stem listed here that is not in the library yet.
 */
class ImageSeeder extends Seeder
{
    /** stem => alt text for photos in database/seed-images (stagit.ie photos are imported by `source:import`, not here). */
    public const ALT = [];


    public function run(): void
    {
        $dir = database_path('seed-images');
        if (! File::isDirectory($dir)) {
            return;
        }

        $svc = app(ImageService::class);
        foreach (self::ALT as $slug => $alt) {
            $file = "{$dir}/{$slug}.jpg";
            if (File::exists($file) && Media::where('original_name', "{$slug}.jpg")->doesntExist()) {
                $svc->store($file, $alt, "{$slug}.jpg");
            }
        }

    }

    /** Stored path of a seeded photo, or null when it is not imported (e.g. in tests). */
    public static function path(?string $stem): ?string
    {
        return $stem ? Media::where('original_name', "{$stem}.jpg")->value('path') : null;
    }
}
