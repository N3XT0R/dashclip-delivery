<div class="grid gap-2 px-4 pt-4 empty:hidden md:px-6 lg:px-8">
    @foreach ($announcements as $announcement)
        <x-filament::callout
            wire:key="announcement-{{ $announcement['id'] }}"
            :color="$announcement['color']"
            :icon="$announcement['icon']"
            role="{{ $announcement['color'] === 'warning' ? 'alert' : 'status' }}"
        >
            <x-slot name="description">
                <span class="sr-only">{{ $announcement['level'] }}:</span>
                {{ $announcement['text'] }}
                @if ($announcement['url'] !== null)
                    <x-filament::link :href="$announcement['url']" target="_blank" rel="noopener noreferrer">
                        {{ __('announcements.more') }}
                    </x-filament::link>
                @endif
            </x-slot>
            <x-slot name="controls">
                <x-filament::icon-button
                    color="gray"
                    icon="heroicon-m-x-mark"
                    :label="__('announcements.dismiss')"
                    wire:click="dismiss({{ $announcement['id'] }})"
                />
            </x-slot>
        </x-filament::callout>
    @endforeach
</div>
