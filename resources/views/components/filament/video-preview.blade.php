<div @if($shouldPoll) wire:poll.5s @endif>
    @if ($previewUrl)
        <video controls preload="none" playsinline width="100%">
            <source src="{{ $previewUrl }}" type="video/mp4">
            Your browser does not support the video tag.
        </video>
    @else
        <img
            src="{{ asset('images/status/no_preview.jpg') }}"
            alt="{{ __('general.messages.no_preview_available') }}"
            class="rounded"
        >
    @endif
</div>
