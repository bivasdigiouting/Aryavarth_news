@php($editing = $category instanceof \App\Models\Category)

<form class="mt-8 grid max-w-3xl gap-5 rounded-2xl border border-ink/10 bg-white p-6" method="POST" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif
    <label class="grid gap-2 text-sm font-semibold" for="name">
        Name
        <input class="rounded-xl border border-ink/20 px-4 py-3 font-normal" id="name" name="name" maxlength="255" required value="{{ old('name', $category?->name) }}">
    </label>
    <label class="grid gap-2 text-sm font-semibold" for="slug">
        Slug
        <input class="rounded-xl border border-ink/20 px-4 py-3 font-normal" id="slug" name="slug" value="{{ old('slug', $category?->slug) }}">
    </label>
    <label class="grid gap-2 text-sm font-semibold" for="parent_id">
        Parent category
        <select class="rounded-xl border border-ink/20 bg-white px-4 py-3 font-normal" id="parent_id" name="parent_id">
            <option value="">Top-level category</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category?->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="grid gap-2 text-sm font-semibold" for="description">
        Description
        <textarea class="min-h-24 rounded-xl border border-ink/20 px-4 py-3 font-normal" id="description" name="description" maxlength="2000">{{ old('description', $category?->description) }}</textarea>
    </label>
    <label class="grid gap-2 text-sm font-semibold" for="meta_title">
        SEO title
        <input class="rounded-xl border border-ink/20 px-4 py-3 font-normal" id="meta_title" name="meta_title" maxlength="70" value="{{ old('meta_title', $category?->meta_title) }}">
    </label>
    <label class="grid gap-2 text-sm font-semibold" for="meta_description">
        SEO description
        <textarea class="min-h-20 rounded-xl border border-ink/20 px-4 py-3 font-normal" id="meta_description" name="meta_description" maxlength="320">{{ old('meta_description', $category?->meta_description) }}</textarea>
    </label>
    <label class="grid gap-2 text-sm font-semibold" for="sort_order">
        Sort order
        <input class="rounded-xl border border-ink/20 px-4 py-3 font-normal" id="sort_order" name="sort_order" type="number" min="0" max="9999" required value="{{ old('sort_order', $category?->sort_order ?? 0) }}">
    </label>
    <label class="flex items-center gap-3 text-sm font-semibold">
        <input class="size-4 accent-red" name="show_in_menu" type="checkbox" value="1" @checked(old('show_in_menu', $category?->show_in_menu ?? true))>
        Show in navigation
    </label>
    <label class="flex items-center gap-3 text-sm font-semibold">
        <input class="size-4 accent-red" name="is_active" type="checkbox" value="1" @checked(old('is_active', $category?->is_active ?? true))>
        Active
    </label>
    <button class="w-fit rounded-full bg-ink px-5 py-3 text-sm font-semibold text-paper hover:bg-red" type="submit">{{ $editing ? 'Save changes' : 'Create category' }}</button>
</form>
