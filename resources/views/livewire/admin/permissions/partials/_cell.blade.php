{{-- One permission in the matrix. $permission, $role (the role being looked at, or ''), $label --}}
@php
    $holders = $permission->roles->pluck('name');
    $on = $role !== '' ? $holders->contains($role) : $holders->isNotEmpty();
    $hint = $permission->name.' — '.($holders->isEmpty() ? 'no role yet' : $holders->join(', '))
        .' · created by '.($permission->creator?->name ?? '—');
@endphp
<span wire:key="permission-{{ $permission->id }}" title="{{ $hint }}" aria-label="{{ $hint }}" @class([
    'inline-flex h-7 min-w-12 cursor-help items-center justify-center gap-1 rounded-full border px-2.5 text-xs font-semibold tabular-nums',
    'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300' => $on,
    'border-zinc-200 bg-white text-zinc-400 dark:border-zinc-700 dark:bg-zinc-900' => ! $on,
])>
    @isset($label)
        <span class="capitalize">{{ $label }}</span>
    @endisset
    @if ($role !== '')
        <flux:icon :icon="$on ? 'check' : 'x-mark'" class="size-3.5" />
    @else
        <flux:icon.users class="size-3.5" />
        {{ $holders->count() }}
    @endif
</span>
