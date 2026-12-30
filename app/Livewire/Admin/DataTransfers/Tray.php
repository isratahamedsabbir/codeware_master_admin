<?php

namespace App\Livewire\Admin\DataTransfers;

use App\Models\DataTransfer;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The corner panel with the admin's imports and exports: progress, cancel,
 * download. Polls only while something is running.
 */
class Tray extends Component
{
    /** @var list<int> exports to download by themselves once ready */
    public array $watching = [];

    #[On('transfer-started')]
    public function watch(int $id): void
    {
        $this->watching[] = $id;
        $this->poll();
    }

    public function poll(): void
    {
        if ($this->watching === []) {
            return;
        }

        $finished = $this->mine()->whereKey($this->watching)->whereNotIn('status', DataTransfer::ACTIVE)->get();

        foreach ($finished as $transfer) {
            if ($transfer->direction === DataTransfer::EXPORT && $transfer->status === 'done') {
                $this->dispatch('download-file', url: $transfer->downloadUrl());
            }

            if ($transfer->status === 'failed') {
                $this->dispatch('notify', type: 'error', message: "{$transfer->label} {$transfer->direction} failed: {$transfer->message}");
            }
        }

        $this->watching = array_values(array_diff($this->watching, $finished->modelKeys()));
    }

    public function cancel(int $id): void
    {
        $this->mine()->find($id)?->cancel();
    }

    public function dismiss(int $id): void
    {
        $this->mine()->whereKey($id)->whereNotIn('status', DataTransfer::ACTIVE)->update(['dismissed_at' => now()]);
    }

    private function mine(): Builder
    {
        return DataTransfer::query()->where('user_id', auth()->id());
    }

    public function render()
    {
        $transfers = $this->mine()
            ->whereNull('dismissed_at')
            ->where('created_at', '>', now()->subDay())
            ->latest('id')
            ->limit(5)
            ->get();

        return view('livewire.admin.data-transfers.tray', [
            'transfers' => $transfers,
            'busy' => $transfers->contains->isActive(),
        ]);
    }
}
