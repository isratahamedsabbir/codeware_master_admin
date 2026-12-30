<?php

use App\Events\MessageSent;
use App\Livewire\Admin\Chat\Index;
use App\Livewire\Frontend\ChatWidget;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Event::fake([MessageSent::class]);
    Role::findOrCreate('admin', 'web');
    $this->admin = User::factory()->admin()->create();
    $this->guest = User::factory()->create();
    $this->conversation = Conversation::between($this->guest, $this->admin);
    $this->token = encrypt(['conversation_id' => $this->conversation->id, 'user_id' => $this->guest->id, 'expires_at' => now()->addDay()->timestamp]);
});

function guestSends(string $token, string $body): void
{
    Livewire::test(ChatWidget::class)
        ->call('resume', $token)
        ->set('messageBody', $body)
        ->call('sendMessage');
}

it('replies once with the configured welcome message after the first message', function () {
    Setting::set('chat_welcome_message', 'Welcome! We will reply soon.');

    guestSends($this->token, 'Hello');
    guestSends($this->token, 'Anyone there?');

    $replies = ChatMessage::where('sender_id', $this->admin->id)->get();

    expect($replies)->toHaveCount(1)
        ->and($replies->first()->body)->toBe('Welcome! We will reply soon.')
        ->and($this->conversation->messages()->count())->toBe(3);
});

it('sends no automatic reply when the welcome message is empty', function () {
    Setting::set('chat_welcome_message', '');

    guestSends($this->token, 'Hello');

    expect(ChatMessage::where('sender_id', $this->admin->id)->exists())->toBeFalse();
});

it('lets an admin edit the welcome message from the chat page', function () {
    $this->admin->givePermissionTo(Permission::findOrCreate('access-admin-system', 'web'));
    Gate::define('access-admin-system', fn () => true);

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('openWelcomeMessage')
        ->set('welcomeMessage', 'Hello from the chat page')
        ->call('saveWelcomeMessage')
        ->assertHasNoErrors();

    expect(Setting::get('chat_welcome_message'))->toBe('Hello from the chat page');
});

it('lets the visitor send a picture and refuses one over 5 MB', function () {
    Storage::fake('public');

    $ok = UploadedFile::fake()->image('photo.jpg', 400, 300)->size(200);
    $big = UploadedFile::fake()->image('huge.jpg')->size(6000);

    Livewire::test(ChatWidget::class)
        ->call('resume', $this->token)
        ->set('image', $big)
        ->assertHasErrors('image')
        ->assertSet('image', null)
        ->set('image', $ok)
        ->assertHasNoErrors()
        ->call('sendMessage')
        ->assertHasNoErrors();

    $message = ChatMessage::where('sender_id', $this->guest->id)->latest('id')->first();

    expect($message->body)->toBe('')
        ->and($message->image)->not->toBeNull();
    Storage::disk('public')->assertExists($message->image);
});

it('lets the admin send a picture-only message from the inbox', function () {
    Storage::fake('public');
    Gate::define('access-admin-system', fn () => true);

    $file = UploadedFile::fake()->image('reply.png')->size(100);

    Livewire::actingAs($this->admin)
        ->test(Index::class, ['conversationId' => $this->conversation->id])
        ->set('image', $file)
        ->call('sendMessage')
        ->assertHasNoErrors();

    expect(ChatMessage::where('sender_id', $this->admin->id)->whereNotNull('image')->exists())->toBeTrue();
});
