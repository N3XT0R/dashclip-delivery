<x-filament-panels::page>
    <x-filament::section :heading="__('distribution.simulation.scenario')" :description="__('distribution.simulation.intro')">
        @if ($channels === [])
            <p class="text-sm">{{ __('distribution.simulation.no_channels') }}</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($channels as $id => $name)
                    <label class="grid gap-2 text-sm font-medium">
                        {{ $name }}
                        <x-filament::input.wrapper>
                            <x-filament::input type="number" min="0" wire:model="quotas.{{ $id }}" />
                        </x-filament::input.wrapper>
                    </label>
                @endforeach
            </div>
            <div class="mt-4">
                <x-filament::button wire:click="simulate" icon="heroicon-o-play">
                    {{ __('distribution.simulation.run') }}
                </x-filament::button>
            </div>
        @endif
    </x-filament::section>

    @if ($comparison !== null)
        <x-filament::section :heading="__('distribution.simulation.result')" :description="__('distribution.simulation.data_at', ['time' => $comparison['data_at']])">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="font-normal">{{ __('distribution.channel') }}</th>
                            <th class="text-end font-normal">{{ __('distribution.simulation.quota_now') }}</th>
                            <th class="text-end font-normal">{{ __('distribution.simulation.quota_scenario') }}</th>
                            <th class="text-end font-normal">{{ __('distribution.simulation.offers_now') }}</th>
                            <th class="text-end font-normal">{{ __('distribution.simulation.offers_scenario') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comparison['channels'] as $row)
                            <tr>
                                <td>{{ $row['name'] }}</td>
                                <td class="text-end tabular-nums">{{ $row['quota'] }}</td>
                                <td class="text-end tabular-nums">{{ $row['scenario_quota'] }}</td>
                                <td class="text-end tabular-nums">{{ $row['current'] }}</td>
                                <td @class(['text-end tabular-nums', 'font-semibold' => $row['current'] !== $row['scenario']])>{{ $row['scenario'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tbody class="border-t border-gray-200 dark:border-white/10">
                        @foreach ($comparison['totals'] as $outcome => $counts)
                            <tr>
                                <td colspan="3">{{ __('distribution.simulation.outcomes.' . $outcome) }}</td>
                                <td class="text-end tabular-nums">{{ $counts['current'] }}</td>
                                <td @class(['text-end tabular-nums', 'font-semibold' => $counts['current'] !== $counts['scenario']])>{{ $counts['scenario'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">{{ __('distribution.simulation.deviation') }}</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
