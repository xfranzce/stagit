<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends AdminController
{
    /** Editable home page text (key => [label, default shown when blank]). */
    public const HOME_TEXT = [
        'hero_heading' => ['Hero box, first line (the words "best value" and "Stag Party in Ireland." follow it)', 'Compare 100s of Packages to find the'],
        'hero_sub' => ['Hero box, small text', "Our package finder save's the average group 17 euro per person. (180 euro in total)"],
        'dest_title' => ['Destinations section title', 'Best Stag Party Destinations in Ireland'],
        'dest_intro' => ['Destinations section intro', "Ireland is just chock-full of mighty towns that'll make your heart sing and your liver quiver! From morning 'til night, these beauties are perfect for stag weekends of all kinds. But here are some of the most requested destinations for life!"],
        'ideas_title' => ['Ideas section title', 'Best Stag Party Ideas in Ireland'],
    ];


    public function index()
    {
        return view('admin.pages.index', ['pages' => Page::whereNot('key', 'thank-you')->orderBy('id')->get()]);
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', ['page' => $page, 'homeText' => self::HOME_TEXT]);
    }

    public function update(Request $request, Page $page)
    {
        $this->stripBrandFromSeoTitle($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'content' => ['nullable', 'string', 'max:100000'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'text' => ['nullable', 'array'],
            'text.*' => ['nullable', 'string', 'max:500'],
        ] + $this->imageRules('hero'));

        $pageData = $page->data ?? [];
        if ($page->key === 'home') {
            foreach (array_keys(self::HOME_TEXT) as $k) {
                $pageData[$k] = $data['text'][$k] ?? '';
            }
            $pageData['hero_image'] = $this->handleImage($request, 'hero', $pageData['hero_image'] ?? null);
        }

        $page->update([
            'title' => $data['title'],
            'content' => $page->key === 'home' ? null : $this->clean($data['content'] ?? null),
            'data' => $pageData,
            'seo_title' => $data['seo_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'noindex' => $request->boolean('noindex'),
        ]);

        return redirect()->route('admin.pages.edit', $page)->with('status', 'Page saved.');
    }
}
