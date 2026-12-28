<x-email-layout :title="$subject ?? config('app.name')" :message="$message ?? null">
<h1 style="margin:0 0 16px 0; font-size:20px; font-weight:700;">
    {{ __('mails.offers_expiring.headline') }}
</h1>

<p>
    {{ __('mails.offers_expiring.greeting', ['name' => $user->name]) }}
</p>

<p>
    {{ trans_choice('mails.offers_expiring.intro', $count, ['count' => $count, 'channel' => $channelName, 'hours' => $hours]) }}
</p>

@if ($watchlist !== [])
    <p><strong>{{ __('mails.offers_expiring.watchlist') }}</strong></p>
    <ul>
        @foreach ($watchlist as $title)
            <li>{{ $title }}</li>
        @endforeach
    </ul>
@endif

@if ($url !== null)
    <p><x-email-button :url="$url">{{ __('mails.offers_expiring.button') }}</x-email-button></p>
@endif

<p style="font-size:13px; color:#6b7280;">
    {{ __('mails.offers_expiring.opt_out_hint') }}
</p>

<p style="margin:24px 0 0 0;">
    {!! __('mails.offers_expiring.signature', ['app' => config('app.name')]) !!}
</p>
</x-email-layout>
