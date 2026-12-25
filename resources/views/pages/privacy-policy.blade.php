@extends('layouts.public')

@section('title', 'Privacy Policy | '.$siteSettings['seo_title'])

@section('content')
    <div class="mx-auto max-w-[900px] px-4 py-10">
        <div class="border-b-2 border-[#111] pb-4">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#b91c1c]">Legal</p>
            <h1 class="mt-1 font-editorial text-3xl font-black text-[#111] sm:text-4xl">Privacy Policy</h1>
        </div>

        <div class="mt-6 grid gap-5 text-base leading-relaxed text-[#222]">
            <p>{{ $siteSettings['seo_title'] }} respects your privacy and is committed to protecting your personal information.</p>
            <h2 class="font-editorial text-xl font-bold text-[#111]">1. Information We Collect</h2>
            <p>We may collect basic information you provide when registering, commenting, or contacting us, as well as standard analytics data (such as page views and browser type) to improve our journalism.</p>
            <h2 class="font-editorial text-xl font-bold text-[#111]">2. Cookies &amp; Advertising</h2>
            <p>We use cookies for session management and, where enabled, third-party advertising partners such as Google AdSense may use cookies to serve relevant ads based on your visits.</p>
            <h2 class="font-editorial text-xl font-bold text-[#111]">3. Contact Us</h2>
            <p>If you have any questions about this Privacy Policy, please contact us at <a href="mailto:{{ $siteSettings['contact_email'] }}" class="font-semibold text-[#b91c1c] hover:underline">{{ $siteSettings['contact_email'] }}</a>.</p>
        </div>
    </div>
@endsection
