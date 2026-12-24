<x-filament-widgets::widget>
    <x-filament::section
        icon="heroicon-o-document-check"
        :heading="__('webdav.csv_check.heading')"
        :description="__('webdav.csv_check.description')"
    >
        <form wire:submit="check" class="space-y-4">
            {{ $this->form }}

            <x-filament::button type="submit" icon="heroicon-o-check-badge">
                {{ __('webdav.csv_check.submit') }}
            </x-filament::button>
        </form>

        @if ($problems !== null)
            <div class="mt-4 space-y-2 text-sm" role="status">
                @if ($problems === [])
                    <p class="font-semibold text-success-600 dark:text-success-400">
                        {{ __('webdav.csv_check.valid') }}
                    </p>
                @else
                    <p class="font-semibold text-danger-600 dark:text-danger-400">
                        {{ trans_choice('webdav.csv_check.invalid', count($problems), ['count' => count($problems)]) }}
                    </p>
                    <ul class="list-disc space-y-1 ps-5">
                        @foreach ($problems as $problem)
                            <li>{{ $problem }}</li>
                        @endforeach
                    </ul>
                @endif

                <p class="text-gray-600 dark:text-gray-400">{{ __('webdav.csv_check.after_upload') }}</p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
