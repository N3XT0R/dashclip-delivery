@php
    $suggestions = $this->sceneSuggestions;
    $previewUrl = $suggestions === [] ? null : $this->sceneSuggestionPreviewUrl();
@endphp

<div
    class="space-y-3"
    x-data="{
        until: null,
        play(start, end) {
            const video = this.$refs.scenePreview;
            if (!video) return;
            this.until = end;
            video.currentTime = start;
            video.play();
        },
        stopAtEnd() {
            const video = this.$refs.scenePreview;
            if (this.until !== null && video.currentTime >= this.until) {
                video.pause();
                this.until = null;
            }
        },
    }"
>
    @if ($this->sceneAnalysisNotice)
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $this->sceneAnalysisNotice }}</p>
    @endif

    @if ($suggestions !== [])
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ __('scene_suggestions.intro', ['count' => count($suggestions), 'seconds' => number_format(($this->sceneAnalysisMs ?? 0) / 1000, 1, ',', '.')]) }}
        </p>

        @if ($previewUrl)
            <video x-ref="scenePreview" src="{{ $previewUrl }}" preload="metadata" controls muted
                   x-on:timeupdate="stopAtEnd()" class="w-full max-w-xl rounded-lg"></video>
        @endif

        <ul class="divide-y divide-gray-200 rounded-lg border border-gray-200 dark:divide-white/10 dark:border-white/10">
            @foreach ($suggestions as $index => $suggestion)
                <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2" wire:key="scene-{{ $index }}-{{ $suggestion['start'] }}">
                    <span class="text-sm font-medium tabular-nums">
                        {{ \App\Filament\Standard\Resources\VideoResource\Pages\CreateVideo::formatSceneTime($suggestion['start']) }}
                        &ndash;
                        {{ \App\Filament\Standard\Resources\VideoResource\Pages\CreateVideo::formatSceneTime($suggestion['end']) }}
                    </span>
                    <span class="flex gap-2">
                        @if ($previewUrl)
                            <x-filament::button size="xs" color="gray" icon="heroicon-m-play"
                                                x-on:click="play({{ $suggestion['start'] }}, {{ $suggestion['end'] }})">
                                {{ __('scene_suggestions.play') }}
                            </x-filament::button>
                        @endif
                        <x-filament::button size="xs" wire:click="applySceneSuggestion({{ $index }})">
                            {{ __('scene_suggestions.apply') }}
                        </x-filament::button>
                        <x-filament::button size="xs" color="gray" wire:click="dismissSceneSuggestion({{ $index }})">
                            {{ __('scene_suggestions.dismiss') }}
                        </x-filament::button>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
