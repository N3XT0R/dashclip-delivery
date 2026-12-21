<div class="p-4">
    @if (!$offer)
        <x-filament::button icon="heroicon-o-play-circle" wire:click="reviewOffer({{ $position }})">
            {{ __('my_offers.review.start') }}
        </x-filament::button>
    @else
        <section
            wire:key="review-{{ $offer->getKey() }}-{{ $position }}"
            tabindex="-1"
            x-init="$nextTick(() => $el.focus({ preventScroll: true }))"
            x-data="{
                offerKey: @js((string) $offer->getKey()),
                stop() { this.$root.querySelector('video')?.pause() },
                destroy() { this.stop() }
            }"
            x-on:keydown.window="if (!$wire.mountedActions.length) window.dashclipOfferReview.handleKey($event, $root)"
            class="space-y-4"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div aria-live="polite">
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('my_offers.review.position', ['position' => $position, 'total' => $total]) }}
                    </p>
                    <h3 class="font-semibold wrap-anywhere">{{ $offer->video->original_name }}</h3>
                </div>
                <x-filament::button color="gray" x-on:click="stop()" wire:click="reviewOffer(null)">
                    {{ __('my_offers.review.close') }}
                </x-filament::button>
            </div>
            <div class="mx-auto max-w-3xl overflow-hidden rounded-lg bg-black [&_video]:max-h-[50vh]">
                <x-filament.video-preview :record="$offer" />
            </div>
            <div class="flex flex-wrap justify-center gap-2">
                <x-filament::button
                    data-review-action="previous"
                    color="gray"
                    :disabled="$position === 1"
                    x-on:click="stop()"
                    wire:click="reviewOffer({{ $position - 1 }})"
                >
                    ← {{ __('my_offers.review.previous') }}
                </x-filament::button>
                <x-filament::button
                    data-review-action="play"
                    color="gray"
                    x-init="$el.disabled = !$root.querySelector('video')"
                    x-on:click="window.dashclipOfferReview.togglePlayback($root)"
                >
                    {{ __('my_offers.review.play') }} · <kbd>{{ __('my_offers.review.space') }}</kbd>
                </x-filament::button>
                <x-filament::button
                    data-review-action="next"
                    color="gray"
                    :disabled="$position === $total"
                    x-on:click="stop()"
                    wire:click="reviewOffer({{ $position + 1 }})"
                >
                    {{ __('my_offers.review.next') }} →
                </x-filament::button>
            </div>
            <div class="flex flex-wrap justify-center gap-2">
                <x-filament::button
                    data-review-action="select"
                    x-bind:aria-pressed="isRecordSelected(offerKey)"
                    x-on:click="toggleSelectedRecord(offerKey)"
                >
                    <span x-show="!isRecordSelected(offerKey)">{{ __('my_offers.review.select') }}</span>
                    <span x-cloak x-show="isRecordSelected(offerKey)">{{ __('my_offers.review.remove') }}</span>
                    · <kbd>D</kbd>
                </x-filament::button>
                <x-filament::button
                    color="success"
                    x-bind:disabled="!getSelectedRecordsCount()"
                    x-on:click="stop(); mountAction('download_selected', {}, { table: true, bulk: true })"
                >
                    {{ __('my_offers.review.zip') }} (<span x-text="getSelectedRecordsCount()"></span>)
                </x-filament::button>
                <x-filament::button
                    data-review-action="return"
                    color="danger"
                    outlined
                    x-on:click="stop(); mountAction('return', {}, { table: true, recordKey: offerKey })"
                >
                    {{ __('my_offers.review.return') }} · <kbd>R</kbd>
                </x-filament::button>
            </div>
        </section>
    @endif
</div>
