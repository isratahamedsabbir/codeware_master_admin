<?php

namespace Themes\Video\Support;

use App\Models\Post;
use App\Models\PostCategory;
use App\Support\Features;
use Illuminate\Support\Collection;

/**
 * What the video home page is made of: the newest videos and the category chips.
 * Read from the template (not a controller) for the same reason as the news
 * theme: the route table keeps only the last theme's controller for `/`.
 */
class VideoFeed
{
    /** @return Collection<int, Post> */
    public static function latest(int $limit = 24): Collection
    {
        if (! Features::enabled('blog')) {
            return collect();
        }

        return Post::published()
            ->with(['page.slugRecord', 'category.page.slugRecord', 'user:id,name'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, PostCategory> */
    public static function chips(): Collection
    {
        if (! Features::enabled('blog')) {
            return collect();
        }

        return PostCategory::where('status', 'active')
            ->with('page')
            ->orderBy('sort_order')
            ->limit(20)
            ->get()
            ->filter(fn (PostCategory $category) => $category->page !== null)
            ->values();
    }
}
