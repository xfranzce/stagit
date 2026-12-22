<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\Seo;

class BlogController extends Controller
{
    public function index()
    {
        $posts = Post::published()->paginate(12);

        return view('blog.index', [
            'posts' => $posts,
            'seo' => Seo::make('Stag Party Ideas, Tips & News', 'Stag party ideas, tips and news: activities, accommodation, nightlife and planning guides for stag weekends in Ireland, the UK and Europe.', [
                'canonical' => route('blog.index'), 'noindex' => $posts->currentPage() > 1,
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Blog', 'url' => route('blog.index')]],
            ]),
        ]);
    }

    public function show(Post $post)
    {
        abort_unless($post->is_published && $post->published_at?->isPast(), 404);

        return view('blog.show', [
            'post' => $post,
            'seo' => Seo::make($post->seo_title ?: $post->title, $post->meta_description ?: $post->excerpt, [
                'image' => $post->image, 'noindex' => $post->noindex, 'type' => 'article',
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Blog', 'url' => route('blog.index')], ['name' => $post->title, 'url' => route('blog.show', $post->slug)]],
                'schema' => [['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $post->title, 'datePublished' => $post->published_at?->toIso8601String(), 'dateModified' => $post->updated_at->toIso8601String()]],
            ]),
        ]);
    }
}
