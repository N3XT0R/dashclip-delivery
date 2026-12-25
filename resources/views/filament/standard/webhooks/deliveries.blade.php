<div class="text-sm">
    @if ($deliveries->isEmpty())
        <p class="text-gray-500 dark:text-gray-400">{{ __('webhooks.no_deliveries') }}</p>
    @else
        <table class="w-full text-start">
            <thead>
                <tr class="text-gray-500 dark:text-gray-400">
                    <th class="py-1 text-start">{{ __('webhooks.deliveries.time') }}</th>
                    <th class="py-1 text-start">{{ __('webhooks.deliveries.event') }}</th>
                    <th class="py-1 text-start">{{ __('webhooks.deliveries.status') }}</th>
                    <th class="py-1 text-start">{{ __('webhooks.deliveries.attempts') }}</th>
                    <th class="py-1 text-start">{{ __('webhooks.deliveries.response') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($deliveries as $delivery)
                    <tr class="border-t border-gray-200 align-top dark:border-white/10">
                        <td class="py-1 tabular-nums">{{ $delivery->created_at?->format('d.m.Y H:i') }}</td>
                        <td class="py-1"><code>{{ $delivery->event }}</code></td>
                        <td class="py-1">{{ $delivery->status->label() }}</td>
                        <td class="py-1 tabular-nums">{{ $delivery->attempts }}</td>
                        <td class="py-1">
                            {{ $delivery->response_status ?? '-' }}
                            @if ($delivery->last_error)
                                <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $delivery->last_error }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
