<?php

namespace App\Console\Commands;

use App\Models\Destination;
use App\Models\Media;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\Testimonial;
use App\Models\TourType;
use App\Models\TravelStyle;
use App\Services\ImageService;
use App\Support\Html;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Copies stagit.ie (the owner's WordPress site) onto this platform.
 *
 * stagit.ie  ->  platform
 *   Top 5 Ireland / UK / World Wide location indexes  ->  Tour types (Stag Party Ireland / UK / Worldwide)
 *   each location page (/articles/stag-party-galway/)  ->  Destination (+ its packages)
 *   each package card on a location page               ->  Package (price grid in packages.pricing)
 *   activity detail pages                              ->  Travel styles (shown as "Activities")
 *   About, How to book, Terms ...                      ->  Pages (template "content")
 *   /blog and the guide posts                          ->  Posts (travel guides)
 *   /testimonials                                      ->  Testimonials
 *
 * Pages are cached in storage/app/source-cache/html (delete a file to fetch it again). Photos are downloaded
 * once, stored as WebP in the media library (Media.original_name keeps the source URL) and re-used.
 * Idempotent: existing rows are left alone unless --refresh is given. `--only=sources` writes the list of source
 * URLs used to docs/reference/CONTENT_SOURCES.md.
 */
class SourceImport extends Command
{
    protected $signature = 'source:import
        {--only= : Comma list: taxonomy,packages,activities,pages,directory,posts,testimonials,links,sources}
        {--refresh : Overwrite rows that already exist}
        {--no-images : Do not download photos}
        {--limit=0 : Stop a part after this many items (testing)}
        {--reverse : Work through the posts from the end of the list (run next to a normal run to halve the time)}';

    protected $description = 'Import the pages, packages, posts and reviews copied from stagit.ie';

    public const BASE = 'https://stagit.ie';

    /** Location indexes => tour type. */
    public const TYPES = [
        'ireland' => ['name' => 'Stag Party Ireland', 'index' => '/stag-party-locations-ireland', 'sort' => 1],
        'uk' => ['name' => 'Stag Party Locations UK', 'index' => '/stag-party-locations-uk/', 'sort' => 2],
        'world-wide' => ['name' => 'Stag Party Locations World Wide', 'index' => '/stag-party-locations-world-wide', 'sort' => 3],
    ];

    /** Plain content pages: source path => our page slug. */
    public const PAGES = [
        '/about-us/' => 'about',
        '/post/how-to-book/' => 'how-to-book',
        '/post/10-reasons-to-choose-us/' => 'why-book-with-us',
        '/advertise/' => 'advertise',
        '/blog/ultimate-guide-awesome-stag-party-ideas/' => 'stag-party-ideas-guide',
        '/stag-planning/stag-party-ideas/' => 'stag-party-ideas',
        '/privacy-policy/' => 'privacy',
        '/legal/terms-and-conditions/' => 'terms',
        '/legal/disclaimer/' => 'disclaimer',
        '/customer-care/' => 'customer-care',
        '/bumper-football/' => 'bumper-football',
        '/bumper-football-2/' => 'bumper-football-2',
        '/dodgeball/' => 'dodgeball',
        '/team-building/' => 'team-building',
        '/stagfriendly/' => 'stagfriendly',
        '/bus-buddies/' => 'bus-buddies',
        '/group-accommodation/' => 'group-accommodation',
        '/best-man-speech-writer/' => 'best-man-speech-writer',
        '/wedding-speech-writer/' => 'wedding-speech-writer',
        '/competition-time/' => 'competition-time',
        '/post/price-promise/' => 'price-promise',
        '/post/book-with-confidence/' => 'book-with-confidence',
        '/post/planning-your-stag-party/' => 'planning-your-stag-party',
        '/post/faq/' => 'faq',
        '/post/diy-stag-parties/' => 'diy-stag-parties',
        '/post/stag-party-special-offers/' => 'stag-party-special-offers',
        '/post/top-10-stag-parties/' => 'top-10-stag-parties',
        '/post/online-group-system/' => 'online-group-system',
        '/post/great-stag-party-ideas/' => 'great-stag-party-ideas',
        '/stag-directory/' => 'stag-directory',
        '/directories/' => 'directories',
        '/a-day-in-the-life-of-north-west-adverture/' => 'a-day-in-the-life-of-north-west-adventure',
        '/announcement/' => 'announcement',
    ];

    /** Source paths that are tests, customer records, utility screens or spun filler: never imported as posts. */
    public const SKIP_POST = '~/(onlinebooking|testhomepage)/|/(testing|test\d*|testform|formtest-?\d*|ffff|iframe|product|thank-you|booking-form|enquire-now|enquiryformtest|testcontactform|package-list-demo|hpvenue001|stag-builder[-\d]*|4197|testing-post|testing-new-slide|test-enquire|test1|testform-test|advertiseing-payment|announcement|customer-care|faq|testimonials)/?$|/post/(the|your)-.*(hen|pre-wedding)|/uncategorized/(your|the)-|/post/(the|your)-(actual-)?(hen|pre-wedding)~i';

    private array $media = [];

    private array $urlMap = [];

    /** Photo URLs that are dead on stagit.ie itself (listed in storage/app/source-cache/broken-images.json for the audit). */
    private array $broken = [];

    public function __construct(private ImageService $images)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $only = array_filter(explode(',', (string) $this->option('only')));
        $run = fn (string $part) => ! $only || in_array($part, $only, true);
        $this->urlMap = is_file($this->cache('urlmap.json')) ? (json_decode(File::get($this->cache('urlmap.json')), true) ?: []) : [];

        $lock = \Illuminate\Support\Facades\Cache::lock('source-import:'.implode(',', $only ?: ['all']), 6 * 3600);
        if (! $lock->get()) {
            $this->warn('An import of these parts is already running.');

            return self::SUCCESS;
        }

        try {
            $run('taxonomy') && $this->taxonomy();
            $run('packages') && $this->packages();
            $run('activities') && $this->activities();
            $run('pages') && $this->pages();
            $run('directory') && $this->directory();
            $run('testimonials') && $this->testimonials();
            $run('posts') && $this->posts();
            $run('links') && $this->links();
            $run('sources') && $this->sources();
        } finally {
            $f = $this->cache('broken-images.json');
            $old = is_file($f) ? (json_decode(File::get($f), true) ?: []) : [];
            File::put($f, json_encode(array_keys(array_merge(array_fill_keys($old, true), $this->broken)), JSON_UNESCAPED_SLASHES));
            File::put($this->cache('urlmap.json'), json_encode($this->urlMap, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
            $lock->release();
        }

        return self::SUCCESS;
    }

    // ---------------------------------------------------------------- fetching and parsing

    private function cache(string $rel): string
    {
        $path = storage_path('app/source-cache/'.$rel);
        is_dir(dirname($path)) || @mkdir(dirname($path), 0755, true);

        return $path;
    }

    private function abs(string $url): string
    {
        $url = trim(html_entity_decode($url));
        if (str_starts_with($url, '//')) {
            return 'https:'.$url;
        }
        if (str_starts_with($url, '/')) {
            return self::BASE.$url;
        }

        return preg_replace('~^https?://(www\.)?stagit\.ie~i', self::BASE, $url);
    }

    /** Source path ("/articles/x/") of a stagit.ie URL, or null for other hosts. */
    private function path(string $url): ?string
    {
        $p = parse_url($this->abs($url));
        if (($p['host'] ?? '') !== 'stagit.ie') {
            return null;
        }
        $path = '/'.trim($p['path'] ?? '', '/');

        return $path === '/' ? '/' : $path.'/';
    }

    /** Fetch (cached) and return the page as UTF-8 HTML, or null on a 404. */
    private function fetch(string $url): ?string
    {
        $url = $this->abs($url);
        $file = $this->cache('html/'.md5($url).'.html');
        if (is_file($file) && filesize($file) > 0) {
            return File::get($file);
        }
        for ($try = 0; $try < 3; $try++) {
            try {
                $res = Http::timeout(60)->withHeaders(['User-Agent' => 'Mozilla/5.0 (Stagit content import)'])->get($url);
            } catch (\Throwable $e) {
                usleep(500000);

                continue;
            }
            if ($res->status() === 404 || $res->status() === 410) {
                return null;
            }
            if ($res->successful()) {
                $body = $res->body();
                if (! mb_check_encoding($body, 'UTF-8')) {
                    $body = mb_convert_encoding($body, 'UTF-8', 'Windows-1252');
                }
                File::put($file, $body);

                return $body;
            }
            usleep(800000);
        }
        $this->warn("  could not fetch $url");

        return null;
    }

    private function dom(string $html): DOMXPath
    {
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();

        return new DOMXPath($doc);
    }

    private function text(?DOMNode $n): string
    {
        return $n ? trim(preg_replace('/\s+/u', ' ', html_entity_decode($n->textContent))) : '';
    }

    private function one(DOMXPath $x, string $q, ?DOMNode $ctx = null): ?DOMElement
    {
        $r = $ctx ? $x->query($q, $ctx) : $x->query($q);

        return $r && $r->length ? $r->item(0) : null;
    }

    private function meta(DOMXPath $x, string $name): string
    {
        $n = $this->one($x, "//meta[@name='$name' or @property='$name']");

        return $n ? trim(html_entity_decode($n->getAttribute('content'))) : '';
    }

    /** @return array{title:string,h1:string,description:string,date:?string,image:?string,x:DOMXPath}|null */
    private function page(string $url): ?array
    {
        $html = $this->fetch($url);
        if ($html === null) {
            return null;
        }
        $x = $this->dom($html);
        $title = $this->text($this->one($x, '//title'));
        $title = trim(preg_replace('/\s*[|\x{2013}-]\s*(Stagit|Stag Party Ireland)[^|]*$/iu', '', $title));

        return [
            'title' => $title,
            'h1' => $this->text($this->one($x, "//div[@id='content']//h1")),
            'description' => $this->meta($x, 'description'),
            'date' => $this->meta($x, 'article:published_time') ?: null,
            'image' => $this->meta($x, 'og:image') ?: null,
            'x' => $x,
        ];
    }

    /** Inner HTML of the main content (without H1, forms, scripts, the package grid and the sidebar), photos localised. */
    private function body(DOMXPath $x, ?DOMElement $root = null, bool $keepH1 = false): string
    {
        $root ??= $this->one($x, "//div[@id='content']");
        if (! $root) {
            return '';
        }
        $doc = new DOMDocument();
        $doc->appendChild($doc->importNode($root, true));
        $q = new DOMXPath($doc);
        $drop = ['.//script', './/style', './/form', './/iframe', './/noscript', ".//*[contains(@class,'gform_wrapper')]", ".//*[contains(@class,'packages-listing')]",
            ".//*[contains(@class,'sharedaddy')]", './/aside', ".//*[contains(@class,'xhilarate-sidebar')]", ".//*[contains(@class,'navigation')]",
            ".//*[contains(@class,'comments')]"];
        foreach ($drop as $sel) {
            foreach (iterator_to_array($q->query($sel)) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        // the page's own title is the first H1; later H1s (some posts put a photo or a second heading in one) are content
        if (! $keepH1 && ($title = $q->query('.//h1')->item(0))) {
            $title->parentNode?->removeChild($title);
        }
        foreach (iterator_to_array($q->query('.//img')) as $img) {
            /** @var DOMElement $img */
            $src = $img->getAttribute('src') ?: $img->getAttribute('data-src');
            $local = $src && ! str_starts_with($src, 'data:') ? $this->photo($src, $img->getAttribute('alt')) : null;
            if (! $local) {
                $img->parentNode?->removeChild($img);

                continue;
            }
            [$path, $w, $h, $alt] = $local;
            foreach (['srcset', 'sizes', 'class', 'style', 'data-src', 'fetchpriority', 'decoding', 'title'] as $a) {
                $img->removeAttribute($a);
            }
            $img->setAttribute('src', $path);
            $img->setAttribute('alt', $alt);
            $img->setAttribute('width', (string) $w);
            $img->setAttribute('height', (string) $h);
            $img->setAttribute('loading', 'lazy');
        }
        $out = '';
        foreach ($doc->documentElement->childNodes as $c) {
            $out .= $doc->saveHTML($c);
        }

        // stagit.ie prints a raw plugin code in some directory entries: drop it
        $out = preg_replace('~\[website-button[^\]]*\]~u', '', $out);

        return (string) Html::clean($out);
    }

    // ---------------------------------------------------------------- photos

    private function media(string $url, string $alt = ''): ?Media
    {
        $url = $this->abs($url);
        if (array_key_exists($url, $this->media)) {
            return $this->media[$url];
        }
        if ($m = Media::where('original_name', $url)->first()) {
            return $this->media[$url] = $m;
        }
        if ($this->option('no-images') || ! preg_match('~^https?://~', $url)) {
            return $this->media[$url] = null;
        }
        $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return $this->media[$url] = null;
        }
        $local = $this->cache('img/'.md5($url).'.'.$ext);
        if (! is_file($local) || ! filesize($local)) {
            // some resized copies ("-999x666.jpg") are 404 on stagit.ie itself: try the full-size original, then give up
            $candidates = array_values(array_unique([$url, preg_replace('~-\d+x\d+(\.[a-z]+)$~i', '$1', $url), preg_replace('~-scaled(\.[a-z]+)$~i', '$1', $url)]));
            $ok = false;
            foreach ($candidates as $cand) {
                try {
                    $res = Http::timeout(90)->withHeaders(['User-Agent' => 'Mozilla/5.0 (Stagit content import)'])->sink($local)->get($cand);
                    clearstatcache(true, $local);
                    if ($res->successful() && filesize($local)) {
                        $ok = true;

                        break;
                    }
                } catch (\Throwable $e) {
                }
                @unlink($local);
            }
            if (! $ok) {
                $this->warn("  photo missing on stagit.ie itself: $url");
                $this->broken[$url] = true;

                return $this->media[$url] = null;
            }
        }
        try {
            $alt = $alt ?: Str::headline(preg_replace('/-\d+x\d+$/', '', pathinfo($url, PATHINFO_FILENAME)));

            return $this->media[$url] = $this->images->store($local, Str::limit($alt, 250, ''), $url);
        } catch (\Throwable $e) {
            $this->warn("  photo not readable: $url");

            return $this->media[$url] = null;
        }
    }

    /** Media path (as stored in image columns) for a source photo URL. */
    private function image(?string $url, string $alt = ''): ?string
    {
        return $url ? $this->media($url, $alt)?->path : null;
    }

    /** @return array{0:string,1:int,2:int,3:string}|null  [public src, width, height, alt] for rich text */
    private function photo(string $url, string $alt = ''): ?array
    {
        $m = $this->media($url, html_entity_decode($alt));
        if (! $m) {
            return null;
        }
        $w = collect($m->widths)->filter(fn ($x) => $x <= 1280)->max() ?? min($m->widths);

        return ['/storage/'.$m->path.'-'.$w.'.webp', (int) $w, (int) round($m->height * $w / max(1, $m->width)), (string) $m->alt];
    }

    private function destMeta(): array
    {
        $f = $this->cache('dest-meta.json');

        return is_file($f) ? (json_decode(File::get($f), true) ?: []) : [];
    }

    private function remember(string $sourcePath, string $local): void
    {
        $this->urlMap[rtrim($sourcePath, '/').'/'] = $local;
    }

    // ---------------------------------------------------------------- taxonomy: tour types, destinations

    /** "Carrick On Shannon Stag Party" -> "Carrick on Shannon". */
    private function placeName(string $title): string
    {
        $t = preg_replace('/\b(stag party|stag do|stag weekend|stag|party|in)\b/i', ' ', $title);
        $t = Str::title(Str::lower(trim(preg_replace('/\s+/', ' ', $t))));

        return Str::ucfirst(preg_replace_callback('/\b(On|Of|The|And|In|Upon)\b/', fn ($m) => strtolower($m[1]), $t));
    }

    private function taxonomy(): void
    {
        $this->info('Tour types and destinations');
        $limit = (int) $this->option('limit');
        foreach (self::TYPES as $slug => $t) {
            $page = $this->page(self::BASE.$t['index']);
            if (! $page) {
                continue;
            }
            $x = $page['x'];
            $descNode = $this->one($x, "//div[contains(@class,'description')]") ?? $this->one($x, "//div[@id='content']/div[contains(@class,'inner-content')]");
            $intro = $descNode ? $this->body($x, $descNode, true) : '';
            $type = TourType::firstOrNew(['slug' => $slug]);
            if (! $type->exists || $this->option('refresh')) {
                $type->fill([
                    'name' => $page['h1'] ?: $t['name'], 'icon' => 'map', 'sort' => $t['sort'], 'is_active' => true,
                    'summary' => Str::limit(trim(strip_tags($intro)), 300) ?: $t['name'],
                    'description' => $intro ?: null, 'seo_title' => $page['title'] ?: $t['name'],
                    'meta_description' => $page['description'] ?: null,
                ])->save();
            }
            $this->remember($t['index'], '/tours/'.$slug);

            $i = 0;
            foreach ($x->query("//ul[contains(@class,'packages')]/li[a]") as $li) {
                $a = $this->one($x, './/a', $li);
                $img = $this->one($x, './/img', $li);
                $href = $a?->getAttribute('href');
                $path = $href ? $this->path($href) : null;
                $name = $this->placeName($this->text($a));
                $dslug = Str::slug($name);
                if (! $dslug || ! $path) {
                    continue;
                }
                $d = Destination::firstOrNew(['slug' => $dslug]);
                if (! $d->exists || $this->option('refresh')) {
                    $d->fill([
                        'name' => $name, 'label' => Str::limit($this->text($a), 120, ''), 'sort' => ++$i + $t['sort'] * 100, 'is_active' => true,
                        'tagline' => 'Stag party in '.$name,
                        'image' => $this->image($img?->getAttribute('src'), $this->text($a)),
                    ])->save();
                }
                // remembered for the packages step (cached so it can run as a separate command)
                $meta = $this->destMeta();
                $meta[$dslug] = ['type' => $slug, 'url' => $this->abs($href)];
                File::put($this->cache('dest-meta.json'), json_encode($meta));
                $this->remember($path, '/destinations/'.$dslug);
                $this->line("  $slug: $name");
                if ($limit && $i >= $limit) {
                    break;
                }
            }
        }
    }

    // ---------------------------------------------------------------- packages (one location page per destination)

    private function packages(): void
    {
        $this->info('Destination content and packages');
        $created = 0;
        $limit = (int) $this->option('limit');
        $n = 0;
        $metaAll = $this->destMeta();
        foreach (Destination::orderBy('sort')->get() as $d) {
            $meta = $metaAll[$d->slug] ?? null;
            if (! $meta) {
                continue;
            }
            if ($limit && ++$n > $limit) {
                break;
            }
            $page = $this->page($meta['url']);
            if (! $page) {
                continue;
            }
            $x = $page['x'];
            $type = TourType::where('slug', $meta['type'])->first();
            $descNode = $this->one($x, "//div[contains(@class,'description')]");
            $body = $descNode ? $this->body($x, $descNode, true) : $this->body($x);
            if (! $d->description || $this->option('refresh')) {
                $d->update([
                    'description' => $body ?: null,
                    'summary' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($body))), 300) ?: null,
                    'seo_title' => $page['title'] ?: null, 'meta_description' => $page['description'] ?: null,
                    'tagline' => $page['h1'] ?: $d->tagline,
                ]);
            }
            foreach ($x->query("//li[contains(@class,'package_details')]") as $li) {
                $created += $this->package($x, $li, $d, $type, $meta['url']) ? 1 : 0;
            }
            $this->line("  {$d->name}: ".$d->packages()->count().' packages');
        }
        $this->line("  $created new packages");
    }

    private function package(DOMXPath $x, DOMElement $li, Destination $d, ?TourType $type, string $sourceUrl): bool
    {
        $title = $this->text($this->one($x, ".//div[contains(@class,'pname')]//a", $li)) ?: $this->text($this->one($x, ".//div[contains(@class,'pname')]", $li));
        if ($title === '') {
            return false;
        }
        $base = Str::limit(Str::slug($title), 140, '');
        $pricing = [];
        foreach ($x->query(".//div[contains(@class,'pprices')]/label", $li) as $label) {
            if (preg_match('/(\d+)\s*Nights?\s*From\s*(.*?)\s*(?:\x{20AC}|€)\s*([\d,]+)/u', $this->text($label), $m)) {
                $pricing[] = ['nights' => (int) $m[1], 'board' => trim($m[2]), 'price' => (int) str_replace(',', '', $m[3])];
            }
        }
        $inclusions = [];
        foreach ($x->query(".//div[contains(@class,'psummary')]/ul/li", $li) as $item) {
            $inclusions[] = $this->text($item);
        }
        $img = $this->one($x, ".//div[contains(@class,'pimage')]//img[not(contains(@class,'best-seller')) and not(ancestor::*[contains(@class,'best-seller')]) and not(contains(@src,'seal-icon')) and not(contains(@src,'best'))]", $li);
        $best = (bool) preg_match('~best[-_ ]?seller~i', $li->ownerDocument->saveHTML($li));
        $link = null;
        foreach ($x->query('.//a', $li) as $a) {
            if (preg_match('/activity\s*info/i', $this->text($a)) && ! in_array($a->getAttribute('href'), ['', '#'], true)) {
                $link = strtok($this->abs($a->getAttribute('href')), '?#');
            }
        }
        $prices = array_column($pricing, 'price');
        // One row per card. The same title can appear on several location pages, and even twice on one page with
        // different prices or lists: take the first slug whose row is this location's identical card, or free.
        $existing = null;
        $slug = $base;
        for ($i = 1; $i < 12; $i++) {
            $slug = $i === 1 ? $base : ($i === 2 && Package::withTrashed()->where('slug', $base)->where('destination_id', '!=', $d->id)->exists()
                ? $base.'-'.Str::limit($d->slug, 9, '') : $base.'-'.$i);
            $row = Package::withTrashed()->where('slug', $slug)->first();
            if (! $row) {
                break;
            }
            if ($row->destination_id === $d->id && ($row->pricing ?? []) === $pricing && array_values($row->inclusions ?? []) === $inclusions) {
                $existing = $row;

                break;
            }
            if ($row->destination_id !== $d->id && $i === 1) {
                continue;
            }
            $row = null;
        }
        if ($existing && ! $this->option('refresh')) {
            return false;
        }
        $pkg = $existing ?: new Package();
        $pkg->fill([
            'tour_type_id' => $type?->id, 'destination_id' => $d->id, 'region' => $type?->slug, 'title' => $title, 'slug' => $slug,
            'nights' => $pricing ? min(array_column($pricing, 'nights')) : 1,
            'price_from' => $prices ? min($prices) : null, 'currency' => 'EUR', 'pricing' => $pricing ?: null,
            'summary' => 'Stag party package in '.$d->name.': '.implode(', ', array_slice($inclusions, 0, 3)).'.',
            'inclusions' => $inclusions ?: null, 'is_published' => true, 'is_featured' => false, 'is_sample' => false, 'best_seller' => $best,
            'sort' => 0, 'source_url' => $this->abs($sourceUrl), 'activity_url' => $link,
        ])->save();
        if ($img && ($src = $img->getAttribute('src') ?: $img->getAttribute('data-src'))) {
            $pkg->update(['og_image' => $this->image($src, $title)]);
        }

        return true;
    }

    // ---------------------------------------------------------------- activities (travel styles)

    private function activities(): void
    {
        $this->info('Activities (travel styles)');
        $urls = Package::whereNotNull('activity_url')->distinct()->pluck('activity_url')->all();
        foreach (array_merge($this->sitemap('sitemap-posts.xml'), $this->sitemap('sitemap-posts.xml?page=2')) as $p) {
            if (str_starts_with($p, '/stag-party-activity-details/')) {
                $urls[] = self::BASE.$p;
            }
        }
        foreach ($this->sitemap('sitemap-pages.xml') as $p) {
            if (preg_match('~-details/$~', $p)) {
                $urls[] = self::BASE.$p;
            }
        }
        $limit = (int) $this->option('limit');
        $n = 0;
        foreach (array_values(array_unique($urls)) as $url) {
            $path = $this->path($url);
            if (! $path) {
                continue;
            }
            $slug = Str::slug(basename(rtrim($path, '/')));
            $slug = preg_replace('~-(activity-)?details$~', '', $slug);
            $slug = trim(preg_replace('/-activity$/', '', $slug), '-');
            if ($slug === '') {
                continue;
            }
            $other = array_search('/travel-styles/'.$slug, $this->urlMap, true);
            if ($other !== false && $other !== $path) { // two sections can share a last segment
                $slug = Str::slug(str_replace('/', '-', trim($path, '/')));
            }
            $style = TravelStyle::firstOrNew(['slug' => $slug]);
            if ($style->exists && ! $this->option('refresh')) {
                $this->remember($path, '/travel-styles/'.$slug);

                continue;
            }
            if ($limit && ++$n > $limit) {
                continue;
            }
            $page = $this->page($url);
            if (! $page) {
                continue;
            }
            $this->remember($path, '/travel-styles/'.$slug);
            $x = $page['x'];
            $body = $this->body($x);
            $name = $page['h1'] ?: Str::headline($slug);
            $first = $this->one($x, "//div[@id='content']//img");
            $points = [];
            foreach ($x->query("//div[@id='content']//ul/li") as $li) {
                $points[] = $this->text($li);
                if (count($points) >= 8) {
                    break;
                }
            }
            $style->fill([
                'name' => $name, 'tagline' => Str::limit($page['description'] ?: $name.' for your stag party', 200, ''),
                'summary' => Str::limit(trim(strip_tags($body)), 300, '') ?: $name, 'description' => $body ?: null,
                'highlights' => implode("\n", $points) ?: null, 'is_active' => true, 'sort' => 100 + $n,
                'image' => $first ? $this->image($first->getAttribute('src') ?: $first->getAttribute('data-src'), $name) : null,
                'seo_title' => $page['title'] ?: $name, 'meta_description' => $page['description'] ?: null,
            ])->save();
            $this->line("  $name");
        }
        // link packages to their activity page
        foreach (Package::whereNotNull('activity_url')->get() as $pkg) {
            $path = $this->path($pkg->activity_url);
            $local = $path ? ($this->urlMap[$path] ?? null) : null;
            if ($local && ($style = TravelStyle::where('slug', basename($local))->first())) {
                $pkg->travelStyles()->syncWithoutDetaching([$style->id]);
            }
        }
    }

    /** Paths listed in one of the source sitemaps. */
    private function sitemap(string $file): array
    {
        $xml = $this->fetch(self::BASE.'/'.$file);
        if (! $xml) {
            return [];
        }
        preg_match_all('~<loc>([^<]+)</loc>~', $xml, $m);

        return array_values(array_filter(array_map(fn ($u) => $this->path($u), $m[1])));
    }

    // ---------------------------------------------------------------- content pages

    private function pages(): void
    {
        $this->info('Pages');
        $routes = ['about' => '/about', 'terms' => '/terms-and-conditions', 'privacy' => '/privacy-policy'];
        $pages = self::PAGES;
        foreach ($this->sitemap('sitemap-pages.xml') as $p) { // the per-location FAQ pages (/galway-location-faq/ ...)
            if (preg_match('~^/([a-z0-9-]+-location-faq)/$~', $p, $lm)) {
                $pages[$p] = $lm[1];
            }
        }
        foreach ($pages as $path => $slug) {
            $page = $this->page(self::BASE.$path);
            if (! $page) {
                continue;
            }
            $this->remember($path, $routes[$slug] ?? '/'.$slug);
            $row = Page::where('slug', $slug)->orWhere('key', $slug)->first();
            if ($row && ! $this->option('refresh')) {
                continue;
            }
            $row ??= new Page();
            $row->fill([
                'key' => $row->key ?: $slug, 'slug' => $row->slug ?: $slug, 'template' => $row->template ?: 'content',
                'title' => $page['h1'] ?: $page['title'], 'content' => $this->body($page['x']),
                'seo_title' => $page['title'] ?: null, 'meta_description' => $page['description'] ?: null,
            ])->save();
            $this->line('  '.$slug);
        }
    }

    // ---------------------------------------------------------------- directory (the "Directory" menu)

    /** The 30 /location/{place}-directory/ pages become content pages; the /directory/{item}/ pages they list become posts ("Directory"). */
    private function directory(): void
    {
        $this->info('Directory');
        $home = $this->fetch(self::BASE.'/') ?? '';
        preg_match_all('~href="https?://(?:www\.)?stagit\.ie/location/([a-z0-9-]+)/?"~i', $home, $m);
        $limit = (int) $this->option('limit');
        $n = 0;
        foreach (array_values(array_unique($m[1])) as $slug) {
            if ($limit && ++$n > $limit) {
                break;
            }
            $path = "/location/$slug/";
            $this->remember($path, '/'.$slug);
            $page = $this->page(self::BASE.$path);
            if (! $page) {
                continue;
            }
            // the items listed on the location page
            foreach ($page['x']->query("//div[@id='content']//a[contains(@href,'/directory/')]") as $a) {
                $ipath = $this->path($a->getAttribute('href'));
                if (! $ipath || ! preg_match('~^/directory/([^/]+)/$~', $ipath, $im)) {
                    continue;
                }
                $islug = Str::limit(Str::slug($im[1]), 180, '');
                $this->remember($ipath, '/blogs/'.$islug);
                if (Post::where('slug', $islug)->exists() && ! $this->option('refresh')) {
                    continue;
                }
                $item = $this->page(self::BASE.$ipath);
                $body = $item ? $this->body($item['x']) : '';
                if (! $item || strlen(strip_tags($body)) < 40) {
                    continue;
                }
                Post::updateOrCreate(['slug' => $islug], [
                    'title' => $item['h1'] ?: $item['title'], 'excerpt' => Str::limit(trim(strip_tags($body)), 300, ''), 'category' => 'Directory',
                    'body' => $body, 'image' => $this->image($item['image'], $item['h1']), 'is_published' => true, 'published_at' => $item['date'] ?: now(),
                    'seo_title' => $item['title'] ?: null, 'meta_description' => $item['description'] ?: Str::limit(trim(strip_tags($body)), 155, ''), 'noindex' => false,
                ]);
            }
            $row = Page::where('slug', $slug)->first();
            if (! $row || $this->option('refresh')) {
                ($row ?? new Page())->fill(['key' => $slug, 'slug' => $slug, 'template' => 'content', 'title' => $page['h1'] ?: $page['title'],
                    'content' => $this->body($page['x']), 'seo_title' => $page['title'] ?: null, 'meta_description' => $page['description'] ?: null])->save();
            }
            $this->line("  $slug");
        }
    }

    // ---------------------------------------------------------------- testimonials

    private function testimonials(): void
    {
        $this->info('Testimonials');
        $page = $this->page(self::BASE.'/testimonials/');
        if (! $page) {
            return;
        }
        $x = $page['x'];
        $n = 0;
        foreach ($x->query("//div[@id='testimonials_container']//div[@class='testimonial']") as $it) {
            $paras = [];
            foreach ($x->query(".//div[@class='content']//p | .//div[@class='content']//li", $it) as $p) {
                $t = $this->text($p);
                if ($t !== '') {
                    $paras[] = $t;
                }
            }
            $quote = trim(implode("\n\n", $paras), "\"“” ");
            $name = $this->text($this->one($x, ".//span[@class='name']", $it));
            $heading = $this->text($this->one($x, './/h3', $it));
            if (strlen($quote) < 10) {
                continue;
            }
            Testimonial::updateOrCreate(['quote' => $quote, 'name' => $name ?: 'Stagit customer'], ['location' => $heading ?: null, 'source' => 'stagit.ie',
                'is_placeholder' => false, 'is_active' => true, 'sort' => ++$n]);
        }
        $this->line("  $n testimonials");
    }

    // ---------------------------------------------------------------- blog posts

    private function posts(): void
    {
        $this->info('Blog posts');
        $paths = array_unique(array_merge($this->sitemap('sitemap-posts.xml'), $this->sitemap('sitemap-posts.xml?page=2')));
        $limit = (int) $this->option('limit');
        $n = 0;
        $paths = $this->option('reverse') ? array_reverse($paths) : $paths;
        foreach ($paths as $path) {
            $trim = trim($path, '/');
            if (preg_match(self::SKIP_POST, $path) || isset(self::PAGES[$path]) || str_starts_with($trim, 'stag-party-activity-details/')) {
                continue;
            }
            $slug = Str::limit(Str::slug(basename($trim)), 180, '');
            if ($slug === '') {
                continue;
            }
            $other = array_search('/blogs/'.$slug, $this->urlMap, true);
            if ($other !== false && $other !== $path) { // two sections can share a last segment
                $slug = Str::limit(Str::slug(str_replace('/', '-', $trim)), 180, '');
            }
            if (Post::where('slug', $slug)->exists() && ! $this->option('refresh')) {
                $this->remember($path, '/blogs/'.$slug);

                continue;
            }
            if ($limit && ++$n > $limit) {
                break;
            }
            $page = $this->page(self::BASE.$path);
            if (! $page) {
                continue;
            }
            $body = $this->body($page['x']);
            if (strlen(strip_tags($body)) < 80) {
                continue;
            }
            $this->remember($path, '/blogs/'.$slug);
            Post::updateOrCreate(['slug' => $slug], [
                'title' => $page['h1'] ?: $page['title'], 'excerpt' => Str::limit(trim(strip_tags($body)), 300, ''),
                'category' => Str::limit(Str::headline(explode('/', $trim)[0]), 95, ''), 'body' => $body, 'image' => $this->image($page['image'], $page['h1']),
                'is_published' => true, 'published_at' => $page['date'] ?: now(), 'seo_title' => $page['title'] ?: null,
                'meta_description' => $page['description'] ?: Str::limit(trim(strip_tags($body)), 155, ''), 'noindex' => false,
            ]);
            $this->line("  $slug");
        }
    }

    // ---------------------------------------------------------------- internal links

    /** Rewrite links that point at stagit.ie pages we copied so they stay on this site. */
    private function links(): void
    {
        $this->info('Internal links');
        $fix = function (?string $html): ?string {
            if (! $html) {
                return $html;
            }

            return preg_replace_callback('~href="(https?://(?:www\.)?stagit\.ie[^"#?]*)([#?][^"]*)?"~i', function ($m) {
                $path = $this->path($m[1]);
                $local = $path ? ($this->urlMap[$path] ?? ($path === '/' ? '/' : null)) : null;

                return $local ? 'href="'.$local.($m[2] ?? '').'"' : $m[0];
            }, $html);
        };
        foreach ([[Post::class, 'body'], [Page::class, 'content'], [Destination::class, 'description'], [TravelStyle::class, 'description'], [TourType::class, 'description']] as [$model, $col]) {
            foreach ($model::cursor() as $row) {
                $new = $fix($row->{$col});
                if ($new !== $row->{$col}) {
                    $row->updateQuietly([$col => $new]);
                }
            }
        }
    }

    // ---------------------------------------------------------------- docs

    private function sources(): void
    {
        $lines = ['# Content sources (copied from stagit.ie)', '', 'Generated by `php artisan source:import --only=sources` on '.now()->toDateString().'.',
            'The owner instructed (2026-12-22) that the text and photos of stagit.ie are to be copied. Every photo keeps its source URL in `media.original_name`.', '',
            '| Source URL | Becomes |', '|---|---|'];
        foreach ($this->urlMap as $src => $local) {
            $lines[] = '| '.self::BASE.$src.' | '.$local.' |';
        }
        File::put(base_path('docs/reference/CONTENT_SOURCES.md'), implode("\n", $lines)."\n");
        File::put(database_path('seeders/data/redirects.json'), json_encode($this->urlMap, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        $this->line('  '.count($this->urlMap).' URLs listed');
    }
}
