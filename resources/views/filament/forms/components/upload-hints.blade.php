<div class="space-y-3">
    <dl class="flex flex-wrap gap-4 text-sm">
        @foreach ($facts as $label => $value)
            <div>
                <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                <dd class="font-medium tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($hints !== [])
        <x-filament::callout
            color="info"
            icon="heroicon-o-light-bulb"
            :heading="__('upload_hints.heading')"
            role="status"
        >
            <x-slot name="description">
                @foreach ($hints as $hint)
                    <span class="block">
                        {{ $hint->text }}
                        @if ($hint->guideUrl !== null)
                            <x-filament::link :href="$hint->guideUrl" target="_blank" rel="noopener noreferrer">
                                {{ __('upload_hints.guide') }}
                            </x-filament::link>
                        @endif
                    </span>
                @endforeach
                <span class="block">{{ __('upload_hints.optional') }}</span>
            </x-slot>
        </x-filament::callout>
    @endif
</div>
