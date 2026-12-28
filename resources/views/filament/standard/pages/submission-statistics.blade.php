<x-filament-panels::page>
    {{ $this->form }}

    @if ($statistics->isEmpty())
        <x-filament::section>
            <p class="text-sm">{{ __('statistics.empty') }}</p>
        </x-filament::section>
    @else
        <div class="grid gap-4 md:grid-cols-3">
            @foreach (['submitted', 'offered', 'downloaded'] as $metric)
                <x-filament::section>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('statistics.metrics.'.$metric) }}</p>
                    <p class="text-3xl font-semibold">{{ $statistics->totals[$metric] }}</p>
                </x-filament::section>
            @endforeach
        </div>

        <x-filament::section :heading="__('statistics.weeks.heading')">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th scope="col" class="py-2 pe-4 text-start font-semibold">{{ __('statistics.weeks.week') }}</th>
                            @foreach (['submitted', 'offered', 'downloaded'] as $metric)
                                <th scope="col" class="py-2 pe-4 text-end font-semibold">{{ __('statistics.metrics.'.$metric) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($statistics->weeks as $week)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pe-4">
                                    {{ __('statistics.weeks.from', ['date' => $week['label']]) }}
                                </td>
                                @foreach (['submitted', 'offered', 'downloaded'] as $metric)
                                    <td class="py-2 pe-4 text-end tabular-nums">{{ $week[$metric] }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('statistics.channels.heading')">
            @if ($statistics->channels === [])
                <p class="text-sm">{{ __('statistics.channels.none') }}</p>
            @else
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th scope="col" class="py-2 pe-4 text-start font-semibold">{{ __('statistics.channels.channel') }}</th>
                            <th scope="col" class="py-2 pe-4 text-end font-semibold">{{ __('statistics.metrics.offered') }}</th>
                            <th scope="col" class="py-2 pe-4 text-end font-semibold">{{ __('statistics.metrics.downloaded') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($statistics->channels as $channel)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pe-4">{{ $channel['channel'] }}</td>
                                <td class="py-2 pe-4 text-end tabular-nums">{{ $channel['offered'] }}</td>
                                <td class="py-2 pe-4 text-end tabular-nums">{{ $channel['downloaded'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-filament::section>
    @endif

    <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('statistics.counting') }}</p>
</x-filament-panels::page>
