<div class="max-w-[1600px] space-y-6">
    <x-admin-section-card icon="globe-alt" title="Domains"
        description="The address each panel is served on. The domain must already point to this server. Leave a field blank to use the default.">
        <form wire:submit="save" class="space-y-4 p-3">
            @foreach (\App\Support\Domains::LABELS as $key => $label)
                <flux:field wire:key="domain-{{ $key }}">
                    <flux:label>{{ $label }}</flux:label>
                    <flux:input wire:model="urls.{{ $key }}" placeholder="https://{{ config('app.'.$key.'_host') }}" />
                    <flux:error name="urls.{{ $key }}" />
                </flux:field>
            @endforeach

            <p class="text-xs text-zinc-500">
                A wrong Admin Panel domain locks you out of this panel. To recover, run
                <span class="font-mono">php artisan domains:reset</span> on the server.
            </p>

            <flux:button type="submit" variant="primary" icon="check"
                wire:confirm="Save these domains? A wrong address makes that panel unreachable.">Save domains</flux:button>
        </form>
    </x-admin-section-card>
</div>
