<div>
    @if ($reference !== null)
        <p>{{ $reference }}</p>
    @endif
    @if ($videoUrl !== null)
        <a href="{{ $videoUrl }}" target="_blank" rel="noopener noreferrer">{{ __('my_offers.usage.video_url') }}</a>
    @endif
    @if ($reference === null && $videoUrl === null)
        —
    @endif
</div>
