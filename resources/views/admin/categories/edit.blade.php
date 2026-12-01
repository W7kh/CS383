@extends('layouts.dashboard')

@section('title', __('messages.categories.edit'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.categories.edit').': '.$category->name])

    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="bg-white p-4 shadow-sm">
        @csrf
        @method('PUT')
        @include('admin.categories._form', ['category' => $category])
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.actions.update') }}</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
