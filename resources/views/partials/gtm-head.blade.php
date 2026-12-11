{{-- Google Tag Manager: the container ID is set in Admin → Company Settings → Tracking & analytics. --}}
@if ($gtmId = $settings->gtm_id ?? null)
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
    </script>
    <script async src="https://www.googletagmanager.com/gtm.js?id={{ urlencode($gtmId) }}"></script>
@endif
