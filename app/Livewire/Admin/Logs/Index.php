<?php

namespace App\Livewire\Admin\Logs;

use App\Support\AdminActivity;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * storage/logs/*.log as a list of files — each with one Action menu (View,
 * Download, Delete). View opens the file in a popup; only the newest TAIL_BYTES
 * are parsed (a runaway log can be hundreds of MB), the full file is always
 * available through Download.
 */
class Index extends Component
{
    private const TAIL_BYTES = 5 * 1024 * 1024;

    /** The log file being viewed / about to be deleted (always re-checked against the real listing). */
    public string $file = '';

    public string $level = '';

    public string $search = '';

    /** Date range (Y-m-d, either end optional): narrows the file list and, inside a file, its entries. */
    public string $dateFrom = '';

    public string $dateTo = '';

    /** How many entries the viewer shows; "Show more" adds a page. */
    public int $limit = 50;

    /** @return array<int, array{name: string, size: int, modified: int}> newest first */
    public function files(): array
    {
        $files = [];

        foreach (glob(storage_path('logs/*.log')) ?: [] as $path) {
            $files[] = ['name' => basename($path), 'size' => (int) filesize($path), 'modified' => (int) filemtime($path)];
        }

        usort($files, fn ($a, $b) => $b['modified'] <=> $a['modified']);

        return $files;
    }

    /** Resolve the picked name against the real listing, so no path ever comes from the wire. */
    private function path(): ?string
    {
        foreach ($this->files() as $f) {
            if ($f['name'] === $this->file) {
                return storage_path('logs/'.$f['name']);
            }
        }

        return null;
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['level', 'search', 'dateFrom', 'dateTo'], true)) {
            $this->limit = 50;
        }
    }

    public function clearDates(): void
    {
        $this->dateFrom = $this->dateTo = '';
        $this->limit = 50;
    }

    /** The day a log file is about: the date in its name (laravel-2026-12-17.log), else when it was last written. */
    private function fileDate(array $file): string
    {
        return preg_match('/(\d{4}-\d{2}-\d{2})/', $file['name'], $m) ? $m[1] : date('Y-m-d', $file['modified']);
    }

    private function inRange(string $date): bool
    {
        return ($this->dateFrom === '' || $date >= $this->dateFrom)
            && ($this->dateTo === '' || $date <= $this->dateTo);
    }

    /** Opens a log file in the viewer popup. */
    public function view(string $name): void
    {
        $this->file = $name;
        $this->level = '';
        $this->search = '';
        $this->limit = 50;

        if ($this->path() !== null) {
            $this->dispatch('open-modal', name: 'log-view');
        }
    }

    public function showMore(): void
    {
        $this->limit += 50;
    }

    public function download(?string $name = null): ?BinaryFileResponse
    {
        if ($name !== null) {
            $this->file = $name;
        }

        $path = $this->path();

        return $path ? response()->download($path) : null;
    }

    public function confirmDelete(string $name): void
    {
        $this->file = $name;

        if ($this->path() !== null) {
            $this->dispatch('open-modal', name: 'log-delete');
        }
    }

    public function delete(): void
    {
        if ($path = $this->path()) {
            @unlink($path);
            AdminActivity::log('logs.delete', "Log file {$this->file} deleted");
        }

        $this->file = '';
        $this->dispatch('close-modal', name: 'log-delete');
        $this->dispatch('close-modal', name: 'log-view');
    }

    /** @return array{entries: array<int, array<string, string>>, truncated: bool} newest first */
    private function parse(string $path): array
    {
        $size = (int) filesize($path);
        $truncated = $size > self::TAIL_BYTES;

        $h = fopen($path, 'rb');
        if ($truncated) {
            fseek($h, -self::TAIL_BYTES, SEEK_END);
            fgets($h); // drop the partial first line
        }
        $raw = stream_get_contents($h);
        fclose($h);

        $parts = preg_split('/^(?=\[\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})/m', (string) $raw, -1, PREG_SPLIT_NO_EMPTY);
        $entries = [];

        foreach ($parts as $part) {
            if (! preg_match('/^\[([^\]]+)\] (\w+)\.(\w+): (.*)$/s', $part, $m)) {
                continue;
            }
            [$first, $rest] = array_pad(explode("\n", $m[4], 2), 2, '');
            $entries[] = [
                'time' => $m[1],
                'env' => $m[2],
                'level' => strtolower($m[3]),
                'message' => $first,
                'detail' => trim($rest),
            ];
        }

        return ['entries' => array_reverse($entries), 'truncated' => $truncated];
    }

    public function render()
    {
        $viewing = $this->path() !== null;
        $parsed = $viewing ? $this->parse($this->path()) : ['entries' => [], 'truncated' => false];

        $levels = array_values(array_unique(array_column($parsed['entries'], 'level')));
        sort($levels);

        $entries = array_values(array_filter($parsed['entries'], function ($e) {
            if ($this->level !== '' && $e['level'] !== $this->level) {
                return false;
            }

            if (! $this->inRange(substr($e['time'], 0, 10))) {
                return false;
            }

            return $this->search === ''
                || stripos($e['message'].' '.$e['detail'], $this->search) !== false;
        }));

        return view('livewire.admin.logs.index', [
            'files' => array_values(array_filter($this->files(), fn ($f) => $this->inRange($this->fileDate($f)))),
            'filtered' => $this->dateFrom !== '' || $this->dateTo !== '',
            'viewing' => $viewing,
            'entries' => array_slice($entries, 0, $this->limit),
            'total' => count($entries),
            'levels' => $levels,
            'truncated' => $parsed['truncated'],
        ])->layout('layouts.admin', ['title' => 'Logs']);
    }
}
