<div class="flex flex-wrap items-center gap-4">
    @foreach ($links as $link)
        <span class="flex items-center gap-2" wire:key="help-{{ $link['id'] }}">
            @if ($link['isNew'])
                <x-filament::badge color="success">{{ __('help.new') }}</x-filament::badge>
            @endif
            <x-filament::link
                :href="$link['url']"
                color="gray"
                size="sm"
                icon="heroicon-m-question-mark-circle"
                target="_blank"
                rel="noopener"
            >{{ $link['title'] }}</x-filament::link>
            @if ($link['isNew'])
                <x-filament::icon-button
                    color="gray"
                    size="sm"
                    icon="heroicon-m-x-mark"
                    :label="__('help.dismiss', ['title' => $link['title']])"
                    wire:click="dismiss({{ $link['id'] }})"
                />
            @endif
        </span>
    @endforeach
</div>
