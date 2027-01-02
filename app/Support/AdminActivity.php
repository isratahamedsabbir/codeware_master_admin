<?php

namespace App\Support;

use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Request;

class AdminActivity
{
    /**
     * Record an entry in the admin activity log.
     */
    public static function log(
        string $action,
        ?string $description = null,
        ?string $url = null,
        ?string $method = null,
        ?int $userId = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): void {
        AdminActivityLog::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'description' => $description,
            'url' => $url ?? Request::fullUrl(),
            'method' => $method ?? Request::method(),
            'ip_address' => $ip ?? Request::ip(),
            'user_agent' => $userAgent ?? Request::userAgent(),
        ]);
    }

    /**
     * What was added and what was taken away, for the description: " (added:
     * manager; removed: staff)". Empty when nothing changed.
     *
     * @param  iterable<string>  $before
     * @param  iterable<string>  $after
     */
    public static function diff(iterable $before, iterable $after): string
    {
        $before = collect($before);
        $after = collect($after);

        $parts = collect(['added' => $after->diff($before), 'removed' => $before->diff($after)])
            ->filter->isNotEmpty()
            ->map(fn ($names, string $label) => $label.': '.$names->sort()->implode(', '));

        return $parts->isEmpty() ? '' : ' ('.$parts->implode('; ').')';
    }

    /**
     * Whether the given user should be tracked in the admin activity log:
     * everyone who can open the admin panel, not only the admin role.
     */
    public static function isTracked(?object $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user instanceof User && ($user->hasRole('admin') || Gate::forUser($user)->allows('access-admin'));
    }
}
