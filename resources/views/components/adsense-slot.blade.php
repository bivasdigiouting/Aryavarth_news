@props([
    'slot' => null,
    'format' => 'auto',
    'responsive' => 'true',
    'class' => 'my-6 text-center',
])

@php
    $siteSettings = \App\Support\SiteSettings::forPublicSite();
    $adsenseEnabled = (bool) ($siteSettings['adsense_enabled'] ?? false);
    $adsenseClientId = $siteSettings['adsense_client_id'] ?? null;
    $slotId = is_string($slot) || is_int($slot) ? trim((string) $slot) : '';
@endphp

@if ($adsenseEnabled && is_string($adsenseClientId) && $adsenseClientId !== '' && $slotId !== '')
    <div {{ $attributes->merge(['class' => $class]) }}>
        <ins class="adsbygoogle"
             style="display:block"
             data-ad-client="{{ $adsenseClientId }}"
             data-ad-slot="{{ $slotId }}"
             data-ad-format="{{ $format }}"
             data-full-width-responsive="{{ $responsive }}"></ins>
        <script>
            (adsbygoogle = window.adsbygoogle || []).push({});
        </script>
    </div>
@endif
