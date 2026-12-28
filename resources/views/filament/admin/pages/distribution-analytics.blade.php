<x-filament-panels::page>
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="grid gap-2 text-sm font-medium">
            {{ __('distribution.period') }}
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live.number="weeks">
                    @foreach ($periods as $period)
                        <option value="{{ $period }}">{{ __('distribution.weeks', ['count' => $period]) }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
        <label class="grid gap-2 text-sm font-medium">
            {{ __('distribution.channel') }}
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live.number="channel">
                    <option value="0">{{ __('distribution.all') }}</option>
                    @foreach ($channels as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </label>
    </div>

    <div class="space-y-2 text-sm text-gray-600 dark:text-gray-300">
        <p>{{ __('distribution.timing') }}</p>
        <p>{{ __('distribution.limits') }}</p>
        <p>{{ __('distribution.profile_hint') }}</p>
    </div>

    @forelse ($runs as $run)
        <x-filament::section wire:key="distribution-{{ $run['id'] }}">
            <x-slot name="heading">{{ __('distribution.run', ['id' => $run['id'], 'end' => $run['end']]) }}</x-slot>
            <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('distribution.total') }}</dt>
                    <dd class="text-xl font-semibold">{{ $run['assigned'] }}</dd>
                </div>
                @if ($run['summary'])
                    @foreach (['waiting', 'week', 'oldest'] as $metric)
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('distribution.' . $metric) }}</dt>
                            <dd class="text-xl font-semibold">
                                @if ($metric === 'oldest')
                                    {{ $run['summary']['hours'] === null ? '–' : __('distribution.hours', ['count' => $run['summary']['hours']]) }}
                                @else
                                    {{ $run['summary'][$metric] }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                @endif
            </dl>
            @if (!$run['summary'])
                <p class="mt-4 text-sm">{{ __('distribution.legacy') }}</p>
            @elseif (!$run['rows'])
                <p class="mt-4 text-sm">{{ __('distribution.none') }}</p>
            @else
                <div class="mt-5 overflow-x-auto">
                    <table class="w-full text-start text-sm whitespace-nowrap tabular-nums">
                        <caption class="sr-only">{{ __('distribution.run', ['id' => $run['id'], 'end' => $run['end']]) }}</caption>
                        <thead>
                            <tr class="bg-gray-50 dark:bg-white/5">
                                @foreach (['channel', 'pool', 'places', 'assigned', 'preferred', 'rotation', 'matched', 'excluded', 'usage'] as $column)
                                    <th scope="col" class="px-3 py-2 {{ $loop->index < 2 ? 'text-start' : 'text-end' }}">{{ __('distribution.' . $column) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                            @foreach ($run['rows'] as $row)
                                <tr>
                                    <th scope="row" class="px-3 py-3 text-start font-medium">
                                        {{ $row['channel'] }}
                                        @if ($row['paused'])
                                            <x-filament::badge color="warning">{{ __('distribution.paused') }}</x-filament::badge>
                                        @endif
                                    </th>
                                    <td class="px-3 py-3">{{ $row['team'] === null ? __('distribution.regular') : __('distribution.team', ['name' => $row['team']]) }}</td>
                                    <td class="px-3 py-3 text-end">{{ $row['places'] ?? __('distribution.unlimited') }}</td>
                                    @foreach (['assigned', 'preferred', 'rotation'] as $metric)
                                        <td class="px-3 py-3 text-end">{{ $row[$metric] }}</td>
                                    @endforeach
                                    @foreach (['matched', 'excluded'] as $metric)
                                        <td class="px-3 py-3 text-end">{{ $row[$metric] ?? '–' }}</td>
                                    @endforeach
                                    <td class="px-3 py-3 text-end font-semibold">{{ $row['usage'] === null ? '–' : $row['usage'] . '%' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @empty
        <x-filament::section>{{ __('distribution.empty') }}</x-filament::section>
    @endforelse

    <x-filament::section :heading="__('offer_returns.summary.heading')" :description="__('offer_returns.summary.description')">
        @if ($returnReasons === [])
            <p class="text-sm">{{ __('offer_returns.summary.empty') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr>
                            <th scope="col" class="px-3 py-2 text-start">{{ __('offer_returns.summary.channel') }}</th>
                            <th scope="col" class="px-3 py-2 text-start">{{ __('offer_returns.summary.reason') }}</th>
                            <th scope="col" class="px-3 py-2 text-end">{{ __('offer_returns.summary.returns') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($returnReasons as $row)
                            <tr>
                                <th scope="row" class="px-3 py-3 text-start font-medium">{{ $row['channel'] }}</th>
                                <td class="px-3 py-3">{{ $row['reason'] }}</td>
                                <td class="px-3 py-3 text-end tabular-nums">{{ $row['returns'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
