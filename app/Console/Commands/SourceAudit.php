<?php

namespace App\Console\Commands;

use App\Models\Destination;
use App\Models\Package;
use DOMDocument;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Checks that this site is an exact copy of stagit.ie. For every source page the import recorded
 * (storage/app/source-cache/urlmap.json) it renders our page and compares:
 *   - text: the share of the source's 4-word sequences that also appear on our page,
 *   - photos: the number of photos in the source's content vs ours,
 *   - title and meta description.
 * Package cards on every location page are compared one by one (title, every price box, every tick-list line, photo).
 * Writes docs/reference/AUDIT_REPORT.md.
 */
class SourceAudit extends Command
{
    protected $signature = 'source:audit {--threshold=97 : Text match below this % is reported} {--limit=0} {--path= : audit one source path and print every difference} {--only= : pages,packages,home,coverage}';

    protected $description = 'Compare every copied page with stagit.ie and report differences';

    private const BASE = 'https://stagit.ie';

    public function handle(): int
    {
        $only = array_filter(explode(',', (string) $this->option('only')));
        $run = fn (string $p) => ! $only || in_array($p, $only, true);
        $report = ['# Audit: this site vs stagit.ie', '', 'Generated '.now()->toDateTimeString().' by `php artisan source:audit`.', ''];

        $run('home') && $report = array_merge($report, $this->home());
        $run('pages') && $report = array_merge($report, $this->pages());
        $run('packages') && $report = array_merge($report, $this->packages());
        $run('coverage') && $report = array_merge($report, $this->coverage());

        File::put(base_path('docs/reference/AUDIT_REPORT.md'), implode("\n", $report)."\n");
        $this->info('Report written to docs/reference/AUDIT_REPORT.md');

        return self::SUCCESS;
    }

    // ------------------------------------------------------------ helpers

    private function source(string $url): ?string
    {
        $file = storage_path('app/source-cache/html/'.md5($url).'.html');
        if (is_file($file) && filesize($file)) {
            return File::get($file);
        }
        try {
            $res = Http::timeout(60)->withHeaders(['User-Agent' => 'Mozilla/5.0 (Stagit audit)'])->get($url);
        } catch (\Throwable) {
            return null;
        }
        if (! $res->successful()) {
            return null;
        }
        $body = $res->body();
        mb_check_encoding($body, 'UTF-8') || $body = mb_convert_encoding($body, 'UTF-8', 'Windows-1252');
        is_dir(dirname($file)) || @mkdir(dirname($file), 0755, true);
        File::put($file, $body);

        return $body;
    }

    private function xpath(string $html): DOMXPath
    {
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();

        return new DOMXPath($doc);
    }

    /** Words of a text, lower case, punctuation and quote styles removed. */
    private function words(string $text): array
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(['’', '‘', '“', '”', '–', '—', '…', "\u{00A0}"], ["'", "'", '"', '"', '-', '-', '...', ' '], $text);
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        $words = array_values(array_filter(explode(' ', trim($text)), fn ($w) => $w !== ''));
        // a heading the source prints twice (as page title and again in the text) is shown once here
        $out = [];
        foreach ($words as $w) {
            if (end($out) !== $w) {
                $out[] = $w;
            }
        }

