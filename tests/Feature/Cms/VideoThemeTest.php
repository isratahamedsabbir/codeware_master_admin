<?php

use App\Livewire\Admin\Posts\Form;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Providers\FortifyServiceProvider;
use App\Support\Themes;
use App\Support\ThemeSettings;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * The "video" theme: a YouTube-style site where every video is a post with an
 * uploaded file (posts.video_path). Home grid, searchable /blog feed, watch page.
 */

beforeEach(function () {
    Setting::set('site_theme', 'video');
    Themes::forget();
});

function videoPost(string $title, string $slug, ?string $path = 'posts/videos/clip.mp4'): Post
{
    $post = Post::factory()->published()->create([
        'title' => ['en' => $title, 'bn' => ''],
        'description' => ['en' => '<p>About '.$title.'</p>', 'bn' => ''],
        'video_path' => $path,
        'published_at' => now(),
    ]);

    Page::factory()->published()->create([
        'title' => ['en' => $title, 'bn' => ''],
        'slug' => $slug,
        'type' => 'post',
        'post_id' => $post->id,
    ]);

    return $post;
}

it('ships templates for home, feed and watch page but no shop', function () {
    expect(Themes::isInstalled('video'))->toBeTrue()
        ->and(Themes::hasTemplateFor('video', 'index'))->toBeTrue()
        ->and(Themes::hasTemplateFor('video', 'blog'))->toBeTrue()
        ->and(Themes::hasTemplateFor('video', 'post'))->toBeTrue()
        ->and(Themes::hasTemplateFor('video', 'shop'))->toBeFalse();
});

it('lists videos on the home page and the feed', function () {
    videoPost('Learning Laravel fast', 'learning-laravel-fast');

    $this->get('/')->assertOk()->assertSee('Learning Laravel fast');
    $this->get('/blog')->assertOk()->assertSee('Learning Laravel fast');
});

it('searches the feed by title', function () {
    videoPost('Cooking pasta tonight', 'cooking-pasta-tonight');
    videoPost('Gardening for beginners', 'gardening-for-beginners');

    $this->get('/blog?search=pasta')->assertOk()
        ->assertSee('Cooking pasta tonight')
        ->assertDontSee('Gardening for beginners');
});

it('plays the uploaded file on the watch page', function () {
    $post = videoPost('Watch me', 'watch-me');

    $this->get('/blog/watch-me')->assertOk()
        ->assertSee('<video', false)
        ->assertSee($post->video_url, false);
});

it('renders its own 404 for a shop URL', function () {
    $this->get('/shop')->assertNotFound();
});

it('uploads a video from the post form and removes the old file when it is replaced', function () {
    Storage::fake('public');
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->admin()->create());

    $component = Livewire::test(Form::class)
        ->set('title.en', 'Uploaded clip')
        ->set('videoUpload', UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'))
        ->call('save')
        ->assertHasNoErrors();

    $post = Post::latest('id')->first();
    expect($post->video_path)->toStartWith('posts/videos/');
    Storage::disk('public')->assertExists($post->video_path);

    $component->call('removeVideo')->call('save');

    expect($post->fresh()->video_path)->toBeNull();
    Storage::disk('public')->assertMissing($post->video_path);
});

it('sends guests to sign in and shows the sign-in pages in the theme', function () {
    $this->get('/studio')->assertRedirect('/login');
    $this->get('/login')->assertOk()->assertSee('Sign in');
    $this->get('/register')->assertOk();
    $this->get('/')->assertOk()->assertSee('Sign in');
});

it('lets a signed-in user upload a video that waits for review, then follow it on their channel', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/studio/upload', [
            'title' => 'My first clip',
            'description' => 'Hello <b>world</b>',
            'video' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'),
        ])
        ->assertRedirect('/studio');

    $post = Post::where('user_id', $user->id)->firstOrFail();
    expect($post->status)->toBe('inactive')
        ->and($post->video_path)->toStartWith('posts/videos/')
        ->and($post->page)->not->toBeNull()
        ->and($post->page->slug)->not->toBeEmpty()
        ->and($post->description)->not->toContain('<b>');

    $this->actingAs($user)->get('/studio')->assertOk()
        ->assertSee('My first clip')
        ->assertSee('Pending review');

    // Not public until an admin activates it.
    $this->get('/blog')->assertDontSee('My first clip');
});

it('publishes at once when the theme is set to instant uploads', function () {
    Storage::fake('public');
    ThemeSettings::merge('video', ['theme_video_publish_mode' => 'instant']);
    $user = User::factory()->create();

    $this->actingAs($user)->post('/studio/upload', [
        'title' => 'Instant clip',
        'video' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'),
    ])->assertRedirect('/studio');

    $this->get('/blog')->assertSee('Instant clip');
    $this->actingAs($user)->get('/studio')->assertSee('Published');
});

it('keeps other people\'s videos out of reach and counts a watch page view', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $post = videoPost('Owner clip', 'owner-clip');
    $post->update(['user_id' => $owner->id]);

    $this->actingAs($other)->get("/studio/{$post->id}/edit")->assertNotFound();
    $this->actingAs($other)->delete("/studio/{$post->id}")->assertNotFound();
    expect(Post::find($post->id))->not->toBeNull();

    $before = (int) $post->fresh()->views;
    $this->get('/blog/owner-clip')->assertOk();
    expect((int) $post->fresh()->views)->toBe($before + 1);
});

it('lets the owner edit and delete a video', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $post = videoPost('Old title', 'old-title');
    $post->update(['user_id' => $user->id]);

    $this->actingAs($user)->put("/studio/{$post->id}", ['title' => 'New title'])->assertRedirect('/studio');
    expect($post->fresh()->title)->toBe('New title');

    $this->actingAs($user)->delete("/studio/{$post->id}")->assertRedirect('/studio');
    expect(Post::find($post->id))->toBeNull();
});

it('does not expose the creator area on another theme', function () {
    Setting::set('site_theme', 'news');
    Themes::forget();

    $this->actingAs(User::factory()->create())->get('/studio')->assertNotFound();
});

it('lands people on their channel after sign-in on this theme', function () {
    expect(FortifyServiceProvider::accountPath())->toBe(route('studio'));
});
