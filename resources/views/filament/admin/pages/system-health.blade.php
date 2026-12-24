@use('Illuminate\Support\Number')

<x-filament-panels::page>
    <p class="text-sm text-gray-500 dark:text-gray-400">
        {{ __('health.measured_at', ['time' => $health->measuredAt->format('d.m.Y H:i:s')]) }}
    </p>

    <x-filament::section :heading="__('health.processes.heading')" :description="__('health.processes.description')">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <th class="py-2 pe-4 text-start font-semibold">{{ __('health.processes.task') }}</th>
                        <th class="py-2 pe-4 text-start font-semibold">{{ __('health.processes.status') }}</th>
                        <th class="py-2 pe-4 text-start font-semibold">{{ __('health.processes.due_at') }}</th>
                        <th class="py-2 pe-4 text-start font-semibold">{{ __('health.processes.succeeded_at') }}</th>
                        <th class="py-2 text-start font-semibold">{{ __('health.processes.next_step') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($health->processes as $process)
                        <tr class="border-b border-gray-100 align-top dark:border-white/5">
                            <td class="py-2 pe-4"><code>{{ $process['task'] }}</code></td>
                            <td class="py-2 pe-4">
                                <x-filament::badge :color="$process['status']->color()">
                                    {{ __('health.status.'.$process['status']->value) }}
                                </x-filament::badge>
                                @if ($process['failed_at'])
                                    <div class="mt-1 text-xs text-gray-500">
                                        {{ __('health.processes.failed_at', ['time' => $process['failed_at']->format('d.m.Y H:i')]) }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-2 pe-4">{{ $process['due_at']->format('d.m.Y H:i') }}</td>
                            <td class="py-2 pe-4">
                                {{ $process['succeeded_at']?->format('d.m.Y H:i') ?? __('health.not_recorded') }}
                            </td>
                            <td class="py-2">{{ __('health.hints.'.$process['status']->value) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div class="grid gap-4 md:grid-cols-2">
        <x-filament::section :heading="__('health.queue.heading')">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-4">
                    <dt>{{ __('health.queue.pending') }}</dt>
                    <dd class="tabular-nums">{{ $health->queue['pending'] ?? __('health.unavailable') }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt>{{ __('health.queue.failed') }}</dt>
                    <dd class="tabular-nums">{{ $health->queue['failed'] ?? __('health.unavailable') }}</dd>
                </div>
            </dl>
            @if (($health->queue['failed'] ?? 0) > 0)
                <p class="mt-3 text-sm text-warning-600 dark:text-warning-400">{{ __('health.hints.failed_jobs') }}</p>
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('health.disks.heading')">
            <ul class="space-y-2 text-sm">
                @foreach ($health->disks as $disk)
                    <li class="flex justify-between gap-4">
                        <span><code>{{ $disk['disk'] }}</code></span>
                        @if ($disk['used_percent'] === null)
                            <span>{{ __('health.unavailable') }}</span>
                        @else
                            <span @class(['tabular-nums', 'font-semibold text-danger-600 dark:text-danger-400' => $disk['warning']])>
                                {{ __('health.disks.usage', [
                                    'percent' => $disk['used_percent'],
                                    'free' => Number::fileSize($disk['free']),
                                    'total' => Number::fileSize($disk['total']),
                                ]) }}
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($health->hasDiskWarning())
                <p class="mt-3 text-sm text-danger-600 dark:text-danger-400">{{ __('health.hints.disk_full') }}</p>
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('health.forecast.heading')" :description="__('health.forecast.description', ['days' => $horizonDays])" class="md:col-span-2">
            @forelse ($forecasts as $forecast)
                <div class="mb-6 last:mb-0">
                    <h3 class="mb-2 text-sm font-semibold"><code>{{ $forecast->disk }}</code></h3>
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:grid-cols-4">
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('health.forecast.stored') }}</dt>
                            <dd class="tabular-nums">{{ Number::fileSize($forecast->storedBytes) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('health.forecast.growth') }}</dt>
                            <dd class="tabular-nums">{{ Number::fileSize($forecast->growthBytes) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('health.forecast.releases') }}</dt>
                            <dd class="tabular-nums">{{ Number::fileSize($forecast->releaseBytes) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('health.forecast.projected_free') }}</dt>
                            <dd @class(['tabular-nums', 'font-semibold text-danger-600 dark:text-danger-400' => $forecast->projectedFreeBytes !== null && $forecast->projectedFreeBytes < 0])>
                                {{ $forecast->projectedFreeBytes === null ? __('health.unavailable') : Number::fileSize(max(0, $forecast->projectedFreeBytes)) }}
                            </dd>
                        </div>
                    </dl>
                    @if ($forecast->isShortHistory)
                        <p class="mt-2 text-sm text-warning-600 dark:text-warning-400">{{ __('health.forecast.short_history', ['days' => $forecast->historyDays]) }}</p>
                    @endif
                    <table class="mt-3 w-full text-left text-sm">
                        <thead class="text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="font-normal">{{ __('health.forecast.week') }}</th>
                                <th class="text-end font-normal">{{ __('health.forecast.added') }}</th>
                                <th class="text-end font-normal">{{ __('health.forecast.released') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($forecast->weeks as $week)
                                <tr>
                                    <td>{{ $week['week'] }}</td>
                                    <td class="text-end tabular-nums">{{ Number::fileSize($week['added']) }}</td>
                                    <td class="text-end tabular-nums">{{ Number::fileSize($week['released']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <p class="text-sm">{{ __('health.forecast.empty') }}</p>
            @endforelse
            <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">{{ __('health.forecast.basis', ['days' => $estimateDays]) }}</p>
        </x-filament::section>
    </div>
</x-filament-panels::page>
