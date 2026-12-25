<div class="space-y-2 text-sm">
    <p class="font-medium">{{ __('webhooks.test.payload_heading') }}</p>
    <pre class="max-h-72 overflow-auto rounded-lg bg-gray-100 p-3 font-mono text-xs dark:bg-white/5" data-webhook-test-payload>{{ json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    <p class="text-gray-500 dark:text-gray-400">{{ __('webhooks.test.payload_hint') }}</p>
</div>
