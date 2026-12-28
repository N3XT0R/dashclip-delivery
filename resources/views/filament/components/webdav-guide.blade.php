@php
    $columns = App\Services\InfoCsvValidationService::COLUMNS;
    $categories = implode(', ', app(App\Repository\EventCategoryRepository::class)->options());
@endphp

<x-filament::section
    icon="heroicon-o-information-circle"
    collapsible
    :collapsed="$collapsed ?? false"
    :heading="__('webdav.guide.heading')"
    :description="__('webdav.guide.description')"
    class="dc-webdav-guide"
>
    <div class="space-y-6 text-sm">
        <ol class="list-decimal space-y-2 ps-5">
            @foreach (['account', 'connect', 'zip', 'upload'] as $step)
                <li>{{ __('webdav.guide.steps.'.$step) }}</li>
            @endforeach
        </ol>

        <div class="space-y-3">
            <h3 class="text-base font-semibold">{{ __('webdav.guide.csv.heading') }}</h3>
            <p>{{ __('webdav.guide.csv.intro') }}</p>

            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th class="py-2 pe-4 text-start font-semibold">{{ __('webdav.guide.csv.columns.column') }}</th>
                            <th class="py-2 pe-4 text-start font-semibold">{{ __('webdav.guide.csv.columns.required') }}</th>
                            <th class="py-2 pe-4 text-start font-semibold">{{ __('webdav.guide.csv.columns.meaning') }}</th>
                            <th class="py-2 text-start font-semibold">{{ __('webdav.guide.csv.columns.example') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($columns as $column)
                            <tr class="border-b border-gray-100 align-top dark:border-white/5">
                                <td class="py-2 pe-4"><code>{{ $column }}</code></td>
                                <td class="py-2 pe-4">{{ $column === 'filename' ? __('webdav.guide.csv.yes') : __('webdav.guide.csv.no') }}</td>
                                <td class="py-2 pe-4">{{ __('webdav.guide.csv.fields.'.$column, ['categories' => $categories]) }}</td>
                                <td class="py-2">
                                    @if (filled(__('webdav.guide.csv.examples.'.$column)))
                                        <code>{{ __('webdav.guide.csv.examples.'.$column) }}</code>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <x-filament::button
            tag="a"
            :href="asset(__('webdav.guide.example_file'))"
            :download="basename(__('webdav.guide.example_file'))"
            icon="heroicon-o-arrow-down-tray"
            color="gray"
        >
            {{ __('webdav.guide.download') }}
        </x-filament::button>
    </div>
</x-filament::section>
