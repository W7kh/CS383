@extends('layouts.dashboard')

@section('title', __('messages.categories.add'))

@section('page')
    @include('partials.page-header', ['title' => __('messages.categories.add')])

    <form method="POST" action="{{ route('admin.categories.store') }}" class="bg-white p-4 shadow-sm">
        @csrf
        @include('admin.categories._form', ['category' => null])
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4">{{ __('messages.actions.save') }}</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-dark">{{ __('messages.actions.cancel') }}</a>
        </div>
    </form>
@endsection
