<x-email-layout :title="$subject ?? config('app.name')" :message="$message ?? null">
<h1 style="margin:0 0 16px 0; font-size:20px; font-weight:700;">
    {{ __('mails.usage_shared.subject') }}
</h1>

<p>
    {{ __('mails.usage_shared.greeting', ['name' => $user->name]) }}
</p>

<p>
    {{ __('mails.usage_shared.intro', ['title' => $title, 'channel' => $channelName]) }}
</p>

@if ($reference !== null)
    <p><strong>{{ $reference }}</strong></p>
@endif

@if ($videoUrl !== null)
    <p><a href="{{ $videoUrl }}" rel="noopener noreferrer">{{ $videoUrl }}</a></p>
@endif

@if ($historyUrl !== null)
    <p><x-email-button :url="$historyUrl">{{ __('mails.usage_shared.button') }}</x-email-button></p>
@endif

<p style="font-size:13px; color:#6b7280;">
    {{ __('mails.usage_shared.opt_out_hint') }}
</p>

<p style="margin:24px 0 0 0;">
    {!! __('mails.usage_shared.signature', ['app' => config('app.name')]) !!}
</p>
</x-email-layout>
