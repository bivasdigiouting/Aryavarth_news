@php
    $editing = $article instanceof \App\Models\Article;
    $selectedCategories = old('category_ids', $selectedCategoryIds);
    $selectedTags = old('tag_ids', $selectedTagIds);
    $keyPoints = old('key_points', $article?->key_points ?? []);
    $keywords = old('secondary_keywords', $article?->secondary_keywords ?? []);
    $statuses = ['draft' => 'Draft', 'review' => 'Submit for review'];

    if ($article instanceof \App\Models\Article && ! array_key_exists($article->status, $statuses)) {
        $statuses[$article->status] = ucfirst($article->status);
    }
@endphp

<form class="mt-8 grid w-full max-w-full gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]" method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.articles.update', $article) : route('admin.articles.store') }}">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    @php
        $aiEnabled = filter_var(\App\Models\Setting::get('ai.enabled', false), FILTER_VALIDATE_BOOLEAN)
            && filled(\App\Models\Setting::get('ai.api_key'));
    @endphp
    <section class="grid gap-3 rounded-2xl border border-ink/10 bg-ink/[0.03] p-5 lg:col-span-2" aria-label="AI news drafting">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-editorial text-xl font-bold">AI news drafting</h2>
            @if (auth('admin')->user()->hasPermission('settings.manage'))
                <a class="text-xs font-semibold text-red hover:underline" href="{{ route('admin.settings.edit') }}">Configure AI provider settings</a>
            @endif
        </div>
        @if ($aiEnabled)
            <p class="text-sm leading-6 text-muted">Enter a topic or notes below to generate headline, summary, story body, key points, tags, and SEO fields. Review everything before publishing.</p>
            <textarea class="min-h-20 rounded-xl border border-ink/20 bg-white px-4 py-3 text-sm" id="ai_topic_prompt" placeholder="Enter news topic, facts, or notes for AI to draft..."></textarea>
            <div class="flex flex-wrap items-center gap-3">
                <button class="w-fit rounded-full bg-ink px-5 py-2.5 text-sm font-semibold text-white hover:bg-red disabled:opacity-50" id="ai_generate_btn" type="button">Generate AI draft</button>
                <span class="text-xs text-muted" id="ai_draft_status" role="status" aria-live="polite"></span>
            </div>
            <script>
                document.getElementById('ai_generate_btn')?.addEventListener('click', async function () {
                    const btn = this;
                    const status = document.getElementById('ai_draft_status');
                    const topic = document.getElementById('ai_topic_prompt')?.value.trim() || '';
                    const language = document.getElementById('language')?.value.trim() || 'en';

                    if (topic.length < 5) {
                        status.textContent = 'Please enter at least 5 characters describing the news topic.';
                        return;
                    }

                    btn.disabled = true;
                    status.textContent = 'Generating draft with AI...';

                    try {
                        const response = await fetch('{{ route('admin.articles.ai-draft') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({ topic, language }),
                        });
                        const data = await response.json();

                        if (!response.ok || !data.draft) {
                            status.textContent = data.message || 'AI draft generation failed.';
                            return;
                        }

                        const d = data.draft;
                        const setVal = (id, val) => {
                            const el = document.getElementById(id);
                            if (el && typeof val === 'string') {
                                el.value = val;
                                el.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                        };

                        setVal('title', d.title);
                        setVal('summary', d.summary);
                        setVal('body', d.body);
                        setVal('meta_title', d.meta_title);
                        setVal('meta_description', d.meta_description);
                        setVal('focus_keyword', d.focus_keyword);

                        const newTagsInput = document.querySelector('input[name="new_tags"]');
                        if (newTagsInput && typeof d.new_tags === 'string') {
                            newTagsInput.value = d.new_tags;
                        }

                        const kpInputs = document.querySelectorAll('input[name="key_points[]"]');
                        kpInputs.forEach((input, idx) => {
                            input.value = Array.isArray(d.key_points) && d.key_points[idx] ? d.key_points[idx] : '';
                        });

                        const kwInputs = document.querySelectorAll('input[name="secondary_keywords[]"]');
                        kwInputs.forEach((input, idx) => {
                            input.value = Array.isArray(d.secondary_keywords) && d.secondary_keywords[idx] ? d.secondary_keywords[idx] : '';
                        });

                        status.textContent = 'AI draft generated. Please select a category, add an image if needed, and review before publishing.';
                    } catch (err) {
                        status.textContent = 'Network error while generating AI draft.';
                    } finally {
                        btn.disabled = false;
                    }
                });
            </script>
        @else
            <p class="text-sm leading-6 text-muted">Enable AI and save an API key in site settings to generate full news drafts (headline, story, key points, tags, and SEO fields).</p>
            <button class="w-fit cursor-not-allowed rounded-full border border-ink/20 px-4 py-2 text-sm font-semibold text-muted" type="button" disabled>AI drafting unavailable</button>
        @endif
    </section>

    <div class="grid min-w-0 content-start gap-5">
        <label class="grid gap-2 text-sm font-semibold" for="title">
            Headline
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="title" name="title" maxlength="180" required data-news-title value="{{ old('title', $article?->title) }}">
        </label>
        <p class="-mt-3 text-xs font-semibold text-red">The Aryavarth Express</p>
        <label class="grid gap-2 text-sm font-semibold" for="slug">
            URL slug
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="slug" name="slug" data-news-slug value="{{ old('slug', $article?->slug) }}">
            <span class="text-xs font-normal text-muted">Generated from the headline. Edit it only if you need a custom URL.</span>
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="summary">
            Summary
            <textarea class="min-h-24 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="summary" name="summary" maxlength="400" required>{{ old('summary', $article?->summary) }}</textarea>
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="body">
            News story
            <textarea class="min-h-[28rem] rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal leading-7" id="body" name="body" required>{{ old('body', $article?->body) }}</textarea>
        </label>
        <div class="grid gap-2">
            <span class="text-sm font-semibold">Key points</span>
            @for ($index = 0; $index < 5; $index++)
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 text-sm" name="key_points[]" maxlength="255" placeholder="Key point {{ $index + 1 }}" value="{{ $keyPoints[$index] ?? '' }}">
            @endfor
        </div>
    </div>

    <aside class="grid min-w-0 content-start gap-5">
        <div class="grid gap-2">
            <label class="text-sm font-semibold" for="primary_category_id">Primary category</label>
            <select class="w-full min-w-0 rounded-xl border border-ink/20 bg-white px-4 py-3 text-sm" id="primary_category_id" name="primary_category_id" required>
                <option value="">Choose category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('primary_category_id', $article?->primary_category_id) === (string) $category->id)>{{ $category->full_path }}</option>
                @endforeach
            </select>
        </div>
        <fieldset class="grid gap-2">
            <legend class="text-sm font-semibold">Categories</legend>
            <div class="grid max-h-44 gap-2 overflow-y-auto rounded-xl border border-ink/20 bg-white p-3 text-sm">
                @foreach ($categories as $category)
                    <label class="flex cursor-pointer items-center gap-2.5">
                        <input class="size-4 shrink-0 accent-red" type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array((string) $category->id, array_map('strval', $selectedCategories), true))>
                        <span>{{ $category->full_path }}</span>
                    </label>
                @endforeach
            </div>
            <p class="text-xs text-muted">Select at least one category, including the primary category.</p>
        </fieldset>
        <fieldset class="grid gap-2">
            <legend class="text-sm font-semibold">Tags</legend>
            <div class="grid max-h-40 gap-2 overflow-y-auto rounded-xl border border-ink/20 bg-white p-3 text-sm">
                @foreach ($tags as $tag)
                    <label class="flex cursor-pointer items-center gap-2.5">
                        <input class="size-4 shrink-0 accent-red" type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" @checked(in_array((string) $tag->id, array_map('strval', $selectedTags), true))>
                        <span>{{ $tag->name }}</span>
                    </label>
                @endforeach
            </div>
            <input class="rounded-xl border border-ink/20 bg-white px-3 py-2 text-sm" name="new_tags" type="text" maxlength="500" placeholder="Add new tags (comma separated)" value="{{ old('new_tags') }}">
        </fieldset>
        <div class="grid gap-2">
            <label class="text-sm font-semibold" for="featured_media_id">Featured image</label>
            <select class="w-full min-w-0 rounded-xl border border-ink/20 bg-white px-4 py-3 text-sm" id="featured_media_id" name="featured_media_id">
                <option value="">No featured image</option>
                @foreach ($mediaItems as $media)
                    <option value="{{ $media->id }}" @selected((string) old('featured_media_id', $article?->featured_media_id) === (string) $media->id)>{{ $media->alt_text ?: $media->original_filename }}</option>
                @endforeach
            </select>
            @if ($article?->featuredMedia)
                <img class="mt-2 aspect-video w-full rounded-xl object-cover" src="{{ $article->featuredMedia->thumbnail_url }}" alt="{{ $article->featuredMedia->alt_text }}">
            @endif
            <label class="mt-2 grid gap-2 text-sm font-semibold" for="featured_image">
                Upload and attach a new image
                <input class="w-full min-w-0 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal file:mr-4 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white" id="featured_image" name="featured_image" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.heic,.heif,.avif,.tif,.tiff,.bmp,.svg">
            </label>
            <p class="text-xs text-muted">A new upload is added to the media library and attached to this news. It replaces the selected image.</p>
            <label class="grid gap-2 text-sm font-semibold" for="featured_image_alt_text">
                Image alt text
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="featured_image_alt_text" name="featured_image_alt_text" maxlength="255" value="{{ old('featured_image_alt_text') }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="featured_image_credit">
                Image credit
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="featured_image_credit" name="featured_image_credit" maxlength="255" value="{{ old('featured_image_credit') }}">
            </label>
            <label class="grid gap-2 text-sm font-semibold" for="featured_image_credit_url">
                Credit link (HTTPS)
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="featured_image_credit_url" name="featured_image_credit_url" type="url" maxlength="2048" value="{{ old('featured_image_credit_url') }}">
            </label>
            <a class="text-xs font-semibold text-red hover:underline" href="{{ route('admin.media.index') }}">Open media library</a>
        </div>
        <label class="grid gap-2 text-sm font-semibold" for="language">
            Language
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="language" name="language" maxlength="8" value="{{ old('language', $article?->language ?? 'en') }}" required>
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="status">
            Editorial status
            <select class="w-full min-w-0 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="status" name="status" required>
                @foreach ($statuses as $status => $label)
                    <option value="{{ $status }}" @selected(old('status', $article?->status ?? 'draft') === $status)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex items-center gap-3 text-sm font-semibold">
            <input class="size-4 accent-red" type="checkbox" name="is_breaking" value="1" @checked(old('is_breaking', $article?->is_breaking))>
            Mark as breaking news
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="breaking_until">
            Breaking until
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="breaking_until" name="breaking_until" type="datetime-local" value="{{ old('breaking_until', $article?->breaking_until?->format('Y-m-d\TH:i')) }}">
        </label>
        <fieldset class="grid gap-3 rounded-xl border border-ink/15 bg-white/60 p-4">
            <legend class="px-1 text-sm font-semibold">Sponsorship (optional)</legend>
            <label class="grid gap-1 text-xs font-semibold" for="sponsor_name">
                Sponsor name
                <input class="rounded-xl border border-ink/20 bg-white px-3 py-2 text-sm font-normal" id="sponsor_name" name="sponsor_name" type="text" maxlength="120" placeholder="e.g. Acme Corp" value="{{ old('sponsor_name', $article?->sponsor_name) }}">
            </label>
            <label class="grid gap-1 text-xs font-semibold" for="sponsor_url">
                Sponsor link
                <input class="rounded-xl border border-ink/20 bg-white px-3 py-2 text-sm font-normal" id="sponsor_url" name="sponsor_url" type="url" maxlength="2048" placeholder="https://sponsor-website.com" value="{{ old('sponsor_url', $article?->sponsor_url) }}">
            </label>
            <label class="grid gap-1 text-xs font-semibold" for="sponsor_image_url">
                Sponsor image URL
                <input class="rounded-xl border border-ink/20 bg-white px-3 py-2 text-sm font-normal" id="sponsor_image_url" name="sponsor_image_url" type="url" maxlength="2048" placeholder="https://sponsor-website.com/banner.png" value="{{ old('sponsor_image_url', $article?->sponsor_image_url) }}">
            </label>
        </fieldset>
        <label class="grid gap-2 text-sm font-semibold" for="meta_title">
            SEO title
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="meta_title" name="meta_title" maxlength="70" value="{{ old('meta_title', $article?->meta_title) }}">
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="meta_description">
            SEO description
            <textarea class="min-h-24 rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="meta_description" name="meta_description" maxlength="320">{{ old('meta_description', $article?->meta_description) }}</textarea>
        </label>
        <label class="grid gap-2 text-sm font-semibold" for="focus_keyword">
            Focus keyword
            <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="focus_keyword" name="focus_keyword" maxlength="100" value="{{ old('focus_keyword', $article?->focus_keyword) }}">
        </label>
        <div class="grid gap-2">
            <span class="text-sm font-semibold">Related keywords</span>
            @for ($index = 0; $index < 5; $index++)
                <input class="rounded-xl border border-ink/20 bg-white px-4 py-3 text-sm" name="secondary_keywords[]" maxlength="100" placeholder="Keyword {{ $index + 1 }}" value="{{ $keywords[$index] ?? '' }}">
            @endfor
        </div>
        <button class="rounded-full bg-ink px-5 py-3 text-sm font-semibold text-paper hover:bg-red" type="submit">{{ $editing ? 'Save news' : 'Save news draft' }}</button>
    </aside>
</form>
