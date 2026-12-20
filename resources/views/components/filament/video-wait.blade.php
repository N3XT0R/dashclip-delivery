<x-filament::section :heading="__('ingest.wait.heading')" icon="heroicon-o-clock" compact>
    @if ($since)
        <p>{{ __('ingest.wait.since', ['time' => $since]) }}</p>
    @endif
    @if ($checkedAt)
        <p>{{ __('ingest.wait.checked', ['time' => $checkedAt]) }}</p>
    @endif
    <p>{{ $reason }}</p>
    <p>{{ __('ingest.wait.next', ['time' => $nextRun]) }}</p>
</x-filament::section>
