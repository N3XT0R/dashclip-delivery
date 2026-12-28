<link rel="manifest" href="{{ asset('manifest.json') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/icons/apple-touch-icon.png') }}">
<meta name="apple-mobile-web-app-title" content="DashClip">
<meta name="theme-color" content="#04131e">
<style>
    @media (pointer: coarse) {
        .dashclip-range::-webkit-slider-thumb { width: 2rem; height: 2rem; }
        .dashclip-range::-moz-range-thumb { width: 2rem; height: 2rem; }
    }
</style>
<script>
    if ('serviceWorker' in navigator) navigator.serviceWorker.register('/share-worker.js').catch(() => {});
</script>
