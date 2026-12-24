<x-email-layout :title="$subject ?? config('app.name')" :message="$message ?? null">
<h1 style="margin:0 0 16px 0; font-size:20px; font-weight:700;">
    {{ __('mails.weekly_distribution_report.headline', ['week' => $report->week()]) }}
</h1>

<p>{{ __('mails.weekly_distribution_report.greeting', ['name' => $user->name]) }}</p>

<p>{{ __('mails.weekly_distribution_report.period', [
    'from' => $report->from->format('d.m.Y H:i'),
    'until' => $report->until->format('d.m.Y H:i'),
]) }}</p>

<p><strong>{{ __('mails.weekly_distribution_report.status.'.$report->status->value) }}</strong>:
    {{ __('mails.weekly_distribution_report.status_hint.'.$report->status->value, ['step' => $report->failedStep ?? '']) }}</p>

<table role="presentation" style="border-collapse:collapse; margin:16px 0;">
    @foreach ($figures as $figure => $value)
        <tr>
            <td style="padding:4px 16px 4px 0; vertical-align:top;">
                {{ __('mails.weekly_distribution_report.figures.'.$figure) }}<br>
                <span style="font-size:12px; color:#6b7280;">{{ __('mails.weekly_distribution_report.counting.'.$figure) }}</span>
            </td>
            <td style="padding:4px 0; vertical-align:top; font-weight:700;">{{ $value }}</td>
        </tr>
    @endforeach
</table>

<p style="margin:24px 0 0 0;">
    {!! __('mails.weekly_distribution_report.signature', ['app' => config('app.name')]) !!}
</p>
</x-email-layout>
