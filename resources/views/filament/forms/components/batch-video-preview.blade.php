@if ($url !== null)
    <div
        class="space-y-3"
        x-data="{
            mark(field) {
                const second = Math.floor(this.$refs.preview.currentTime);
                const time = [Math.floor(second / 60), second % 60].map(part => String(part).padStart(2, '0')).join(':');
                $wire.$set('data.videos.' + @js($key) + '.' + field, time);
            },
        }"
    >
        <video
            x-ref="preview"
            src="{{ $url }}"
            preload="metadata"
            controls
            playsinline
            aria-label="{{ $name }}"
            class="max-h-72 w-full rounded-lg bg-black"
        ></video>
        <div class="flex flex-wrap gap-2">
            <x-filament::button size="sm" color="gray" x-on:click="mark('start_sec')">
                {{ __('upload_batch.videos.mark_start') }}
            </x-filament::button>
            <x-filament::button size="sm" color="gray" x-on:click="mark('end_sec')">
                {{ __('upload_batch.videos.mark_end') }}
            </x-filament::button>
        </div>
    </div>
@endif
