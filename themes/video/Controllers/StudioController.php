<?php

namespace Themes\Video\Controllers;

use App\Http\Controllers\Themes\ThemeController;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Support\Features;
use App\Support\Taxonomy;
use App\Support\Themes;
use App\Support\ThemeSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A viewer's own channel: upload a video, edit or delete it, and follow each
 * one's status (published / waiting for review), views and comments.
 *
 * Every action is scoped to auth()->id(); someone else's video is a 404, not a
 * 403, so ids can't be probed.
 */
class StudioController extends ThemeController
{
    private const VIDEO_RULE = 'file|mimetypes:video/mp4,video/webm,video/quicktime,video/ogg|max:512000';

    public function index(Request $request)
    {
        $this->ensureTheme();

        $mine = Post::where('user_id', $request->user()->id);

        return $this->view('studio', [
            'title' => __('My videos'),
            'videos' => (clone $mine)->with('page')->withCount('comments')->latest('id')->paginate(10),
            'totals' => [
                'videos' => (clone $mine)->count(),
                'published' => (clone $mine)->where('status', 'active')->count(),
                'views' => (int) (clone $mine)->sum('views'),
                'comments' => DB::table('comments')
                    ->where('commentable_type', Post::class)
                    ->whereIn('commentable_id', (clone $mine)->select('id'))
                    ->count(),
            ],
            'instant' => $this->instant(),
        ]);
    }

    public function create()
    {
        $this->ensureTheme();

        return $this->view('studio.form', $this->formData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureTheme();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => Taxonomy::nullableRule(PostCategory::class),
            'video' => ['required', ...explode('|', self::VIDEO_RULE)],
            'thumbnail' => ['nullable', 'image', 'max:4096'],
        ]);

        $instant = $this->instant();

        $post = Post::create([
            'user_id' => $request->user()->id,
            'title' => ['en' => $data['title']],
            'description' => $this->html($data['description'] ?? null),
            'category_id' => $data['category_id'] ?? null,
            'video_path' => $request->file('video')->store('posts/videos', 'public'),
            'featured_image' => $this->thumbnail($request),
            'status' => $instant ? 'active' : 'inactive',
            'published_at' => $instant ? now() : null,
        ]);

        Page::create([
            'user_id' => $request->user()->id,
            'title' => ['en' => $data['title']],
            'type' => 'post',
            'post_id' => $post->id,
            'status' => $post->status,
        ]);

        return redirect()->route('studio')->with('status', $instant
            ? __('Your video is published.')
            : __('Your video was uploaded and is waiting for review.'));
    }

    public function edit(Request $request, int $post)
    {
        $this->ensureTheme();

        return $this->view('studio.form', $this->formData($this->owned($request, $post)));
    }

    public function update(Request $request, int $post): RedirectResponse
    {
        $this->ensureTheme();
        $model = $this->owned($request, $post);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => Taxonomy::nullableRule(PostCategory::class),
            'video' => ['nullable', ...explode('|', self::VIDEO_RULE)],
            'thumbnail' => ['nullable', 'image', 'max:4096'],
        ]);

        $old = ['video' => $model->video_path, 'thumb' => $model->featured_image];

        $changes = [
            'title' => ['en' => $data['title']],
            'description' => $this->html($data['description'] ?? null),
            'category_id' => $data['category_id'] ?? null,
        ];

        if ($request->hasFile('video')) {
            $changes['video_path'] = $request->file('video')->store('posts/videos', 'public');
        }

        if ($request->hasFile('thumbnail')) {
            $changes['featured_image'] = $this->thumbnail($request);
        }

        $model->update($changes);
        $model->page?->update(['title' => ['en' => $data['title']]]);

        if (isset($changes['video_path']) && $old['video']) {
            Storage::disk('public')->delete($old['video']);
        }

        if (isset($changes['featured_image'])) {
            $this->deleteOwnThumbnail($old['thumb']);
        }

        return redirect()->route('studio')->with('status', __('Video updated.'));
    }

    public function destroy(Request $request, int $post): RedirectResponse
    {
        $this->ensureTheme();
        $model = $this->owned($request, $post);

        $model->page?->delete();
        $model->delete();

        return redirect()->route('studio')->with('status', __('Video deleted.'));
    }

    /** Only this theme has the creator area; the routes themselves exist for every theme. */
    private function ensureTheme(): void
    {
        abort_unless(Themes::has('studio'), 404);
    }

    private function owned(Request $request, int $id): Post
    {
        return Post::where('user_id', $request->user()->id)->with('page')->findOrFail($id);
    }

    /** Uploads go live at once only when the owner chose so in Theme Settings. */
    private function instant(): bool
    {
        return ThemeSettings::text('video', 'theme_video_publish_mode') === 'instant';
    }

    private function formData(?Post $video): array
    {
        return [
            'title' => $video ? __('Edit video') : __('Upload video'),
            'video' => $video,
            'categories' => Features::enabled('blog')
                ? PostCategory::where('status', 'active')->orderBy('sort_order')->get()
                : collect(),
            'instant' => $this->instant(),
        ];
    }

    /** Plain text from the form, kept as safe paragraphs (the column is rich text). */
    private function html(?string $text): ?array
    {
        $text = trim((string) $text);

        return $text === '' ? null : ['en' => '<p>'.nl2br(e($text)).'</p>'];
    }

    private function thumbnail(Request $request): ?string
    {
        return $request->hasFile('thumbnail')
            ? '/storage/'.$request->file('thumbnail')->store('posts/thumbnails', 'public')
            : null;
    }

    /** A replaced thumbnail is only deleted when this theme stored it (posts/thumbnails/). */
    private function deleteOwnThumbnail(?string $url): void
    {
        if ($url && str_starts_with($url, '/storage/posts/thumbnails/')) {
            Storage::disk('public')->delete(substr($url, strlen('/storage/')));
        }
    }
}
