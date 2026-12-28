<x-email-layout :title="$subject ?? config('app.name')" :message="$message ?? null">
<h1 style="margin:0 0 16px 0; font-size:20px; font-weight:700;">
    {{ trans_choice('mails.video_downloaded.subject', count($downloads), ['count' => count($downloads)]) }}
</h1>

<p>
    {{ __('mails.video_downloaded.greeting', ['name' => $user->name]) }}
</p>

<p>
    {{ trans_choice('mails.video_downloaded.intro', count($downloads)) }}
</p>

<ul>
    @foreach ($downloads as $download)
        <li>
            @if ($download->url !== null)
                <a href="{{ $download->url }}">{{ $download->title }}</a>
            @else
                {{ $download->title }}
            @endif
            – {{ $download->channel }}
        </li>
    @endforeach
</ul>

@if ($overviewUrl !== null)
    <p><x-email-button :url="$overviewUrl">{{ __('mails.video_downloaded.button') }}</x-email-button></p>
@endif

<p style="font-size:13px; color:#6b7280;">
    {{ __('mails.video_downloaded.opt_out_hint') }}
</p>

<p style="margin:24px 0 0 0;">
    {!! __('mails.video_downloaded.signature', ['app' => config('app.name')]) !!}
</p>
</x-email-layout>
