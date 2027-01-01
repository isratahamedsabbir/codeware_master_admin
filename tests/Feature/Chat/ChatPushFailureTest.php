<?php

use App\Events\MessageSent;
use App\Livewire\Admin\Chat\Index as AdminChat;
use App\Livewire\Dealer\Chat as DealerChat;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->sender = User::factory()->create();
    $this->sender->assignRole('admin');
    $this->recipient = User::factory()->create();
    $this->recipient->assignRole('admin');
    $this->conversation = Conversation::between($this->sender, $this->recipient);

    // What a stopped Reverb server does to every push.
    $this->attempts = 0;
    Event::listen(MessageSent::class, function () {
        $this->attempts++;

        throw new BroadcastException('Failed to connect to 127.0.0.1 port 8080');
    });
    Exceptions::fake();
});

it('keeps sending when the websocket server is down', function (string $screen) {
    Livewire::actingAs($this->sender)
        ->test($screen)
        ->call('openConversation', $this->conversation->id)
        ->set('messageBody', 'First')
        ->call('sendMessage')
        ->assertOk()
        ->assertHasNoErrors()
        ->assertSet('messageBody', '')
        ->set('messageBody', 'Second')
        ->call('sendMessage')
        ->assertOk()
        ->assertSee('Second');

    expect(ChatMessage::pluck('body')->all())->toBe(['First', 'Second'])
        ->and($this->attempts)->toBe(1);

    Exceptions::assertReportedCount(1);
})->with([
    'admin' => [AdminChat::class],
    'dealer' => [DealerChat::class],
]);

it('tries the push again after a minute', function () {
    $message = $this->conversation->messages()->create(['sender_id' => $this->sender->id, 'body' => 'Hi']);

    MessageSent::push($message);
    $this->travel(61)->seconds();
    MessageSent::push($message);

    expect($this->attempts)->toBe(2);
});
