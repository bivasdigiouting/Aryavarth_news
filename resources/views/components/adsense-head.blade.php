@php
    $siteSettings = $siteSettings ?? \App\Support\SiteSettings::forPublicSite();
    $adsenseEnabled = (bool) ($siteSettings['adsense_enabled'] ?? false);
    $adsenseClientId = $siteSettings['adsense_client_id'] ?? null;
@endphp

@if ($adsenseEnabled && is_string($adsenseClientId) && $adsenseClientId !== '')
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $adsenseClientId }}" crossorigin="anonymous"></script>
@endif
