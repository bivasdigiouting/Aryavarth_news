@extends('admin.layouts.app')

@section('title', 'Write news')

@section('content')
    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial desk</p>
    <h1 class="mt-2 font-editorial text-4xl font-bold">Write news</h1>
    @include('admin.articles._form', ['article' => null])
@endsection
