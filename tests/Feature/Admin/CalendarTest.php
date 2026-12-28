<?php

use App\Livewire\Admin\Advance\Calendar;
use App\Models\CalendarBadge;
use App\Models\CalendarEvent;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

// The calendar is one of the admin-only Advance tools.
beforeEach(fn () => Role::findOrCreate('admin', 'web'));

function calendarPayload(array $over = []): array
{
    return $over + ['title' => 'Call client', 'notes' => '', 'date' => '2026-12-05', 'time' => '09:30', 'color' => 'blue', 'lead' => 15];
}

it('stores a reminder against the signed-in user', function () {
    $user = User::factory()->admin()->create();

    Livewire::actingAs($user)->test(Calendar::class)
        ->call('saveEvent', calendarPayload())
        ->assertHasNoErrors();

    $event = CalendarEvent::first();
    expect($event->user_id)->toBe($user->id)
        ->and($event->title)->toBe('Call client')
        ->and($event->time)->toBe('09:30');
});

it('only shows a user their own reminders', function () {
    $mine = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    CalendarEvent::create(calendarPayload(['title' => 'Mine']) + ['user_id' => $mine->id]);
    CalendarEvent::create(calendarPayload(['title' => 'Theirs']) + ['user_id' => $other->id]);

    $html = Livewire::actingAs($mine)->test(Calendar::class)->html();

    expect($html)->toContain('Mine')->not->toContain('Theirs');
});

it('cannot edit or toggle another users reminder', function () {
    $mine = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $theirs = CalendarEvent::create(calendarPayload() + ['user_id' => $other->id]);

    // One component per call: a refused call answers 404, which ends that instance.
    Livewire::actingAs($mine)->test(Calendar::class)->call('saveEvent', calendarPayload(['title' => 'Hijack']), $theirs->id)->assertStatus(404);
    Livewire::actingAs($mine)->test(Calendar::class)->call('toggleDone', $theirs->id, true)->assertStatus(404);
    Livewire::actingAs($mine)->test(Calendar::class)->call('markNotified', [$theirs->id]);

    $theirs->refresh();
    expect($theirs->title)->toBe('Call client')
        ->and($theirs->user_id)->toBe($other->id)
        ->and($theirs->done)->toBeFalse()
        ->and($theirs->notified)->toBeFalse();
});

it('leaves another users reminder untouched by delete', function () {
    $mine = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $theirs = CalendarEvent::create(calendarPayload() + ['user_id' => $other->id]);

    Livewire::actingAs($mine)->test(Calendar::class)->call('deleteEvent', $theirs->id);

    expect(CalendarEvent::find($theirs->id))->not->toBeNull();
});

it('rejects an invalid reminder', function () {
    Livewire::actingAs(User::factory()->admin()->create())->test(Calendar::class)
        ->call('saveEvent', calendarPayload(['title' => '', 'color' => 'pink']))
        ->assertHasErrors(['title', 'color']);

    expect(CalendarEvent::count())->toBe(0);
});

it('keeps one badge per day and keeps it private to the user', function () {
    $mine = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();

    Livewire::actingAs($mine)->test(Calendar::class)
        ->call('setBadge', '2026-12-25', ['label' => 'Holiday', 'emoji' => '🎉', 'color' => 'rose'])
        ->call('setBadge', '2026-12-25', ['label' => 'Christmas', 'emoji' => '', 'color' => 'blue'])
        ->assertHasNoErrors();

    $badges = CalendarBadge::all();
    expect($badges)->toHaveCount(1)
        ->and($badges->first()->label)->toBe('Christmas')
        ->and($badges->first()->user_id)->toBe($mine->id);

    expect(Livewire::actingAs($other)->test(Calendar::class)->html())->not->toContain('Christmas');

    // Another user clearing "their" 25 Dec must not touch mine.
    Livewire::actingAs($other)->test(Calendar::class)->call('setBadge', '2026-12-25', null);
    expect(CalendarBadge::count())->toBe(1);

    Livewire::actingAs($mine)->test(Calendar::class)->call('setBadge', '2026-12-25', null);
    expect(CalendarBadge::count())->toBe(0);
});

it('rejects an invalid badge', function () {
    Livewire::actingAs(User::factory()->admin()->create())->test(Calendar::class)
        ->call('setBadge', '2026-12-25', ['label' => str_repeat('x', 40), 'color' => 'pink'])
        ->assertHasErrors(['label', 'color']);

    expect(CalendarBadge::count())->toBe(0);
});
