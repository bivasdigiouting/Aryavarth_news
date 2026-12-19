@extends('admin.layouts.app')

@section('title', 'Edit news')

@section('content')
    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial desk</p>
    <h1 class="mt-2 font-editorial text-4xl font-bold">Edit news</h1>
    @include('admin.articles._form', ['article' => $article])
    @if ($article->status === 'review' && auth('admin')->user()->can('publish', $article))
        <form class="mt-5" method="POST" action="{{ route('admin.articles.publish', $article) }}">
            @csrf
            <button class="rounded-full bg-red px-5 py-3 text-sm font-semibold text-white hover:bg-red/90" type="submit">Verify and publish</button>
        </form>
    @endif
@endsection
