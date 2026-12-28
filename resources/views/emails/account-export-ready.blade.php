<x-email-layout :title="$subject ?? config('app.name')" :message="$message ?? null">
<h1 style="margin:0 0 16px 0; font-size:20px; font-weight:700;">
    {{ __('mails.account_export_ready.subject') }}
</h1>

<p>
    {{ __('mails.account_export_ready.greeting', ['name' => $user->name]) }}
</p>

<p>
    {{ __('mails.account_export_ready.intro', ['hours' => $hours]) }}
</p>

<p><x-email-button :url="$url">{{ __('mails.account_export_ready.button') }}</x-email-button></p>

<p style="font-size:13px; color:#6b7280;">
    {{ __('mails.account_export_ready.not_requested') }}
</p>

<p style="margin:24px 0 0 0;">
    {!! __('mails.account_export_ready.signature', ['app' => config('app.name')]) !!}
</p>
</x-email-layout>
