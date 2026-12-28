<x-filament-panels::page>
    <label class="grid gap-2 text-sm font-medium">
        {{ __('help.search.label') }}
        <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
            <x-filament::input type="search" maxlength="100" wire:model.live.debounce.400ms="term" />
        </x-filament::input.wrapper>
    </label>

    <div class="space-y-2" aria-live="polite">
        @if ($isSearching)
            <p class="text-sm">{{ trans_choice('help.search.count', count($hits), ['count' => count($hits)]) }}</p>
        @endif

        @foreach ($hits as $hit)
            <x-filament::section>
                <x-filament::link :href="$hit->url" target="_blank" rel="noopener">{{ $hit->title }}</x-filament::link>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $hit->source }}</p>
                <p class="text-sm">{{ $hit->excerpt }}</p>
            </x-filament::section>
        @endforeach
    </div>

    <p class="text-sm">
        <x-filament::link :href="$site" target="_blank" rel="noopener">{{ __('help.search.all') }}</x-filament::link>
    </p>
</x-filament-panels::page>
