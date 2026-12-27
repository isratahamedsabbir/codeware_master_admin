{{-- Card on the page form: which Developer Tools → Custom Code snippet this
     page loads, on top of the global code. Binds to $custom_code_id. --}}
<x-admin-section-card variant="postbox" persist-key="page-custom-code" title="Header & Footer Code" :collapsed="false"
    description="Extra header and footer code for this page only, in addition to the global code.">
    @if ($codeOptions = \App\Support\CustomCode::options())
        <flux:field>
            <flux:label>Code snippet</flux:label>
            <flux:select wire:model="custom_code_id" class="w-full">
                <flux:select.option value="">None</flux:select.option>
                @foreach ($codeOptions as $codeId => $codeName)
                    <flux:select.option value="{{ $codeId }}">{{ $codeName }}</flux:select.option>
                @endforeach
            </flux:select>
            <p class="mt-1 text-xs text-zinc-500">The snippet’s header code goes before &lt;/head&gt; and its footer code before &lt;/body&gt;.</p>
        </flux:field>
    @else
        <p class="text-sm text-zinc-500">
            No snippets yet. Add one in
            <a href="{{ route('admin.env') }}?tab=custom-code" class="text-primary hover:underline">Developer Tools → Header & Footer Code</a>.
        </p>
    @endif
</x-admin-section-card>
