<x-filament-panels::page>
    <h2 class="text-xl font-semibold">{{ __('year_review.title', ['year' => $review->year]) }}</h2>

    <label class="grid max-w-xs gap-2 text-sm font-medium">
        {{ __('year_review.year') }}
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live.number="year">
                @foreach ($years as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </label>

    @if ($review->isEmpty())
        <x-filament::section>
            <p class="text-sm">{{ __('year_review.empty', ['year' => $review->year]) }}</p>
        </x-filament::section>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('year_review.metrics.submitted') }}</p>
                <p class="text-3xl font-semibold">{{ $review->statistics->totals['submitted'] }}</p>
            </x-filament::section>
            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('year_review.metrics.channels') }}</p>
                <p class="text-3xl font-semibold">{{ $review->channelsReached() }}</p>
            </x-filament::section>
            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('year_review.metrics.downloaded') }}</p>
                <p class="text-3xl font-semibold">{{ $review->statistics->totals['downloaded'] }}</p>
            </x-filament::section>
            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('year_review.metrics.publications') }}</p>
                <p class="text-3xl font-semibold">{{ $review->publications }}</p>
            </x-filament::section>
        </div>

        <x-filament::section :heading="__('year_review.months.heading')">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th class="py-2 pe-4 text-start font-semibold">{{ __('year_review.months.month') }}</th>
                            @foreach (['submitted', 'offered', 'downloaded'] as $metric)
                                <th class="py-2 pe-4 text-end font-semibold">{{ __('statistics.metrics.'.$metric) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($review->months as $month)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-2 pe-4">{{ __('year_review.months.names.'.$month['month']) }}</td>
                                @foreach (['submitted', 'offered', 'downloaded'] as $metric)
                                    <td class="py-2 pe-4 text-end tabular-nums">{{ $month[$metric] }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        @if ($review->statistics->channels !== [])
            <x-filament::section :heading="__('statistics.channels.heading')">
                <ul class="space-y-1 text-sm">
                    @foreach ($review->statistics->channels as $channel)
                        <li class="flex justify-between gap-4">
                            <span>{{ $channel['channel'] }}</span>
                            <span class="tabular-nums">{{ __('year_review.channel_line', ['offered' => $channel['offered'], 'downloaded' => $channel['downloaded']]) }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    @endif

    <div class="space-y-2 text-sm text-gray-500 dark:text-gray-400">
        <p>{{ __('year_review.counting') }}</p>
        <p>{{ __('year_review.publications') }}</p>
    </div>
</x-filament-panels::page>
