<x-email-layout :title="$subject ?? config('app.name')" :message="$message ?? null">
<h1 style="margin:0 0 16px 0; font-size:20px; font-weight:700;">
    {{ __('mails.webdav_upload_rejected.headline') }}
</h1>

<p>{{ __('mails.webdav_upload_rejected.greeting', ['name' => $user->name]) }}</p>

<p>{{ __('mails.webdav_upload_rejected.intro', ['archive' => $archive]) }}</p>

<p>{{ __('mails.webdav_upload_rejected.problems') }}</p>

<ul>
    @foreach ($messages as $problemMessage)
        <li>{{ $problemMessage }}</li>
    @endforeach
</ul>

<p>{{ __('mails.webdav_upload_rejected.retry') }}</p>

<p><x-email-button :url="$exampleUrl">{{ __('mails.webdav_upload_rejected.button') }}</x-email-button></p>

<p style="margin:24px 0 0 0;">
    {!! __('mails.webdav_upload_rejected.signature', ['app' => config('app.name')]) !!}
</p>
</x-email-layout>
