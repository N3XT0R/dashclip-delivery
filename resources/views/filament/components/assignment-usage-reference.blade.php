@php($usageAssignment = $assignment ?? $getRecord())
<div>
    @if ($usageAssignment->usage_reference !== null)
        <p>{{ $usageAssignment->usage_reference }}</p>
    @endif
    @if ($usageAssignment->usage_video_url !== null)
        <a href="{{ $usageAssignment->usage_video_url }}" target="_blank" rel="noopener noreferrer">{{ __('my_offers.usage.video_url') }}</a>
    @endif
    @if ($usageAssignment->usage_reference === null && $usageAssignment->usage_video_url === null)
        —
    @endif
</div>
