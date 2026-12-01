<?php

namespace App\Livewire\Admin\Advance;

use App\Models\CalendarBadge;
use App\Models\CalendarEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * The calendar UI runs in the browser (Alpine); reminders are stored per user
 * in `calendar_events`. Every query below is scoped to the signed-in user, so
 * an id belonging to someone else is simply "not found".
 */
class Calendar extends Component
{
    private function mine(): Builder
    {
        return CalendarEvent::query()->where('user_id', auth()->id());
    }

    /** @return array<int, array<string, mixed>> */
    private function allEvents(): array
    {
        return $this->mine()->orderBy('date')->orderBy('time')->get()
            ->map(fn (CalendarEvent $e) => $e->toCalendar())->all();
    }

    /** @return array<string, array<string, string>> date => badge */
    private function allBadges(): array
    {
        return CalendarBadge::query()->where('user_id', auth()->id())->get()
            ->mapWithKeys(fn (CalendarBadge $b) => [$b->date->format('Y-m-d') => $b->toCalendar()])->all();
    }

    /** Pin a badge to a day (or clear it with null); returns what was saved. */
    #[Renderless]
    public function setBadge(string $date, ?array $badge): ?array
    {
        validator(['date' => $date], ['date' => ['required', 'date_format:Y-m-d']])->validate();

        if ($badge === null) {
            CalendarBadge::query()->where('user_id', auth()->id())->whereDate('date', $date)->delete();

            return null;
        }

        $clean = validator($badge, [
            'label' => ['required', 'string', 'max:16'],
            'emoji' => ['nullable', 'string', 'max:8'],
            'color' => ['required', Rule::in(CalendarEvent::COLORS)],
        ])->validate();

        $saved = CalendarBadge::updateOrCreate(
            ['user_id' => auth()->id(), 'date' => $date],
            ['label' => $clean['label'], 'emoji' => ($clean['emoji'] ?? null) ?: null, 'color' => $clean['color']],
        );

        return $saved->toCalendar();
    }

    /** Create (no id) or update (id) one reminder; returns it as saved. */
    #[Renderless]
    public function saveEvent(array $data, ?int $id = null): array
    {
        $clean = validator($data, [
            'title' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:200'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
            'color' => ['required', Rule::in(CalendarEvent::COLORS)],
            'lead' => ['required', Rule::in(CalendarEvent::LEADS)],
        ])->validate();

        $clean['time'] = $clean['time'] ?: null;
        $clean['notes'] = $clean['notes'] ?: null;

        if ($id) {
            $event = $this->mine()->findOrFail($id);
            $event->update($clean + ['notified' => false]);
        } else {
            $event = CalendarEvent::create($clean + ['user_id' => auth()->id()]);
        }

        return $event->fresh()->toCalendar();
    }

    #[Renderless]
    public function toggleDone(int $id, bool $done): void
    {
        $this->mine()->findOrFail($id)->update(['done' => $done]);
    }

    #[Renderless]
    public function deleteEvent(int $id): void
    {
        $this->mine()->whereKey($id)->delete();
    }

    /** @param  array<int, int>  $ids */
    #[Renderless]
    public function markNotified(array $ids): void
    {
        $this->mine()->whereIn('id', array_map('intval', $ids))->update(['notified' => true]);
    }

    /**
     * One-time move of reminders an earlier version kept in this browser's
     * localStorage. Returns the full list so the screen can swap it in.
     *
     * @param  array<int, array<string, mixed>>  $legacy
     */
    #[Renderless]
    public function importLegacy(array $legacy): array
    {
        foreach (array_slice($legacy, 0, 500) as $row) {
            $ok = validator($row, [
                'title' => ['required', 'string', 'max:80'],
                'notes' => ['nullable', 'string', 'max:200'],
                'date' => ['required', 'date_format:Y-m-d'],
                'time' => ['nullable', 'date_format:H:i'],
                'color' => ['required', Rule::in(CalendarEvent::COLORS)],
                'lead' => ['nullable', Rule::in(CalendarEvent::LEADS)],
            ]);

            if ($ok->fails()) {
                continue;
            }

            $v = $ok->validated();
            CalendarEvent::create([
                'user_id' => auth()->id(),
                'title' => $v['title'],
                'notes' => ($v['notes'] ?? null) ?: null,
                'date' => $v['date'],
                'time' => ($v['time'] ?? null) ?: null,
                'color' => $v['color'],
                'lead' => $v['lead'] ?? 0,
                'done' => (bool) ($row['done'] ?? false),
                'notified' => (bool) ($row['notified'] ?? false),
            ]);
        }

        return $this->allEvents();
    }

    public function render()
    {
        return view('livewire.admin.advance.calendar', ['initialEvents' => $this->allEvents(), 'initialBadges' => $this->allBadges()])
            ->layout('layouts.admin', ['title' => 'Calendar']);
    }
}
