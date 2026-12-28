<div
    x-data="window.dashclipClipRange(@js($getStatePath()))"
    class="space-y-3"
>
    <input
            type="hidden"
            value="0"
            wire:model.defer="{{ $getStatePath() }}.duration"
    >

    <template x-if="source">
        <div class="space-y-3">
            <video
                x-ref="preview"
                :src="source"
                preload="metadata"
                controls
                class="max-h-72 w-full rounded-lg bg-black"
                x-on:loadedmetadata="loaded($event.target)"
            ></video>

            <div x-show="duration > 0" class="space-y-2">
                <p class="text-sm font-medium">{{ __('filament.video_upload.form.timeline.label') }}</p>
                <div class="relative h-8">
                    <div class="absolute inset-x-0 top-1/2 h-2 -translate-y-1/2 rounded bg-gray-200 dark:bg-white/10"></div>
                    <div
                        class="absolute top-1/2 h-2 -translate-y-1/2 rounded bg-primary-500"
                        :style="`left: ${percent(start)}%; width: ${percent(end) - percent(start)}%`"
                    ></div>
                    <input
                        type="range" min="0" step="1" :max="duration" :value="start"
                        x-on:input="move('start', $event.target.value)"
                        x-on:change="$wire.$refresh()"
                        aria-label="{{ __('filament.video_upload.form.timeline.start') }}"
                        class="dashclip-range pointer-events-none absolute inset-0 w-full appearance-none bg-transparent"
                    >
                    <input
                        type="range" min="0" step="1" :max="duration" :value="end"
                        x-on:input="move('end', $event.target.value)"
                        x-on:change="$wire.$refresh()"
                        aria-label="{{ __('filament.video_upload.form.timeline.end') }}"
                        class="dashclip-range pointer-events-none absolute inset-0 w-full appearance-none bg-transparent"
                    >
                </div>
                <p class="text-sm tabular-nums text-gray-600 dark:text-gray-300">
                    {{ __('filament.video_upload.form.timeline.selection') }}
                    <span x-text="format(start)"></span> - <span x-text="format(end)"></span>
                    (<span x-text="format(end - start)"></span>)
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('filament.video_upload.form.timeline.hint') }}</p>
            </div>
        </div>
    </template>
</div>
