@php($editing = $tag instanceof \App\Models\Tag)

<form class="mt-8 grid max-w-3xl gap-5 rounded-2xl border border-ink/10 bg-white p-6" method="POST" action="{{ $editing ? route('admin.tags.update', $tag) : route('admin.tags.store') }}">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif
    <label class="grid gap-2 text-sm font-semibold" for="name">
        Name
        <input class="rounded-xl border border-ink/20 px-4 py-3 font-normal" id="name" name="name" maxlength="255" required value="{{ old('name', $tag?->name) }}">
    </label>
    <label class="grid gap-2 text-sm font-semibold" for="slug">
        Slug
        <input class="rounded-xl border border-ink/20 px-4 py-3 font-normal" id="slug" name="slug" value="{{ old('slug', $tag?->slug) }}">
    </label>
    <label class="grid gap-2 text-sm font-semibold" for="description">
        Description
        <textarea class="min-h-24 rounded-xl border border-ink/20 px-4 py-3 font-normal" id="description" name="description" maxlength="2000">{{ old('description', $tag?->description) }}</textarea>
    </label>
    <label class="flex items-center gap-3 text-sm font-semibold">
        <input class="size-4 accent-red" name="is_approved" type="checkbox" value="1" @checked(old('is_approved', $tag?->is_approved ?? true))>
        Approved for news use
    </label>
    <button class="w-fit rounded-full bg-ink px-5 py-3 text-sm font-semibold text-paper hover:bg-red" type="submit">{{ $editing ? 'Save changes' : 'Create tag' }}</button>
</form>
