@extends('admin.layouts.app')

@section('title', 'Edit tag')

@section('content')
    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial taxonomy</p>
    <h1 class="mt-2 font-editorial text-4xl font-bold">Edit tag</h1>
    @include('admin.tags._form', ['tag' => $tag])
@endsection
