<div class="space-y-4 text-sm">
    <p>{{ __('webhooks.secret.intro') }}</p>
    <code class="block break-all rounded-lg bg-gray-100 p-3 font-mono dark:bg-white/5" data-webhook-secret>{{ $secret }}</code>
    <div class="space-y-2">
        <p class="font-medium">{{ __('webhooks.secret.verify_heading') }}</p>
        <ol class="list-decimal space-y-1 ps-5">
            <li>{{ __('webhooks.secret.verify_step_header') }} <code>X-Dashclip-Signature: t=&lt;timestamp&gt;,v1=&lt;signature&gt;</code></li>
            <li>{{ __('webhooks.secret.verify_step_compute') }} <code>HMAC-SHA256(secret, timestamp + "." + body)</code></li>
            <li>{{ __('webhooks.secret.verify_step_compare') }}</li>
            <li>{{ __('webhooks.secret.verify_step_dedupe') }} <code>X-Dashclip-Delivery</code></li>
        </ol>
    </div>
</div>
