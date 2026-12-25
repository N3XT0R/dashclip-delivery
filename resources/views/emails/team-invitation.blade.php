<x-email-layout :title="$subject ?? config('app.name')" :message="$message ?? null">
<h1 style="font-size:20px; font-weight:700; margin:0 0 16px;">{{ __('teams.mail.heading', ['team' => $teamName]) }}</h1>
<p>{{ $inviterName ? __('teams.mail.intro_by', ['name' => $inviterName, 'team' => $teamName]) : __('teams.mail.intro', ['team' => $teamName]) }}</p>
<p>{{ __('teams.mail.explanation') }}</p>
<p>
    <x-email-button :url="$acceptUrl">{{ __('teams.mail.button') }}</x-email-button>
</p>
<p style="color:#6b7280; font-size:13px;">{{ __('teams.mail.expires', ['date' => $expiresAt]) }}</p>
<p style="margin:24px 0 0 0;">{{ __('teams.mail.signature', ['app' => config('app.name')]) }}</p>
</x-email-layout>