        return $out;
    }

    private function grams(array $w, int $n = 4): array
    {
        $out = [];
        for ($i = 0; $i + $n <= count($w); $i++) {
            $out[implode(' ', array_slice($w, $i, $n))] = true;
        }

        return $out;
    }

    /** Text of the source's main content (no header, menus, sidebar, forms, scripts, package cards). */
    private function sourceContent(DOMXPath $x, string $query = "//div[@id='content']"): array
    {
        $node = $x->query($query)->item(0);
        if (! $node) {
            return ['', 0];
        }
        $doc = new DOMDocument();
        $doc->appendChild($doc->importNode($node, true));
        $q = new DOMXPath($doc);
        foreach (['.//script', './/style', './/noscript', './/form', './/aside', ".//*[contains(@class,'gform_wrapper')]", ".//*[contains(@class,'packages-listing')]", ".//*[contains(@class,'sharedaddy')]", ".//*[contains(@class,'xhilarate-sidebar')]", ".//*[contains(@class,'comments')]"] as $sel) {
            foreach (iterator_to_array($q->query($sel)) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        $imgs = 0;
        $norm = fn (string $u) => preg_replace(['~^//~', '~^http://~', '~^https://www\.stagit\.ie~'], ['https://', 'https://', 'https://stagit.ie'], $u);
        $broken = is_file($f = storage_path('app/source-cache/broken-images.json')) ? array_flip(json_decode(File::get($f), true) ?: []) : [];
        foreach ($q->query('.//img') as $img) {
            $src = $img->getAttribute('src') ?: $img->getAttribute('data-src');
            if ($src && ! str_starts_with($src, 'data:') && ! isset($broken[$norm($src)]) && preg_match('~\.(jpe?g|png|webp|gif)(\?|$)~i', $src)) {
                $imgs++;
            }
        }

        // stagit.ie prints a raw plugin code in some directory entries; the copy drops it
        return [preg_replace('~\[website-button[^\]]*\]~u', '', $doc->textContent), $imgs];
    }

    /** Renders one of our pages in-process. @return array{0:int,1:string} status, html */
    private function local(string $path): array
    {
        $kernel = app(Kernel::class);
        $response = $kernel->handle($request = Request::create($path, 'GET'));
        $html = (string) $response->getContent();
        $kernel->terminate($request, $response);

        return [$response->getStatusCode(), $html];
    }

    /** Text and photo count of <main> on our page, without the hero, sidebar and the closing call to action. */
    private function localContent(string $html): array
    {
        $x = $this->xpath($html);
        $main = $x->query('//main')->item(0);
        if (! $main) {
            return ['', 0, $x];
        }
        $doc = new DOMDocument();
        $doc->appendChild($doc->importNode($main, true));
        $q = new DOMXPath($doc);
        foreach (['.//script', './/style', './/noscript', ".//*[contains(@class,'stg-hero')]", './/aside', './/form', './/*[@data-audit-skip]'] as $sel) {
            foreach (iterator_to_array($q->query($sel)) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        $imgs = $q->query('.//img')->length;

        return [$doc->textContent, $imgs, $x];
    }

    private function meta(DOMXPath $x, string $name): string
    {
        $n = $x->query("//meta[@name='$name']")->item(0);

        return $n ? trim(html_entity_decode($n->getAttribute('content'))) : '';
    }

    // ------------------------------------------------------------ home page

    private function home(): array
    {
        $this->info('Home page');
        $html = $this->source(self::BASE.'/');
        $x = $this->xpath($html ?? '');
        [$srcText, $srcImgs] = $this->sourceContent($x, "//section[contains(@class,'section-border-bttm')]");
        [$status, $page] = $this->local('/');
        [$ourText, $ourImgs] = $this->localContent($page);

        // our home page shows three short quotes where the source has the same three; hero text lives in the hero
        $srcGrams = $this->grams($this->words($srcText));
        $ours = $this->grams($this->words($ourText.' '.strip_tags($page)));
        $miss = array_keys(array_diff_key($srcGrams, $ours));
        $pct = $srcGrams ? round(100 * (1 - count($miss) / count($srcGrams)), 1) : 0;

        $out = ['## Home page', '', "- HTTP status: $status", "- Text match: **$pct %** of the source's word sequences are on our home page", "- Photos in the source content: $srcImgs (ours: $ourImgs, plus the design images)", ''];
        if ($miss) {
            $out[] = 'Source text not found on our home page (first 15):';
            foreach (array_slice($miss, 0, 15) as $m) {
                $out[] = "- `$m`";
            }
            $out[] = '';
        }

        return $out;
    }

    // ------------------------------------------------------------ every copied page

    private function pages(): array
    {
        $this->info('Pages');
        $map = json_decode(File::get(storage_path('app/source-cache/urlmap.json')), true) ?: [];
        $threshold = (float) $this->option('threshold');
        $limit = (int) $this->option('limit');
        $rows = [];
        $n = 0;
        $totals = ['pages' => 0, 'ok' => 0, 'missing' => 0, 'low' => 0, 'photos' => 0];

        foreach ($map as $srcPath => $local) {
            if ($this->option('path') && $srcPath !== $this->option('path')) {
                continue;
            }
            if ($limit && ++$n > $limit) {
                break;
            }
            $totals['pages']++;
            $url = self::BASE.$srcPath;
            $html = $this->source($url) ?? $this->source(rtrim($url, '/'));
            if (! $html) {
                $rows[] = [$srcPath, $local, 'SOURCE GONE', '', '', ''];
                $totals['missing']++;

                continue;
            }
            $x = $this->xpath($html);
            [$srcText, $srcImgs] = $this->sourceContent($x);
            [$status, $page] = $this->local($local);
            if ($status !== 200) {
                $rows[] = [$srcPath, $local, "OUR PAGE HTTP $status", '', '', ''];
                $totals['missing']++;

                continue;
            }
            [$ourText, $ourImgs, $ox] = $this->localContent($page);
            $srcGrams = $this->grams($this->words($srcText));
            $ours = $this->grams($this->words($ourText));
            $missingGrams = array_keys(array_diff_key($srcGrams, $ours));
            $pct = $srcGrams ? round(100 * (1 - count($missingGrams) / count($srcGrams)), 1) : 100.0;
            if ($this->option('path')) {
                $this->line("text {$pct}%, photos {$srcImgs}/{$ourImgs}");
                $this->line('missing: '.implode(' | ', array_slice($missingGrams, 0, 40)));
                $this->line('SOURCE: '.mb_substr(trim(preg_replace('/\s+/', ' ', $srcText)), 0, 700));
                $this->line('OURS:   '.mb_substr(trim(preg_replace('/\s+/', ' ', $ourText)), 0, 700));
            }

            $srcTitle = trim(preg_replace('/\s*[|\x{2013}-]\s*(Stagit|Stag Party Ireland)[^|]*$/iu', '', html_entity_decode($x->query('//title')->item(0)?->textContent ?? '')));
            $ourTitle = html_entity_decode($ox->query('//title')->item(0)?->textContent ?? '');
            $titleOk = $srcTitle === '' || str_contains($this->norm($ourTitle), $this->norm($srcTitle));
            $descOk = $this->meta($x, 'description') === '' || $this->norm($this->meta($ox, 'description')) === $this->norm($this->meta($x, 'description'));

            // photos: ours can be fewer when the source photo is broken; count only real shortfalls
            $photoGap = max(0, $srcImgs - $ourImgs);
            $totals['photos'] += $photoGap;
            $flags = [];
            $pct < $threshold && $flags[] = "text $pct%";
            $photoGap > 0 && $flags[] = "$photoGap photo(s) missing";
            ! $titleOk && $flags[] = 'title differs';
            ! $descOk && $flags[] = 'meta description differs';
            if ($flags) {
                $totals['low']++;
                $rows[] = [$srcPath, $local, implode('; ', $flags), $pct, "$srcImgs/$ourImgs", $pct < $threshold ? '`'.implode('` `', array_slice($missingGrams, 0, 4)).'`' : ''];
            } else {
                $totals['ok']++;
            }
            if ($totals['pages'] % 50 === 0) {
                $this->line("  {$totals['pages']} checked");
            }
        }

        $out = ['## Pages (everything in the import URL map)', '',
            "- Pages checked: **{$totals['pages']}**", "- Identical within the threshold (text >= {$threshold}%, all photos, same title and description): **{$totals['ok']}**",
            "- With differences: **{$totals['low']}**", "- Missing on our side or gone from the source: **{$totals['missing']}**", "- Photos missing in total: **{$totals['photos']}**", ''];
        if ($rows) {
            $out[] = '| Source path | Our page | Difference | Text match % | Photos src/ours | Source text missing here (sample) |';
            $out[] = '|---|---|---|---|---|---|';
            foreach ($rows as [$s, $l, $d, $p, $i, $mx]) {
                $out[] = "| $s | $l | $d | $p | $i | $mx |";
            }
            $out[] = '';
        }
        $this->line("  {$totals['ok']} identical, {$totals['low']} with differences, {$totals['missing']} missing");

        return $out;
    }

    private function norm(string $s): string
    {
        return implode(' ', $this->words($s));
    }

    // ------------------------------------------------------------ package cards

    private function packages(): array
    {
        $this->info('Package cards');
        $meta = is_file($f = storage_path('app/source-cache/dest-meta.json')) ? (json_decode(File::get($f), true) ?: []) : [];
        $checked = 0;
        $missing = [];
        $diffs = [];
        $sourceTotal = 0;

        foreach ($meta as $slug => $m) {
            $html = $this->source($m['url']);
            if (! $html) {
                continue;
            }
            $x = $this->xpath($html);
            foreach ($x->query("//li[contains(@class,'package_details')]") as $li) {
                $title = trim(preg_replace('/\s+/u', ' ', html_entity_decode($x->query(".//div[contains(@class,'pname')]", $li)->item(0)?->textContent ?? '')));
                if ($title === '') {
                    continue;
                }
                $sourceTotal++;
                $base = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::slug($title), 150, '');
                $dest = Destination::where('slug', $slug)->first();
                $pkg = null;
                foreach (Package::where('destination_id', $dest?->id)->where('slug', 'like', $base.'%')->get() as $cand) {
                    $pkg ??= $cand; // fall back to any row of that title; prefer the one with identical content
                    if (($cand->pricing ?? []) === collect($x->query(".//div[contains(@class,'pprices')]/label", $li))->map(function ($label) {
                        return preg_match('/(\d+)\s*Nights?\s*From\s*(.*?)\s*(?:\x{20AC}|€)\s*([\d,]+)/u', preg_replace('/\s+/u', ' ', $label->textContent), $mm) ? ['nights' => (int) $mm[1], 'board' => trim($mm[2]), 'price' => (int) str_replace(',', '', $mm[3])] : null;
                    })->filter()->values()->all()) {
                        $pkg = $cand;
                        $itemsNow = collect($x->query(".//div[contains(@class,'psummary')]/ul/li", $li))->map(fn ($i) => trim(preg_replace('/\s+/u', ' ', $i->textContent)))->all();
                        if (array_values($cand->inclusions ?? []) === $itemsNow) {
                            break;
                        }
                    }
                }
                if (! $pkg) {
                    $missing[] = "$slug: $title";

                    continue;
                }
                $checked++;
                $problems = [];
                $prices = [];
                foreach ($x->query(".//div[contains(@class,'pprices')]/label", $li) as $label) {
                    if (preg_match('/(\d+)\s*Nights?\s*From\s*(.*?)\s*(?:\x{20AC}|€)\s*([\d,]+)/u', preg_replace('/\s+/u', ' ', $label->textContent), $mm)) {
                        $prices[] = [(int) $mm[1], trim($mm[2]), (int) str_replace(',', '', $mm[3])];
                    }
                }
                $ours = collect($pkg->pricing ?? [])->map(fn ($r) => [$r['nights'], $r['board'], $r['price']])->all();
                $prices !== $ours && $problems[] = 'prices '.json_encode($prices).' vs '.json_encode($ours);
                $items = [];
                foreach ($x->query(".//div[contains(@class,'psummary')]/ul/li", $li) as $item) {
                    $items[] = trim(preg_replace('/\s+/u', ' ', $item->textContent));
                }
                $items !== array_values($pkg->inclusions ?? []) && $problems[] = 'tick list differs';
                $srcImg = $x->query(".//div[contains(@class,'pimage')]//img[not(contains(@class,'best-seller')) and not(contains(@src,'seal-icon'))]", $li)->item(0);
                if ($srcImg) {
                    $want = $srcImg->getAttribute('src') ?: $srcImg->getAttribute('data-src');
                    $have = $pkg->og_image ? (\App\Models\Media::where('path', $pkg->og_image)->value('original_name') ?? '') : '';
                    $stem = fn (string $u) => preg_replace('~-(\d+x\d+|scaled)(\.[a-z]+)$~i', '$2', basename(parse_url($u, PHP_URL_PATH) ?? ''));
                    if ($want && $stem($want) !== $stem($have)) {
                        $broken = is_file($f = storage_path('app/source-cache/broken-images.json')) ? array_flip(json_decode(File::get($f), true) ?: []) : [];
                        isset($broken[preg_replace('~^http://~', 'https://', $want)]) || $problems[] = 'photo differs ('.$stem($want).' vs '.($stem($have) ?: 'none').')';
                    }
                }
                $problems && $diffs[] = "- {$slug} / {$title}: ".implode('; ', $problems);
            }
        }
        $inDb = Package::count();
        $out = ['## Package cards', '', "- Cards on the source location pages: **$sourceTotal**", "- Found in our database and compared: **$checked**",
            '- Not found in our database: **'.count($missing).'**', "- With differences (prices, tick list, photo): **".count($diffs).'**', "- Packages in our database: $inDb (can exceed the source count when a card appears on two location pages)", ''];
        foreach (array_slice($missing, 0, 60) as $mline) {
            $out[] = "- missing: $mline";
        }
        foreach (array_slice($diffs, 0, 100) as $d) {
            $out[] = $d;
        }
        $this->line("  compared $checked of $sourceTotal cards, ".count($diffs).' with differences, '.count($missing).' missing');

        return $out;
    }

    // ------------------------------------------------------------ sitemap coverage

    /** Every URL in stagit.ie's sitemaps: copied, deliberately skipped, or NOT copied. */
    private function coverage(): array
    {
        $this->info('Sitemap coverage');
        $map = json_decode(File::get(storage_path('app/source-cache/urlmap.json')), true) ?: [];
        $copied = $skipped = 0;
        $notCopied = [];
        $skippedList = [];
        $emptyOnSource = [];
        $archives = ['categories' => 0, 'tags' => 0];
        $utility = '~^/(thanks-|thank-you|test|sample-quiz|link-expired|confirm-subscription|unsubscribe|under-maintenance|booking-form|book-form|booking-form-2|package-form|package-quiz-form|package-enquiry|enquire-now|contact-us|thanks-quiz|agree-to-terms|shop|thank-you-for|get-a-stag-party-quote|stag-package-quote|stag-weekend-builder|testing-view|blog/?$|testimonials/?$|stag-party-locations)~';
        foreach (['sitemap-pages.xml', 'sitemap-posts.xml', 'sitemap-posts.xml?page=2'] as $file) {
            $xml = $this->source(self::BASE.'/'.$file) ?? '';
            preg_match_all('~<loc>([^<]+)</loc>~', $xml, $m);
            foreach ($m[1] as $u) {
                $p = '/'.trim((string) parse_url($u, PHP_URL_PATH), '/').'/';
                if ($p === '//' || $p === '/') {
                    continue;
                }
                if (isset($map[$p])) {
                    $copied++;
                } elseif (preg_match(SourceImport::SKIP_POST, $p) || preg_match($utility, $p)) {
                    $skipped++;
                    $skippedList[] = $p;
                } else {
                    // pages that are only a title on stagit.ie are not copied (nothing to copy)
                    $html = $this->source(self::BASE.$p);
                    $len = $html ? strlen(trim(preg_replace('/\s+/', ' ', $this->sourceContent($this->xpath($html))[0]))) : 0;
                    if ($len < 90) {
                        $emptyOnSource[] = $p;
                    } else {
                        $notCopied[] = $p;
                    }
                }
            }
        }
        foreach (['categories', 'tags'] as $kind) {
            $xml = $this->source(self::BASE."/sitemap-$kind.xml") ?? '';
            $archives[$kind] = preg_match_all('~<loc>~', $xml);
        }
        $out = ['## Sitemap coverage', '', "- Pages and posts in stagit.ie's sitemaps that are copied here: **$copied**",
            "- Skipped on purpose (test pages, customer records, thank-you / unsubscribe / form screens, filler posts): **$skipped**",
            '- Empty on stagit.ie itself (a title and no text, so nothing to copy): **'.count($emptyOnSource).'**',
            '- NOT copied: **'.count($notCopied).'**',
            "- WordPress category archives ({$archives['categories']}) and tag archives ({$archives['tags']}) are listing pages generated from the posts; they are not copied (the blog list and the posts themselves are).", ''];
        foreach ($notCopied as $p) {
            $out[] = "- not copied: $p";
        }
        foreach ($emptyOnSource as $p) {
            $out[] = "- empty on the source: $p";
        }
        $out[] = '';
        $out[] = '### Skipped on purpose (review: tell me if any should be copied)';
        $out[] = '';
        foreach ($skippedList as $p) {
            $out[] = "- skipped: $p";
        }
        $this->line("  $copied copied, $skipped skipped, ".count($notCopied).' not copied');

        return $out;
    }
}
