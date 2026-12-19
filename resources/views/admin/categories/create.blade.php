@extends('admin.layouts.app')

@section('title', 'Create category')

@section('content')
    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red">Editorial taxonomy</p>
    <h1 class="mt-2 font-editorial text-4xl font-bold">Create category</h1>
    @include('admin.categories._form', ['category' => null])
@endsection
