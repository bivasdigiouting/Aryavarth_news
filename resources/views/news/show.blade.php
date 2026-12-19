<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $article->meta_description ?: $article->summary ?: $siteSettings['seo_description'] }}">
    @if ($siteSettings['seo_keywords'] !== '')
        <meta name="keywords" content="{{ $siteSettings['seo_keywords'] }}">
    @endif
    @if ($siteSettings['favicon_url'])
        <link rel="icon" href="{{ $siteSettings['favicon_url'] }}">
    @endif
    <title>{{ $article->meta_title ?: $article->title.' | '.$siteSettings['seo_title'] }}</title>
    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <x-adsense-head />
</head>
<body class="min-h-screen bg-paper font-sans text-ink antialiased">
    <header class="border-b border-line">
        <div class="mx-auto flex min-h-20 w-[calc(100%-2rem)] max-w-5xl items-center justify-between gap-4">
            <a class="font-editorial text-2xl font-bold" href="{{ route('home') }}">
                @if ($siteSettings['logo_url'])
                    <img class="max-h-12 max-w-[200px] object-contain" src="{{ $siteSettings['logo_url'] }}" alt="The Aryavarth Express">
                @else
                    Aryavarth
                @endif
            </a>
            <a class="text-sm font-semibold text-red hover:underline" href="{{ route('home') }}">Back to news</a>
        </div>
    </header>
    <main class="mx-auto w-[calc(100%-2rem)] max-w-3xl py-10 md:py-16">
        <article>
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-red">{{ $article->primaryCategory?->name ?? 'News' }}</p>
            <h1 class="mt-4 font-editorial text-4xl leading-tight font-bold tracking-tight md:text-6xl">{{ $article->title }}</h1>
            <p class="mt-4 text-sm font-semibold text-red">The Aryavarth Express</p>
            <p class="mt-2 text-sm text-muted">
                {{ $article->author?->name ?? 'Editorial desk' }}
                @if ($article->published_at)
                    · <time datetime="{{ $article->published_at->toAtomString() }}">{{ $article->published_at->format('F j, Y') }}</time>
                @endif
            </p>
            @if ($article->featuredMedia)
                <figure class="mt-8">
                    <img class="max-h-[34rem] w-full rounded-2xl object-cover" src="{{ $article->featuredMedia->url }}" alt="{{ $article->featuredMedia->alt_text }}">
                    @if ($article->featuredMedia->credit)
                        <figcaption class="mt-2 text-xs text-muted">
                            Image: {{ $article->featuredMedia->credit }}
                            @if ($article->featuredMedia->credit_url)
                                · <a class="underline" href="{{ $article->featuredMedia->credit_url }}" rel="noopener noreferrer">Source</a>
                            @endif
                        </figcaption>
                    @endif
                </figure>
            @endif
            <p class="mt-8 font-editorial text-xl leading-relaxed text-ink/80">{{ $article->summary }}</p>
            <div class="mt-8 space-y-6 text-base leading-8 text-ink/90">
                @foreach ($articleBodyParagraphs as $index => $paragraph)
                    <p class="whitespace-pre-line">{{ $paragraph }}</p>
                    @if ($siteSettings['youtube_playlist_embed_url'] && $index + 1 === $youtubeVideoInsertionAfter)
                        <section class="rounded-2xl border border-line bg-white p-4 md:p-6" aria-labelledby="youtube-playlist-title">
                            <div class="flex flex-wrap items-baseline justify-between gap-3">
                                <h2 id="youtube-playlist-title" class="font-editorial text-xl font-semibold">The Aryavarth Express on YouTube</h2>
                                <a class="text-sm font-semibold text-red hover:underline" href="{{ $siteSettings['youtube_playlist_url'] }}" target="_blank" rel="noopener noreferrer">View the full playlist</a>
                            </div>
                            <div class="mt-4 aspect-video overflow-hidden rounded-xl bg-ink">
                                <iframe
                                    class="size-full"
                                    src="{{ $siteSettings['youtube_playlist_embed_url'] }}"
                                    title="The Aryavarth Express YouTube uploads playlist"
                                    loading="lazy"
                                    referrerpolicy="strict-origin-when-cross-origin"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen
                                ></iframe>
                            </div>
                        </section>
                    @endif
                @endforeach
            </div>
            @if ($siteSettings['x_profile_url'])
                <aside class="mt-8 flex flex-wrap items-center justify-between gap-3 border-y border-line py-4">
                    <p class="text-sm text-muted">Follow The Aryavarth Express for updates.</p>
                    <a class="inline-flex items-center gap-2 rounded-full bg-ink px-4 py-2 text-sm font-semibold text-white transition hover:bg-red" href="{{ $siteSettings['x_profile_url'] }}" target="_blank" rel="noopener noreferrer">
                        Follow us on X
                    </a>
                </aside>
            @endif
            <aside class="mt-6 flex flex-wrap items-center gap-3" aria-label="Share this story">
                <span class="mr-1 text-sm font-semibold">Share this story</span>
                @foreach (['whatsapp' => 'WhatsApp', 'facebook' => 'Facebook', 'twitter' => 'X', 'linkedin' => 'LinkedIn', 'email' => 'Email'] as $platform => $label)
                    <a class="rounded-full border border-line px-3 py-1.5 text-xs font-semibold transition hover:border-red hover:text-red" href="{{ route('news.share', [$article, $platform]) }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>
                @endforeach
            </aside>
        </article>

        @if ($article->sponsor_image_url || $article->sponsor_name)
            <aside class="mt-8 rounded-2xl border border-line bg-white/80 p-5" aria-label="Sponsored content">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-muted">
                    Sponsored{{ $article->sponsor_name ? ' by '.$article->sponsor_name : '' }}
                </p>
                @if ($article->sponsor_image_url)
                    @if ($article->sponsor_url)
                        <a class="mt-3 block overflow-hidden rounded-xl" href="{{ $article->sponsor_url }}" target="_blank" rel="noopener noreferrer sponsored">
                            <img class="max-h-40 w-full object-contain" src="{{ $article->sponsor_image_url }}" alt="{{ $article->sponsor_name ?: 'Sponsor' }}">
                        </a>
                    @else
                        <img class="mt-3 max-h-40 w-full rounded-xl object-contain" src="{{ $article->sponsor_image_url }}" alt="{{ $article->sponsor_name ?: 'Sponsor' }}">
                    @endif
                @elseif ($article->sponsor_url)
                    <a class="mt-2 inline-block text-sm font-semibold text-red hover:underline" href="{{ $article->sponsor_url }}" target="_blank" rel="noopener noreferrer sponsored">
                        Visit {{ $article->sponsor_name }}
                    </a>
                @endif
            </aside>
        @endif

        <x-adsense-slot :slot="$siteSettings['adsense_slot_in_article'] ?? null" />

        <section id="reader-rating" class="mt-12 border-y border-line py-8" aria-labelledby="reader-rating-title">
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <h2 id="reader-rating-title" class="font-editorial text-2xl font-semibold">Rate this story</h2>
                @if ($article->ratings_count > 0)
                    <p class="text-sm text-muted">
                        <span class="font-bold text-amber-600" aria-label="{{ number_format((float) $article->ratings_avg_rating, 1) }} out of 5 stars">★ {{ number_format((float) $article->ratings_avg_rating, 1) }} / 5</span>
                        · {{ $article->ratings_count }} {{ $article->ratings_count === 1 ? 'rating' : 'ratings' }}
                    </p>
                @else
                    <p class="text-sm text-muted">No ratings yet. Be the first.</p>
                @endif
            </div>
            <p class="mt-2 text-sm text-muted">Choose from 1 to 5 stars. No account is needed.</p>
            <form class="mt-4 flex flex-wrap items-center gap-4" method="POST" action="{{ route('news.rating.store', $article) }}">
                @csrf
                <fieldset>
                    <legend class="sr-only">Your rating</legend>
                    <div class="flex gap-2">
                        @for ($ratingValue = 1; $ratingValue <= 5; $ratingValue++)
                            <label class="cursor-pointer">
                                <input class="peer sr-only" type="radio" name="rating" value="{{ $ratingValue }}" aria-label="{{ $ratingValue }} {{ $ratingValue === 1 ? 'star' : 'stars' }}" @checked((int) old('rating', $currentRating) === $ratingValue) required>
                                <span class="inline-flex min-w-12 items-center justify-center gap-1 rounded-lg border border-line px-3 py-2 text-sm text-muted transition hover:border-amber-500 peer-checked:border-amber-500 peer-checked:bg-amber-50 peer-checked:text-amber-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-red">
                                    <span aria-hidden="true">★</span>{{ $ratingValue }}
                                </span>
                            </label>
                        @endfor
                    </div>
                </fieldset>
                <button class="rounded-lg bg-ink px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red" type="submit">Submit rating</button>
            </form>
            @error('rating')
                <p class="mt-2 text-sm text-red">{{ $message }}</p>
            @enderror
            @if (session('rating_success'))
                <p class="mt-3 text-sm font-semibold text-green-800" role="status">{{ session('rating_success') }}</p>
            @endif
        </section>

        <section id="comments" class="mt-12" aria-labelledby="comments-title">
            <div class="border-b border-line pb-4">
                <h2 id="comments-title" class="font-editorial text-2xl font-semibold">
                    Reader comments <span class="text-base font-normal text-muted">({{ $comments->total() }})</span>
                </h2>
            </div>

            @if (auth('web')->check())
                <form class="mt-6 grid gap-3" method="POST" action="{{ route('news.comments.store', $article) }}">
                    @csrf
                    <label class="grid gap-2 text-sm font-semibold" for="comment-content">
                        Share your thoughts
                        <textarea class="min-h-28 w-full rounded-lg border border-line bg-white p-3 font-normal outline-none transition focus:border-red" id="comment-content" name="content" maxlength="2000" required>{{ old('content') }}</textarea>
                    </label>
                    @error('content')
                        <p class="text-sm text-red">{{ $message }}</p>
                    @enderror
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-muted">Comments are limited to 2,000 characters.</p>
                        <button class="rounded-lg bg-ink px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red" type="submit">Post comment</button>
                    </div>
                </form>
            @else
                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-xl bg-[#f0eee8] p-5">
                    <p class="text-sm text-muted">Sign in to comment and join the conversation.</p>
                    <div class="flex gap-3 text-sm font-semibold">
                        <a class="text-red hover:underline" href="{{ route('login') }}">Sign in to comment</a>
                        <a class="text-ink hover:text-red hover:underline" href="{{ route('register') }}">Create an account</a>
                    </div>
                </div>
            @endif

            @if (session('comment_success'))
                <p class="mt-4 text-sm font-semibold text-green-800" role="status">{{ session('comment_success') }}</p>
            @endif

            <div class="mt-6 divide-y divide-line">
                @forelse ($comments as $comment)
                    <article class="py-5">
                        <p class="text-sm font-semibold">{{ $comment->user?->name ?? 'Reader' }}</p>
                        <time class="mt-1 block text-xs text-muted" datetime="{{ $comment->created_at->toAtomString() }}">{{ $comment->created_at->diffForHumans() }}</time>
                        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-ink/90">{{ $comment->content }}</p>
                    </article>

        @if ($article->sponsor_image_url || $article->sponsor_name)
            <aside class="mt-8 rounded-2xl border border-line bg-white/80 p-5" aria-label="Sponsored content">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-muted">
                    Sponsored{{ $article->sponsor_name ? ' by '.$article->sponsor_name : '' }}
                </p>
                @if ($article->sponsor_image_url)
                    @if ($article->sponsor_url)
                        <a class="mt-3 block overflow-hidden rounded-xl" href="{{ $article->sponsor_url }}" target="_blank" rel="noopener noreferrer sponsored">
                            <img class="max-h-40 w-full object-contain" src="{{ $article->sponsor_image_url }}" alt="{{ $article->sponsor_name ?: 'Sponsor' }}">
                        </a>
                    @else
                        <img class="mt-3 max-h-40 w-full rounded-xl object-contain" src="{{ $article->sponsor_image_url }}" alt="{{ $article->sponsor_name ?: 'Sponsor' }}">
                    @endif
                @elseif ($article->sponsor_url)
                    <a class="mt-2 inline-block text-sm font-semibold text-red hover:underline" href="{{ $article->sponsor_url }}" target="_blank" rel="noopener noreferrer sponsored">
                        Visit {{ $article->sponsor_name }}
                    </a>
                @endif
            </aside>
        @endif

        <x-adsense-slot :slot="$siteSettings['adsense_slot_in_article'] ?? null" />
                @empty
                    <p class="py-6 text-sm text-muted">No comments yet. Start the conversation.</p>
                @endforelse
            </div>

            {{ $comments->links() }}
        </section>
    </main>
    <footer class="border-t border-line">
        <div class="mx-auto flex min-h-16 w-[calc(100%-2rem)] max-w-5xl items-center justify-between gap-4 text-xs text-muted">
            <span>The Aryavarth Express</span>
            <a class="font-semibold hover:text-red" href="mailto:{{ $siteSettings['contact_email'] }}">Contact</a>
            <a class="font-semibold hover:text-red" href="{{ route('home') }}">Latest news</a>
        </div>
    </footer>
    @if ($analyticsView !== null)
        <script>
            (() => {
                let sent = false;
                const sendReadTime = () => {
                    if (sent) {
                        return;
                    }

                    sent = true;
                    const seconds = Math.min(1800, Math.round(performance.now() / 1000));

                    if (seconds < 1) {
                        return;
                    }

                    const payload = new URLSearchParams({
                        _token: document.querySelector('meta[name="csrf-token"]').content,
                        view_id: @json($analyticsView['view_id']),
                        signature: @json($analyticsView['signature']),
                        seconds: String(seconds),
                    });

                    navigator.sendBeacon(@json(route('news.read-time', $article)), payload);
                };

                window.addEventListener('pagehide', sendReadTime, { once: true });
            })();
        </script>
    @endif
</body>
</html>
